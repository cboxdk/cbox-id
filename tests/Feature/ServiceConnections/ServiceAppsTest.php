<?php

declare(strict_types=1);

use App\ServiceConnections\ServiceApp;
use App\ServiceConnections\ServiceConnection;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Contracts\TokenIntrospector;
use Cbox\Id\OAuthServer\Contracts\TokenIssuer;
use Cbox\Id\OAuthServer\Enums\ClientType;
use Cbox\Id\OAuthServer\Models\Client;
use Cbox\Id\OAuthServer\Testing\InteractsWithOAuth;
use Cbox\Id\OAuthServer\ValueObjects\NewClient;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\ValueObjects\NewOrganization;

uses(InteractsWithOAuth::class);

beforeEach(function (): void {
    $this->issuer = app(TokenIssuer::class);
    $this->merchant = app(Organizations::class)->create(new NewOrganization('Merchant', 'merchant-apps'));
    $this->developer = app(Organizations::class)->create(new NewOrganization('Developer', 'developer-apps'));
    $this->person = app(Subjects::class)->create('owner@merchant.test', 'Merchant owner');
    app(Memberships::class)->add($this->merchant->id, $this->person->id, MembershipRole::Owner);
    $this->provider = app(ClientRegistry::class)->register(new NewClient(name: 'Commerce', type: ClientType::Confidential,
        grantTypes: ['client_credentials', 'authorization_code'],
        scopes: ['service_connections.manage', 'service_connections.inspect', 'id:service-apps:write']))->client;
    $this->flow = app(ClientRegistry::class)->register(new NewClient(name: 'Flow', type: ClientType::Confidential,
        grantTypes: ['client_credentials', 'authorization_code'], scopes: ['service_connections.manage', 'service_connections.lease']))->client;
    config(['service-connections.services.cbox_commerce.client_id' => $this->provider->client_id,
        'service-connections.services.cbox_billing.client_id' => 'billing-provider',
        'service-connections.consumers' => [$this->flow->client_id]]);

    $this->register = fn (?Client $as = null) => $this->withToken($this->issuer->issueClientCredentials($as ?? $this->provider, ['id:service-apps:write'])->token)
        ->postJson('/api/v1/service-apps', ['service' => 'cbox_commerce', 'organization_id' => $this->developer->id, 'name' => 'Order glance', 'registered_by' => 'user_dev']);
    $this->install = fn (string $app, ?array $scopes = ['orders:read', 'events:subscribe'], string $service = 'cbox_commerce', ?Client $via = null) => $this->withToken(
        $this->issuer->issueForUser($via ?? $this->provider, $this->person->id, $this->merchant->id, ['service_connections.manage'])->token,
    )->postJson('/api/v1/service-connections/'.$service, array_filter(['scopes' => $scopes, 'consumer_client_id' => $app], fn ($v) => $v !== null));
    $this->lease = fn (string $app, string $id) => $this->withToken($this->issuer->issueClientCredentials(Client::query()->where('client_id', $app)->sole(), ['service_connections.lease'])->token)
        ->postJson('/api/v1/service-connections/'.$id.'/token');
    $this->inspect = fn (string $id) => $this->withToken($this->issuer->issueClientCredentials($this->provider, ['service_connections.inspect'])->token)
        ->postJson('/api/v1/service-connections/'.$id.'/inspect');
    $this->providerCall = fn () => $this->withToken($this->issuer->issueClientCredentials($this->provider, ['id:service-apps:write'])->token);
});

it('installs a registered third-party app with the consented scopes, and the app leases exactly those for the merchant', function (): void {
    $registered = ($this->register)()->assertCreated()->assertJsonPath('status', 'active')->assertJsonPath('organization_id', $this->developer->id);
    $app = $registered->json('client_id');
    $client = Client::query()->where('client_id', $app)->sole();
    expect($registered->json('client_secret'))->toBeString()
        ->and($client->organization_id)->toBe($this->developer->id)
        ->and($client->grant_types)->toBe(['client_credentials'])
        ->and($client->scopes)->toBe(['service_connections.lease']);

    $id = ($this->install)($app)->assertOk()->assertJsonPath('consumer_client_id', $app)
        ->assertJsonPath('organization_id', $this->merchant->id)->assertJsonPath('scopes', ['orders:read', 'events:subscribe'])->json('id');
    // Installing again with the same consent reuses the grant.
    ($this->install)($app)->assertOk()->assertJsonPath('id', $id);

    $token = app(TokenIntrospector::class)->introspect(($this->lease)($app, $id)->assertOk()->json('access_token'));
    expect($token->active)->toBeTrue()
        ->and($token->claims['org'])->toBe($this->merchant->id)
        ->and($token->claims['aud'])->toBe('https://api.cboxcommerce.com')
        ->and($token->scopes)->toBe(['orders:read', 'events:subscribe']);
    ($this->inspect)($id)->assertOk()->assertJsonPath('active', true)->assertJsonPath('consumer_client_id', $app);

    // The service's own Flow consumer cannot lease the app's install.
    $this->withToken($this->issuer->issueClientCredentials($this->flow, ['service_connections.lease'])->token)
        ->postJson('/api/v1/service-connections/'.$id.'/token')->assertNotFound();
});

it('refuses to register or install an app from anyone but the provider service, and outside its own service', function (): void {
    ($this->register)($this->flow)->assertForbidden();
    $app = ($this->register)()->assertCreated()->json('client_id');

    // Another configured consumer cannot install on the app's behalf.
    ($this->install)($app, via: $this->flow)->assertForbidden();
    // An install always names the consented scopes, within the catalog.
    ($this->install)($app, null)->assertStatus(422);
    ($this->install)($app, ['organization:admin'])->assertStatus(422);
    // An app of Commerce is not a consumer of Billing.
    ($this->install)($app, ['billing:engage:sync'], 'cbox_billing')->assertForbidden();
    // The app itself is no consumer of anything else: it cannot connect as itself.
    ($this->install)('cmapp-unknown')->assertNotFound();
    expect(ServiceConnection::query()->count())->toBe(0);
});

it('suspends an app everywhere, and deleting it revokes every install and retires its client', function (): void {
    $app = ($this->register)()->assertCreated()->json('client_id');
    $id = ($this->install)($app)->assertOk()->json('id');

    ($this->providerCall)()->patchJson('/api/v1/service-apps/'.$app, ['status' => 'suspended'])->assertOk()->assertJsonPath('status', 'suspended');
    ($this->lease)($app, $id)->assertForbidden();
    ($this->inspect)($id)->assertOk()->assertJsonPath('active', false);
    ($this->install)($app)->assertNotFound();

    ($this->providerCall)()->patchJson('/api/v1/service-apps/'.$app, ['status' => 'active'])->assertOk();
    ($this->lease)($app, $id)->assertOk();

    $secret = ($this->providerCall)()->postJson('/api/v1/service-apps/'.$app.'/rotate-secret')->assertOk()->json('client_secret');
    expect($secret)->toBeString();

    ($this->providerCall)()->deleteJson('/api/v1/service-apps/'.$app)->assertOk()->assertJsonPath('deleted', true);
    expect(ServiceConnection::query()->findOrFail($id)->revoked_at)->not->toBeNull()
        ->and(ServiceApp::query()->count())->toBe(0)
        ->and(Client::query()->where('client_id', $app)->exists())->toBeFalse();
    ($this->inspect)($id)->assertOk()->assertJsonPath('active', false);
});

it('lets only the provider that registered an app see or change it', function (): void {
    $app = ($this->register)()->assertCreated()->json('client_id');
    $other = app(ClientRegistry::class)->register(new NewClient(name: 'Other', type: ClientType::Confidential, grantTypes: ['client_credentials'], scopes: ['id:service-apps:write']))->client;
    $as = fn () => $this->withToken($this->issuer->issueClientCredentials($other, ['id:service-apps:write'])->token);
    $as()->getJson('/api/v1/service-apps/'.$app)->assertForbidden();
    $as()->deleteJson('/api/v1/service-apps/'.$app)->assertForbidden();
    ($this->providerCall)()->getJson('/api/v1/service-apps/'.$app)->assertOk()->assertJsonPath('name', 'Order glance');
});
