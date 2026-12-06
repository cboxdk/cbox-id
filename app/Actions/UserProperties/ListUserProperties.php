<?php

declare(strict_types=1);

namespace App\Actions\UserProperties;

use App\Actions\Users\UserFields;
use App\Platform\Actions\Action;
use App\Platform\Actions\ActionContext;
use App\Platform\Actions\ActionResult;
use App\Platform\Actions\AsAction;
use App\Platform\Actions\ConsoleGate;
use App\Platform\Actions\Danger;
use App\Platform\Actions\Input\Field;
use App\Platform\Actions\Input\InputSchema;
use Cbox\Id\UserProperties\Models\PropertyDocument;
use Cbox\Id\UserProperties\Models\PropertyNamespace;
use Cbox\Id\UserProperties\ValueObjects\PropertySnapshot;
use Illuminate\Auth\Access\AuthorizationException;
use stdClass;

/**
 * One person's property documents: one per namespace of this environment, `preferences`
 * always among them. A namespace they have no document in reads `{}` at version 0, as an
 * app reading it would see.
 *
 * Environment-wide by nature — a document belongs to the person across every
 * organization — so a principal confined to one organization is refused.
 */
#[AsAction(
    name: 'users.properties.list',
    summary: 'Read a user\'s property documents, one per user-property namespace of this environment.',
    scope: 'users:read',
    danger: Danger::Read,
    tag: 'User properties',
    rest: ['GET', '/users/{id}/properties'],
    consoleGate: ConsoleGate::EnvironmentAdmin,
)]
final readonly class ListUserProperties implements Action
{
    public static function input(): InputSchema
    {
        return InputSchema::of([
            Field::string('id')->inPath()->max(64)->describe('The user id.'),
        ]);
    }

    public function handle(ActionContext $context): ActionResult
    {
        if ($context->principal->confinedToOrganization() !== null) {
            throw new AuthorizationException('Only an environment administrator may read a user\'s property documents.');
        }

        $user = UserFields::find($context->string('id'));

        // Read as stored, not through the apps' read path, which refuses a deactivated
        // person: their documents are still theirs, and still shown.
        $stored = PropertyDocument::query()->where('user_id', $user->id)->get()->keyBy('namespace');

        /** @var list<string> $names */
        $names = PropertyNamespace::query()->pluck('name')->merge($stored->keys())->push('preferences')->unique()->sort()->values()->all();
        $documents = [];

        foreach ($names as $name) {
            $record = $stored->get($name);
            $documents[] = (new PropertySnapshot($user->id, $name, $record->data ?? new stdClass, $record->version ?? 0))->toArray();
        }

        return ActionResult::items($documents, $documents);
    }
}
