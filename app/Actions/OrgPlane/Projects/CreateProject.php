<?php

declare(strict_types=1);

namespace App\Actions\OrgPlane\Projects;

use App\Actions\OrgPlane\Environments\CreateEnvironment;
use App\Actions\OrgPlane\InOrganization;
use App\Http\Resources\OrgPlane\ProjectResource;
use App\Platform\Actions\Action;
use App\Platform\Actions\ActionContext;
use App\Platform\Actions\ActionPlane;
use App\Platform\Actions\ActionRefused;
use App\Platform\Actions\ActionResult;
use App\Platform\Actions\AsAction;
use App\Platform\Actions\ConsoleGate;
use App\Platform\Actions\Danger;
use App\Platform\Actions\Input\Field;
use App\Platform\Actions\Input\InputSchema;
use App\Platform\Actions\Principal\ServiceConnectionPrincipal;
use App\Platform\Actions\Principal\SignedInPerson;
use App\Platform\Billing\ProductBilling;
use App\Platform\Billing\ProjectSubscriptions;
use App\Platform\ServiceAccess\ProductAdmission;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\Models\Organization;
use Cbox\Id\Platform\Models\Project;
use Cbox\Id\Platform\PlatformRoot;
use Cbox\Id\Platform\TenantProvisioner;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Stand up another independently-billed IdP product. This is what lets a customer run
 * "Product 1" and "Product 2" from one workspace; its environments are then created under
 * it ({@see CreateEnvironment}).
 *
 * `addProject()` re-reads the workspace under a lock and refuses a suspended customer; the
 * model is what its signature asks for, not the authorization.
 */
#[AsAction(
    name: 'projects.create',
    summary: 'Create an identity platform: sign-in for another independently-billed product, with its own environment allowance.',
    scope: 'id:projects:write',
    danger: Danger::Write,
    plane: ActionPlane::Organization,
    rest: ['POST', '/projects'],
    status: 201,
    consoleRoutes: ['orgs.projects.store'],
    consoleGate: ConsoleGate::ManageEnvironments,
    schema: 'Project',
    tag: 'Identity platforms',
)]
final readonly class CreateProject implements Action
{
    public function __construct(
        private TenantProvisioner $provisioner,
        private Organizations $organizations,
        private PlatformRoot $platformRoot,
    ) {}

    public static function input(): InputSchema
    {
        return InputSchema::of([
            Field::string('name')->required()->max(120),
            Field::integer('environment_limit')->min(1)->max(100)->describe('Optional lower allowance; it cannot exceed your account access.'),
        ]);
    }

    public function handle(ActionContext $context): ActionResult
    {
        $workspaceId = InOrganization::id($context->principal);
        $connection = $context->principal instanceof ServiceConnectionPrincipal ? $context->principal : null;

        // IN THE PLATFORM ROOT: `organizations` is environment-owned and this plane pins no
        // environment, so an unscoped read finds nothing.
        $organization = $this->platformRoot->run(fn (): ?Organization => $this->organizations->find($workspaceId))
            ?? throw ActionRefused::notFound('organization');

        if ($connection !== null) {
            $this->admit($connection, $organization);
        }

        app(ProductAdmission::class)->assertGranted($context->principal instanceof SignedInPerson ? $context->principal->subjectId() : $context->principal->id(), $workspaceId, acting: true);

        $limit = $context->has('environment_limit') && is_numeric($context->input['environment_limit'])
            ? (int) $context->input['environment_limit']
            : null;

        $project = DB::transaction(function () use ($organization, $workspaceId, $context, $limit, $connection) {
            DB::table('organizations')->where('id', $workspaceId)->lockForUpdate()->first();
            $ceiling = app(ProductBilling::class)->environmentLimit($workspaceId);
            // A platform started through a connection brings its own Free plan, so the
            // organization needs no allowance of its own yet; the limit is set once it has one.
            if ($connection === null && ($ceiling < 1 || ($limit !== null && $limit > $ceiling))) {
                throw ActionRefused::because('environment_limit_reached', __('billing.allowance_exceeded'), 'environment_limit');
            }

            return $this->provisioner->addProject($organization, trim($context->string('name')), $limit ?? max($ceiling, 1));
        });

        if ($connection !== null) {
            $project = $this->startOnFree($project, $limit);
        }

        // On the workspace's log, like the environments created under it: a project is a
        // billing anchor, and adding one recorded nothing at all.
        InOrganization::record($context->principal, $workspaceId, 'organization.project_created', 'project', $project->id, [
            'name' => $project->name,
            'environment_limit' => $project->environment_limit,
        ] + ($connection !== null ? ['plan' => config('billing.free_plan'), 'service_connection' => $connection->id()] : []));

        return ActionResult::item($project, ProjectResource::from($project));
    }

    /**
     * Let the organization into Cbox ID when it is not yet, on behalf of the administrator
     * who approved the connection. A refusal leaves the admission check below to answer.
     */
    private function admit(ServiceConnectionPrincipal $connection, Organization $organization): void
    {
        $admission = app(ProductAdmission::class);

        try {
            $admission->assertGranted($connection->id(), $organization->id, acting: true);

            return;
        } catch (ActionRefused $refused) {
            if ($refused->error !== 'service_admission_required') {
                throw $refused;
            }
        }

        $person = $this->platformRoot->run(fn () => app(Subjects::class)->find($connection->connection()->created_by));

        if ($person === null || ! is_string($person->email) || $person->email === '') {
            return;
        }

        try {
            $admission->admitThrough($person->id, $person->email, $organization->id, $organization->name, $connection->id());
        } catch (Throwable $error) {
            report($error);
        }
    }

    /**
     * Put the new platform on the Free plan, billed on its own whatever the organization
     * pays for elsewhere, then size it to the allowance that gives. A platform Billing
     * would not start is taken away again: it holds nothing yet, and a retry starts clean.
     */
    private function startOnFree(Project $project, ?int $limit): Project
    {
        try {
            $billed = app(ProjectSubscriptions::class)->startOnFree($project->organization_id, $project->id);
            $ceiling = $billed
                ? app(ProductBilling::class)->refreshFeatures($project->organization_id)->for('cbox-id.environments')?->value
                : null;
        } catch (Throwable $error) {
            report($error);
            $project->delete();

            throw new ActionRefused('billing_unavailable', __('billing.unavailable'), 503);
        }

        if (is_int($ceiling) && $ceiling >= 1) {
            $project->environment_limit = $limit !== null ? min($limit, $ceiling) : $ceiling;
            $project->save();
        }

        return $project;
    }
}
