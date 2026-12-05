<?php

declare(strict_types=1);

namespace App\Platform\Locale;

use App\Http\Controllers\PageController;
use App\Http\Middleware\ResolveConsoleLocale;
use App\Http\Middleware\ResolveEnvironmentFromPath;
use App\Http\Props\Shared\I18nProps;
use App\Platform\Appearance\BrandContext;
use Cbox\Id\UserProperties\ValueObjects\PropertySnapshot;
use Illuminate\Translation\Translator;

/**
 * The translations for each hosted or console page and its shared UI.
 *
 * A page names its group by being rendered ({@see PageController}),
 * the same way it names its layout: `auth/*` is the sign-in group, `oauth/*` the consent
 * group, `portal/*` the Admin Portal. Pages receive their own namespace plus shared
 * UI strings, flattened to dot keys. Console pages receive the console catalog.
 *
 * FALLBACK IS PER KEY, to English. LangParityTest keeps every catalogue complete, so in a
 * release this never fires; it is what keeps a key added in English and not yet
 * translated from rendering as `auth.login.title` in the meantime.
 *
 * Scoped to the request, like {@see BrandContext}: the controller
 * marks the page, the shared-prop closure reads the mark when Inertia builds the response.
 */
final class HostedTranslations
{
    /**
     * The namespaces shipped to the browser, and the ones `php artisan i18n:types` reads.
     * `mail` and `errors` are rendered by PHP alone and never leave the server.
     *
     * @var list<string>
     */
    public const CLIENT_NAMESPACES = ['hosted', 'auth', 'oauth', 'portal', 'console', 'service_access', 'billing', 'errors', 'shell'];

    /** The folder of the setup portal's pages. */
    private const PORTAL = 'portal/';

    /** @var list<string>|null */
    private ?array $namespaces = null;

    private bool $portal = false;

    public function __construct(
        private readonly Translator $translator,
        private readonly HostedLocales $locales,
    ) {}

    /**
     * Choose the page catalog by component name. Shared primitives use console keys
     * on both hosted and authenticated pages.
     */
    public function forPage(string $component): void
    {
        $this->namespaces = self::namespacesFor($component);
        $this->portal = str_starts_with($component, self::PORTAL);
    }

    /**
     * @return list<string>
     */
    public static function namespacesFor(string $component): array
    {
        return [...match (true) {
            // `shell`: the words of cbox-ui's `CboxShell` (rail, header, account menu, ⌘K),
            // on every page drawn inside it. The doors below have no shell.
            in_array($component, ['billing::billing', 'console/projects/show'], true) => ['hosted', 'console', 'billing', 'shell'],
            $component === 'account/services' => ['hosted', 'console', 'service_access', 'shell'],
            $component === 'auth/sudo' => ['hosted', 'console', 'shell'],
            // An account page that lives in the doors' folder: drawn in the shell, in the doors' words.
            $component === 'auth/connected-services' => ['hosted', 'auth', 'console', 'shell'],
            str_starts_with($component, 'auth/') => ['hosted', 'auth', 'console'],
            str_starts_with($component, 'oauth/') => ['hosted', 'oauth', 'console'],
            // No shell here either, but the setup portal draws cbox-ui's controls (the date
            // picker on the audit log), and they ask the same catalog for their words.
            str_starts_with($component, self::PORTAL) => ['hosted', 'portal', 'console', 'shell'],
            default => ['hosted', 'console', 'shell'],
        }, 'errors'];
    }

    /**
     * Whether the page marked for this request is drawn inside `CboxShell` (it gets the
     * `shell` catalog). The setup portal gets the catalog for its controls and has no shell.
     */
    public function drawsShell(): bool
    {
        return ! $this->portal && in_array('shell', $this->namespaces ?? [], true);
    }

    public function toProps(): ?I18nProps
    {
        if ($this->namespaces === null) {
            return null;
        }

        $locale = app()->getLocale();
        $messages = [];

        foreach ($this->namespaces as $namespace) {
            $messages = [
                ...$messages,
                ...self::flatten($this->translator->getLoader()->load('en', $namespace), $namespace),
                ...self::flatten($this->translator->getLoader()->load($locale, $namespace), $namespace),
            ];
        }

        $snapshot = request()->attributes->get(ResolveConsoleLocale::ATTRIBUTE);
        $preference = $snapshot instanceof PropertySnapshot ? [
            'subjectId' => $snapshot->userId,
            'version' => $snapshot->version,
            'updateUrl' => route(request()->routeIs('platform.*') ? 'platform.locale.update' : (request()->attributes->has(ResolveEnvironmentFromPath::ATTRIBUTE) ? 'environment.locale.update' : 'console.locale.update')),
        ] : null;

        return new I18nProps(
            locale: $locale,
            locales: $preference !== null ? HostedLocale::cases() : $this->locales->enabled(),
            messages: $messages,
            preference: $preference,
        );
    }

    /**
     * A nested `lang/` array as `namespace.dotted.key => line`.
     *
     * @param  array<array-key, mixed>  $lines
     * @return array<string, string>
     */
    public static function flatten(array $lines, string $prefix): array
    {
        $flat = [];

        foreach ($lines as $key => $value) {
            $path = $prefix.'.'.$key;

            if (is_array($value)) {
                $flat = [...$flat, ...self::flatten($value, $path)];
            } elseif (is_string($value)) {
                $flat[$path] = $value;
            }
        }

        return $flat;
    }
}
