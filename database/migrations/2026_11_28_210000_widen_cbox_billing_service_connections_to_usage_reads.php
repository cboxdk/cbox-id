<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * `cbox_billing` grants may read customer usage (`billing:usage:read`, 2026-11-28, so Engage
 * can tell a customer what it used). A live grant approved before that holds only
 * `billing:engage:sync`, on the connection and on the organization-owned client that backs it,
 * which issuance clamps every lease to; both are widened here. Revoked grants, and any grant or
 * client holding something other than exactly the earlier set, are left as they are.
 *
 * Lands after the release whose catalog accepts both sets (`earlier_scopes`), so pods on either
 * side of this migration keep serving every grant. Self-contained: it must mean the same after
 * that tolerance is gone.
 */
return new class extends Migration
{
    private const array EARLIER = ['billing:engage:sync'];

    private const array CURRENT = ['billing:engage:sync', 'billing:usage:read'];

    public function up(): void
    {
        $this->move(self::EARLIER, self::CURRENT);
    }

    public function down(): void
    {
        $this->move(self::CURRENT, self::EARLIER);
    }

    /**
     * @param  list<string>  $from
     * @param  list<string>  $to
     */
    private function move(array $from, array $to): void
    {
        DB::table('service_connections')->where('service', 'cbox_billing')->whereNull('revoked_at')
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($from, $to): void {
                foreach ($rows as $row) {
                    $client = DB::table('oauth_clients')->where('client_id', $row->service_client_id)->first();
                    if (! is_string($row->scopes) || json_decode($row->scopes, true) !== $from
                        || $client === null || ! is_string($client->scopes) || json_decode($client->scopes, true) !== $from) {
                        continue;
                    }
                    DB::transaction(function () use ($row, $to): void {
                        DB::table('oauth_clients')->where('client_id', $row->service_client_id)->update(['scopes' => json_encode($to)]);
                        DB::table('service_connections')->where('id', $row->id)->update(['scopes' => json_encode($to)]);
                    });
                }
            });
    }
};
