<?php

declare(strict_types=1);

namespace App\Platform\OAuth;

use App\Platform\OAuth\Exceptions\ScopeNotOnResource;
use App\Platform\ScopeCatalog;
use App\Platform\Scopes\ScopeRegistry;
use Cbox\Id\Kernel\Tenancy\Contracts\EnvironmentContext;
use Cbox\Id\Kernel\Tenancy\Scopes\EnvironmentScope;
use Cbox\Id\OAuthServer\Contracts\ProtectedResources;
use Cbox\Id\OAuthServer\Enums\ProtocolScope;
use Cbox\Id\OAuthServer\Models\Api;
use Cbox\Id\OAuthServer\Models\ApiScope;
use Cbox\Id\OAuthServer\Models\Client;
use Cbox\Id\OAuthServer\RegisteredApiAudienceResolver;

/**
 * A CLIENT MAY NOT HOLD A SCOPE ITS RESOURCE WOULD DROP.
 *
 * A protected resource (`CBOX_ID_PROTECTED_RESOURCES`) or registered API owns the
 * namespaces of the scopes it lists: `https://api.mindermedliv.dk` lists `minder:…`, so it
 * owns `minder:`. A client holding a scope in such a namespace that nothing lists is stored
 * without complaint, and then every token for that resource leaves the scope out without an
 * error ({@see RegisteredApiAudienceResolver}, rules 4 and 6). That is how the Minder app lost
 * `minder:plates:produce` for a week in December 2026, and with it the Værksted tab.
 *
 * So the client is refused when it is SAVED, the one place every writer converges: the
 * registry, the console, the management API, dynamic registration, and the provisioning
 * scripts that write the model directly. Like the framework's own rule on that hook, an
 * update judges only the scopes it ADDS, so a client that already holds one stays editable.
 *
 * Cbox ID's own scopes are never judged and claim no namespace: they are the issuer's, and
 * their names are generic (`users:`, `roles:`, `events:` on this app's `/mcp`).
 */
final readonly class ResourceScopeNamespaces
{
    public function __construct(
        private ProtectedResources $resources,
        private ScopeCatalog $catalog,
    ) {}

    /**
     * @throws ScopeNotOnResource
     */
    public function assertListed(Client $client): void
    {
        if (in_array($client->client_id, config()->array('cbox-id.oauth.unlisted_scope_exempt_clients', []), true)) {
            return;
        }

        $unlisted = $this->unlisted($client, $this->added($client));

        if ($unlisted !== []) {
            throw new ScopeNotOnResource($unlisted);
        }
    }

    /** `minder` for `minder:plates:read`; null for a scope with no namespace. */
    public static function namespaceOf(string $scope): ?string
    {
        $position = strpos($scope, ':');

        return $position === false || $position === 0 ? null : substr($scope, 0, $position);
    }

    /**
     * Each scope in an owned namespace that no resource or API lists, with what owns it.
     *
     * @param  list<string>  $scopes
     * @return array<string, list<string>>
     */
    private function unlisted(Client $client, array $scopes): array
    {
        $catalog = $this->catalog->keys();
        $own = static fn (string $scope): bool => ProtocolScope::isProtocol($scope) || ScopeRegistry::knows($scope) || in_array($scope, $catalog, true);
        $scopes = array_values(array_filter($scopes, static fn (string $scope): bool => self::namespaceOf($scope) !== null && ! $own($scope)));

        if ($scopes === []) {
            return [];
        }

        /** @var array<string, string> $listed every listed scope => the resource or API listing it */
        $listed = [];
        $owners = [];

        foreach ($this->resources->all() as $resource) {
            foreach ($resource->scopes as $scope) {
                $listed[$scope] = $resource->identifier;
            }
        }

        foreach ($this->apiScopes($client) as $scope => $owner) {
            $listed[$scope] = $owner;
        }

        // Cbox ID's own scopes claim no namespace: `events:read` on this app's `/mcp` does not
        // make `events:subscribe`, Commerce's, a scope of Cbox ID's.
        foreach ($listed as $scope => $owner) {
            $namespace = self::namespaceOf((string) $scope);

            if ($namespace !== null && ! $own((string) $scope)) {
                $owners[$namespace][$owner] = $owner;
            }
        }

        $unlisted = [];

        foreach ($scopes as $scope) {
            $namespace = (string) self::namespaceOf($scope);

            if (! isset($listed[$scope]) && isset($owners[$namespace])) {
                $owner = array_values($owners[$namespace]);
                sort($owner);
                $unlisted[$scope] = $owner;
            }
        }

        return $unlisted;
    }

    /**
     * The registered scopes of the APIs this client could be audienced to — the environment's
     * own and its organization's — each with the identifier of the API that owns it. Another
     * organization's API is not this client's to reach, nor its name this client's to learn.
     *
     * @return array<string, string>
     */
    private function apiScopes(Client $client): array
    {
        $environmentId = $this->environmentOf($client);

        if ($environmentId === null) {
            return [];
        }

        $apis = Api::query()->withoutGlobalScope(EnvironmentScope::class)
            ->where('environment_id', $environmentId)
            ->where(static fn ($owner) => $owner->whereNull('organization_id')->orWhere('organization_id', $client->organization_id))
            ->get()->keyBy('id');
        $scopes = [];

        foreach (ApiScope::query()->withoutGlobalScope(EnvironmentScope::class)->where('environment_id', $environmentId)->get() as $row) {
            $api = $apis->get($row->api_id);

            if ($api instanceof Api && self::namespaceOf($row->key) !== null) {
                $scopes[$row->key] = $api->identifier;
            }
        }

        return $scopes;
    }

    /**
     * The client's environment. A new client is stamped with the ambient one by a `saving`
     * listener that may run after this one, so that is where it is read until then.
     */
    private function environmentOf(Client $client): ?string
    {
        $environmentId = $client->getAttribute('environment_id');

        if (is_string($environmentId) && $environmentId !== '') {
            return $environmentId;
        }

        $context = app(EnvironmentContext::class);

        return $context->has() ? $context->requireEnvironment()->environmentKey() : null;
    }

    /**
     * Every scope of a new client; of an existing one, only those this save adds.
     *
     * @return list<string>
     */
    private function added(Client $client): array
    {
        $held = $client->getAttribute('scopes');
        $scopes = is_array($held) ? array_values(array_filter($held, 'is_string')) : [];

        if (! $client->exists) {
            return $scopes;
        }

        if (! $client->isDirty('scopes')) {
            return [];
        }

        $original = $client->getOriginal('scopes');

        return array_values(array_diff($scopes, is_array($original) ? array_filter($original, 'is_string') : []));
    }
}
