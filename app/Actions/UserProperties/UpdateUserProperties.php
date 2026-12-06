<?php

declare(strict_types=1);

namespace App\Actions\UserProperties;

use App\Actions\Users\UserFields;
use App\Platform\Actions\Action;
use App\Platform\Actions\ActionContext;
use App\Platform\Actions\ActionMessage;
use App\Platform\Actions\ActionRefused;
use App\Platform\Actions\ActionResult;
use App\Platform\Actions\AsAction;
use App\Platform\Actions\ConsoleGate;
use App\Platform\Actions\Danger;
use App\Platform\Actions\Input\Field;
use App\Platform\Actions\Input\InputSchema;
use Cbox\Id\UserProperties\Models\PropertyNamespace;
use Cbox\Id\UserProperties\PropertyDocuments;
use Cbox\Id\UserProperties\ValueObjects\PropertyPatch;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use JsonException;
use stdClass;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Change one person's document in one namespace, as an administrator: the same patch an
 * app sends (`version`, `set`, `remove`), checked by the same rules — the shared
 * `preferences` schema included — and announced the same way (`user.preferences.updated` /
 * `user.metadata.updated`, without values, with no `client_id` because no app made it), so
 * every app reading the namespace refreshes.
 *
 * Not through an app's grant: the namespace's readers and writers decide what APPS may do,
 * and this is the environment's own administrator. Environment-wide like the document
 * itself, so a principal confined to one organization is refused.
 */
#[AsAction(
    name: 'users.properties.update',
    summary: 'Change a user\'s property document in one namespace: set or remove top-level keys at the version last read.',
    scope: 'users:write',
    danger: Danger::Write,
    tag: 'User properties',
    rest: ['PATCH', '/users/{id}/properties'],
    consoleRoutes: ['environment.users.properties.update'],
    consoleGate: ConsoleGate::EnvironmentAdmin,
)]
final readonly class UpdateUserProperties implements Action
{
    public function __construct(private PropertyDocuments $documents) {}

    public static function input(): InputSchema
    {
        return InputSchema::of([
            Field::string('id')->inPath()->max(64)->describe('The user id.'),
            Field::string('namespace')->required()->max(64)->describe('The namespace, e.g. `preferences`.'),
            Field::integer('version')->required()->min(0)->describe('The version last read. A document changed since answers 409.'),
            Field::object('set', [])->describe('Top-level keys to set, each to a whole JSON value.'),
            Field::list('remove', Field::string('key')->max(128))->max(100)->describe('Top-level keys to remove.'),
        ]);
    }

    public function handle(ActionContext $context): ActionResult
    {
        if ($context->principal->confinedToOrganization() !== null) {
            throw new AuthorizationException('Only an environment administrator may change a user\'s property documents.');
        }

        $user = UserFields::find($context->string('id'));
        $namespace = $context->string('namespace');

        // The namespace's row is the lock every writer of its documents takes. `preferences`
        // exists for everybody, its row made on first use as the person's own settings make it.
        $query = PropertyNamespace::query()->where('name', $namespace);

        if ($namespace === 'preferences') {
            PropertyNamespace::query()->firstOrCreate(['name' => 'preferences'], ['readers' => [], 'writers' => [], 'webhooks' => []]);
        }

        $query->lockForUpdate()->first() ?? throw ActionRefused::notFound('namespace');

        $remove = [];

        foreach ($context->array('remove') as $key) {
            $remove[] = is_string($key) ? $key : '';
        }

        try {
            $snapshot = $this->documents->patch(null, $user->id, $namespace, new PropertyPatch((int) $context->string('version'), self::set($context->array('set')), $remove));
        } catch (ConflictHttpException) {
            throw new ActionRefused('version_conflict', new ActionMessage('console.user_properties_version_conflict', sourceEnglish: 'These properties changed since they were read. Read them again and make the change on the newest version.'), 409, 'version');
        } catch (NotFoundHttpException) {
            throw ActionRefused::because('user_inactive', new ActionMessage('console.user_properties_user_inactive', sourceEnglish: 'Only an active user\'s properties can be changed.'));
        }

        return ActionResult::item($snapshot, $snapshot->toArray());
    }

    /**
     * The keys to set, each value as JSON has it: an object stays an object (a form's and an
     * MCP call's arrive as PHP arrays), a list stays a list.
     *
     * @param  array<array-key, mixed>  $values
     */
    private static function set(array $values): stdClass
    {
        $set = new stdClass;

        try {
            foreach ($values as $key => $value) {
                $set->{(string) $key} = json_decode(json_encode($value, JSON_THROW_ON_ERROR, 32), false, 32, JSON_THROW_ON_ERROR);
            }
        } catch (JsonException) {
            throw ValidationException::withMessages(['set' => 'Use valid JSON with at most 16 levels.']);
        }

        return $set;
    }
}
