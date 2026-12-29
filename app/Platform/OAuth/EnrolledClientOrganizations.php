<?php

declare(strict_types=1);

namespace App\Platform\OAuth;

use App\Platform\Organizations\ProductEnrollments;
use Cbox\Id\OAuthServer\Contracts\ClientOrganizations;

/**
 * A product's app is shown the person's organizations that are enrolled in that product in
 * Cbox Billing (docs/decisions/0003), so Minder lists families and not every company the
 * person works in. Which client is which product is the operator's map,
 * `services.cbox_billing.client_products`; a client that is not in it is shown every
 * organization, as before. The framework always adds the organization the grant is bound to.
 */
final readonly class EnrolledClientOrganizations implements ClientOrganizations
{
    public function __construct(private ProductEnrollments $enrollments) {}

    public function shownTo(string $clientId, string $subjectId, array $organizationIds): array
    {
        $product = config('services.cbox_billing.client_products.'.$clientId);

        return is_string($product) && $product !== ''
            ? $this->enrollments->enrolledAmong($product, $organizationIds)
            : $organizationIds;
    }
}
