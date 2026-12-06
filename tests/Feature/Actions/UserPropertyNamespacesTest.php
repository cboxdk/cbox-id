<?php

declare(strict_types=1);

use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Kernel\Tenancy\Contracts\EnvironmentContext;
use Cbox\Id\Kernel\Tenancy\GenericEnvironment;
use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Contracts\TokenIssuer;
use Cbox\Id\OAuthServer\Enums\ClientType;
use Cbox\Id\OAuthServer\ValueObjects\NewClient;
use Cbox\Id\Platform\Contracts\EnvironmentApiKeys;
use Cbox\Id\Platform\ValueObjects\KeyProvenance;
use Cbox\Id\UserProperties\Contracts\PropertyNamespaces;
use Cbox\Id\UserProperties\Models\PropertyDocument;
use Cbox\Id\UserProperties\Models\PropertyNamespace;
use Cbox\Id\Webhooks\Contracts\WebhookRegistry;
use Inertia\Testing\AssertableInertia;

it('manages namespace subsets through authenticated management actions', function (): void {
    multiTenantDeployment();
    $tenant = provisionAccount();
    serveOnTestHost($tenant['environment']);
    app(EnvironmentContext::class)->set(GenericEnvironment::of($tenant['environment']->id));
    $client = app(ClientRegistry::class)->register(new NewClient('Preferences app', ClientType::Confidential, scopes: ['user_properties:read', 'user_properties:write']));
    $key = app(EnvironmentApiKeys::class)->issue($tenant['environment']->id, 'Namespace administrator', ['user_property_namespaces:read', 'user_property_namespaces:write'], null, new KeyProvenance);
    $url = '/api/v1/user-property-namespaces/team';
    $this->withToken($key->plaintext)->putJson($url, [
        'readers' => [$client->client->client_id],
        'writers' => [$client->client->client_id],
    ])->assertOk()->assertJsonPath('data.name', 'team')->assertJsonPath('data.readers.0', $client->client->client_id);
    $this->withToken($key->plaintext)->getJson($url)->assertOk()->assertJsonPath('data.writers.0', $client->client->client_id);
    $user = app(Subjects::class)->create('properties@example.test');
    $token = app(TokenIssuer::class)->issueClientCredentials($client->client, ['user_properties:read', 'user_properties:write']);
    $propertiesUrl = '/oauth/users/'.$user->id.'/properties/team';
    $this->withToken($token->token)->patchJson($propertiesUrl, ['version' => 0, 'set' => ['custom' => ['enabled' => true]]])
        ->assertOk()->assertJsonPath('data.custom.enabled', true);
    $this->withToken($token->token)->getJson($propertiesUrl)->assertOk()->assertJsonPath('version', 1);

    $this->withToken($key->plaintext)->putJson($url, [])->assertOk()->assertJsonPath('data.readers', []);
    $this->withToken($token->token)->getJson($propertiesUrl)->assertForbidden();
    $limited = app(EnvironmentApiKeys::class)->issue($tenant['environment']->id, 'User editor', ['users:write'], null, new KeyProvenance);
    $this->withToken($limited->plaintext)->putJson($url, ['readers' => [$client->client->client_id]])->assertForbidden();
});

it('lists, creates and grants namespaces from the environment console, writers always readers', function (): void {
    craftedEnvAdmin();
    confirmEnvironmentStepUp();
    $reader = app(ClientRegistry::class)->register(new NewClient('Dashboard', ClientType::Confidential))->client;
    $writer = app(ClientRegistry::class)->register(new NewClient('Planner', ClientType::Confidential))->client;
    $endpoint = app(WebhookRegistry::class)->registerForEnvironment('https://hooks.acme.example/in', ['user.metadata.updated'])->endpoint;

    $this->post(route('environment.user-properties.store'), ['name' => 'app_switcher'])
        ->assertRedirect(route('environment.user-properties.show', 'app_switcher'));
    // Creating one that exists would replace its grants with none.
    $this->from(route('environment.user-properties'))->post(route('environment.user-properties.store'), ['name' => 'app_switcher'])
        ->assertSessionHasErrors('name');
    $this->from(route('environment.user-properties'))->post(route('environment.user-properties.store'), ['name' => 'Not valid'])
        ->assertSessionHasErrors('name');

    $url = route('environment.user-properties.update', 'app_switcher');
    $this->from($url)->put($url, ['readers' => [$reader->client_id], 'writers' => [$writer->client_id]])
        ->assertSessionHasErrors('readers');
    $this->from($url)->put($url, [
        'readers' => [$reader->client_id, $writer->client_id],
        'writers' => [$writer->client_id],
        'webhooks' => [['endpoint' => $endpoint->id, 'client' => $reader->client_id]],
    ])->assertSessionHasNoErrors();

    expect(PropertyNamespace::query()->where('name', 'app_switcher')->sole())
        ->readers->toBe([$reader->client_id, $writer->client_id])
        ->writers->toBe([$writer->client_id])
        ->webhooks->toBe([$endpoint->id => $reader->client_id]);

    $this->get(route('environment.user-properties'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('console/user-properties/index')
        ->where('namespaces.0.name', 'app_switcher')
        ->where('namespaces.0.readers', ['Dashboard', 'Planner'])
        ->where('namespaces.0.writers', 1)
        ->where('namespaces.0.webhooks', 1));
    $this->get(route('environment.user-properties.show', 'app_switcher'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('console/user-properties/show')
        ->where('namespace.webhooks.0', ['endpoint' => $endpoint->id, 'client' => $reader->client_id])
        ->where('apps', fn ($apps): bool => collect($apps)->pluck('name', 'id')->get($writer->client_id) === 'Planner')
        ->where('endpoints.0.url', 'https://hooks.acme.example/in'));
    $this->get(route('environment.user-properties.show', 'missing'))->assertNotFound();
});

it('shows and edits a user\'s documents from their page, at the version read', function (): void {
    craftedEnvAdmin();
    $user = app(Subjects::class)->create('ada@acme.example');
    app(PropertyNamespaces::class)->configure('team', [], []);
    $patch = route('environment.users.properties.update', [$user->id, 'team']);

    $this->get(route('environment.users.show', $user->id))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('properties', null));
    $this->get(route('environment.users.show', [$user->id, 'section' => 'properties']))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->where('properties.0.namespace', 'preferences')
        ->where('properties.1.namespace', 'team')
        ->where('properties.1.document', '{}')
        ->where('properties.1.version', 0));

    $this->from(route('environment.users.show', $user->id))
        ->patch($patch, ['version' => 0, 'document' => '{"board": {"columns": [], "filters": {}}, "pinned": true}'])
        ->assertSessionHasNoErrors();
    // Only what changed is sent: the key left out is removed, the nested empty object stays one.
    $this->patch($patch, ['version' => 1, 'document' => '{"board": {"columns": [], "filters": {}}}'])->assertSessionHasNoErrors();
    $document = PropertyDocument::query()->where('user_id', $user->id)->where('namespace', 'team')->sole();
    expect($document->version)->toBe(2)
        ->and(json_encode($document->data))->toBe('{"board":{"columns":[],"filters":{}}}');

    $this->from(route('environment.users.show', $user->id))->patch($patch, ['version' => 1, 'document' => '{"late": 1}'])->assertSessionHasErrors('document');
    $this->from(route('environment.users.show', $user->id))->patch($patch, ['version' => 2, 'document' => '[1]'])->assertSessionHasErrors('document');
    $this->from(route('environment.users.show', $user->id))
        ->patch(route('environment.users.properties.update', [$user->id, 'preferences']), ['version' => 0, 'document' => '{"theme": "purple"}'])
        ->assertSessionHasErrors('document');
    $this->from(route('environment.users.show', $user->id))
        ->patch(route('environment.users.properties.update', [$user->id, 'preferences']), ['version' => 0, 'document' => '{"theme": "dark"}'])
        ->assertSessionHasNoErrors();
    $this->from(route('environment.users.show', $user->id))
        ->patch(route('environment.users.properties.update', [$user->id, 'nowhere']), ['version' => 0, 'document' => '{"a": 1}'])
        ->assertNotFound();

    expect(PropertyDocument::query()->where('user_id', $user->id)->where('namespace', 'preferences')->sole()->data->theme)->toBe('dark');
});

it('reads and patches a user\'s documents through the management API with the users scopes', function (): void {
    multiTenantDeployment();
    $tenant = provisionAccount();
    serveOnTestHost($tenant['environment']);
    app(EnvironmentContext::class)->set(GenericEnvironment::of($tenant['environment']->id));
    $user = app(Subjects::class)->create('grace@example.test');
    app(PropertyNamespaces::class)->configure('team', [], []);
    $reader = app(EnvironmentApiKeys::class)->issue($tenant['environment']->id, 'Reader', ['users:read', 'user_property_namespaces:read'], null, new KeyProvenance);
    $writer = app(EnvironmentApiKeys::class)->issue($tenant['environment']->id, 'Writer', ['users:write'], null, new KeyProvenance);

    $this->withToken($reader->plaintext)->getJson('/api/v1/user-property-namespaces')->assertOk()->assertJsonPath('data.0.name', 'team');
    $this->withToken($writer->plaintext)->patchJson('/api/v1/users/'.$user->id.'/properties', ['namespace' => 'team', 'version' => 0, 'set' => ['level' => 3]])
        ->assertOk()->assertJsonPath('data.version', 1);
    $this->withToken($writer->plaintext)->patchJson('/api/v1/users/'.$user->id.'/properties', ['namespace' => 'team', 'version' => 0, 'set' => ['level' => 4]])
        ->assertStatus(409);
    $this->withToken($reader->plaintext)->getJson('/api/v1/users/'.$user->id.'/properties')->assertOk()
        ->assertJsonPath('data.1.namespace', 'team')
        ->assertJsonPath('data.1.data.level', 3);
    $this->withToken($reader->plaintext)->patchJson('/api/v1/users/'.$user->id.'/properties', ['namespace' => 'team', 'version' => 1, 'set' => ['level' => 5]])->assertForbidden();
});
