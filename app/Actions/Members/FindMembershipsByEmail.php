<?php

declare(strict_types=1);

namespace App\Actions\Members;

use App\Http\Resources\Environment\MemberResource;
use App\Platform\Actions\Action;
use App\Platform\Actions\ActionContext;
use App\Platform\Actions\ActionResult;
use App\Platform\Actions\AsAction;
use App\Platform\Actions\Danger;
use App\Platform\Actions\Input\Field;
use App\Platform\Actions\Input\InputSchema;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Identity\Enums\UserStatus;
use Cbox\Id\Identity\Models\User;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Enums\MembershipStatus;
use Cbox\Id\Organization\Enums\OrganizationStatus;
use Cbox\Id\Organization\Models\Membership;
use Cbox\Id\Organization\Models\Organization;

/**
 * The organizations a person belongs to, found by their address: what a support inbox has
 * when a mail arrives and needs the customer behind it ("which accounts is billing@ being
 * asked about?"). The same `Member` objects as an organization's roster, so `members:read`
 * — which already shows every roster's addresses — is the scope.
 *
 * Only an active person whose address is verified and equals `email` exactly (case-
 * insensitive), and only their active memberships of active organizations. Anything else —
 * no such person, an unverified address, a deactivated account — is an empty list, the same
 * answer as a person with no organizations. A key or token confined to one organization sees
 * that organization only.
 */
#[AsAction(
    name: 'members.find',
    summary: 'Find the active organization memberships of the person with exactly this verified email address.',
    scope: 'members:read',
    danger: Danger::Read,
    schema: 'Member',
    tag: 'Members',
    rest: ['GET', '/memberships'],
)]
final readonly class FindMembershipsByEmail implements Action
{
    public function __construct(private Memberships $memberships, private Subjects $subjects) {}

    public static function input(): InputSchema
    {
        return InputSchema::of([
            Field::string('email')->required()->max(190)->describe('The person\'s address, exactly (case-insensitive). Only a verified address matches.'),
        ]);
    }

    public function handle(ActionContext $context): ActionResult
    {
        $user = User::query()
            ->whereRaw('lower(email) = ?', [mb_strtolower(trim($context->string('email')))])
            ->where('status', UserStatus::Active)
            ->whereNotNull('email_verified_at')
            ->first();

        if ($user === null) {
            return ActionResult::items([], []);
        }

        $confinedTo = $context->principal->confinedToOrganization();
        $memberships = $this->memberships->forUser($user->id)
            ->filter(static fn (Membership $membership): bool => $membership->status === MembershipStatus::Active
                && ($confinedTo === null || $membership->organization_id === $confinedTo));

        // The environment's own organizations only, and only those still active.
        $active = Organization::query()
            ->whereIn('id', $memberships->pluck('organization_id')->all())
            ->where('status', OrganizationStatus::Active)
            ->pluck('id')
            ->all();
        $memberships = $memberships->filter(static fn (Membership $membership): bool => in_array($membership->organization_id, $active, true))->values();

        $person = $this->subjects->find($user->id);

        return ActionResult::items($memberships, array_values(array_map(
            static fn (Membership $membership): array => MemberResource::from($membership, $person),
            $memberships->all(),
        )));
    }
}
