<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Platform\Lifecycle\OrganizationClosing;
use Illuminate\Console\Command;

/**
 * Close for good every closing organization Cbox Billing has nothing left to collect from.
 *
 * Scheduled (routes/console.php). A closing organization whose bill was still open, or whose
 * closing could not reach Billing, waits suspended; this asks Billing again and archives
 * each one that is settled, inside its own environment ({@see OrganizationClosing::advance()}).
 */
class FinishOrganizationClosingsCommand extends Command
{
    protected $signature = 'organizations:finish-closing';

    protected $description = 'Archive closing organizations once Cbox Billing has collected what they owe';

    public function handle(OrganizationClosing $closing): int
    {
        $asked = $closing->advanceAll();

        $this->info("Asked Billing about {$asked} closing organization(s).");

        return self::SUCCESS;
    }
}
