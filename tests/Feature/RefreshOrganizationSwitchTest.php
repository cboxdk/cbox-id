<?php

declare(strict_types=1);

use Cbox\Id\Identity\Contracts\AuthPolicies;
use Cbox\Id\Identity\Contracts\SessionManager;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Identity\Enums\SsoEnforcement;
use Cbox\Id\Identity\ValueObjects\AuthPolicy;
use Cbox\Id\Kernel\Crypto\Contracts\TokenSigner;
use Cbox\Id\Kernel\Crypto\Enums\SigningAlg;
use Cbox\Id\Kernel\Events\Contracts\EventBus;
use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Contracts\RefreshTokens;
use Cbox\Id\OAuthServer\Enums\ClientType;
use Cbox\Id\OAuthServer\Models\Client;
use Cbox\Id\OAuthServer\ValueObjects\NewClient;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\ValueObjects\NewOrganization;
use Illuminate\Testing\TestResponse;

/**
 * A first-party native app moves the person to another of their organizations on a refresh
 * (`organization=<id>`), with no browser. The framework decides who may switch and where;
 * this app adds what its own /authorize enforces before entering an organization, the SSO
 * mandate, and keeps its refresh-token decorators from silently turning the switch off.
 */
beforeEach(function (): void {
    config(['cbox-id.oauth.organization_switch.enabled' => true, 'cbox-id.sso.mandate_per_organization' => true]);
});

/** @return array{person: string, home: string, acme: string} Pat: owns Home, member of Acme, which mandates SSO. */
function rosPerson(): array
{
    $person = app(Subjects::class)->create('pat@acme.test', 'Pat Doe', 'a-strong-unbreached-passphrase')->id;
    $home = app(Organizations::class)->create(new NewOrganization('Pat Doe', 'pat-'.uniqid()))->id;
    $acme = app(Organizations::class)->create(new NewOrganization('Acme', 'acme-'.uniqid()))->id;
    app(Memberships::class)->add($home, $person, MembershipRole::Owner);
    app(Memberships::class)->add($acme, $person, MembershipRole::Member);
    app(AuthPolicies::class)->setForOrganization($acme, new AuthPolicy(sso: SsoEnforcement::Required));

    return ['person' => $person, 'home' => $home, 'acme' => $acme];
}

function rosApp(): Client
{
    return app(ClientRegistry::class)->register(new NewClient(
        'Sites iOS',
        ClientType::Public,
        redirectUris: ['https://sites.test/cb'],
        grantTypes: ['authorization_code', 'refresh_token'],
        scopes: ['openid', 'offline_access'],
        firstParty: true,
    ))->client;
}

/** A refresh token for Home, descended from a session opened the given way for the given organization. */
function rosToken(Client $app, array $pat, array $amr, ?string $sessionOrganization): string
{
    $session = app(SessionManager::class)->start($pat['person'], $sessionOrganization, $amr);

    return app(RefreshTokens::class)->issue($app, $pat['person'], $pat['home'], ['openid', 'offline_access'], sessionId: $session->id);
}

function rosRefresh(Client $app, string $token, ?string $organization = null): TestResponse
{
    return test()->postJson('/oauth/token', array_filter([
        'grant_type' => 'refresh_token',
        'client_id' => $app->client_id,
        'refresh_token' => $token,
        'organization' => $organization,
    ]));
}

function rosOrg(TestResponse $response): ?string
{
    return app(TokenSigner::class)->verify((string) $response->json('access_token'), [SigningAlg::RS256])->all()['org'] ?? null;
}

it('advertises the switch, which it only can while every refresh-token decorator forwards it', function (): void {
    $this->getJson('/.well-known/openid-configuration')
        ->assertOk()->assertJsonPath('refresh_token_organization_switch_supported', true);
});

it('refuses to switch into an organization that mandates SSO on a password session, without spending the token', function (): void {
    $pat = rosPerson();
    $app = rosApp();
    $token = rosToken($app, $pat, ['pwd'], null);

    rosRefresh($app, $token, $pat['acme'])->assertStatus(400)->assertJsonPath('error', 'invalid_grant');

    expect(rosOrg(rosRefresh($app, $token)->assertOk()))->toBe($pat['home']);
});

it('switches into the mandating organization on a session through its own connection', function (): void {
    $pat = rosPerson();
    $app = rosApp();
    $token = rosToken($app, $pat, ['sso'], $pat['acme']);

    expect(rosOrg(rosRefresh($app, $token, $pat['acme'])->assertOk()))->toBe($pat['acme']);
});

it('refuses SSO through another organization\'s connection, which is not the door Acme mandated', function (): void {
    $pat = rosPerson();
    $app = rosApp();
    $token = rosToken($app, $pat, ['sso'], $pat['home']);

    rosRefresh($app, $token, $pat['acme'])->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
});

it('switches freely between organizations that mandate nothing', function (): void {
    $pat = rosPerson();
    $app = rosApp();
    $other = app(Organizations::class)->create(new NewOrganization('Side', 'side-'.uniqid()))->id;
    app(Memberships::class)->add($other, $pat['person'], MembershipRole::Member);
    $token = rosToken($app, $pat, ['pwd'], null);

    $switched = rosRefresh($app, $token, $other)->assertOk();

    expect(rosOrg($switched))->toBe($other)
        ->and(rosOrg(rosRefresh($app, (string) $switched->json('refresh_token'))->assertOk()))->toBe($other);
});

it('does not let a token for a closed organization switch its way out, and keeps it for reactivation', function (): void {
    $pat = rosPerson();
    $app = rosApp();
    $other = app(Organizations::class)->create(new NewOrganization('Side', 'side-'.uniqid()))->id;
    app(Memberships::class)->add($other, $pat['person'], MembershipRole::Member);
    $token = rosToken($app, $pat, ['pwd'], null);

    app(Organizations::class)->suspend($pat['home'], 'sub_operator');
    rosRefresh($app, $token, $other)->assertStatus(400)->assertJsonPath('error', 'invalid_grant');

    app(Organizations::class)->reactivate($pat['home'], 'sub_operator');
    expect(rosOrg(rosRefresh($app, $token, $other)->assertOk()))->toBe($other);
});

it('ends the switched grant when the person is removed from the organization it moved into', function (): void {
    $pat = rosPerson();
    $app = rosApp();
    $other = app(Organizations::class)->create(new NewOrganization('Side', 'side-'.uniqid()))->id;
    app(Memberships::class)->add($other, $pat['person'], MembershipRole::Member);
    $switched = rosRefresh($app, rosToken($app, $pat, ['pwd'], null), $other)->assertOk();

    app(Memberships::class)->remove($other, $pat['person']);
    app(EventBus::class)->flushPending(1000);

    rosRefresh($app, (string) $switched->json('refresh_token'))->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
    $this->withToken((string) $switched->json('access_token'))->getJson('/oauth/userinfo')->assertUnauthorized();
});
