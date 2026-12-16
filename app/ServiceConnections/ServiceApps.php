<?php

declare(strict_types=1);

namespace App\ServiceConnections;

use App\ServiceConnections\Contracts\Connections;
use Cbox\Id\Kernel\Audit\Contracts\AuditLog;
use Cbox\Id\Kernel\Audit\Enums\ActorType;
use Cbox\Id\Kernel\Audit\ValueObjects\AuditEvent;
use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Contracts\ServiceAccounts;
use Cbox\Id\OAuthServer\Models\Client;
use Cbox\Id\OAuthServer\ValueObjects\Introspection;
use Cbox\Id\OAuthServer\ValueObjects\RegisteredClient;
use Cbox\Id\Organization\Enums\OrganizationStatus;
use Cbox\Id\Organization\Models\Organization;
use Illuminate\Support\Facades\DB;

/**
 * Third-party apps a provider service registers as consumers of its own service connections
 * (docs/decisions/0001-third-party-apps-as-service-connection-consumers.md).
 *
 * Only the service's own provider client (`services.<service>.client_id`), as a machine with
 * `id:service-apps:write`, registers and runs its apps. Each app is a machine client of the
 * developer's organization: confidential, `client_credentials` only, no redirect URI, and
 * one scope, `service_connections.lease`. Its secret is shown to the service once, which
 * hands it to the developer. A merchant installs it with a service connection the service
 * creates for the merchant's administrator ({@see OrganizationConnections::connect()}).
 */
class ServiceApps
{
    public const string SCOPE = 'id:service-apps:write';

    public function __construct(private readonly ServiceAccounts $accounts, private readonly ClientRegistry $clients,
        private readonly Connections $connections, private readonly AuditLog $audit) {}

    public function register(Introspection $caller, string $service, string $organization, string $name, string $registeredBy): RegisteredClient
    {
        $this->provider($caller, $service);
        abort_unless(Organization::query()->whereKey($organization)->where('status', OrganizationStatus::Active)->exists(), 404);

        return DB::transaction(function () use ($caller, $service, $organization, $name, $registeredBy): RegisteredClient {
            $registered = $this->accounts->create($organization, $name, ['service_connections.lease']);
            ServiceApp::query()->create([
                'organization_id' => $organization, 'service' => $service, 'client_id' => $registered->client->client_id,
                'name' => $name, 'status' => ServiceApp::ACTIVE, 'registered_by' => $registeredBy,
            ]);
            $this->record('service_app.registered', $caller, $service, $organization, $registered->client->client_id);

            return $registered;
        });
    }

    /** A new secret; the old one keeps working for `$graceSeconds` so the app can cut over. */
    public function rotate(Introspection $caller, string $clientId, int $graceSeconds): string
    {
        $app = $this->owned($caller, $clientId);
        $client = Client::query()->where('client_id', $clientId)->firstOrFail();
        $rotated = $this->clients->rotateSecret($client, $graceSeconds);
        $this->record('service_app.secret_rotated', $caller, $app->service, $app->organization_id, $clientId);

        return $rotated->secret;
    }

    /** Suspend or resume an app everywhere: a suspended app leases nothing and inspects inactive. */
    public function setStatus(Introspection $caller, string $clientId, string $status): ServiceApp
    {
        abort_unless(in_array($status, [ServiceApp::ACTIVE, ServiceApp::SUSPENDED], true), 422);
        $app = $this->owned($caller, $clientId);
        if ($app->status !== $status) {
            $app->update(['status' => $status]);
            $this->record($status === ServiceApp::SUSPENDED ? 'service_app.suspended' : 'service_app.resumed', $caller, $app->service, $app->organization_id, $clientId);
        }

        return $app;
    }

    /** Delete an app: every merchant's install is revoked and its client retired. */
    public function delete(Introspection $caller, string $clientId): void
    {
        $app = $this->owned($caller, $clientId);
        DB::transaction(function () use ($caller, $app, $clientId): void {
            $installs = ServiceConnection::query()->where('consumer_client_id', $clientId)->where('service', $app->service)
                ->whereNull('revoked_at')->lockForUpdate()->get();
            foreach ($installs as $connection) {
                $this->connections->end($caller, $connection);
            }
            $this->accounts->retire($app->organization_id, $clientId);
            $app->delete();
            $this->record('service_app.deleted', $caller, $app->service, $app->organization_id, $clientId);
        });
    }

    public function find(Introspection $caller, string $clientId): ServiceApp
    {
        return $this->owned($caller, $clientId);
    }

    private function provider(Introspection $caller, string $service): void
    {
        $definition = config('service-connections.services.'.$service);
        abort_unless(is_array($definition) && is_string($definition['client_id'] ?? null) && $definition['client_id'] !== '', 404);
        abort_unless($caller->isMachine() && $caller->clientId === $definition['client_id'] && $caller->hasScope(self::SCOPE), 403);
    }

    private function owned(Introspection $caller, string $clientId): ServiceApp
    {
        $app = ServiceApp::query()->where('client_id', $clientId)->first();
        abort_unless($app instanceof ServiceApp, 404);
        $this->provider($caller, $app->service);

        return $app;
    }

    private function record(string $action, Introspection $caller, string $service, string $organization, string $clientId): void
    {
        $this->audit->record(new AuditEvent(action: $action, actorType: ActorType::Service, actorId: $caller->clientId,
            organizationId: $organization, targetType: 'service_app', targetId: $clientId, context: ['service' => $service]));
    }
}
