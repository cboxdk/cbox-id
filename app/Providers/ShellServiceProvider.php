<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Middleware\EnforceImpersonationWindow;
use App\Http\Props\Shared\HelpProps;
use App\Platform\Console\PaletteActions;
use App\Platform\Console\ShellPayload;
use App\Platform\Console\Vocabulary;
use App\Platform\CurrentUser;
use App\Platform\Help\DocsLinks;
use App\Platform\Impersonation;
use App\Platform\IssuerUrl;
use App\Platform\Locale\ConsoleLabels;
use App\Platform\Navigation\ConsoleNavigation;
use App\Platform\Organizations\OrganizationDirectory;
use App\Platform\Shell\ApprovalsNotificationSource;
use App\Platform\Shell\IdCreatables;
use App\Platform\Shell\IdHelpConfig;
use App\Platform\Shell\IdSearchProvider;
use App\Platform\Shell\IdShell;
use App\Platform\Shell\Levels\IdEnvironmentLevel;
use App\Platform\Shell\Levels\IdOrganizationLevel;
use App\Platform\Shell\Levels\IdProjectLevel;
use App\Platform\Shell\ShellRequest;
use App\Platform\Surfaces\Surfaces;
use Cbox\Billing\Client\AppList\AppListRoutes;
use Cbox\Console\Kit\Facades\Console;
use Cbox\Console\Kit\Shell\BannerKind;
use Cbox\Console\Kit\Shell\ContextItem;
use Cbox\Console\Kit\Shell\PaletteAction;
use Cbox\Console\Kit\Shell\ShellBanner;
use Cbox\Console\Kit\Shell\ShellLink;
use Cbox\Console\Kit\Shell\ShellPerson;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Platform\PlatformRoot;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\ServiceProvider;

/**
 * THE SHARED SHELL, described once (laravel-console-kit `Console::shell()`), rendered by
 * cbox-ui's `CboxShell`. See {@see IdShell} for what is ID's own.
 *
 * Three surfaces, chosen by the URL rather than by a mode:
 *  - an organization's pages (`/orgs/{org}/…`) and its environments' consoles
 *    (`…/projects/{project}/environments/{environment}/…`): Organization › Project ›
 *    Environment;
 *  - platform admin (`/admin/…`): no levels, and a notice that it acts on the whole
 *    deployment;
 *  - a customer environment's own host: its white-labelled console keeps its own chrome,
 *    except Cbox's own environment (cbox.cboxid.com), which renders in this shell.
 */
final class ShellServiceProvider extends ServiceProvider
{
    /** The query fragment an action link carries when it must be POSTed (the impersonation exit). */
    public const POST_ACTION = '#post';

    public function boot(): void
    {
        // Switch app's list (/switch-app/billing): Billing owns which apps there are, the
        // organization's own first; this catalog stays the source of their icons, which
        // Billing reads from it. Registered here, not in routes/web.php: it binds its
        // organization resolver in the container, which a cached route file never runs.
        AppListRoutes::register(
            self::switcherOrganization(...),
            '/switch-app/billing',
            ['web', 'plane:console', EnforceImpersonationWindow::class, 'platform.auth:optional'],
        );

        Console::shell()
            ->app('id', is_string($name = config('app.name')) && $name !== '' ? $name : 'Cbox ID', '/')
            ->person(static function (): ?ShellPerson {
                $user = app(CurrentUser::class);

                if (! $user->check()) {
                    $subject = ShellRequest::subjectId();
                    // The person lives in the platform root, whichever environment the page stands in.
                    $found = $subject === null ? null : app(PlatformRoot::class)->run(static fn () => app(Subjects::class)->find($subject));

                    return $found === null ? null : new ShellPerson((string) $found->id, (string) ($found->name ?: $found->email), null, null);
                }

                return new ShellPerson($user->id(), $user->name() !== '' ? $user->name() : (string) $user->email(), null, null);
            })
            ->levels(new IdOrganizationLevel, new IdProjectLevel, new IdEnvironmentLevel)
            ->search(new IdSearchProvider)
            ->actions(static function (Request $request): array {
                $legacy = app(ShellPayload::class)->build();
                $actions = array_map(
                    static fn (array $action): PaletteAction => PaletteAction::url($action['href'], $action['label'], $action['name']),
                    app(PaletteActions::class)->for($legacy->areas ?? []),
                );

                // An operator on an organization's console: platform admin and the platform's
                // own environment, which the old account menu linked and CboxShell's has no
                // room for, are a ⌘K away.
                if ($legacy?->platformHref !== null) {
                    $actions[] = PaletteAction::url($legacy->platformHref, __('console.platform_admin_69652f55'), 'platform.admin');
                }

                // Whichever environment is the default today ({@see IdShell::defaultEnvironmentUrl()}).
                $root = $legacy?->platformEnvironmentHref !== null ? IdShell::defaultEnvironmentUrl() : null;

                if ($root !== null) {
                    $actions[] = PaletteAction::url($root, __('console.platform_environment_2676dfe4'), 'platform.environment');
                }

                return $actions;
            })
            ->help(new IdHelpConfig)
            ->helpTopic(static function (Request $request): ?string {
                $topic = $request->attributes->get(HelpProps::REQUEST_ATTRIBUTE);

                return is_string($topic) && $topic !== '' ? 'id.'.$topic : null;
            })
            ->notifications(new ApprovalsNotificationSource)
            ->banner(static function (Request $request): ?ShellBanner {
                $impersonation = app(Impersonation::class);
                $active = $impersonation->active();

                if ($active !== null) {
                    $email = app(Subjects::class)->find($active->subject)?->email;
                    $sentence = trans('console._part1_you_are_impersonating_part2_part3_for_support_ev_aaad4d39', [
                        'part1' => '', 'part2' => is_string($email) && $email !== '' ? $email : $active->subject, 'part3' => '', 'part4' => '', 'part5' => '', 'part6' => '',
                    ]);
                    $text = trim((string) preg_replace('/\s+/', ' ', is_string($sentence) ? $sentence : ''));
                    $exit = route('impersonation.exit', [], false).self::POST_ACTION;

                    return new ShellBanner(BannerKind::Impersonation, $text, new ShellLink(__('console.exit_impersonation_357bef8f'), $exit));
                }

                /*
                 * A page that reaches past one organization says so over the page: platform
                 * admin (the whole deployment) and the platform's own environment (everyone's
                 * sign-in). ONE LINE, not the paragraph it used to be: it sits over every
                 * page, so it says where you are and how far a change reaches, and the full
                 * explanation is one link away in the docs.
                 */
                $actsOn = app(ShellPayload::class)->build()?->actsOn;

                if ($actsOn !== null && $actsOn->critical) {
                    $platform = $actsOn->kind === 'platform';
                    $text = $platform
                        ? __('console.banner_platform_admin', ['host' => $request->getHost()])
                        : __('console.banner_platform_environment', ['name' => $actsOn->label, 'host' => IssuerUrl::host()]);
                    $docs = app(DocsLinks::class)->page($platform ? 'core-concepts/planes-and-hosts' : 'operations/platform-environment');

                    return new ShellBanner(
                        BannerKind::Notice,
                        $text,
                        $docs === null ? null : new ShellLink(__('console.banner_what_this_affects'), $docs),
                    );
                }

                return null;
            })
            ->sandboxText(static fn (): string => __('console.sandbox_environment_for_testing_only_this_is_part1_your_4efdd306', ['part1' => __('console.not_254bb97b')]))
            // A record page falls back to its list on a switch: the nearest parent route that
            // is a page of either console's nav (`environment.users.show` → `environment.users`).
            ->listFallback(static function (Route $route): ?string {
                $name = $route->getName();

                if (! is_string($name)) {
                    return null;
                }

                $pages = app(ConsoleNavigation::class)->environment()->routes();

                foreach (Console::nav()->areas() as $area) {
                    foreach ($area->pages() as $page) {
                        $pages[] = $page->route;
                    }
                }

                $parts = explode('.', $name);

                while (count($parts) > 1) {
                    array_pop($parts);

                    if (in_array(implode('.', $parts), $pages, true)) {
                        return implode('.', $parts);
                    }
                }

                return null;
            })
            // "+" and the palette's "New …": what this person's rail lets them create, each
            // opening the page's own create form in the shell's create sheet.
            ->creatables(static fn (): array => IdCreatables::items())
            // Each page's own "+" target, and what is done next from there, for the palette's
            // "On {page}" (the create itself is the shell's own first row).
            ->page('environment.users*', create: 'user', actions: [
                PaletteAction::route('environment.sign-in-methods', ConsoleLabels::navigation(Vocabulary::SIGN_IN_METHODS), icon: 'lock'),
                PaletteAction::route('environment.audit', ConsoleLabels::navigation(Vocabulary::AUDIT_LOG), icon: 'file-text'),
            ])
            ->page('environment.organizations*', create: 'organization', actions: [
                PaletteAction::route('environment.connections', ConsoleLabels::navigation(Vocabulary::ENTERPRISE_SSO), icon: 'shield-check'),
                PaletteAction::route('environment.directories', ConsoleLabels::navigation(Vocabulary::DIRECTORY_SYNC), icon: 'users'),
            ])
            ->page('orgs.projects*', create: 'project', actions: [
                PaletteAction::route('orgs.settings.api-keys', ConsoleLabels::navigation(Vocabulary::API_KEYS), icon: 'key'),
                PaletteAction::route('orgs.environment-domains', ConsoleLabels::navigation('Environment domains'), icon: 'globe'),
            ])
            ->page('orgs.settings.members*', create: 'member', actions: [
                PaletteAction::route('orgs.settings', ConsoleLabels::navigation('Organization settings'), icon: 'settings'),
            ])
            // Billing's list for the organization the page stands in, else the one the person
            // works in. Somebody in no organization (an operator) has no list at Billing, so
            // gets this catalog's, as before.
            ->appCatalogUrl(static fn (Request $request, array $context): string => match (true) {
                ($context[0] ?? null) instanceof ContextItem => route('cbox-billing.apps', ['organization' => $context[0]->routeKey], false),
                app(CurrentUser::class)->organizationId() !== null => route('cbox-billing.apps', [], false),
                default => route('apps.catalog', ['include' => 'available'], false),
            })
            // The account menu's links. The kit writes a route name as a PATH on this host,
            // and with a login host the person's own pages are not on this host: they are
            // named by their full address there, as the rail's Account link is
            // ({@see \App\Platform\Surfaces\SurfaceUrls}). Signing out stays here: it
            // ends the console's session, which then ends the one at the login host.
            ->account(
                profileUrl: static fn (): string => app(Surfaces::class)->split() ? route('account') : 'account',
                switchAccountUrl: static fn (): string => app(Surfaces::class)->split() ? route('accounts') : 'accounts',
                signOutUrl: 'logout',
            );
    }

    /**
     * The organization whose apps Switch app lists: the one `?organization=<slug>` names when
     * the person is a member of it, else the one they work in. Null (a 403) for nobody.
     * Since the realm flip a console organization's id is the one Billing keys it by.
     */
    private static function switcherOrganization(Request $request): ?string
    {
        $user = app(CurrentUser::class);

        if (! $user->check()) {
            return null;
        }

        $slug = $request->query('organization');

        return is_string($slug) && $slug !== ''
            ? app(OrganizationDirectory::class)->find($user->id(), $slug)?->id
            : $user->organizationId();
    }

    public function register(): void
    {
        $this->app->scoped(IdShell::class);
    }
}
