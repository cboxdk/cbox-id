<?php

declare(strict_types=1);

namespace App\Actions\UserProperties;

use App\Platform\Actions\Action;
use App\Platform\Actions\ActionContext;
use App\Platform\Actions\ActionResult;
use App\Platform\Actions\AsAction;
use App\Platform\Actions\ConsoleGate;
use App\Platform\Actions\Danger;
use App\Platform\Actions\Input\InputSchema;
use Cbox\Id\UserProperties\Models\PropertyNamespace;

/**
 * Every user-property namespace of this environment with its grants, by name. There are
 * few — one per shared contract — so the list is not paged.
 */
#[AsAction(
    name: 'user_property_namespaces.list',
    summary: 'List the user-property namespaces of this environment with their app and webhook grants.',
    scope: 'user_property_namespaces:read',
    danger: Danger::Read,
    rest: ['GET', '/user-property-namespaces'],
    consoleGate: ConsoleGate::EnvironmentAdmin,
    tag: 'User properties',
)]
final readonly class ListNamespaces implements Action
{
    public static function input(): InputSchema
    {
        return InputSchema::of([]);
    }

    public function handle(ActionContext $context): ActionResult
    {
        $namespaces = PropertyNamespace::query()->orderBy('name')->get();

        return ActionResult::items($namespaces, array_values($namespaces->map(NamespaceFields::present(...))->all()));
    }
}
