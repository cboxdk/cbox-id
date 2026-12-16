<?php

declare(strict_types=1);

namespace App\ServiceConnections;

use Cbox\Id\Kernel\Tenancy\Concerns\BelongsToEnvironment;
use Cbox\Id\Kernel\Tenancy\Contracts\EnvironmentOwned;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * A third-party app a service registered as a consumer of its service connections. Its
 * machine client belongs to the developer's organization; merchants install it with a
 * service connection whose consumer is that client.
 *
 * @property string $id
 * @property string $environment_id
 * @property string $organization_id
 * @property string $service
 * @property string $client_id
 * @property string $name
 * @property string $status
 * @property string $registered_by
 */
class ServiceApp extends Model implements EnvironmentOwned
{
    use BelongsToEnvironment;
    use HasUlids;

    public const string ACTIVE = 'active';

    public const string SUSPENDED = 'suspended';

    protected $guarded = [];

    /** Whether this client is a registered app's: the service runs it, never a console. */
    public static function registers(string $clientId): bool
    {
        return self::query()->where('client_id', $clientId)->exists();
    }

    /** Whether this client is an active app of `$service` (of any service when null). */
    public static function active(string $clientId, ?string $service = null): bool
    {
        return self::query()->where('client_id', $clientId)->where('status', self::ACTIVE)
            ->when($service !== null, fn ($query) => $query->where('service', $service))->exists();
    }
}
