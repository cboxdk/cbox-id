<?php

declare(strict_types=1);

use App\Platform\PlatformAuth;
use Cbox\Id\Identity\Contracts\SessionManager;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Identity\Models\User;
use Cbox\Id\Kernel\Audit\Models\AuditEntry;
use Cbox\Id\Kernel\Tenancy\Contracts\EnvironmentContext;
use Cbox\Id\Kernel\Tenancy\GenericEnvironment;
use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Contracts\DeviceAuthorization;
use Cbox\Id\OAuthServer\Enums\ClientType;
use Cbox\Id\OAuthServer\Models\AuthorizationCode;
use Cbox\Id\OAuthServer\Models\DeviceCode;
use Cbox\Id\OAuthServer\ValueObjects\NewClient;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\Enums\OrganizationStatus;
use Cbox\Id\Organization\Models\Organization;
use Cbox\Id\Organization\ValueObjects\NewOrganization;
use Cbox\Id\Platform\TenantProvisioner;
use Cbox\Id\Platform\ValueObjects\TenantBlueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * `OrganizationStatus::Deleted` was written by the environment console's "Delete
 * organization" button and then enforced NOWHERE: every gate compared against
 * `Suspended` alone, and every other reference to `Deleted` was cosmetic (list
 * filtering, badge colours). A deleted tenant's members kept signing in, kept
 * consenting, and kept minting tokens.
 *
 * These tests pin what a deleted organization still means at each gate: nothing is ever
 * done through it (no write, no code, no device approval for it), while a read moves the
 * session off it so the person can go on elsewhere (docs/decisions/0002). A suspended
 * organization keeps refusing outright.
 */
if (! function_exists('deletedOrgMember')) {
    /** @return array{0: User, 1: Organization} */
    function deletedOrgMember(string $email, string $slug): array
    {
        $subject = app(Subjects::class)->create($email, 'Member', 'a-strong-unbreached-passphrase');
        $org = app(Organizations::class)->create(new NewOrganization('Acme', $slug));
        app(Memberships::class)->add($org->id, $subject->id, MembershipRole::Owner);

        $org->update(['status' => OrganizationStatus::Deleted]);

        return [$subject, $org->refresh()];
    }
}

it('moves a session off a deleted organization on a read, and refuses a write through it', function (): void {
    [$subject, $org] = deletedOrgMember('deleted-member@acme.test', 'acme-deleted-mw');
    $sessionId = app(SessionManager::class)->start($subject->id, $org->id, ['pwd'])->id;

    $this->withSession([PlatformAuth::SESSION_KEY => $sessionId, PlatformAuth::ORG_KEY => $org->id]);

    // A write still aimed at it is refused, never retargeted.
    $this->post(route('device.approve'))->assertForbidden();

    // A read drops it: the person goes on without it instead of meeting a 403 everywhere.
    $this->get('/dashboard')->assertSuccessful();

    expect(session(PlatformAuth::ORG_KEY))->toBeNull();
});

/**
 * THE DEVICE APPROVAL. Never for a deleted organization: the write is refused while the
 * session still stands in it, and once a read has moved the session off it, nothing that
 * follows can name it again.
 */
it('never approves a device for a deleted organization', function (): void {
    [$subject, $org] = deletedOrgMember('deleted-device@acme.test', 'acme-deleted-dev');
    $session = app(SessionManager::class)->start($subject->id, $org->id, ['pwd']);

    $client = app(ClientRegistry::class)->register(new NewClient(
        name: 'TV App',
        type: ClientType::Confidential,
        grantTypes: ['urn:ietf:params:oauth:grant-type:device_code'],
        scopes: ['openid'],
    ))->client;

    $result = app(DeviceAuthorization::class)->request($client, ['openid']);

    $this->withSession([PlatformAuth::SESSION_KEY => $session->id, PlatformAuth::ORG_KEY => $org->id]);

    $this->post(route('device.lookup'), ['userCode' => $result->userCode])->assertForbidden();
    $this->post(route('device.approve'))->assertForbidden();

    // The read is answered as for anybody (the page keeps the code and drops it from the
    // address), not refused.
    $this->get(route('device', ['user_code' => $result->userCode]))->assertRedirect(route('device'));

    expect(session(PlatformAuth::ORG_KEY))->not->toBe($org->id)
        ->and(DeviceCode::query()->value('organization_id'))->not->toBe($org->id);
});

/**
 * THE AUTHORIZE ENDPOINT. No code is ever bound to a deleted organization: the approval
 * is refused while the session stands in it, and the authorize read moves the session
 * off it rather than answering 403.
 */
it('never issues a code for a deleted organization', function (): void {
    [$subject, $org] = deletedOrgMember('deleted-consent@acme.test', 'acme-deleted-consent');
    $session = app(SessionManager::class)->start($subject->id, $org->id, ['pwd']);

    $clientId = app(ClientRegistry::class)->register(new NewClient(
        name: 'Web App',
        type: ClientType::Public,
        redirectUris: ['https://app.test/cb'],
        grantTypes: ['authorization_code'],
        scopes: ['openid', 'email'],
        firstParty: true,
    ))->client->client_id;

    $this->withSession([PlatformAuth::SESSION_KEY => $session->id, PlatformAuth::ORG_KEY => $org->id]);

    $this->post(route('oauth.authorize.approve', '01ffffffffffffffffffffffff'))->assertForbidden();

    $response = $this->get(route('oauth.authorize', [
        'client_id' => $clientId,
        'redirect_uri' => 'https://app.test/cb',
        'response_type' => 'code',
        'scope' => 'openid email',
        'state' => 'xyz',
        'code_challenge' => pkceChallenge(),
        'code_challenge_method' => 'S256',
    ]));

    expect($response->getStatusCode())->not->toBe(403)
        ->and(session(PlatformAuth::ORG_KEY))->not->toBe($org->id)
        ->and(AuthorizationCode::query()->where('organization_id', $org->id)->count())->toBe(0);
});

it('keeps refusing a member of a suspended organization', function (): void {
    [$subject, $org] = deletedOrgMember('suspended-member@acme.test', 'acme-suspended-mw');
    $org->update(['status' => OrganizationStatus::Suspended]);
    $sessionId = app(SessionManager::class)->start($subject->id, $org->id, ['pwd'])->id;

    $this->withSession([PlatformAuth::SESSION_KEY => $sessionId, PlatformAuth::ORG_KEY => $org->id])
        ->get('/dashboard')
        ->assertForbidden();
});

it('records deleting an organization on that tenant’s audit trail', function (): void {
    // The `/admin` prefix only exists on the multi-tenant shape — this test drives the
    // real route now rather than a component in isolation, so it has to say so.
    multiTenantDeployment();

    platformRootEnvironment();

    $provisioned = app(TenantProvisioner::class)->provision(new TenantBlueprint(
        organizationName: 'Acme',
        ownerEmail: 'deleted-audit-owner@acme.example',
        ownerName: 'Owner',
        ownerPassword: 'a-strong-unbreached-passphrase',
    ));
    serveOnTestHost($provisioned->environment);
    app(EnvironmentContext::class)->set(GenericEnvironment::of($provisioned->environment->id));
    actAsEnvironmentAdmin($provisioned->owner->id, $provisioned->environment->id);

    $org = app(Organizations::class)->create(new NewOrganization('Doomed', 'doomed'));

    test()->delete(route('environment.organizations.destroy', $org->id))
        ->assertRedirect(route('environment.organizations'));

    expect(Organization::query()->whereKey($org->id)->value('status'))->toBe(OrganizationStatus::Deleted);

    // A state change that revokes everyone's access is on the record, on the org's own
    // chain, once — written by the framework's archive(), which the console now calls
    // instead of writing the status and its own entry.
    $entry = AuditEntry::query()
        ->where('scope', $org->id)
        ->where('action', 'organization.archived')
        ->sole();

    expect($entry->target_id)->toBe($org->id)
        ->and($entry->actor_id)->toBe($provisioned->owner->id)
        ->and($entry->context['status'] ?? null)->toBe('deleted')
        ->and(AuditEntry::query()->where('scope', $org->id)->where('action', 'organization.deleted')->exists())->toBeFalse();
});
