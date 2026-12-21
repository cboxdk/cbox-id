<?php

declare(strict_types=1);

namespace App\Platform\Billing;

/**
 * Whether a closing organization still owes Cbox Billing anything.
 *
 * Closing an organization does not end what it pays for by itself, and what it has used is
 * still owed. So the closing asks Billing to settle it: every plan ends now, what is owed
 * (accumulated usage included) is invoiced and charged now, and the organization closes for
 * good only once Billing says it is settled.
 *
 * The host's answer is {@see NoOrganizationSettlement}: a deployment that does not bill has
 * nothing to collect. The billing module binds its own.
 */
interface OrganizationSettlement
{
    /**
     * Ask Billing to settle the organization, and whether it now owes nothing. Repeating it
     * is harmless. True for an organization Billing does not know.
     *
     * @throws \Throwable when Billing cannot be asked; the closing waits and asks again
     */
    public function settle(string $organizationId): bool;
}
