<?php

declare(strict_types=1);

namespace App\Platform\Lifecycle;

use App\Actions\Members\TenantRoster;
use App\Listeners\WithdrawAccessOnOrganizationClosed;
use Cbox\Id\Identity\Contracts\SubjectEraser;
use Cbox\Id\Identity\Exceptions\ErasureRefused;
use Cbox\Id\Identity\ValueObjects\ErasureReceipt;
use Cbox\Id\Kernel\Audit\ValueObjects\AuditActor;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\Enums\MembershipStatus;
use Cbox\Id\Organization\Enums\OrganizationStatus;
use Illuminate\Support\Facades\DB;

/**
 * A person deletes their OWN account: the organizations they are the only owner of close
 * with it, and the account is erased through the same {@see SubjectEraser} the operator's
 * `users.erase` runs.
 *
 * ONE ERASURE, NOT TWO. The eraser revokes every session and grant (each app gets its
 * back-channel logout), deletes the credentials, memberships and personal data, pseudonymises
 * the row and announces `user.erased` to webhooks and outbound SCIM. Every membership it
 * removes announces `membership.deleted`, and every organization closed here announces
 * `organization.deleted`, which is what the Cbox apps delete their own copy on.
 *
 * WHAT HAPPENS TO AN ORGANIZATION, decided per organization by {@see organizations()}:
 *
 *  - `close`: the person is its only owner and nobody else is in it — the personal
 *    organization every app sign-up gets. Closed like Close organization
 *    ({@see OrganizationClosing}): access ends now, and it is archived once Billing has
 *    collected what it owes, so the account can go while a bill is still being paid.
 *  - `leave`: somebody else owns it too, or the person is not its owner. Their membership
 *    goes; the organization stays.
 *  - `close_shared`: they are its only owner and other people are in it. Closed too, for
 *    everybody in it: left open, it would be an organization nobody can run. The page says the others lose access, and the
 *    closing withdraws their grants there ({@see WithdrawAccessOnOrganizationClosed}).
 *    Whoever wants to keep it makes somebody else the owner first.
 *  - `managed`: it owns identity-provider products — a customer of this platform with
 *    projects and a bill — and is closed from its own console, never as a side effect.
 *
 * Asked again inside the transaction, so what is closed is what is true when the delete
 * arrives, not when the page was drawn.
 */
final readonly class AccountDeletion
{
    public const string CLOSE = 'close';

    public const string LEAVE = 'leave';

    public const string CLOSE_SHARED = 'close_shared';

    public const string MANAGED = 'managed';

    public function __construct(
        private Memberships $memberships,
        private Organizations $organizations,
        private SubjectEraser $eraser,
        private OrganizationClosing $closing,
    ) {}

    /**
     * Every live organization the person belongs to, with what deletion does to it.
     *
     * @return list<array{id: string, name: string, outcome: 'close'|'leave'|'close_shared'|'managed'}>
     */
    public function organizations(string $subjectId): array
    {
        $rows = [];

        foreach ($this->memberships->forUser($subjectId) as $membership) {
            if ($membership->status !== MembershipStatus::Active) {
                continue;
            }

            $organization = $this->organizations->find($membership->organization_id);

            // An archived organization is already closed; the eraser lets its owner go.
            if ($organization === null || $organization->status === OrganizationStatus::Deleted) {
                continue;
            }

            $rows[] = [
                'id' => $organization->id,
                'name' => $organization->name,
                'outcome' => $this->outcome($organization->id, $subjectId, $membership->role),
            ];
        }

        usort($rows, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $rows;
    }

    /**
     * Close the person's own organizations and erase them. Nothing happens when anything
     * refuses: the closes and the erasure commit together.
     *
     * @throws ErasureRefused naming the organizations still to be handed over or closed elsewhere
     */
    public function delete(string $subjectId): ErasureReceipt
    {
        return DB::transaction(function () use ($subjectId): ErasureReceipt {
            $organizations = $this->organizations($subjectId);
            $blocking = array_values(array_map(
                static fn (array $organization): string => $organization['id'],
                array_filter($organizations, static fn (array $organization): bool => self::blocks($organization['outcome'])),
            ));

            if ($blocking !== []) {
                throw ErasureRefused::lastOwner($blocking);
            }

            foreach ($organizations as $organization) {
                if ($organization['outcome'] === self::CLOSE || $organization['outcome'] === self::CLOSE_SHARED) {
                    $this->closing->begin($organization['id'], $subjectId, actorLeaves: true);
                }
            }

            return $this->eraser->erase($subjectId, AuditActor::user($subjectId));
        });
    }

    /** Whether this outcome stands in the way of deleting the account. */
    public static function blocks(string $outcome): bool
    {
        return $outcome === self::MANAGED;
    }

    /** @return 'close'|'leave'|'close_shared'|'managed' */
    private function outcome(string $organizationId, string $subjectId, MembershipRole $role): string
    {
        if ($role !== MembershipRole::Owner || count($this->memberships->owners($organizationId)) > 1) {
            return self::LEAVE;
        }

        if (TenantRoster::managedElsewhere($organizationId)) {
            return self::MANAGED;
        }

        $others = array_diff($this->memberships->userIdsForOrganization($organizationId), [$subjectId]);

        return $others === [] ? self::CLOSE : self::CLOSE_SHARED;
    }
}
