<?php

declare(strict_types=1);

namespace App\ServiceConnections\Contracts;

use App\ServiceConnections\ServiceConnection;
use Cbox\Id\OAuthServer\ValueObjects\Introspection;
use Cbox\Id\OAuthServer\ValueObjects\IssuedToken;

interface Connections
{
    public function inspect(Introspection $caller, string $id): ?ServiceConnection;

    /**
     * @param  array<mixed>|null  $scopes  A list of catalog scopes; null grants them all. Anything else is refused.
     * @param  string|null  $app  The client of a third-party app the service registered, installed by the
     *                            service itself for the administrator; null connects the caller's own client.
     */
    public function connect(Introspection $caller, string $service, ?array $scopes = null, ?string $app = null): ServiceConnection;

    public function provision(Introspection $caller, string $organization, string $service): ServiceConnection;

    public function revoke(Introspection $caller, string $id): void;

    /** Revoke one connection already locked by the caller's transaction; nothing when it is revoked. */
    public function end(Introspection $caller, ServiceConnection $connection): void;

    public function lease(Introspection $caller, string $id): IssuedToken;

    /** @return list<ServiceConnection> */
    public function listing(Introspection $caller): array;
}
