<?php

declare(strict_types=1);

namespace App\ServiceConnections;

use App\Platform\OAuth\PlatformRealmClients;
use App\ServiceConnections\Contracts\ChecksConnectionEligibility;
use App\ServiceConnections\Contracts\Connections;
use Cbox\Id\Kernel\Audit\Contracts\AuditLog;
use Cbox\Id\Kernel\Audit\Enums\ActorType;
use Cbox\Id\Kernel\Audit\ValueObjects\AuditEvent;
use Cbox\Id\Kernel\Tenancy\Contracts\EnvironmentContext;
use Cbox\Id\Kernel\Tenancy\Contracts\TenantContext;
use Cbox\Id\Kernel\Tenancy\GenericTenant;
use Cbox\Id\OAuthServer\Contracts\ServiceAccounts;
use Cbox\Id\OAuthServer\Contracts\TokenIssuer;
use Cbox\Id\OAuthServer\Enums\ClientType;
use Cbox\Id\OAuthServer\Models\Client;
use Cbox\Id\OAuthServer\ValueObjects\Introspection;
use Cbox\Id\OAuthServer\ValueObjects\IssuedToken;
use Cbox\Id\Organization\Enums\EnvironmentStatus;
use Cbox\Id\Organization\Enums\MembershipStatus;
use Cbox\Id\Organization\Enums\OrganizationStatus;
use Cbox\Id\Organization\Models\Membership;
use Cbox\Id\Organization\Models\Organization;
use Cbox\Id\Platform\PlatformRoot;
use Cbox\Id\Webhooks\Contracts\WebhookDispatcher;
use Illuminate\Support\Facades\DB;

/** Organization grants, never a person's refresh token or a shared cross-tenant key. */
class OrganizationConnections implements Connections
{
    public function __construct(private readonly ServiceAccounts $accounts, private readonly TokenIssuer $issuer, private readonly AuditLog $audit) {}

    public function provision(Introspection $caller, string $organization, string $service): ServiceConnection
    {
        abort_unless($caller->isMachine() && $caller->clientId !== null
            && $caller->hasScope('id:service-connection-provisions:write'), 403);
        $pair = $this->automaticPair($caller->clientId, $service);
        abort_unless($pair !== null, 403);
        $root = app(PlatformRoot::class)->model();
        abort_unless($root !== null && $root->status === EnvironmentStatus::Active
            && app(EnvironmentContext::class)->current()?->environmentKey() === $root->id, 403);
        $this->consumer($caller);
        $definition = config('service-connections.services.'.$service);
        $scopes = $pair['scopes'];
        // A pair grants a subset of the service's catalog, so one consumer can hold a scope
        // another consumer of the same service must not (Minder med liv reads where photos were taken).
        abort_unless(is_array($definition) && ($definition['audience'] ?? null) === $pair['audience'] && is_array($definition['scopes'] ?? null)
            && array_diff($scopes, array_filter($definition['scopes'], is_string(...))) === [] && is_string($definition['client_id'] ?? null), 503);
        foreach ([$caller->clientId, $definition['client_id']] as $clientId) {
            $client = Client::query()->where('client_id', $clientId)->first();
            abort_unless($client !== null && $client->type === ClientType::Confidential && $client->organization_id === null
                && ! $client->isDynamicallyRegistered() && in_array('client_credentials', $client->grant_types, true), 403);
        }

        return DB::transaction(function () use ($caller, $organization, $service, $scopes, $definition, $pair): ServiceConnection {
            $org = Organization::query()->whereKey($organization)->lockForUpdate()->first();
            abort_unless($org !== null && $org->status === OrganizationStatus::Active, 403);
            // Serialize with connect even when no connection exists. Lock an existing
            // connection too, so revoke cannot race a successful reuse response.
            $connection = ServiceConnection::query()->where('organization_id', $organization)
                ->where('consumer_client_id', $caller->clientId)->where('service', $service)->lockForUpdate()->first();
            if ($connection !== null) {
                $backing = Client::query()->where('client_id', $connection->service_client_id)->first();
                // A grant made before its pair gained a scope holds a subset; asked again by its own
                // consumer, it is widened to the pair below. Consumers store the scopes provisioning
                // answers, so only a consumer that asks gets the wider lease.
                abort_unless($connection->revoked_at === null && $connection->audience === $definition['audience']
                    && $connection->scopes !== [] && array_diff($connection->scopes, $scopes) === []
                    && $backing !== null && $backing->organization_id === $organization
                    && $backing->type === ClientType::Confidential && $backing->scopes === $connection->scopes
                    && in_array('client_credentials', $backing->grant_types, true), 409, 'The existing connection cannot be provisioned.');
            }
            // Billing owns admission. No person membership, enrollment or purchase is inferred.
            abort_unless(app(ChecksConnectionEligibility::class)->allows($organization, $caller->clientId, $pair['products']), 403, 'The organization is not admitted to both services.');
            if ($connection !== null) {
                if ($connection->scopes !== $scopes) {
                    $backing->forceFill(['scopes' => $scopes])->save();
                    $connection->forceFill(['scopes' => $scopes])->save();
                    $this->record('service_connection.widened', $caller, $connection);
                }

                return $connection;
            }
            $registered = PlatformRealmClients::forServiceConnection(
                fn () => $this->accounts->create($organization, 'Service connection: '.$service, $scopes),
            );
            $connection = ServiceConnection::query()->create([
                'organization_id' => $organization, 'consumer_client_id' => $caller->clientId, 'service' => $service,
                'service_client_id' => $registered->client->client_id, 'audience' => $definition['audience'],
                'scopes' => $scopes, 'created_by' => $caller->clientId,
            ]);
            $this->record('service_connection.created', $caller, $connection);

            return $connection;
        });
    }

    public function connect(Introspection $caller, string $service, ?array $scopes = null, ?string $app = null): ServiceConnection
    {
        $organization = $this->administrator($caller);
        $definition = config('service-connections.services.'.$service);
        abort_unless(is_array($definition) && is_string($definition['audience'] ?? null) && is_array($definition['scopes'] ?? null), 404);
        if ($app === null) {
            $this->consumer($caller);
            $consumer = (string) $caller->clientId;
        } else {
            // An install: the service itself, signed in as the installing administrator
            // through its own client, grants a third-party app it registered. The scopes are
            // the ones its consent screen showed, so they are always named.
            abort_unless(is_string($definition['client_id'] ?? null) && $definition['client_id'] !== '' && $caller->clientId === $definition['client_id'], 403);
            abort_unless($scopes !== null, 422, 'An app install names the scopes the administrator consented to.');
            abort_unless(ServiceApp::active($app, $service) && Client::query()->where('client_id', $app)->exists(), 404);
            $consumer = $app;
        }
        $offered = ServiceConnection::offered($definition);
        abort_if($offered === [], 503);
        $requested = null;
        if ($scopes !== null) {
            // Least privilege: a non-empty list of catalog scopes, stored in catalog order.
            $requested = array_values(array_filter($scopes, is_string(...)));
            abort_unless($requested !== [] && $requested === $scopes && array_diff($requested, $offered) === [],
                422, 'The requested scopes must be a non-empty subset of the service\'s scopes.');
        }
        $scopes = $requested === null ? $offered : array_values(array_filter($offered, fn (string $scope): bool => in_array($scope, $requested, true)));

        return DB::transaction(function () use ($caller, $organization, $service, $definition, $scopes, $requested, $consumer): ServiceConnection {
            // Lock the stable parent, including when no grant row exists yet.
            Organization::query()->whereKey($organization)->lockForUpdate()->firstOrFail();
            $connection = ServiceConnection::query()->where('organization_id', $organization)->where('consumer_client_id', $consumer)->where('service', $service)->first();
            if ($connection !== null && $connection->revoked_at === null) {
                // An active grant is never widened or narrowed in place: a repeat without
                // scopes, or with the same set, reuses it; a different set must revoke first.
                abort_unless($requested === null || (array_diff($scopes, $connection->scopes) === [] && array_diff($connection->scopes, $scopes) === []),
                    409, 'An active connection with different scopes exists. Revoke it before connecting with other scopes.');

                return $connection;
            }
            // The one organization-owned client the platform's own realm admits: the
            // platform creates it, and the row saved below is what keeps it served.
            $registered = PlatformRealmClients::forServiceConnection(
                fn () => $this->accounts->create($organization, 'Service connection: '.$service, $scopes),
            );
            $connection ??= new ServiceConnection;
            $connection->fill([
                'organization_id' => $organization, 'consumer_client_id' => $consumer,
                'service' => $service, 'service_client_id' => $registered->client->client_id,
                'audience' => $definition['audience'], 'scopes' => $scopes,
                'created_by' => $caller->subject, 'revoked_at' => null,
            ])->save();
            $this->record('service_connection.created', $caller, $connection);

            return $connection;
        });
    }

    public function listing(Introspection $caller): array
    {
        $organization = $this->administrator($caller);

        return array_values(ServiceConnection::query()->where('organization_id', $organization)->get()->all());
    }

    public function revoke(Introspection $caller, string $id): void
    {
        $organization = $this->administrator($caller);
        DB::transaction(function () use ($caller, $organization, $id): void {
            $connection = ServiceConnection::query()->where('organization_id', $organization)->whereKey($id)->lockForUpdate()->firstOrFail();
            $this->end($caller, $connection);
        });
    }

    /**
     * Revoke one locked connection: retire its backing client, record it, and tell the
     * provider at once. Nothing for a connection already revoked.
     */
    public function end(Introspection $caller, ServiceConnection $connection): void
    {
        DB::transaction(function () use ($caller, $connection): void {
            if ($connection->revoked_at !== null) {
                return;
            }
            $this->accounts->retire($connection->organization_id, $connection->service_client_id);
            $connection->update(['revoked_at' => now()]);
            $this->record('service_connection.revoked', $caller, $connection);
            // Providers cache a confirmed inspection (Assets: 30 s). The outbox relay runs
            // at most once a minute, so it would arrive after that cache expires; enqueue the
            // webhook directly instead, once the revocation is durable. dispatch() only
            // records deliveries and queues them, and the retry sweep covers a lost job.
            $payload = ['id' => $connection->id, 'organization_id' => $connection->organization_id,
                'consumer_client_id' => $connection->consumer_client_id, 'service' => $connection->service,
                'audience' => $connection->audience, 'revoked_at' => $connection->revoked_at?->toIso8601ZuluString()];
            DB::afterCommit(fn () => app(WebhookDispatcher::class)->dispatch('service_connection.revoked', $payload, $connection->organization_id));
        });
    }

    public function lease(Introspection $caller, string $id): IssuedToken
    {
        $this->consumer($caller);
        abort_unless($caller->isMachine(), 403);

        return DB::transaction(function () use ($caller, $id): IssuedToken {
            $connection = ServiceConnection::query()->whereKey($id)->where('consumer_client_id', $caller->clientId)->whereNull('revoked_at')->lockForUpdate()->firstOrFail();
            // An app leases only for the service it was registered with, and not while suspended.
            abort_unless($this->admitted($connection->consumer_client_id, $connection->service), 403);
            abort_unless(Organization::query()->whereKey($connection->organization_id)->where('status', OrganizationStatus::Active)->exists(), 403);
            // Changing the audience or removing a granted scope from the catalog immediately stops old grants.
            $definition = config('service-connections.services.'.$connection->service);
            abort_unless($connection->coveredBy($definition), 403);
            $client = Client::query()->where('client_id', $connection->service_client_id)->firstOrFail();
            $issued = $this->issuer->issueClientCredentials($client, $connection->scopes, $connection->audience);
            abort_unless($issued->audience === $connection->audience
                && array_diff($issued->scopes, $connection->scopes) === []
                && array_diff($connection->scopes, $issued->scopes) === [], 503);
            $this->record('service_connection.token.leased', $caller, $connection);

            return $issued;
        });
    }

    public function inspect(Introspection $caller, string $id): ?ServiceConnection
    {
        abort_unless($caller->isMachine() && $caller->clientId !== null, 403);
        $connection = ServiceConnection::query()->whereKey($id)->first();
        if ($connection === null) {
            return null;
        }
        $definition = config('service-connections.services.'.$connection->service);
        abort_unless(is_array($definition) && (($definition['client_id'] ?? null) === $caller->clientId || $connection->consumer_client_id === $caller->clientId), 403);
        if ($connection->revoked_at !== null || ! $this->admitted($connection->consumer_client_id, $connection->service)
            || ! $connection->coveredBy($definition)
            || ! Client::query()->where('client_id', $connection->service_client_id)->exists()
            || ! Organization::query()->whereKey($connection->organization_id)->where('status', OrganizationStatus::Active)->exists()) {
            return null;
        }

        return $connection;
    }

    /**
     * The configured pair for this consumer and service, or null. A pair whose consumer is not set
     * in this deployment, or whose shape is wrong, never matches.
     *
     * @return array{audience: string, scopes: list<string>, products: array{string, string}}|null
     */
    private function automaticPair(string $consumer, string $service): ?array
    {
        foreach (config()->array('service-connections.automatic') as $pair) {
            if (! is_array($pair) || ! is_string($pair['consumer_client_id'] ?? null) || $pair['consumer_client_id'] === ''
                || $pair['consumer_client_id'] !== $consumer || ($pair['service'] ?? null) !== $service) {
                continue;
            }
            $scopes = $pair['scopes'] ?? null;
            $products = $pair['products'] ?? null;
            if (! is_string($pair['audience'] ?? null) || ! is_array($scopes) || $scopes === [] || ! array_is_list($scopes)
                || ! is_array($products) || ! array_is_list($products) || count($products) !== 2) {
                return null;
            }
            $strings = array_values(array_filter($scopes, is_string(...)));
            [$first, $second] = $products;
            if (count($strings) !== count($scopes) || ! is_string($first) || ! is_string($second)) {
                return null;
            }

            return ['audience' => $pair['audience'], 'scopes' => $strings, 'products' => [$first, $second]];
        }

        return null;
    }

    private function consumer(Introspection $caller): void
    {
        abort_unless($caller->clientId !== null && $this->admitted($caller->clientId), 403);
    }

    /**
     * Whether a client may consume service connections: one the platform registered in its
     * configuration, or an active third-party app (of `$service`, when named). Registration
     * belongs to this environment, and a deleted client never retains its grant.
     */
    private function admitted(string $clientId, ?string $service = null): bool
    {
        return (in_array($clientId, config()->array('service-connections.consumers'), true) || ServiceApp::active($clientId, $service))
            && Client::query()->where('client_id', $clientId)->exists();
    }

    private function administrator(Introspection $caller): string
    {
        $org = $caller->claims['org'] ?? null;
        abort_unless(is_string($org) && $org !== '' && $caller->subject !== null && $caller->subject !== $caller->clientId && $caller->actorSubject() === null, 403);
        abort_unless(Organization::query()->whereKey($org)->where('status', OrganizationStatus::Active)->exists(), 403);
        $membership = app(TenantContext::class)->runAs(GenericTenant::of($org), fn () => Membership::query()->where('user_id', $caller->subject)->where('status', MembershipStatus::Active)->first());
        abort_unless($membership instanceof Membership && $membership->role->canManageOrganization(), 403);

        return $org;
    }

    private function record(string $action, Introspection $caller, ServiceConnection $connection): void
    {
        $this->audit->record(new AuditEvent(action: $action, actorType: $caller->subject === $caller->clientId ? ActorType::Service : ActorType::OrganizationMember, actorId: $caller->subject,
            organizationId: $connection->organization_id, targetType: 'service_connection', targetId: $connection->id,
            context: ['consumer_client_id' => $connection->consumer_client_id, 'service' => $connection->service]
                + ($caller->clientId !== $connection->consumer_client_id ? ['client_id' => $caller->clientId] : [])));
    }
}
