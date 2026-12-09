<?php

declare(strict_types=1);

namespace App\ServiceConnections;

use App\Http\Middleware\AuthenticateMcp;
use App\Platform\Actions\Principal\ServiceConnectionPrincipal;
use App\Platform\Api\ManagementAudience;
use Cbox\Id\OAuthServer\Contracts\TokenIntrospector;
use Cbox\Id\Organization\Enums\OrganizationStatus;
use Cbox\Id\Organization\Models\Organization;
use Cbox\Id\Platform\PlatformRoot;

/**
 * Reads a token leased from a `cbox_id` service connection ({@see OrganizationConnections::lease()})
 * as the connection itself, on Cbox ID's own organization API.
 *
 * What makes a bearer that, every one asked now:
 *  - a live machine token the platform root issued (sub = client, no `act`);
 *  - its client backs an unrevoked `cbox_id` connection of the organization the token names;
 *  - the connection's consumer is still a registered consumer, and the catalog still covers
 *    the grant (an audience or scope taken out of the catalog stops it at once);
 *  - its audience is the connection's, which must be the organization API itself;
 *  - and the organization is active.
 *
 * Anything else is not this kind of credential, and the caller goes on to its other doors.
 */
final readonly class WorkspaceConnections
{
    public const string SERVICE = 'cbox_id';

    public function __construct(private TokenIntrospector $tokens, private PlatformRoot $root) {}

    public function principal(?string $token): ?ServiceConnectionPrincipal
    {
        if ($token === null || $token === '' || str_starts_with($token, AuthenticateMcp::KEY_PREFIX) || str_starts_with($token, 'cbid_')) {
            return null;
        }

        return $this->root->run(function () use ($token): ?ServiceConnectionPrincipal {
            $token = $this->tokens->introspect($token);
            $organization = $token->claims['org'] ?? null;
            $audience = $token->claims['aud'] ?? null;
            $audience = is_array($audience) && count($audience) === 1 ? reset($audience) : $audience;

            if (! $token->isMachine() || ! is_string($organization) || $organization === '') {
                return null;
            }

            $connection = ServiceConnection::query()->where('service_client_id', $token->clientId)
                ->where('service', self::SERVICE)->where('organization_id', $organization)->whereNull('revoked_at')->first();

            if ($connection === null
                || ! in_array($connection->consumer_client_id, config()->array('service-connections.consumers'), true)
                || ! $connection->coveredBy(config('service-connections.services.'.self::SERVICE))
                || $audience !== $connection->audience
                || ! in_array($connection->audience, ManagementAudience::current(), true)
                || ! Organization::query()->whereKey($organization)->where('status', OrganizationStatus::Active)->exists()) {
                return null;
            }

            return new ServiceConnectionPrincipal($connection, $token->scopes);
        });
    }
}
