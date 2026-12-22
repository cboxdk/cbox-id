<?php

declare(strict_types=1);

namespace App\ServiceConnections;

use Cbox\Id\Kernel\Tenancy\Concerns\BelongsToEnvironment;
use Cbox\Id\Kernel\Tenancy\Contracts\EnvironmentOwned;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $environment_id
 * @property string $organization_id
 * @property string $consumer_client_id
 * @property string $service
 * @property string $service_client_id
 * @property string $audience
 * @property list<string> $scopes
 * @property string $created_by
 * @property Carbon|null $revoked_at
 */
class ServiceConnection extends Model implements EnvironmentOwned
{
    use BelongsToEnvironment;
    use HasUlids;

    protected $guarded = [];

    /**
     * Whether this client backs a service connection — revoked ones included, since a
     * retired client is still nobody's to revive.
     */
    public static function backs(string $clientId): bool
    {
        return self::query()->where('service_client_id', $clientId)->exists();
    }

    /**
     * Whether the service's catalog entry still covers this grant: the same audience and
     * every granted scope still offered. A grant may hold a subset of the catalog scopes.
     */
    public function coveredBy(mixed $definition): bool
    {
        return is_array($definition) && ($definition['audience'] ?? null) === $this->audience
            && is_array($definition['scopes'] ?? null) && $this->scopes !== []
            && array_diff($this->scopes, array_filter($definition['scopes'], is_string(...))) === [];
    }

    /**
     * The catalog scopes a connect may grant: every scope but those held only by an automatic pair
     * that names them (`pair_only`).
     *
     * @param  array<mixed>  $definition
     * @return list<string>
     */
    public static function offered(array $definition): array
    {
        $pairOnly = is_array($definition['pair_only'] ?? null) ? $definition['pair_only'] : [];

        return array_values(array_filter(is_array($definition['scopes'] ?? null) ? $definition['scopes'] : [],
            fn (mixed $scope): bool => is_string($scope) && ! in_array($scope, $pairOnly, true)));
    }

    protected function casts(): array
    {
        return ['scopes' => 'array', 'revoked_at' => 'datetime'];
    }
}
