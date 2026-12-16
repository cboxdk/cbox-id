<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Third-party apps a service registers as consumers of its own service connections
 * (docs/decisions/0001-third-party-apps-as-service-connection-consumers.md). A new table only,
 * so the release before this one never reads it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_apps', function (Blueprint $table): void {
            $table->string('id', 26)->primary();
            $table->string('environment_id', 26);
            // The developer's organization, which owns the app's machine client.
            $table->string('organization_id', 26);
            $table->string('service');
            $table->string('client_id');
            $table->string('name');
            $table->string('status', 16);
            $table->string('registered_by');
            $table->timestamps();
            $table->unique(['environment_id', 'client_id']);
            $table->index(['environment_id', 'service']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_apps');
    }
};
