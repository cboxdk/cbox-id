<?php

declare(strict_types=1);

use App\Platform\Api\ManagementAudience;
use App\Platform\Billing\ProjectSubscriptions;
use App\Platform\OrganizationActivity;
use App\ServiceConnections\Contracts\Connections;
use App\ServiceConnections\ServiceConnection;
use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Enums\ClientType;
use Cbox\Id\OAuthServer\ValueObjects\Introspection;
use Cbox\Id\OAuthServer\ValueObjects\NewClient;
use Cbox\Id\Organization\Models\Environment;
use Cbox\Id\Organization\Models\Organization;
use Cbox\Id\Platform\Models\Project;
use Cbox\Id\Platform\PlatformRoot;
use Illuminate\Support\Facades\Http;

/*
| Cbox Commerce stands up a merchant's own identity platform in one click (cbox-commerce
| ADR-0059): an administrator approves a `cbox_id` service connection, and the token leased
| from it creates the platform on Free, its environment with a first key, and that key
| registers the buyer sign-in app.
*/

beforeEach(function (): void {
    Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 200)]);
    config(['cbox-id.hosts.api' => 'api.cboxid.test']);
    config(['service-connections.services.cbox_id.audience' => ManagementAudience::api()]);

    $account = provisionAccount();
    $this->organization = $account['organization'];
    $this->owner = $account['subjectId'];
    $this->commerce = app(PlatformRoot::class)->run(fn () => app(ClientRegistry::class)->register(new NewClient(
        name: 'Cbox Commerce', type: ClientType::Confidential, grantTypes: ['client_credentials', 'authorization_code'],
        scopes: ['service_connections.manage', 'service_connections.lease'],
    ))->client->client_id);
    config(['service-connections.consumers' => [$this->commerce]]);

    // Billing starts the platform on Free and, with it, the organization's allowance.
    $this->started = [];
    $started = &$this->started;
    app()->instance(ProjectSubscriptions::class, new class($started) implements ProjectSubscriptions
    {
        /** @param  list<string>  $started */
        public function __construct(private array &$started) {}

        public function renews(string $organizationId, string $projectId): bool
        {
            return in_array($projectId, $this->started, true);
        }

        public function startOnFree(string $organizationId, string $projectId): bool
        {
            $this->started[] = $projectId;
            grantProductEnvironmentAllowance($organizationId, 2);

            return true;
        }
    });
});

/** The token Commerce leases from an approved connection, as Commerce receives it. */
function leasedWorkspaceToken(Organization $organization, string $owner, string $consumer, ?array $scopes = null): string
{
    return app(PlatformRoot::class)->run(function () use ($organization, $owner, $consumer, $scopes): string {
        $connections = app(Connections::class);
        $grant = $connections->connect(Introspection::active($owner, $consumer, ['service_connections.manage'], ['org' => $organization->id]), 'cbox_id', $scopes);

        return $connections->lease(Introspection::active($consumer, $consumer, ['service_connections.lease'], []), $grant->id)->token;
    });
}

it('creates a merchant platform on Free, its environment with a key, and the buyer sign-in app on it', function (): void {
    // No allowance of its own: whatever the organization has, the platform brings Free.
    grantProductEnvironmentAllowance($this->organization->id, 0);
    $token = leasedWorkspaceToken($this->organization, $this->owner, $this->commerce);

    $project = $this->withToken($token)->postJson('/api/v1/workspace/projects', ['name' => 'Brewery customers'])
        ->assertCreated()->assertJsonPath('data.environment_limit', 2)->json('data.id');
    expect($this->started)->toBe([$project]);

    $created = $this->withToken($token)->postJson('/api/v1/workspace/environments', [
        'name' => 'Production', 'project_id' => $project,
        'initial_key' => ['name' => 'Cbox Commerce', 'scopes' => ['apps:read', 'apps:write']],
    ])->assertCreated();

    serveOnTestHost(Environment::query()->findOrFail($created->json('data.id')));
    $this->withToken($created->json('data.initial_key.token'))->postJson('/api/v1/apps', [
        'name' => 'Brewery shop', 'type' => 'web',
        'redirect_uris' => ['https://app.cboxcommerce.com/checkout/signed-in'],
        'scopes' => ['openid', 'email', 'profile'],
    ])->assertCreated()
        ->assertJsonPath('data.grant_types', ['authorization_code', 'refresh_token'])
        ->assertJsonPath('data.redirect_uris', ['https://app.cboxcommerce.com/checkout/signed-in']);

    $connection = app(PlatformRoot::class)->run(fn () => ServiceConnection::query()->sole());
    $entry = app(OrganizationActivity::class)->recent($this->organization->id)
        ->first(static fn ($entry): bool => $entry->action === 'organization.project_created');
    expect($entry->actor_id)->toBe($connection->id)->and($entry->context['plan'])->toBe('id-free');
});

it('reaches only what the connection was granted', function (): void {
    $token = leasedWorkspaceToken($this->organization, $this->owner, $this->commerce, ['id:organization:read', 'id:projects:write']);

    $this->withToken($token)->getJson('/api/v1/workspace/members')->assertForbidden();
    $this->withToken($token)->postJson('/api/v1/workspace/environments', ['name' => 'Production'])->assertForbidden();
    $this->withToken($token)->withHeader('Cbox-Organization', 'org_other')->postJson('/api/v1/workspace/projects', ['name' => 'Elsewhere'])->assertForbidden();
});

it('stops the token once the connection is revoked', function (): void {
    $token = leasedWorkspaceToken($this->organization, $this->owner, $this->commerce);
    app(PlatformRoot::class)->run(fn () => ServiceConnection::query()->update(['revoked_at' => now()]));

    $this->withToken($token)->postJson('/api/v1/workspace/projects', ['name' => 'Too late'])->assertForbidden();
    expect(Project::query()->where('name', 'Too late')->exists())->toBeFalse();
});

it('lets a merchant not yet in Cbox ID in, on behalf of the administrator who approved the connection', function (): void {
    config(['service-access.product_enabled' => true, 'service-access.enabled' => true,
        'service-access.identity_environment' => app(PlatformRoot::class)->environment()?->environmentKey(),
        'service-access.billing_url' => 'https://billing.example.test', 'service-access.product_billing_token' => 'test-service-secret']);
    $admitted = false;
    Http::fake([
        'billing.example.test/api/v1/access/services/cbox-id/check' => function () use (&$admitted) {
            return Http::response(['allowed' => $admitted]);
        },
        'billing.example.test/api/v1/access/services/cbox-id/admit' => function () use (&$admitted) {
            $admitted = true;

            return Http::response(['allowed' => true, 'organization' => 'x']);
        },
    ]);
    $token = leasedWorkspaceToken($this->organization, $this->owner, $this->commerce);

    $this->withToken($token)->postJson('/api/v1/workspace/projects', ['name' => 'Brewery customers'])->assertCreated();

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/cbox-id/admit')
        && $request['subject'] === $this->owner && $request['organization'] === $this->organization->id && $request['code'] === null);
});
