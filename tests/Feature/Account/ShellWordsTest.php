<?php

declare(strict_types=1);

use App\Platform\Locale\HostedTranslations;

/**
 * cbox-ui's `CboxShell` asks for its words in English and the console layout answers from
 * `lang/{locale}/shell.php` (resources/js/i18n/shell.ts). The rail, header and account
 * menu of a Danish page are Danish.
 */
it('ships the shell\'s words to every page drawn in the shell, and not to the doors', function (): void {
    expect(HostedTranslations::namespacesFor('account/security'))->toContain('shell')
        ->and(HostedTranslations::namespacesFor('account/services'))->toContain('shell')
        ->and(HostedTranslations::namespacesFor('auth/sudo'))->toContain('shell')
        ->and(HostedTranslations::namespacesFor('console/dashboard'))->toContain('shell')
        ->and(HostedTranslations::namespacesFor('auth/login'))->not->toContain('shell');
});

/**
 * The setup portal has no shell and draws cbox-ui's controls: the date picker on its audit
 * log read "Pick a date", "December" and "Today" on a Danish page. It gets the words, and
 * is still not a page drawn in the shell (which is what admits Help's API in the CSP).
 */
it('ships the words of cbox-ui\'s controls to the setup portal, which draws no shell', function (): void {
    expect(HostedTranslations::namespacesFor('portal/audit-logs'))->toContain('shell');

    $translations = app(HostedTranslations::class);
    $translations->forPage('portal/audit-logs');

    expect($translations->drawsShell())->toBeFalse();

    $translations->forPage('console/dashboard');

    expect($translations->drawsShell())->toBeTrue();
});

/**
 * EVERY PAGE, BY THE LAYOUT IT IS DRAWN IN, not by a list somebody keeps.
 *
 * The catalog is chosen by the page's folder (`auth/…` are the doors, which have no shell)
 * and the layout is chosen by the page. `auth/connected-services` is an account page drawn
 * in the shell that lives in the doors' folder: it got no `shell` catalog, and its rail,
 * search field and Help button read `shell.search_or_ask_8fe8fe11`. Reading each page's
 * own `.layout` line is what finds the next one.
 */
it('ships the shell\'s words to every page whose layout draws the shell', function (): void {
    $pages = dirname(__DIR__, 3).'/resources/js/pages';
    $without = [];
    $checked = 0;

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pages, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if (! $file instanceof SplFileInfo || ! str_ends_with($file->getFilename(), '.tsx')) {
            continue;
        }

        if (preg_match('/\.layout = .*<(AccountLayout|ConsoleLayout|TenantConsoleLayout)\b/', (string) file_get_contents($file->getPathname())) !== 1) {
            continue;
        }

        $component = substr($file->getPathname(), strlen($pages) + 1, -4);
        $checked++;

        if (! in_array('shell', HostedTranslations::namespacesFor($component), true)) {
            $without[] = $component;
        }
    }

    expect($checked)->toBeGreaterThan(100)
        ->and($without)->toBe([]);
});

it('keeps the shell\'s placeholders in every language', function (string $locale): void {
    $english = require lang_path('en/shell.php');
    $lines = require lang_path("{$locale}/shell.php");
    $placeholders = static function (string $line): array {
        preg_match_all('/\{\w+\}/', $line, $found);
        $names = $found[0];
        sort($names);

        return $names;
    };

    expect(array_keys($lines))->toBe(array_keys($english));

    foreach ($english as $key => $line) {
        expect($placeholders($lines[$key]))->toBe($placeholders($line), "{$locale}: {$key}");
    }
})->with(fn (): array => array_values(array_filter(
    array_map('basename', glob(dirname(__DIR__, 3).'/lang/*', GLOB_ONLYDIR) ?: []),
    static fn (string $locale): bool => $locale !== 'en',
)));

it('speaks Danish in the shell of a Danish page', function (): void {
    $lines = require lang_path('da/shell.php');

    expect($lines)->toContain('Konto og præferencer', 'Skift app', 'Log ud');
});
