<?php

declare(strict_types=1);

namespace Cbox\Id\Billing;

use App\Platform\Billing\OrganizationSettlement;
use Cbox\Id\Billing\Contracts\ProjectPayments;

/**
 * A closing organization's account, settled in Cbox Billing: its plans end and what it owes
 * is billed, and it is settled once nothing is left to collect.
 */
final readonly class BilledOrganizationSettlement implements OrganizationSettlement
{
    public function __construct(private ProjectPayments $payments) {}

    public function settle(string $organizationId): bool
    {
        // A deployment that does not bill, or has no Billing to ask, has nothing to collect.
        if (config('billing.enabled') !== true || ! $this->configured()) {
            return true;
        }

        $closing = $this->payments->closeOrganization($organizationId);

        // Billing has never billed it: there is nothing to collect.
        return $closing === null || ($closing['settled'] ?? false) === true;
    }

    private function configured(): bool
    {
        $url = config('billing-client.base_url');
        $token = config('billing-client.api_token');

        return is_string($url) && $url !== '' && is_string($token) && $token !== '';
    }
}
