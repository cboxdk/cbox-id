<?php

declare(strict_types=1);

namespace App\Actions\Organizations;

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
use App\Platform\Lifecycle\OrganizationClosing;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Platform\Contracts\OrganizationProjects;
use Cbox\Id\Platform\PlatformRoot;

/**
 * Close an organization through {@see OrganizationClosing}: every member is refused from the
 * next request, and once Cbox Billing has collected what it owes it is archived
 * ({@see Organizations::archive()}, the soft, terminal state that keeps the rows for the audit
 * trail and announces `organization.deleted`). One that owes nothing is archived at once.
 * Idempotent: closing a closing or archived organization changes nothing further.
 *
 * An organization that owns identity-provider PRODUCTS is a customer of this platform, with
 * projects, environments and a bill; closing one is not done here (`owns_products`).
 */
#[AsAction(
    name: 'organizations.delete',
    summary: 'Close an organization: everyone in it loses access at once, and it is archived once Cbox Billing has collected what it owes. The records are kept for the audit trail.',
    scope: 'organizations:write',
    danger: Danger::Destructive,
    schema: 'Organization',
    tag: 'Organizations',
    rest: ['DELETE', '/organizations/{id}'],
    consoleRoutes: ['environment.organizations.destroy'],
    consoleGate: ConsoleGate::EnvironmentAdmin,
)]
final readonly class DeleteOrganization implements Action
{
    public function __construct(
        private OrganizationClosing $closing,
        private OrganizationProjects $projects,
        private PlatformRoot $platformRoot,
    ) {}

    public static function input(): InputSchema
    {
        return InputSchema::of([
            Field::string('id')->inPath()->max(64)->describe('The organization id.'),
        ]);
    }

    public function handle(ActionContext $context): ActionResult
    {
        $organization = OrganizationFields::find($context, $context->string('id'));

        $ownsProducts = $this->platformRoot->run(
            fn (): bool => $this->projects->forOrganization($organization->id)->isNotEmpty(),
        ) === true;

        if ($ownsProducts) {
            throw new ActionRefused(
                'owns_products',
                new ActionMessage('console.this_organization_owns_identity_provider_projects_on_th_f851615d'),
                409,
            );
        }

        $closed = $this->closing->begin($organization->id, (string) $context->actor()->id);

        return ActionResult::item($closed, OrganizationFields::present($closed));
    }
}
