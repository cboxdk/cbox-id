<?php

declare(strict_types=1);

namespace App\Platform\Locale;

use App\Http\Middleware\ResolveEnvironmentFromPath;
use App\Platform\CurrentUser;
use App\Platform\EnvironmentAdminAuth;
use Cbox\Id\Platform\PlatformRoot;
use Cbox\Id\UserProperties\Contracts\UserPreferences;
use Cbox\Id\UserProperties\Models\PropertyNamespace;
use Cbox\Id\UserProperties\PropertyDocuments;
use Cbox\Id\UserProperties\ValueObjects\PropertyPatch;
use Cbox\Id\UserProperties\ValueObjects\PropertySnapshot;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Preferences belong to the authenticated person, never the tenant they administer. */
final readonly class ConsolePreferences
{
    /**
     * Switch app's shared namespace: `favorites`, the person's favourite app keys in the
     * order they starred them, the same document every Cbox app reads and writes.
     */
    public const string APP_SWITCHER = 'app_switcher';

    public function __construct(
        private CurrentUser $current,
        private EnvironmentAdminAuth $admin,
        private PlatformRoot $root,
        private UserPreferences $preferences,
        private PropertyDocuments $documents,
        private Request $request,
    ) {}

    public function read(): PropertySnapshot
    {
        return $this->inSubjectEnvironment(fn (string $id): PropertySnapshot => $this->preferences->read($id));
    }

    public function update(string $expectedSubject, int $version, HostedLocale $language): PropertySnapshot
    {
        return $this->inSubjectEnvironment(function (string $id) use ($expectedSubject, $version, $language): PropertySnapshot {
            if (! hash_equals($id, $expectedSubject)) {
                throw new ConflictHttpException;
            }

            return $this->preferences->patch($id, new PropertyPatch($version, (object) ['language' => $language->value]));
        });
    }

    public function appSwitcher(): PropertySnapshot
    {
        return $this->inSubjectEnvironment(fn (string $id): PropertySnapshot => $this->documents->read($id, self::APP_SWITCHER));
    }

    /**
     * Cbox ID owns the namespace, so it writes the person's own document without an app's
     * grant, under the namespace's lock as {@see UserPreferences} does for `preferences`.
     *
     * @param  list<string>  $favorites
     *
     * @throws ConflictHttpException when the document moved past `$version`
     */
    public function saveFavorites(int $version, array $favorites): PropertySnapshot
    {
        return $this->inSubjectEnvironment(fn (string $id): PropertySnapshot => DB::transaction(function () use ($id, $version, $favorites): PropertySnapshot {
            PropertyNamespace::query()->firstOrCreate(['name' => self::APP_SWITCHER], ['readers' => [], 'writers' => [], 'webhooks' => []]);
            PropertyNamespace::query()->where('name', self::APP_SWITCHER)->lockForUpdate()->firstOrFail();

            return $this->documents->patch(null, $id, self::APP_SWITCHER, new PropertyPatch($version, (object) ['favorites' => $favorites]));
        }));
    }

    /** @param callable(string): PropertySnapshot $callback */
    private function inSubjectEnvironment(callable $callback): PropertySnapshot
    {
        $environmentConsole = $this->request->attributes->has(ResolveEnvironmentFromPath::ATTRIBUTE);
        $administrator = $environmentConsole ? $this->admin->subjectId() : null;
        $id = $administrator ?? ($this->current->check() ? $this->current->id() : '');
        abort_if($id === '', 401);

        $snapshot = $administrator !== null || $this->request->routeIs('platform.*')
            ? $this->root->run(fn (): PropertySnapshot => $callback($id))
            : $callback($id);
        abort_if($snapshot === null, 503);

        return $snapshot;
    }
}
