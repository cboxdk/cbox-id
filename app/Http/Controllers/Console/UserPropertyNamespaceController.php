<?php

declare(strict_types=1);

namespace App\Http\Controllers\Console;

use App\Actions\UserProperties\ConfigureNamespace;
use App\Actions\UserProperties\ListNamespaces;
use App\Actions\UserProperties\ShowNamespace;
use App\Http\Props\Shared\HelpProps;
use App\Platform\Actions\ActionRefused;
use App\Platform\Help\HelpTopic;
use Cbox\Id\OAuthServer\Models\Client;
use Cbox\Id\Webhooks\Models\WebhookEndpoint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

/**
 * CONSOLE › DEVELOPERS › USER PROPERTIES — the namespaces apps keep data about a person
 * in, and which apps may read and write each one.
 *
 * A namespace is a sharing boundary: `preferences` is the shared settings every app reads,
 * and a custom one (`app_switcher`, `planning`) is a contract between the apps named on it.
 * Readers and writers are environment-wide apps; a writer is always a reader as well, and a
 * webhook endpoint is told about changes on behalf of one reader app.
 *
 * Every read and write is an action (`user_property_namespaces.*`) — the same the management
 * API and MCP run, so saving grants asks for the same step-up, waits for the same approval
 * and leaves the same trail line. Apps and endpoints are drawn by name; the grants store
 * OAuth client ids and endpoint ids, and one this page no longer finds is shown as its id.
 */
final readonly class UserPropertyNamespaceController extends ConsoleController
{
    public function index(): Response
    {
        $this->scope->assertMayAdministerEnvironment();

        $names = $this->clientNames();

        $namespaces = array_map(fn (mixed $namespace): array => [
            'name' => self::stringAt($namespace, 'name'),
            'readers' => array_map(static fn (string $id): string => $names[$id] ?? $id, self::listAt($namespace, 'readers')),
            'writers' => count(self::listAt($namespace, 'writers')),
            'webhooks' => count(self::mapAt($namespace)),
            'href' => route('environment.user-properties.show', self::stringAt($namespace, 'name')),
        ], $this->runAction(ListNamespaces::class, [])->payload ?? []);

        return $this->page('console/user-properties/index', __('console.user_properties_9a52f445'), [
            'help' => HelpProps::for(HelpTopic::UserProperties),
            'namespaces' => $namespaces,
            'storeHref' => route('environment.user-properties.store'),
        ]);
    }

    /** A new namespace starts with no grants; its page is where they are given. */
    public function store(Request $request): RedirectResponse
    {
        $this->scope->assertMayAdministerEnvironment();

        $name = trim($request->string('name')->toString());

        // The action replaces a namespace's grants; creating one that exists would revoke them.
        if ($this->exists($name)) {
            return back()->withInput()->withErrors(['name' => __('console.user_properties_namespace_exists', ['name' => $name])]);
        }

        $result = $this->act(ConfigureNamespace::class, ['name' => $name, 'readers' => [], 'writers' => [], 'webhooks' => []], ['name' => 'name', 'readers' => 'name'], 'name');

        return $result instanceof RedirectResponse
            ? $result
            : to_route('environment.user-properties.show', $name)->with('status', __('console.user_properties_namespace_created', ['name' => $name]));
    }

    public function show(string $namespace): Response
    {
        $this->scope->assertMayAdministerEnvironment();

        try {
            $record = $this->runAction(ShowNamespace::class, ['name' => $namespace])->payload ?? [];
        } catch (ActionRefused $refused) {
            abort_if($refused->status === 404, 404);

            throw $refused;
        }

        return $this->page('console/user-properties/show', $namespace, [
            'help' => HelpProps::for(HelpTopic::UserProperties),
            'namespace' => [
                'name' => $namespace,
                'readers' => self::listAt($record, 'readers'),
                'writers' => self::listAt($record, 'writers'),
                'webhooks' => array_map(static fn (string $endpoint, string $client): array => ['endpoint' => $endpoint, 'client' => $client], array_keys(self::mapAt($record)), array_values(self::mapAt($record))),
                'reserved' => $namespace === 'preferences',
            ],
            'apps' => Client::query()->whereNull('organization_id')->orderBy('name')->get()
                ->map(static fn (Client $client): array => ['id' => $client->client_id, 'name' => $client->name])
                ->values()->all(),
            'endpoints' => WebhookEndpoint::query()->whereNull('organization_id')->orderBy('url')->get()
                ->map(static fn (WebhookEndpoint $endpoint): array => ['id' => $endpoint->id, 'url' => $endpoint->url, 'events' => array_values($endpoint->event_types)])
                ->values()->all(),
            'indexHref' => route('environment.user-properties'),
            'updateHref' => route('environment.user-properties.update', $namespace),
        ]);
    }

    /** Replaces the whole grant set, as the API does: what the form leaves out is revoked. */
    public function update(Request $request, string $namespace): RedirectResponse
    {
        $this->scope->assertMayAdministerEnvironment();

        $webhooks = [];

        foreach ((array) $request->input('webhooks', []) as $row) {
            if (is_array($row) && is_string($row['endpoint'] ?? null) && $row['endpoint'] !== '' && is_string($row['client'] ?? null)) {
                $webhooks[$row['endpoint']] = $row['client'];
            }
        }

        $result = $this->act(ConfigureNamespace::class, [
            'name' => $namespace,
            'readers' => array_values(array_filter((array) $request->input('readers', []), 'is_string')),
            'writers' => array_values(array_filter((array) $request->input('writers', []), 'is_string')),
            'webhooks' => $webhooks,
        ], ['readers' => 'readers', 'writers' => 'writers', 'webhooks' => 'webhooks'], 'readers');

        return $result instanceof RedirectResponse
            ? $result
            : back()->with('status', __('console.user_properties_grants_saved'));
    }

    private function exists(string $name): bool
    {
        try {
            $this->runAction(ShowNamespace::class, ['name' => $name]);
        } catch (ActionRefused|ValidationException) {
            return false;
        }

        return true;
    }

    /** @return array<string, string> OAuth client id => the app's name */
    private function clientNames(): array
    {
        /** @var array<string, string> */
        return Client::query()->pluck('name', 'client_id')->all();
    }

    private static function stringAt(mixed $record, string $key): string
    {
        return is_array($record) && is_string($record[$key] ?? null) ? $record[$key] : '';
    }

    /** @return list<string> */
    private static function listAt(mixed $record, string $key): array
    {
        $value = is_array($record) ? ($record[$key] ?? []) : [];

        return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
    }

    /** @return array<string, string> the webhook grants: endpoint id => reader client id */
    private static function mapAt(mixed $record): array
    {
        $value = is_array($record) ? ($record['webhooks'] ?? []) : [];
        $map = [];

        foreach ((array) $value as $endpoint => $client) {
            if (is_string($client)) {
                $map[(string) $endpoint] = $client;
            }
        }

        return $map;
    }
}
