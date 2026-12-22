<?php

declare(strict_types=1);

namespace App\Platform\Erasure;

use App\Platform\Lifecycle\OrganizationClosing;
use Cbox\Id\Identity\Erasure\Steps\MembershipsErasureStep;
use Cbox\Id\Identity\Exceptions\ErasureRefused;
use Cbox\Id\Identity\ValueObjects\ErasureRequest;
use Cbox\Id\Identity\ValueObjects\ErasureStepResult;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\Enums\OrganizationStatus;
use Cbox\Id\Organization\Models\Invitation;
use Cbox\Id\Organization\Models\Organization;

/**
 * The framework's membership erasure ({@see MembershipsErasureStep}), with one more
 * organization whose last owner may go: one that is CLOSING ({@see OrganizationClosing}).
 *
 * The framework refuses to erase the last owner of an organization that is not archived,
 * because nobody would be left to run it. A closing organization is suspended, not yet
 * archived, while Billing collects what it owes, and nobody runs it any more either: it is
 * archived by the closing itself once it is paid. So a person deleting their account may be
 * erased as its last owner, as of an archived one; their membership row stays with it,
 * pointing at the pseudonymised subject, because the framework will not remove a last owner
 * from an organization that is not archived yet.
 *
 * Kept in step with the framework's step: the same removals, in the same order.
 */
final class ClosingMembershipsErasureStep extends MembershipsErasureStep
{
    public function __construct(private readonly Memberships $held)
    {
        parent::__construct($held);
    }

    public function erase(ErasureRequest $request): ErasureStepResult
    {
        $memberships = $this->held->forUser($request->subjectId);

        $soleOwnerOf = [];

        foreach ($memberships as $membership) {
            if ($membership->role === MembershipRole::Owner && count($this->held->owners($membership->organization_id)) <= 1
                && ! $this->closed($membership->organization_id)) {
                $soleOwnerOf[] = $membership->organization_id;
            }
        }

        if ($soleOwnerOf !== []) {
            throw ErasureRefused::lastOwner($soleOwnerOf);
        }

        foreach ($memberships as $membership) {
            // The framework keeps a closing organization's last owner in it (only an archived
            // one may lose it). The row names the pseudonymised subject and goes nowhere: the
            // organization is archived, with its roster, once Billing is settled.
            if ($membership->role === MembershipRole::Owner && OrganizationClosing::closing($membership->organization_id)
                && count($this->held->owners($membership->organization_id)) <= 1) {
                continue;
            }

            $this->held->remove($membership->organization_id, $request->subjectId);
        }

        $invitations = $request->email === null ? 0 : Invitation::query()
            ->whereRaw('lower(email) = ?', [mb_strtolower($request->email)])
            ->toBase()->delete();

        return ErasureStepResult::of($this->name(), [
            'memberships' => $memberships->count(),
            'invitations' => $invitations,
        ]);
    }

    /** Archived, or on its way there: nobody is left to run it either way. */
    private function closed(string $organizationId): bool
    {
        return OrganizationClosing::closing($organizationId)
            || Organization::query()->whereKey($organizationId)->first()?->status === OrganizationStatus::Deleted;
    }
}
