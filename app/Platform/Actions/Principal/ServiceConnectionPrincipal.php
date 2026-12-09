<?php

declare(strict_types=1);

namespace App\Platform\Actions\Principal;

use App\Platform\Actions\ActionDefinition;
use App\Platform\Actions\ActionPlane;
use App\Platform\Actions\Approvals\StepUpPolicy;
use App\Platform\Actions\OrganizationScopes;
use App\Platform\OrganizationCapabilities;
use App\Platform\Scopes\ScopeRegistry;
use App\ServiceConnections\ServiceConnection;
use App\ServiceConnections\WorkspaceConnections;
use Cbox\Id\Kernel\Audit\ValueObjects\AuditActor;
use Cbox\Id\Organization\Enums\MembershipRole;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Another Cbox service acting on an organization's workspace plane through a SERVICE
 * CONNECTION an administrator of that organization approved ({@see WorkspaceConnections}):
 * Commerce standing up a merchant's identity platform in one click.
 *
 * THREE LOCKS, as for a key. The action must be a workspace action. Its scope must be one
 * the connection was granted AND one the leased token carries. And the capability the
 * scope and the action's gate need must be an administrator's, since only an administrator
 * can approve a connection. Nothing the connection was not granted is reachable however the
 * service asks: today that is reading the organization, projects and environments.
 *
 * Recorded as a service (the connection), like a key. Its held actions, if a policy ever
 * holds one, go to the person who approved the connection while they may still manage
 * environments.
 */
final readonly class ServiceConnectionPrincipal implements Principal
{
    /** @param  list<string>  $tokenScopes */
    public function __construct(private ServiceConnection $connection, private array $tokenScopes) {}

    public function kind(): string
    {
        return 'service_connection';
    }

    public function id(): string
    {
        return $this->connection->id;
    }

    public function auditActor(): AuditActor
    {
        return AuditActor::service($this->connection->id);
    }

    public function authorize(ActionDefinition $action): void
    {
        if ($action->plane !== ActionPlane::Organization) {
            throw new AuthorizationException('A service connection cannot run this.');
        }

        $can = $this->capabilities();

        foreach ([OrganizationScopes::capability($action->scope), $action->consoleGate->capability()] as $capability) {
            if ($capability === false || ! OrganizationScopes::holds($can, $capability)) {
                throw new AuthorizationException('A service connection may not '.($capability === false ? 'run this' : $capability).'.');
            }
        }

        if (! OrganizationScopes::knows($action->scope) || ! $this->grants($action->scope)) {
            throw new AuthorizationException("This connection was not granted the required scope: {$action->scope}.");
        }
    }

    /** Granted to the connection and carried by the token, by either spelling. */
    public function grants(string $scope): bool
    {
        return ScopeRegistry::satisfiedBy($scope, fn (string $held): bool => in_array($held, $this->connection->scopes, true))
            && ScopeRegistry::satisfiedBy($scope, fn (string $held): bool => in_array($held, $this->tokenScopes, true));
    }

    public function supportsIdempotency(): bool
    {
        return true;
    }

    public function label(): string
    {
        return 'Service connection "'.$this->connection->consumer_client_id.'"';
    }

    public function stepUpPolicy(): ?StepUpPolicy
    {
        return null;
    }

    public function approverSubjectId(): ?string
    {
        $person = $this->connection->created_by;

        return WorkspaceAuthority::mayManageEnvironments($person, $this->connection->organization_id) ? $person : null;
    }

    public function approverEnvironmentId(): ?string
    {
        return null;
    }

    public function confinedToOrganization(): ?string
    {
        return null;
    }

    public function organizationId(): string
    {
        return $this->connection->organization_id;
    }

    public function connection(): ServiceConnection
    {
        return $this->connection;
    }

    /** An administrator's, the role that approved the connection; the scopes narrow it. */
    public function capabilities(): OrganizationCapabilities
    {
        return OrganizationCapabilities::forMachineRole(MembershipRole::Admin);
    }
}
