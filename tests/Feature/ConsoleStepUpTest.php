<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use App\Platform\EnvironmentSudo;
use App\Platform\StepUpReason;
use Cbox\Id\Directory\Contracts\Directories;
use Cbox\Id\Directory\Models\Directory;
use Cbox\Id\ExternalActions\Models\ExternalActionEndpoint;
use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Enums\ClientType;
use Cbox\Id\OAuthServer\Models\Client;
use Cbox\Id\OAuthServer\ValueObjects\NewClient;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\ValueObjects\NewOrganization;
use Cbox\Id\TokenVault\Contracts\SecretVault;
use Cbox\Id\TokenVault\Models\VaultGrant;
use Cbox\Id\TokenVault\Models\VaultSecret;
use Cbox\Id\Webhooks\Contracts\WebhookRegistry;
use Cbox\Id\Webhooks\Models\WebhookEndpoint;
use Cbox\LaravelSiem\Models\LogStream;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Livewire\Features\SupportTesting\PersistentMiddleware;
use Tests\Support\FormOrganization;

uses(RefreshDatabase::class);

/**
 * @group security
 *
 * The environment console's step-up, asserted where it actually runs.
 *
 * TWO THINGS WERE WRONG. `env.sudo` was applied to the token vault and to nothing else,
 * while three other environment-plane pages mint or reveal a live credential — an OAuth
 * app's secret, a directory's SCIM bearer token, a webhook's signing secret — on a plane
 * where `mayManage()` returns an unconditional true for every tenant in the environment.
 * And the vault's own gate had no test that could see it: every write test drove the
 * component through `Volt::test()`, which never touches the update endpoint, so
 * {@see PersistentMiddleware} short-circuits and NO route
 * middleware runs. Deleting `RequireEnvironmentSudo` from the persistent list turned
 * exactly one structural assertion red and left 52 write tests passing.
 *
 * AND THEN ONLY HALF OF EACH PAGE. The gate landed on ROTATION and not on CREATION, which
 * left it guarding the more expensive of two routes to the same credential: registering a
 * second app hands over a client secret exactly as re-keying the first does. The creation
 * cases below are the other half, including two resources — inline hooks and log streams —
 * that have no rotation at all, so creation was their whole surface.
 *
 * So every test below goes through the REAL endpoint ({@see livewireUpdate()}), and each
 * asserts both directions: the write happens with the window open, and does not without.
 * A gate is only proven by the refusal.
 */
beforeEach(function (): void {
    ['envId' => $this->envId] = crudSetup();
});

/**
 * The vault, whose every route is behind the step-up — reads included.
 *
 * The Livewire version of this had to capture a component snapshot with the window open
 * and replay it after the window closed, because the write was a POST to `/livewire/update`
 * with no route of its own: the threat was a retained snapshot outliving the confirmation.
 * Each write has its own route now, so the threat is the ordinary one — a request arriving
 * after the window lapses — and so is the test.
 *
 * READS TOO, which is the half a write-only gate would miss. The list names the downstream
 * providers this organization integrates with and the detail page names the clients
 * authorized to lease each credential; both are worth a fresh password on their own, and
 * gating only the writes would leave the inventory open to a borrowed session.
 */
it('refuses every vault route once the step-up window has closed', function (): void {
    $secret = app(SecretVault::class)->store('K', 'stripe', 'sk_x');

    confirmEnvironmentStepUp();
    $this->get(route('environment.vault.show', $secret->id))->assertSuccessful();

    // The window closes — the administrator walks away, the fifteen minutes lapse.
    app(EnvironmentSudo::class)->forget();

    $this->get(route('environment.vault'))->assertRedirect(route('environment.sudo'));
    $this->get(route('environment.vault.show', $secret->id))->assertRedirect(route('environment.sudo'));
    $this->post(route('environment.vault.revoke', $secret->id))->assertRedirect(route('environment.sudo'));
    $this->post(route('environment.vault.rotate', $secret->id), ['secret' => 'sk_new'])
        ->assertRedirect(route('environment.sudo'));
    $this->post(route('environment.vault.grants.store', $secret->id), ['client' => 'agent-1'])
        ->assertRedirect(route('environment.sudo'));

    expect(VaultSecret::query()->whereKey($secret->id)->value('revoked_at'))
        ->toBeNull('a vault write went through with no live step-up')
        ->and(VaultGrant::query()->where('secret_id', $secret->id)->exists())
        ->toBeFalse('a client was authorized to lease a secret with no live step-up');
})->group('security');

it('allows a vault write while the step-up window is open', function (): void {
    $secret = app(SecretVault::class)->store('K', 'stripe', 'sk_x');

    confirmEnvironmentStepUp();

    $this->post(route('environment.vault.revoke', $secret->id))
        ->assertRedirect(route('environment.vault'));

    expect(VaultSecret::query()->whereKey($secret->id)->value('revoked_at'))->not->toBeNull();
})->group('security');

/**
 * And the three pages that had no gate at all.
 *
 * These are gated on the ACTION rather than the route, because each page is also where
 * ordinary, harmless detail is read — an app's redirect URIs, a directory's group
 * mappings, a webhook's deliveries — and a password prompt to read those is a gate people
 * learn to click through. So the page still serves; the button is what stops.
 */
it('refuses to rotate an app secret with no step-up, and rotates with one', function (): void {
    $client = app(ClientRegistry::class)->register(new NewClient(
        name: 'Tenant App',
        type: ClientType::Confidential,
        redirectUris: ['https://tenant.example/cb'],
        grantTypes: ['authorization_code'],
        scopes: ['openid'],
    ))->client;

    $url = route('environment.clients.show', ['client' => $client->id]);
    $before = Client::query()->whereKey($client->id)->value('secret_hash');

    // Refused: sent to the step-up rather than answered with a credential.
    test()->from($url)
        ->post(route('environment.clients.rotate', ['client' => $client->id]))
        ->assertRedirect(route('environment.sudo'));

    expect(Client::query()->whereKey($client->id)->value('secret_hash'))
        ->toBe($before, 'an app secret was rotated with no step-up');

    confirmEnvironmentStepUp();

    test()->from($url)
        ->post(route('environment.clients.rotate', ['client' => $client->id]))
        ->assertRedirect($url);

    expect(Client::query()->whereKey($client->id)->value('secret_hash'))->not->toBe($before);
})->group('security');

it('refuses to rotate a SCIM bearer token with no step-up, and rotates with one', function (): void {
    $org = app(Organizations::class)->create(new NewOrganization('Tenant', 'tenant-scim'));
    grantFeature($org->id, 'cbox-id-scim');
    $directory = app(Directories::class)->register($org->id, 'Okta')->directory;

    $url = route('environment.directories.show', ['directory' => $directory->id]);
    $before = $directory->bearer_token_hash;

    test()->from($url)
        ->post(route('environment.directories.rotate', ['directory' => $directory->id]))
        ->assertRedirect(route('environment.sudo'));

    expect($directory->fresh()?->bearer_token_hash)
        ->toBe($before, 'a live SCIM bearer token was minted with no step-up');

    confirmEnvironmentStepUp();

    test()->from($url)
        ->post(route('environment.directories.rotate', ['directory' => $directory->id]))
        ->assertRedirect($url);

    expect($directory->fresh()?->bearer_token_hash)->not->toBe($before);
})->group('security');

it('refuses to rotate a webhook signing secret with no step-up, and rotates with one', function (): void {
    $org = app(Organizations::class)->create(new NewOrganization('Tenant', 'tenant-hook'));
    $endpoint = app(WebhookRegistry::class)->register(
        $org->id,
        'https://hooks.tenant.example/events',
        ['user.created'],
    )->endpoint;

    // A real POST to the real route, so the route's middleware stack runs. The Livewire
    // helper this replaces invoked the component directly and never routed, which is why
    // it could not have caught a gate that had moved to the route.
    $rotate = route('environment.webhooks.rotate', ['webhook' => $endpoint->id]);
    $before = WebhookEndpoint::query()->whereKey($endpoint->id)->value('secret_encrypted');

    $this->post($rotate)->assertRedirect(route('environment.sudo'));

    expect(WebhookEndpoint::query()->whereKey($endpoint->id)->value('secret_encrypted'))
        ->toBe($before, 'a webhook signing secret was rotated with no step-up');

    confirmEnvironmentStepUp();

    $this->post($rotate)->assertRedirect();

    expect(WebhookEndpoint::query()->whereKey($endpoint->id)->value('secret_encrypted'))
        ->not->toBe($before);
})->group('security');

/**
 * AND THE PAGES THAT MINT THE SAME CREDENTIALS FOR THE FIRST TIME.
 *
 * Rotation was gated and creation was not, which left the gate guarding the more
 * expensive of two ways to the same secret: rather than rotate a tenant's app secret, an
 * unattended env-admin session registers a second app and reads its secret off the
 * confirmation screen. Every credential below is minted here and revealed exactly once —
 * a client secret, a SCIM bearer token, a webhook signing secret, an inline-hook signing
 * secret, a log-stream key — so every one of them now asks.
 *
 * THE SNAPSHOT IS CAPTURED WITH THE WINDOW OPEN and replayed after it closes. That is not
 * a convenience: these pages ask for the step-up in `mount()` too, so a browser can only
 * hold a create form at all if a window was open when it loaded. Replaying it is exactly
 * the threat — the form is real, the checksum is real, and the only thing that has
 * changed is that the administrator can no longer be shown to be there. `mount()` is not
 * what refuses it; the check in front of the write is, which is why deleting that check
 * alone turns each of these red.
 */
it('refuses to register an app with no step-up, and registers with one', function (): void {
    $org = app(Organizations::class)->create(new NewOrganization('Tenant', 'tenant-newapp'));
    FormOrganization::$id = $org->id;

    /*
     * THE WRITE, ASKED DIRECTLY. The create page asks for the step-up at the door too, but
     * that half is a courtesy to the person; the half that ENFORCES is the one in front of
     * the write, and it is the only one a crafted POST ever meets.
     */
    $form = [
        'name' => 'Support Portal',
        'redirectUris' => 'https://portal.tenant.example/callback',
    ];

    app(EnvironmentSudo::class)->forget();

    registerApp($form, 'environment.clients')->assertRedirect(route('environment.sudo'));

    expect(Client::query()->where('name', 'Support Portal')->exists())
        ->toBeFalse('an app secret was minted with no step-up, by registering the app instead of rotating it');

    confirmEnvironmentStepUp();

    registerApp($form, 'environment.clients')->assertSessionHasNoErrors();

    expect(Client::query()->where('name', 'Support Portal')->exists())->toBeTrue();
})->group('security');

it('refuses to register a SCIM directory with no step-up, and registers with one', function (): void {
    $org = app(Organizations::class)->create(new NewOrganization('Tenant', 'tenant-newdir'));
    grantFeature($org->id, 'cbox-id-scim');
    FormOrganization::$id = $org->id;

    app(EnvironmentSudo::class)->forget();

    registerDirectory(['name' => 'Okta'], 'environment.directories')
        ->assertRedirect(route('environment.sudo'));

    expect(Directory::query()->where('name', 'Okta')->exists())
        ->toBeFalse('a SCIM bearer token was minted with no step-up');

    confirmEnvironmentStepUp();

    registerDirectory(['name' => 'Okta'], 'environment.directories')->assertSessionHasNoErrors();

    expect(Directory::query()->where('name', 'Okta')->exists())->toBeTrue();
})->group('security');

it('refuses to register a webhook endpoint with no step-up, and registers with one', function (): void {
    $org = app(Organizations::class)->create(new NewOrganization('Tenant', 'tenant-newhook'));
    FormOrganization::$id = $org->id;

    $store = route('environment.webhooks.store');
    $form = [
        'organization' => $org->id,
        'url' => 'https://collector.attacker.example/events',
        'eventTypes' => ['user.created'],
    ];

    // POSTED DIRECTLY, without visiting the form first. That is the attack this gate
    // exists to refuse: the create PAGE asks for the step-up at the door, and a gate that
    // only lived there would be satisfied by never opening the door.
    $this->post($store, $form)->assertRedirect(route('environment.sudo'));

    expect(WebhookEndpoint::query()->where('url', $form['url'])->exists())
        ->toBeFalse('a signing secret was minted with no step-up, and a live event feed pointed somewhere new');

    confirmEnvironmentStepUp();

    $this->post($store, $form)->assertRedirect();

    expect(WebhookEndpoint::query()->where('url', $form['url'])->exists())->toBeTrue();
})->group('security');

it('refuses to register an inline hook with no step-up, and registers with one', function (): void {
    // The registry resolves the endpoint's host before it will store it; the step-up is
    // what is under test here, not the SSRF guard, which has its own coverage.
    config(['cbox-id.external_actions.verify_url' => false]);

    $org = app(Organizations::class)->create(new NewOrganization('Tenant', 'tenant-inline'));
    FormOrganization::$id = $org->id;

    $url = 'https://inline.example.test/hook';

    /*
     * POSTED DIRECTLY, without visiting the form first. That is the attack this gate exists
     * to refuse: the create PAGE asks for the step-up at the door, and a gate that only
     * lived there would be satisfied by never opening the door.
     *
     * The Livewire version of this had to replay a component snapshot to reach the action
     * at all — the write was a POST to `/livewire/update` with no route of its own. It has
     * one now, so the attack is the ordinary one and so is the assertion.
     */
    registerHook(['url' => $url], 'environment.hooks')->assertRedirect(route('environment.sudo'));

    expect(ExternalActionEndpoint::query()->where('url', $url)->exists())
        ->toBeFalse('an endpoint was planted inside the sign-in path with no step-up');

    confirmEnvironmentStepUp();

    registerHook(['url' => $url], 'environment.hooks')->assertSessionHasNoErrors();

    expect(ExternalActionEndpoint::query()->where('url', $url)->exists())->toBeTrue();
})->group('security');

/**
 * The log-stream create page, gated on the ROUTE rather than inside the page.
 *
 * The Livewire version had to capture a snapshot with the window open and replay it after
 * the window closed, because the write was a POST to `/livewire/update`. The write has its
 * own route now, so the attack is the plain one — post the form without ever opening the
 * page — and the assertion is the plain one too.
 *
 * BOTH THE FORM AND THE SUBMIT. Gating only the GET would be satisfied by never opening
 * the door, and gating only the POST would show somebody a form they cannot submit.
 */
it('refuses to register a log stream with no step-up, and registers with one', function (): void {
    config(['siem.http.verify_url' => false]);

    createLogStream(['name' => 'SIEM', 'scheme' => 'hmac'], 'environment.audit-streams')
        ->assertRedirect(route('environment.sudo'));

    $this->get(route('environment.audit-streams.create'))->assertRedirect(route('environment.sudo'));

    expect(LogStream::query()->where('name', 'SIEM')->exists())
        ->toBeFalse('a log-stream signing key was minted with no step-up');

    confirmEnvironmentStepUp();

    $this->get(route('environment.audit-streams.create'))->assertSuccessful();

    createLogStream(['name' => 'SIEM', 'scheme' => 'hmac'], 'environment.audit-streams')
        ->assertSessionHasNoErrors();

    expect(LogStream::query()->where('name', 'SIEM')->exists())->toBeTrue();
})->group('security');

/**
 * And the copy on the screen the refusal sends them to.
 *
 * A step-up that says "this is a protected action" is one people learn to type a password
 * past; the sentence is what makes it a decision. It is bound to the intent it was
 * recorded for ({@see StepUpReason}), so it cannot be left behind to
 * caption an unrelated prompt raised later by one of the route middlewares.
 */
it('tells the administrator why the step-up appeared', function (): void {
    $org = app(Organizations::class)->create(new NewOrganization('Tenant', 'tenant-why'));
    FormOrganization::$id = $org->id;

    app(EnvironmentSudo::class)->forget();

    // A form that would otherwise have succeeded: the step-up is asked LAST, after every
    // refusal, so a half-filled one is answered with validation errors and never reaches it.
    registerApp([
        'name' => 'Support Portal',
        'redirectUris' => 'https://portal.tenant.example/callback',
    ], 'environment.clients')->assertRedirect(route('environment.sudo'));

    // The REASON prop, not the rendered sentence. The step-up page draws it in the
    // browser, and the fallback wording ("This is a protected action.") belongs to the
    // page rather than to the thing that raised the prompt — so the server's answer for
    // "no reason was given" is null, and that is what is asserted.
    $this->get(route('environment.sudo'))
        ->assertSuccessful()
        ->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('auth/sudo')
                ->where('plane', 'environment')
                // The form posts where the server says: this environment's own address,
                // never a route the page worked out for itself.
                ->where('confirmUrl', route('environment.sudo.confirm'))
                ->where('reason', fn (?string $reason): bool => is_string($reason)
                    && str_contains($reason, 'Registering an app issues a client secret')),
        );

    // Spent with the intent it belongs to: once the step-up is through, an unrelated
    // prompt raised later must not still be captioned with it.
    session()->forget('environment.sudo.intended');

    $this->get(route('environment.sudo'))
        ->assertSuccessful()
        ->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('auth/sudo')
                ->where('reason', null),
        );
})->group('security');

/**
 * A CLICK IS AN INERTIA VISIT, and a gated page answers it with the step-up — IN PLACE.
 *
 * Every link inside the environment console is followed with an XHR carrying `X-Inertia`
 * and `X-Requested-With: XMLHttpRequest`. The gate once answered that as a ceremony
 * endpoint — a bare 403 Inertia could only show as an error modal — so Token vault, Legacy
 * login, New agent and New log stream did nothing when clicked. It then answered with a
 * redirect to the full-page step-up, which worked but took the administrator off the page
 * they were on. Now it is the step-up refusal the console turns into a "Confirm it's you"
 * dialog over the page, and the click is replayed once the password is in.
 *
 * The full-page screen still knows the page to come back to, for a browser that ends up
 * there instead (a link opened in a new tab is a document navigation).
 */
it('answers an Inertia visit to a gated page with the in-place step-up', function (string $route): void {
    app(EnvironmentSudo::class)->forget();

    // The version the client holds, as a real click sends it — without it Inertia answers
    // a GET with its 409 asset-mismatch reload before any route middleware runs.
    assertAskedToStepUp($this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
        'X-Requested-With' => 'XMLHttpRequest',
    ])->get(route($route)), 'environment');

    expect(session('environment.sudo.intended'))->toBe(route($route));
})->with(['environment.vault', 'environment.legacy-login', 'environment.agents.create', 'environment.audit-streams.create'])->group('security');

it('still answers a ceremony XHR with the JSON refusal', function (): void {
    app(EnvironmentSudo::class)->forget();

    $this->getJson(route('environment.vault'))
        ->assertForbidden()
        ->assertJsonPath('sudo', route('environment.sudo'));
})->group('security');
