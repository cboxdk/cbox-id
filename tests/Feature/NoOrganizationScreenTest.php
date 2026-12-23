<?php

declare(strict_types=1);

use App\Platform\CurrentUser;
use App\Platform\IntendedUrl;
use App\Platform\Invitations\Contracts\OrganizationInvitations;
use App\Platform\Invitations\ValueObjects\Inviter;
use App\Platform\Invitations\ValueObjects\NewInvitation;
use App\Platform\Organizations\AppPersonalOrganizations;
use App\Platform\Organizations\OrganizationRequired;
use App\Platform\Organizations\PersonalOrganizations;
use App\Platform\PlatformAuth;
use Cbox\Id\AccessControl\Enums\GrantSource;
use Cbox\Id\AccessControl\Enums\RoleSource;
use Cbox\Id\AccessControl\Models\Role;
use Cbox\Id\AccessControl\Models\RoleAssignment;
use Cbox\Id\Identity\Contracts\SessionManager;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Identity\ValueObjects\Subject;
use Cbox\Id\Kernel\Audit\Models\AuditEntry;
use Cbox\Id\Kernel\Tenancy\Contracts\EnvironmentContext;
use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Enums\ClientType;
use Cbox\Id\OAuthServer\Models\AuthorizationCode;
use Cbox\Id\OAuthServer\ValueObjects\NewClient;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\Models\Environment;
use Cbox\Id\Organization\Models\Organization;
use Cbox\Id\Organization\ValueObjects\NewOrganization;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia;

/**
 * The Cbox realm's "no organization" screen: a signed-in person with no organization is
 * never sent on to an app or the console without one.
 */
function noOrgRealm(bool $switch = true): Environment
{
    config([
        'cbox-id.environments.base_domains' => ['cboxid.com'],
        'cbox-id.tenancy.multi_tenant' => true,
        'cbox-id.signup.personal_organization' => $switch,
    ]);

    $root = Environment::query()->create(['name' => 'Production', 'slug' => 'production', 'status' => 'active', 'is_default' => true]);
    app(EnvironmentContext::class)->set($root);

    return $root;
}

function noOrgPerson(string $email = 'pat@acme.test', bool $verified = true): Subject
{
    $subject = app(Subjects::class)->create($email, 'Pat Doe', 'supersecret123');

    if ($verified) {
        app(Subjects::class)->markEmailVerified($subject->id, $email);
    }

    signInAsSubject($subject->id);

    return $subject;
}

function noOrgClient(): string
{
    return app(ClientRegistry::class)->register(new NewClient(
        'Tax App',
        ClientType::Public,
        redirectUris: ['https://app.test/cb'],
        grantTypes: ['authorization_code', 'refresh_token'],
        scopes: ['openid', 'email'],
        firstParty: true,
    ))->client->client_id;
}

/** Acme, owned by somebody else, with a live invitation for `$email`. Returns the invitation id. */
function noOrgInvitation(string $email): array
{
    Mail::fake();

    $owner = app(Subjects::class)->create('owner@acme.test', 'Olga Owner', 'supersecret123');
    $acme = app(Organizations::class)->create(new NewOrganization('Acme', 'acme'));
    app(Memberships::class)->add($acme->id, $owner->id, MembershipRole::Owner);

    $sent = app(OrganizationInvitations::class)->send(new NewInvitation(
        organizationId: $acme->id,
        email: $email,
        role: MembershipRole::Member,
        inviter: new Inviter($owner->id, 'Olga Owner'),
    ));

    return ['organization' => $acme, 'invitationId' => $sent->invitation->id];
}

it('leaves a person with no organization alone while the switch is off, except at the realm\'s own apps', function (): void {
    noOrgRealm(switch: false);
    noOrgPerson();

    // The screen is off for somebody nothing sent to it...
    $this->get(route('organization.required'))->assertRedirect(route('dashboard'));

    // ...but a first-party app is never handed a person without an organization, whatever
    // the switch says (tests/Feature/HostedSignIn/ResumeAuthorizationTest.php walks it through).
    authorizeRequest(['client_id' => noOrgClient(), 'redirect_uri' => 'https://app.test/cb'])
        ->assertRedirect(route('organization.required'));
});

it('interrupts an authorization for the screen, and resumes it in a personal organization', function (): void {
    noOrgRealm();
    $person = noOrgPerson();
    $clientId = noOrgClient();

    authorizeRequest(['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb'])
        ->assertRedirect(route('organization.required'));

    $resume = session(IntendedUrl::KEY);
    expect($resume)->toContain('/oauth/authorize');

    $this->get(route('organization.required'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('auth/no-organization')
        ->where('account', 'pat@acme.test')
        ->where('invitations', [])
        ->where('needsConfirmation', false)
        ->where('personalHref', route('organization.required.personal')));

    $this->post(route('organization.required.personal'))->assertRedirect($resume);

    $organization = Organization::query()->sole();

    expect($organization->name)->toBe('Pat Doe')
        ->and(PersonalOrganizations::isPersonal($organization))->toBeTrue()
        ->and(app(Memberships::class)->activeRole($organization->id, $person->id))->toBe(MembershipRole::Owner)
        ->and(session(PlatformAuth::ORG_KEY))->toBe($organization->id)
        ->and(leftFor($this->get($resume)))->toStartWith('https://app.test/cb?code=');
});

it('answers a silent authorization with interaction_required rather than a screen', function (): void {
    noOrgRealm();
    noOrgPerson();

    $location = leftFor(authorizeRequest(['client_id' => noOrgClient(), 'redirect_uri' => 'https://app.test/cb', 'prompt' => 'none']));

    expect($location)->toStartWith('https://app.test/cb?')->toContain('error=interaction_required');
});

it('lists the invitations for a confirmed address and accepts one without the emailed link', function (): void {
    noOrgRealm();
    $invited = noOrgInvitation('pat@acme.test');
    $person = noOrgPerson();

    $this->get(route('organization.required'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->has('invitations', 1)
        ->where('invitations.0.organization', 'Acme')
        ->where('invitations.0.inviter', 'Olga Owner')
        ->where('invitations.0.acceptHref', route('organization.required.accept', $invited['invitationId'])));

    $this->post(route('organization.required.accept', $invited['invitationId']))->assertRedirect(route('dashboard'));

    expect(app(Memberships::class)->activeRole($invited['organization']->id, $person->id))->toBe(MembershipRole::Member)
        ->and(session(PlatformAuth::ORG_KEY))->toBe($invited['organization']->id)
        ->and(Organization::query()->count())->toBe(1)
        ->and(app(OrganizationInvitations::class)->openFor('pat@acme.test'))->toBe([])
        ->and(app(OrganizationRequired::class)->appliesTo(app(CurrentUser::class)))->toBeFalse();
});

it('shows no invitations to an unconfirmed address, and accepts none for it', function (): void {
    noOrgRealm();
    $invited = noOrgInvitation('pat@acme.test');
    $person = noOrgPerson(verified: false);

    $this->get(route('organization.required'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('invitations', [])
        ->where('needsConfirmation', true));

    $this->from(route('organization.required'))
        ->post(route('organization.required.accept', $invited['invitationId']))
        ->assertRedirect(route('organization.required'))
        ->assertSessionHasErrors('invitation');

    expect(app(Memberships::class)->of($invited['organization']->id, $person->id))->toBeNull();
});

it('refuses an invitation sent to somebody else', function (): void {
    noOrgRealm();
    $invited = noOrgInvitation('somebody.else@acme.test');
    $person = noOrgPerson();

    $this->from(route('organization.required'))
        ->post(route('organization.required.accept', $invited['invitationId']))
        ->assertSessionHasErrors('invitation');

    expect(app(Memberships::class)->of($invited['organization']->id, $person->id))->toBeNull();
});

it('has nothing to ask somebody who is in an organization', function (): void {
    noOrgRealm();
    $subject = app(Subjects::class)->create('pat@acme.test', 'Pat Doe', 'supersecret123');
    $acme = app(Organizations::class)->create(new NewOrganization('Acme', 'acme'));
    app(Memberships::class)->add($acme->id, $subject->id, MembershipRole::Member);
    signInAsSubject($subject->id);

    $this->get(route('organization.required'))->assertRedirect(route('dashboard'));
    $this->post(route('organization.required.personal'))->assertRedirect(route('dashboard'));

    expect(Organization::query()->count())->toBe(1)
        ->and(leftFor(authorizeRequest(['client_id' => noOrgClient(), 'redirect_uri' => 'https://app.test/cb'])))
        ->toStartWith('https://app.test/cb?code=');
});

it('sends the console landing of a person with no organization to the screen', function (): void {
    noOrgRealm();
    // The console answers on the realm's own host only; make that the host the suite uses.
    config(['cbox-id.tenancy.account_host' => (string) parse_url((string) config('app.url'), PHP_URL_HOST)]);
    noOrgPerson();

    $this->get(route('dashboard'))->assertRedirect(route('organization.required'));
});

/*
 * ---------------------------------------------------------------------------------------
 * An app granted the click (docs/decisions/0002): the personal organization is founded at
 * /oauth/authorize, named the app's way, with no screen.
 * ---------------------------------------------------------------------------------------
 */

function noOrgGrant(string $clientId): void
{
    config(['cbox-id.signup.personal_organization_apps' => [
        $clientId => ['name' => '{first_name_possessive} stald', 'fallback' => 'Min stald'],
    ]]);
}

it('founds a granted app\'s personal organization at authorize, named its way, and goes straight to the app', function (): void {
    noOrgRealm();
    $person = noOrgPerson();
    $clientId = noOrgClient();
    noOrgGrant($clientId);

    $location = leftFor(authorizeRequest(['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb']));

    $organization = Organization::query()->sole();
    $audit = AuditEntry::query()->where('action', AppPersonalOrganizations::AUDIT_ACTION)->sole();

    expect($location)->toStartWith('https://app.test/cb?code=')
        ->and($organization->name)->toBe('Pats stald')
        ->and(PersonalOrganizations::isPersonal($organization))->toBeTrue()
        ->and(app(Memberships::class)->activeRole($organization->id, $person->id))->toBe(MembershipRole::Owner)
        ->and(AuthorizationCode::query()->sole()->organization_id)->toBe($organization->id)
        ->and(session(PlatformAuth::ORG_KEY))->toBe($organization->id)
        ->and($audit->actor_id)->toBe($person->id)
        ->and($audit->target_id)->toBe($organization->id)
        ->and($audit->context['client_id'])->toBe($clientId);
});

it('still shows the screen for an app without the grant, one an organization owns, and a silent request', function (): void {
    noOrgRealm();
    noOrgPerson();
    $clientId = noOrgClient();

    // Somebody else's grant.
    config(['cbox-id.signup.personal_organization_apps' => ['another-client' => ['name' => '{first_name} stald']]]);
    authorizeRequest(['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb'])
        ->assertRedirect(route('organization.required'));

    // A first-party client an organization owns cannot hold the grant, whatever it names.
    $acme = app(Organizations::class)->create(new NewOrganization('Acme', 'acme'));
    $owned = app(ClientRegistry::class)->register(new NewClient('Acme App', ClientType::Public,
        redirectUris: ['https://app.test/cb'], grantTypes: ['authorization_code'], scopes: ['openid'],
        firstParty: true, organizationId: $acme->id))->client;
    noOrgGrant($owned->client_id);
    expect(app(AppPersonalOrganizations::class)->grantedTo($owned))->toBeFalse();

    // prompt=none founds nothing.
    noOrgGrant($clientId);
    expect(leftFor(authorizeRequest(['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb', 'prompt' => 'none'])))
        ->toContain('error=interaction_required')
        ->and(Organization::query()->where('slug', '!=', 'acme')->count())->toBe(0);
});

it('lets the screen ask a granted app\'s person who has an invitation waiting', function (): void {
    noOrgRealm();
    noOrgPerson();
    $clientId = noOrgClient();
    noOrgGrant($clientId);
    noOrgInvitation('pat@acme.test');

    authorizeRequest(['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb'])
        ->assertRedirect(route('organization.required'));

    expect(Organization::query()->where('slug', '!=', 'acme')->count())->toBe(0);
});

it('lets the screen ask a granted app\'s person past the day\'s limit', function (): void {
    noOrgRealm();
    $person = noOrgPerson();
    $clientId = noOrgClient();
    noOrgGrant($clientId);

    foreach (range(1, AppPersonalOrganizations::LIMIT) as $ignored) {
        RateLimiter::hit('app-personal-organization|'.$person->id, AppPersonalOrganizations::WINDOW_SECONDS);
    }

    authorizeRequest(['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb'])
        ->assertRedirect(route('organization.required'));

    expect(Organization::query()->count())->toBe(0);
});

/** Acme, run by somebody else, with `$person` in it as `$tier`; returns Acme. */
function noOrgForeignMember(Subject $person, MembershipRole $tier = MembershipRole::Member): Organization
{
    $owner = app(Subjects::class)->create('owner@acme.test', 'Olga Owner', 'supersecret123');
    $acme = app(Organizations::class)->create(new NewOrganization('Acme', 'acme'));
    app(Memberships::class)->add($acme->id, $owner->id, MembershipRole::Owner);
    app(Memberships::class)->add($acme->id, $person->id, $tier);

    return $acme;
}

/** A role `$clientId`'s app declares, held by `$person` in `$organization`. */
function noOrgAppRole(string $clientId, Subject $person, Organization $organization, string $key = 'viewer'): void
{
    $environment = (string) app(EnvironmentContext::class)->current()?->environmentKey();
    $role = Role::query()->forceCreate(['environment_id' => $environment, 'client_id' => $clientId, 'key' => $key,
        'name' => ucfirst($key), 'tenant_assignable' => true, 'source' => RoleSource::Manifest]);
    RoleAssignment::query()->forceCreate(['environment_id' => $environment, 'organization_id' => $organization->id,
        'user_id' => $person->id, 'role_id' => $role->id, 'source' => GrantSource::Manual]);
}

it('founds a granted app\'s organization for a plain member of an organization the app does not let them into', function (): void {
    noOrgRealm();
    $person = noOrgPerson();
    $acme = noOrgForeignMember($person);
    $clientId = noOrgClient();
    noOrgGrant($clientId);

    $location = leftFor(authorizeRequest(['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb']));

    $stable = Organization::query()->where('name', 'Pats stald')->sole();
    expect($location)->toStartWith('https://app.test/cb?code=')
        ->and(AuthorizationCode::query()->sole()->organization_id)->toBe($stable->id)
        ->and(app(Memberships::class)->activeRole($stable->id, $person->id))->toBe(MembershipRole::Owner)
        ->and(app(Memberships::class)->activeRole($acme->id, $person->id))->toBe(MembershipRole::Member)
        ->and(AuditEntry::query()->where('action', AppPersonalOrganizations::AUDIT_ACTION)->sole()->target_id)->toBe($stable->id);

    // Next time the stable is theirs: no second one.
    leftFor(authorizeRequest(['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb']));
    expect(Organization::query()->where('name', 'Pats stald')->count())->toBe(1);
});

it('founds nothing for a member who owns an organization, holds the app\'s role, names one, or asks silently', function (string $case): void {
    noOrgRealm();
    $person = noOrgPerson();
    $clientId = noOrgClient();
    noOrgGrant($clientId);
    $acme = noOrgForeignMember($person, $case === 'owner' ? MembershipRole::Admin : MembershipRole::Member);

    $params = ['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb'];
    match ($case) {
        'owner' => app(Memberships::class)->add(app(Organizations::class)->create(new NewOrganization('Own', 'own'))->id, $person->id, MembershipRole::Owner),
        'app role' => noOrgAppRole($clientId, $person, $acme),
        'organization=' => $params['organization'] = $acme->id,
        'prompt=none' => $params['prompt'] = 'none',
    };

    expect(leftFor(authorizeRequest($params)))->toStartWith('https://app.test/cb?code=')
        ->and(Organization::query()->where('name', 'Pats stald')->exists())->toBeFalse()
        ->and(AuditEntry::query()->where('action', AppPersonalOrganizations::AUDIT_ACTION)->exists())->toBeFalse();
})->with(['owner', 'app role', 'organization=', 'prompt=none']);

it('still founds one for a plain member whose only role is another app\'s', function (): void {
    noOrgRealm();
    $person = noOrgPerson();
    $clientId = noOrgClient();
    noOrgGrant($clientId);
    $acme = noOrgForeignMember($person);
    noOrgAppRole('another-client', $person, $acme, 'admin');

    leftFor(authorizeRequest(['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb']));

    expect(Organization::query()->where('name', 'Pats stald')->exists())->toBeTrue();
});

it('words the create step as the granted app\'s kind and prefills its name, and leaves other apps\' alone', function (): void {
    noOrgRealm();
    // Standing in an organization, the hosted page's shell reads the realm's product catalog.
    syncNativeProductCatalog();
    $person = noOrgPerson();
    $acme = noOrgForeignMember($person);
    // Signed in standing in Acme, as a sign-in into it leaves the session.
    $session = app(SessionManager::class)->start($person->id, $acme->id, ['pwd']);
    session([PlatformAuth::SESSION_KEY => $session->id]);
    app(CurrentUser::class)->set($person, $session, $acme, MembershipRole::Member);
    // The hosted page's shell links into the console, whose `org` the console's own middleware
    // fills on a console request; this realm's test host never runs it.
    URL::defaults(['org' => $acme->slug]);
    $clientId = noOrgClient();
    $family = noOrgClient();
    $other = noOrgClient();
    config(['cbox-id.signup.personal_organization_apps' => [
        $clientId => ['name' => '{first_name_possessive} heste', 'kind' => 'stable'],
        $family => ['name' => '{first_name_possessive} familie', 'kind' => 'family'],
    ]]);

    $step = fn (string $id) => test()->get(authorizeRequest(['client_id' => $id, 'redirect_uri' => 'https://app.test/cb', 'prompt' => 'create_organization'])->headers->get('Location'));

    $step($clientId)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('oauth/create-organization')->where('kind', 'stable')->where('suggestedName', 'Pats heste'));
    $step($family)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('kind', 'family')->where('suggestedName', 'Pats familie'));
    $step($other)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('kind', null)->where('suggestedName', null));

    // Nothing was founded on the way: the step only asks.
    expect(Organization::query()->where('name', 'Pats heste')->exists())->toBeFalse();
});

it('names the organization with the Danish genitive, and the fallback for a person without a name', function (): void {
    noOrgRealm();
    $clientId = noOrgClient();
    noOrgGrant($clientId);
    $names = app(AppPersonalOrganizations::class);

    expect($names->nameFor($clientId, new Subject('a', name: 'Sylvester Damgaard')))->toBe('Sylvesters stald')
        ->and($names->nameFor($clientId, new Subject('b', name: 'Klaus Hansen')))->toBe("Klaus' stald")
        ->and($names->nameFor($clientId, new Subject('c', email: 'x@privaterelay.appleid.com')))->toBe('Min stald')
        ->and($names->nameFor('another-client', new Subject('d', name: 'Sylvester')))->toBeNull();
});

it('names the personal organization a granted app\'s email sign-up founds the app\'s way', function (): void {
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 200)]);
    noOrgRealm();
    $clientId = noOrgClient();
    noOrgGrant($clientId);

    authorizeRequest(['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb', 'prompt' => 'create'])
        ->assertRedirect(route('signup'));

    $this->post(route('signup.register'), ['name' => 'Dana Reeves', 'email' => 'dana@acme.example', 'password' => 'a-strong-unbreached-passphrase'])
        ->assertSessionHasNoErrors();

    expect(Organization::query()->sole()->name)->toBe('Danas stald');
});

it('lets a session standing in a closed organization fall back to a new one, and keeps refusing writes through it', function (): void {
    noOrgRealm();
    $person = noOrgPerson();
    $clientId = noOrgClient();
    noOrgGrant($clientId);

    $closed = app(PersonalOrganizations::class)->ensureFor($person);
    session()->put(PlatformAuth::ORG_KEY, $closed->id);
    app(Organizations::class)->archiveAsOwner($closed->id, $person->id);

    // A write aimed at the closed organization is still refused, not retargeted.
    $this->post(route('organization.required.personal'))->assertForbidden();

    $location = leftFor(authorizeRequest(['client_id' => $clientId, 'redirect_uri' => 'https://app.test/cb']));
    $fresh = Organization::query()->whereKeyNot($closed->id)->sole();

    expect($location)->toStartWith('https://app.test/cb?code=')
        ->and($fresh->name)->toBe('Pats stald')
        ->and(AuthorizationCode::query()->sole()->organization_id)->toBe($fresh->id)
        ->and(session(PlatformAuth::ORG_KEY))->toBe($fresh->id);
});
