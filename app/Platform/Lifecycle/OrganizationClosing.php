<?php

declare(strict_types=1);

namespace App\Platform\Lifecycle;

use App\Listeners\WithdrawAccessOnOrganizationClosed;
use App\Platform\Billing\OrganizationSettlement;
use Cbox\Id\Kernel\Tenancy\Contracts\EnvironmentContext;
use Cbox\Id\Kernel\Tenancy\GenericEnvironment;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\Enums\OrganizationStatus;
use Cbox\Id\Organization\Models\Organization;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Closing an organization, in two steps, because what it owes is still owed.
 *
 *  1. {@see begin()}: everyone loses access at once. The organization is SUSPENDED (every
 *     gate refuses a suspended organization, and the apps hear `organization.suspended`),
 *     the members' grants there are withdrawn ({@see WithdrawAccessOnOrganizationClosed}),
 *     and the closure is recorded.
 *  2. {@see advance()}: Cbox Billing is asked to settle it ({@see OrganizationSettlement}):
 *     every plan ends now, and what it owes, accumulated usage included, is invoiced and
 *     charged now. Only once Billing says nothing is left to collect is the organization
 *     ARCHIVED, which announces `organization.deleted` and closes it for good.
 *
 * An organization Billing never billed is settled at once, so it is archived right after
 * the request that closed it, as before. One that owes waits, and `organizations:finish-closing`
 * asks again until it is paid; so does one whose closing could not reach Billing.
 */
final readonly class OrganizationClosing
{
    public function __construct(
        private Organizations $organizations,
        private Memberships $memberships,
        private OrganizationSettlement $settlement,
        private EnvironmentContext $environments,
    ) {}

    /**
     * Start closing the organization; the caller has checked who may. Inside a transaction,
     * Billing is asked once it commits, so a refused request never ends anybody's plans.
     * `$actorLeaves`: the actor is deleting their account, and their membership goes with the archive.
     */
    public function begin(string $organizationId, string $actorId, bool $actorLeaves = false): Organization
    {
        $environment = $this->environments->current()?->environmentKey()
            ?? throw new \LogicException('An organization is closed inside its environment.');

        $organization = $this->organizations->find($organizationId)
            ?? throw new \LogicException('No organization to close.');

        // Already closed for good: nothing left to do.
        if ($organization->status === OrganizationStatus::Deleted) {
            return $organization;
        }

        DB::table('organization_closures')->insertOrIgnore([
            'organization_id' => $organizationId,
            'environment_id' => $environment,
            'requested_by' => $actorId,
            'requester_leaves' => $actorLeaves,
            'requested_at' => now(),
        ]);

        if ($organization->status === OrganizationStatus::Active) {
            $organization = $this->organizations->suspend($organizationId, $actorId);
        }

        DB::afterCommit(fn () => $this->advance($organizationId));

        return $this->organizations->find($organizationId) ?? $organization;
    }

    /** Whether the organization is on its way to closing, not suspended for another reason. */
    public static function closing(string $organizationId): bool
    {
        return DB::table('organization_closures')->where('organization_id', $organizationId)->whereNull('closed_at')->exists();
    }

    /** Close it for good when Billing has nothing left to collect; otherwise wait. */
    public function advance(string $organizationId): void
    {
        $closure = DB::table('organization_closures')->where('organization_id', $organizationId)->whereNull('closed_at')->first();

        if ($closure === null) {
            return;
        }

        try {
            $settled = $this->settlement->settle($organizationId);
        } catch (Throwable $error) {
            report($error);
            DB::table('organization_closures')->where('organization_id', $organizationId)
                ->update(['last_error' => mb_substr($error->getMessage(), 0, 300)]);

            return;
        }

        if (! $settled) {
            DB::table('organization_closures')->where('organization_id', $organizationId)->update(['last_error' => null]);

            return;
        }

        $environment = $closure->environment_id;
        $requestedBy = $closure->requested_by;

        if (! is_string($environment) || ! is_string($requestedBy)) {
            return;
        }

        $requesterLeaves = in_array($closure->requester_leaves, [true, 1, '1', 't', 'true'], true);

        $this->environments->runAs(GenericEnvironment::of($environment), function () use ($organizationId, $requestedBy, $requesterLeaves): void {
            DB::transaction(function () use ($organizationId, $requestedBy, $requesterLeaves): void {
                $this->organizations->archive($organizationId, $requestedBy);

                // Kept by the erasure while the organization was still closing (a last owner
                // stays until it is archived); it can go now.
                if ($requesterLeaves && $this->memberships->of($organizationId, $requestedBy) !== null) {
                    $this->memberships->remove($organizationId, $requestedBy);
                }

                DB::table('organization_closures')->where('organization_id', $organizationId)
                    ->update(['closed_at' => now(), 'last_error' => null]);
            });
        });
    }

    /** Every closing organization, asked again: the schedule's work. */
    public function advanceAll(): int
    {
        /** @var list<string> $ids */
        $ids = DB::table('organization_closures')->whereNull('closed_at')->orderBy('requested_at')
            ->pluck('organization_id')->filter(static fn (mixed $id): bool => is_string($id))->values()->all();

        foreach ($ids as $id) {
            $this->advance($id);
        }

        return count($ids);
    }
}
