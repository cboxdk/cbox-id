<?php

declare(strict_types=1);

namespace App\Platform\OAuth\Exceptions;

use App\Platform\Actions\ActionMessage;
use App\Platform\OAuth\ResourceScopeNamespaces;
use Cbox\Id\OAuthServer\Exceptions\ScopeNotGrantable;

/**
 * A client was about to be given a scope in a namespace a protected resource or registered
 * API owns, which none of them lists ({@see ResourceScopeNamespaces}).
 *
 * A {@see ScopeNotGrantable}, so every door that already turns that refusal into a
 * validation error (`scope_not_grantable`) does the same with this one, naming the scope
 * and the resource.
 */
final class ScopeNotOnResource extends ScopeNotGrantable
{
    /**
     * @param  array<string, list<string>>  $owners  each refused scope => what owns its namespace
     */
    public function __construct(public readonly array $owners)
    {
        $sentences = [];

        foreach ($owners as $scope => $owner) {
            $sentences[] = sprintf(
                'The scope %s is in the %s namespace of %s, which does not list it, so Cbox ID would leave it out of every token.',
                $scope,
                ResourceScopeNamespaces::namespaceOf((string) $scope).':',
                implode(', ', $owner),
            );
        }

        parent::__construct(array_map('strval', array_keys($owners)), implode(' ', $sentences).' Add it to the resource\'s scopes first, or remove it from the client.');
    }

    /** The same refusal, in the console's language. */
    public function explained(): ActionMessage
    {
        $sentences = [];

        foreach ($this->owners as $scope => $owner) {
            $sentences[] = new ActionMessage('console.scope_not_on_resource', [
                'scope' => (string) $scope,
                'namespace' => ResourceScopeNamespaces::namespaceOf((string) $scope).':',
                'owners' => implode(', ', $owner),
            ]);
        }

        return new ActionMessage('console.scope_not_on_resource_fix', ['reasons' => $sentences], ' ');
    }
}
