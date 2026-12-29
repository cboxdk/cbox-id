<?php

declare(strict_types=1);

use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Contracts\ProtectedResources;
use Cbox\Id\OAuthServer\Contracts\TokenIntrospector;
use Cbox\Id\OAuthServer\Models\AccessToken;
use Cbox\Id\OAuthServer\ValueObjects\Introspection;
use Cbox\Id\OAuthServer\ValueObjects\NewClient;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * ADR 0004: a product publishes its API and scopes (cbox-id-scopes.json) with its manifest,
 * and Cbox ID serves them as the protected resource. The product's client signs in at
 * app.shop.test, so https://api.shop.test is its to declare.
 */

beforeEach(function (): void {
    $clientId = app(ClientRegistry::class)->register(new NewClient(
        name: 'Shop',
        redirectUris: ['https://app.shop.test/login/callback'],
        grantTypes: ['client_credentials'],
        scopes: ['apps.manifest'],
    ))->client->client_id;

    AccessToken::query()->create(['jti' => 'shop-manifest', 'client_id' => $clientId, 'scopes' => ['apps.manifest'], 'expires_at' => now()->addMinutes(5)]);

    $this->app->instance(TokenIntrospector::class, new readonly class($clientId) implements TokenIntrospector
    {
        public function __construct(private string $clientId) {}

        public function introspect(string $token): Introspection
        {
            return $token === 'shop-tok'
                ? Introspection::active($this->clientId, $this->clientId, ['apps.manifest'], ['jti' => 'shop-manifest'])
                : Introspection::inactive();
        }

        public function revoke(string $jti): void {}
    });
});

/**
 * @return array<string, mixed>
 */
function shopManifest(string $identifier = 'https://api.shop.test'): array
{
    return [
        'version' => '1',
        'permissions' => [['key' => 'shop:orders:read', 'description' => null]],
        'roles' => [['key' => 'viewer', 'name' => 'Viewer', 'permissions' => ['shop:orders:read']]],
        'resource' => ['identifier' => $identifier, 'scopes' => ['shop:orders:read', 'shop:orders:write']],
    ];
}

it('serves the API a product publishes and says so in the receipt', function (): void {
    $this->postJson('/api/v1/apps/manifest', shopManifest(), ['Authorization' => 'Bearer shop-tok'])
        ->assertOk()
        ->assertJsonPath('resource', 'https://api.shop.test');

    expect(app(ProtectedResources::class)->find('https://api.shop.test')?->scopes)
        ->toBe(['shop:orders:read', 'shop:orders:write']);

    // A redeploy with nothing changed still names it, so the SDK's check holds.
    $this->postJson('/api/v1/apps/manifest', shopManifest(), ['Authorization' => 'Bearer shop-tok'])
        ->assertOk()
        ->assertJsonPath('unchanged', true)
        ->assertJsonPath('resource', 'https://api.shop.test');
});

it('refuses an API on a domain the product does not sign in on with 422', function (): void {
    $this->postJson('/api/v1/apps/manifest', shopManifest('https://app.cboxbilling.test/api/v1'), ['Authorization' => 'Bearer shop-tok'])
        ->assertStatus(422)
        ->assertJsonPath('error', 'invalid_manifest');

    expect(app(ProtectedResources::class)->find('https://app.cboxbilling.test/api/v1'))->toBeNull();
});
