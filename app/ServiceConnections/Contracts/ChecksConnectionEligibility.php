<?php

declare(strict_types=1);

namespace App\ServiceConnections\Contracts;

interface ChecksConnectionEligibility
{
    /**
     * Organization admission to every product; the subject is the authenticated consumer, never a person.
     *
     * @param  list<string>  $products  Billing product keys, such as cbox-sites and cbox-assets
     */
    public function allows(string $organization, string $consumer, array $products): bool;
}
