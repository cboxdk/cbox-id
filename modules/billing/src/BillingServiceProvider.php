<?php

declare(strict_types=1);

namespace Cbox\Id\Billing;

use App\Platform\Billing\CaptureProductUsage;
use App\Platform\Billing\OrganizationSettlement;
use App\Platform\Billing\PlanOffers;
use App\Platform\Billing\ProjectSubscriptions;
use App\Platform\Console\ConsoleRoutes;
use App\Platform\Console\ConsoleScope;
use Cbox\Console\Kit\Facades\Console;
use Cbox\Id\Billing\Contracts\ProjectPayments;
use Cbox\Id\Billing\Http\Controllers\BillingController;
use Cbox\Id\Billing\Http\Controllers\PaymentController;
use Cbox\Id\Kernel\Events\EventDelivered;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * The Cbox ID billing module — the organization's usage rollup and its per-project plans.
 *
 * OPTIONAL, and optional in the only sense that means anything: turned off, there is no
 * route, no nav entry and no view. The page used to be a hardcoded line in the host's
 * `ConsoleServiceProvider` and a hardcoded route in `routes/web.php`, behind a capability
 * check — which made it invisible to a member who may not read billing, but present in
 * every deployment whether or not the deployment bills anybody. A self-hosted install with
 * no plans and no invoices still carried the surface, and "off" was not a state it had.
 *
 * WHY A MODULE AND NOT A COMPOSER PACKAGE. `modules/` is what this repo's optional
 * features are: analytics, compliance, connectors, devices, risk-plus and white-label all
 * live here, each with its own provider, config flag, views and gates, and each reaching
 * the app only through the public console-kit sockets. They were separate packages before
 * the open-core retirement, and the sockets they register through are the ones that
 * survived. Billing joins them rather than inventing a seventh mechanism.
 *
 * Vendored in-tree, it still registers itself the way an external package would — no edit
 * to `app/` anywhere in this file's reach. That is deliberate: a first-party module that
 * needed a private hook would make the extension point a fiction.
 *
 * THE TWO GATES ARE DIFFERENT QUESTIONS and both are asked. `billing.enabled` is whether
 * this DEPLOYMENT bills at all; `canReadBilling()` is whether THIS PERSON may see the
 * figures. Collapsing them would mean either a deployment that cannot switch the feature
 * off, or a member who sees a page of somebody else's money.
 */
class BillingServiceProvider extends ServiceProvider
{
    /**
     * The nav order the page held while it was hardcoded into the Identity platform area.
     *
     * Kept exactly, because the area's orders are unique across modules by contract (see
     * the host's ConsoleServiceProvider): 70 was Billing's and nothing else claims it, so
     * moving the registration out of the host must not move the entry in the rail.
     */
    private const NAV_ORDER = 70;

    /** Bind the scoped financial transport; deployment options remain in config/billing.php. */
    public function register(): void
    {
        $this->app->bind(ProjectPayments::class, HttpProjectPayments::class);
        // What a project's deletion asks before it goes: is a plan still renewing on it?
        $this->app->bind(ProjectSubscriptions::class, BilledProjectSubscriptions::class);
        // What a closing organization asks before it closes for good: is anything still owed?
        $this->app->bind(OrganizationSettlement::class, BilledOrganizationSettlement::class);
        // The plans the create form offers for a new identity platform.
        $this->app->bind(PlanOffers::class, BilledPlanOffers::class);
    }

    public function boot(): void
    {

        Event::listen(EventDelivered::class, CaptureProductUsage::class);
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command('billing:report-product-usage')->everyMinute()->withoutOverlapping();
            $schedule->command('billing:snapshot-product-usage')->hourlyAt(5)->withoutOverlapping()->onOneServer();
        });

        $this->registerFeature();
        $this->registerNav();
        $this->registerRoutes();
    }

    /**
     * TWO features, because the module answers two questions that must not collapse into
     * one — and collapsing them is exactly what a single flag did.
     *
     *  - `billing` — does this DEPLOYMENT bill at all? It gates the ROUTE, so a deployment
     *    with the module off has no `/billing` to reach: absent, not forbidden, which is
     *    what makes the feature genuinely optional rather than merely permissioned.
     *
     *  - `organization.billing` — may THIS PERSON see the figures? It gates the NAV entry,
     *    so a Developer — a technical role with no claim on the money — is not offered a
     *    link to a page that will turn them away.
     *
     * THE ROUTE DELIBERATELY DOES NOT ASK THE SECOND. A member who may not read billing is
     * REDIRECTED to Projects by the page's own `mount()`, and that redirect is the product's
     * choice: billing is not a secret surface, everyone in the organization knows it exists,
     * and a stale bookmark should land somewhere useful rather than on a lie. Gating the
     * route on the capability turned that redirect into a 404 — the outer gate wins, and the
     * page's own answer never runs.
     *
     * `organization.billing` KEEPS ITS OLD NAME rather than being renamed to something
     * module-shaped. It is a published extension point: the host's layout and any plugin
     * that wants to sit beside this page name it, and a module that renames its own feature
     * on the way out of the host silently unhooks every one of them.
     *
     * CLOSURES, so they are evaluated per render: the answer depends on who is signed in
     * and which organization they are acting for, neither of which is known at boot.
     */
    private function registerFeature(): void
    {
        $features = Console::features();

        $features->register('billing', static fn (): bool => config('billing.enabled') === true);

        $features->register('organization.billing', static function (): bool {
            if (config('billing.enabled') !== true) {
                return false;
            }

            return app(ConsoleScope::class)->capabilities()?->canReadBilling() === true;
        });
    }

    private function registerNav(): void
    {
        // INTO THE HOST'S AREA, not an area of its own. Billing is one page about the
        // workspace an organization runs, and it belongs beside that workspace's projects
        // and keys — a rail entry of its own for a single page would be a second place to
        // look for the same subject. `area()` on the registry is idempotent: it returns the
        // existing area when the host has already declared it — but it also APPLIES the
        // label and icon passed here, so they must be the host's own, word for word, or
        // whichever provider boots last renames the area.
        Console::nav()->area('identity-platform', 'Organization', 'briefcase', 15)
            ->page('orgs.settings.billing', 'Billing', feature: 'organization.billing', order: self::NAV_ORDER);
    }

    private function registerRoutes(): void
    {
        // ORGANIZATION PLANE ONLY. Billing is an account-level concern — what the customer
        // owes for the products they own — and an environment administrator is a
        // control-plane identity acting inside one tenant, with no bill of their own to
        // read. Serving it on that plane would render a permanently empty page.
        foreach ([
            ['PATCH', '/settings/billing/account', 'updateAccount', 'orgs.settings.billing.account'],
            ['POST', '/settings/billing/payment-methods/setup', 'setup', 'orgs.settings.billing.setup'],
            ['POST', '/settings/billing/payment-methods/complete', 'complete', 'orgs.settings.billing.complete'],
            ['PATCH', '/settings/billing/payment-methods/{method}/default', 'setDefault', 'orgs.settings.billing.payment-method.default'],
            ['DELETE', '/settings/billing/payment-methods/{method}', 'remove', 'orgs.settings.billing.payment-method.remove'],
        ] as [$verb, $uri, $method, $name]) {
            ConsoleRoutes::orgAction('billing', $verb, $uri, [BillingController::class, $method], $name);
        }
        ConsoleRoutes::orgAction('billing', 'POST', '/settings/billing/projects/{project}/preview', [PaymentController::class, 'preview'], 'orgs.settings.billing.preview');
        ConsoleRoutes::orgAction('billing', 'POST', '/settings/billing/projects/{project}/confirm', [PaymentController::class, 'confirm'], 'orgs.settings.billing.confirm');
        ConsoleRoutes::orgPage('billing', '/settings/billing/invoices/{invoice}/download', [BillingController::class, 'invoice'], 'orgs.settings.billing.invoice');

        // `/orgs/{org}/settings/billing`: the organization's bill, in its settings. The v2
        // `/billing` paths redirect here ({@see \App\Http\Controllers\Console\LegacyOrganizationPathController}).
        ConsoleRoutes::orgPage(
            feature: 'billing',
            uri: '/settings/billing',
            component: [BillingController::class, '__invoke'],
            name: 'orgs.settings.billing',
        );
    }
}
