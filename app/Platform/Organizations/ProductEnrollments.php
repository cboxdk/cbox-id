<?php

declare(strict_types=1);

namespace App\Platform\Organizations;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Cbox ID's copy of Cbox Billing's product enrollments (docs/decisions/0003). Billing decides
 * who is enrolled; its webhooks keep this copy current, newest event wins.
 */
final class ProductEnrollments
{
    private const TABLE = 'product_enrollments';

    /** Record what Billing reported, unless a newer report is already here. */
    public function record(string $organizationId, string $product, bool $enrolled, CarbonImmutable $at): void
    {
        DB::transaction(function () use ($organizationId, $product, $enrolled, $at): void {
            $current = DB::table(self::TABLE)
                ->where('organization_id', $organizationId)->where('product', $product)
                ->lockForUpdate()->first();

            if ($current === null) {
                DB::table(self::TABLE)->insert([
                    'organization_id' => $organizationId, 'product' => $product, 'enrolled' => $enrolled,
                    'changed_at' => $at, 'created_at' => now(), 'updated_at' => now(),
                ]);

                return;
            }

            $changedAt = $current->changed_at;

            if (is_string($changedAt) && CarbonImmutable::parse($changedAt)->greaterThan($at)) {
                return;
            }

            DB::table(self::TABLE)->where('id', $current->id)
                ->update(['enrolled' => $enrolled, 'changed_at' => $at, 'updated_at' => now()]);
        });
    }

    /**
     * @param  list<string>  $organizationIds
     * @return list<string> the ones enrolled in `$product`
     */
    public function enrolledAmong(string $product, array $organizationIds): array
    {
        if ($organizationIds === []) {
            return [];
        }

        return array_values(array_filter(
            DB::table(self::TABLE)
                ->where('product', $product)->where('enrolled', true)
                ->whereIn('organization_id', $organizationIds)
                ->pluck('organization_id')->all(),
            is_string(...),
        ));
    }
}
