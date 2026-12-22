<?php

declare(strict_types=1);

use App\Platform\Lifecycle\OrganizationClosing;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An organization on its way to closing ({@see OrganizationClosing}):
 * suspended at once, archived once Cbox Billing has nothing left to collect from it. A new
 * table only, so the release before this one never reads it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_closures', function (Blueprint $table): void {
            $table->string('organization_id', 26)->primary();
            $table->string('environment_id', 26);
            // Who closed it: the owner, the environment admin, or the person deleting their account.
            $table->string('requested_by');
            // They deleted their account: their membership goes once the organization is archived.
            $table->boolean('requester_leaves')->default(false);
            $table->timestampTz('requested_at');
            // Why the last attempt to settle with Billing did not finish, for the operator.
            $table->string('last_error', 300)->nullable();
            $table->timestampTz('closed_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_closures');
    }
};
