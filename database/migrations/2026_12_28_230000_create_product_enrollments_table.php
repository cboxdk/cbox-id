<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which organizations are enrolled in which product, as Cbox Billing reports it with its
 * `product.enrolled` and `product.left` webhooks (cbox-billing ADR 0006, docs/decisions/0003).
 * Billing owns the answer; this is the copy the `organizations` claim is filtered by. A new
 * table only, so the release before this one never reads it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->string('organization_id', 26);
            $table->string('product');
            $table->boolean('enrolled');
            // When Billing says it happened, so an older event that arrives late changes nothing.
            $table->timestamp('changed_at');
            $table->timestamps();
            $table->unique(['organization_id', 'product']);
            $table->index(['product', 'enrolled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_enrollments');
    }
};
