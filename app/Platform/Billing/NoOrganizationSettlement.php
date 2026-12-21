<?php

declare(strict_types=1);

namespace App\Platform\Billing;

/** A deployment without the billing module: no organization owes anything. */
final readonly class NoOrganizationSettlement implements OrganizationSettlement
{
    public function settle(string $organizationId): bool
    {
        return true;
    }
}
