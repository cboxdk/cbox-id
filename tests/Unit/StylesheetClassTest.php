<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/**
 * A class name that exists in a view and in no stylesheet renders as nothing at all —
 * silently, and only on the screen that uses it.
 *
 * `error-text` was used on four validation messages and defined nowhere. It sat on the
 * forced password-change screen, which every administratively-provisioned user is made
 * to pass through, so the message they were meant to act on rendered as ordinary body
 * text: not red, not small, not visibly an error. Nothing in the suite noticed, because
 * a missing class is not a PHP error, not an HTTP error, and not an accessibility
 * violation an axe run can see.
 *
 * This checks only the project's own `cbx-`/design-system classes, not Tailwind's
 * utilities — Tailwind generates those on demand, so a utility absent from the built CSS
 * means it is unused, not undefined.
 */
it('defines every design-system class the views use', function (): void {
    $css = (string) file_get_contents(__DIR__.'/../../resources/css/app.css');

    /** @var array<string, list<string>> $undefined  class => the files using it */
    $undefined = [];

    $roots = [__DIR__.'/../../resources/views', __DIR__.'/../../modules'];

    foreach ($roots as $root) {
        if (! is_dir($root)) {
            continue;
        }

        foreach (Finder::create()->files()->in($root)->name('*.blade.php') as $file) {
            $source = (string) file_get_contents((string) $file->getRealPath());

            preg_match_all('/class="([^"]*)"/', $source, $matches);

            foreach ($matches[1] as $attribute) {
                foreach (preg_split('/\s+/', $attribute) ?: [] as $class) {
                    // The project's own vocabulary: the cbx- prefix, plus the handful of
                    // unprefixed component classes the stylesheet defines.
                    $own = str_starts_with($class, 'cbx-')
                        || in_array($class, ['field-error', 'error-text', 'label', 'input', 'select', 'badge', 'card', 'btn'], true);

                    if (! $own || $class === '') {
                        continue;
                    }

                    if (! str_contains($css, '.'.$class)) {
                        $undefined[$class][] = str_replace([__DIR__.'/../../', 'resources/views/'], '', (string) $file->getRealPath());
                    }
                }
            }
        }
    }

    $report = implode('; ', array_map(
        static fn (string $class, array $files): string => $class.' ('.$files[0].(count($files) > 1 ? ' +'.(count($files) - 1) : '').')',
        array_keys($undefined),
        $undefined,
    ));

    expect(array_keys($undefined))->toBe([], 'used in a view, defined in no stylesheet: '.$report);
});

/**
 * iOS zooms the viewport when a focused control's text is under 16px, and does not zoom
 * back out. The sign-in field carries `autofocus`, so this fired on load: the page
 * arrived magnified and shifted, with the form running off the right edge, before anyone
 * had touched it.
 *
 * The rule is easy to lose. It is one media query at the end of a 1000-line stylesheet,
 * it changes nothing any desktop reviewer can see, and the obvious "fix" if it goes
 * missing again is `maximum-scale=1` on the viewport meta — which works by taking
 * pinch-zoom away from everyone (WCAG 2.2 1.4.4), on the one page where someone most
 * needs to magnify a password field.
 *
 * So this asserts both halves: the sizing is there, and the meta tag has not been
 * "fixed" the other way.
 */
it('sizes touch controls at the threshold that stops iOS zooming, without disabling zoom', function (): void {
    $css = (string) file_get_contents(__DIR__.'/../../resources/css/app.css');

    expect($css)->toMatch('/@media\s*\(pointer:\s*coarse\)/');

    // The declarations inside that block, whatever else it grows to contain.
    preg_match('/@media\s*\(pointer:\s*coarse\)\s*\{(.+?)\n\}/s', $css, $block);

    $declarations = $block[1] ?? '';

    // `toContain` is variadic — a second argument is another needle, not a message — so
    // the reason lives on `toBeTrue` instead, where it is actually printed.
    expect(str_contains($declarations, 'font-size: 16px'))
        ->toBeTrue('a control under 16px still zooms the page on iOS');

    expect($declarations)
        ->toContain('textarea')
        ->toContain('select')
        // Element selectors, not `.input`: the trigger is the control, so a bare
        // <input> in a plugin view has to be covered too.
        ->toMatch('/(^|[\s,])input:not/');

    foreach (Finder::create()->files()->in(__DIR__.'/../../resources/views')->name('*.blade.php') as $file) {
        $source = (string) file_get_contents((string) $file->getRealPath());

        if (! str_contains($source, 'name="viewport"')) {
            continue;
        }

        $disablesZoom = str_contains($source, 'maximum-scale') || str_contains($source, 'user-scalable');

        expect($disablesZoom)
            ->toBeFalse($file->getFilename().' disables pinch zoom (WCAG 2.2 1.4.4)');
    }
});

/**
 * The type-to-confirm field has to be completable on a phone.
 *
 * iOS capitalises the first letter of a text field and autocorrects it unless told not
 * to, so a required token like `grace@acme.test` is typed as `Grace@acme.test` and an
 * exact comparison can never succeed. The confirm dialog gates roughly twenty-five
 * destructive actions across the console; without these attributes none of them can be
 * completed from a phone, and the only signal was a button that stayed disabled.
 *
 * Asserted on the source rather than in a browser because the failure is a mobile
 * keyboard behaviour no headless engine reproduces — the attribute is the whole fix, so
 * the attribute is what gets guarded.
 */
it('keeps the confirm-to-delete field typable on a mobile keyboard', function (): void {
    // THE COMPONENT, not the page. There is one type-to-confirm dialog in the console and
    // every destructive action opens it, so this is the only place the attributes can be —
    // which is the argument for the primitive existing at all.
    $source = (string) file_get_contents(
        __DIR__.'/../../resources/js/ui/ConfirmDelete.tsx'
    );

    expect(str_contains($source, 'autoCapitalize="none"'))
        ->toBeTrue('iOS capitalises the first letter, so the exact match can never succeed');

    expect(str_contains($source, 'autoCorrect="off"'))
        ->toBeTrue('autocorrect rewrites the token as the person types it');

    expect(str_contains($source, 'spellCheck={false}'))
        ->toBeTrue('a red squiggle under a resource name reads as an error the person made');

    // A disabled button that explains nothing is the other half of the bug: the keyboard
    // rewrote the token, the button stayed grey, and nothing said why.
    expect($source)->toContain('aria-describedby');
});

/**
 * A panel header must stack before it squeezes.
 *
 * `.cbx-panel-header` puts the title block and the action side by side, and neither
 * child wraps — the action is `shrink-0`, so at 375px the title and its description
 * absorb the whole shortfall. The Passkeys panel rendered its description four words
 * wide beside a button at full width; measured, the description had 184px of a 343px
 * card and the button had the rest.
 *
 * The pattern is on roughly forty console pages, so this one rule is the difference
 * between the console being usable on a phone and not. Guarded because it is a single
 * media query at the end of a long stylesheet that no desktop review will ever notice
 * is missing.
 */
it('stacks the panel header instead of squeezing it on a narrow screen', function (): void {
    $css = (string) file_get_contents(__DIR__.'/../../resources/css/app.css');

    // There is more than one 640px block in this file, and only one of them is this
    // rule — so match on the block that actually names the selector rather than on the
    // first one that happens to share the breakpoint.
    preg_match_all('/@media\s*\(max-width:\s*640px\)\s*\{(.+?)\n\}/s', $css, $blocks);

    $declarations = implode("\n", array_filter(
        $blocks[1] ?? [],
        static fn (string $block): bool => str_contains($block, '.cbx-panel-header'),
    ));

    expect(str_contains($declarations, '.cbx-panel-header'))
        ->toBeTrue('the panel header has no narrow-screen rule, so its description collapses');

    expect(str_contains($declarations, 'flex-direction: column'))
        ->toBeTrue('stacking is the fix — shrinking the text is the bug');
});

/**
 * `hidden` is not overridden by every responsive display utility, and the ones it beats
 * fail silently: the element is in the DOM at every width and drawn at none of them.
 *
 * Found by looking at a page rather than by any assertion. The trusted-devices card
 * offered a deep link to whoever was reading it on the phone itself, marked
 * `hidden sm:inline` — present in the markup, present in the compiled CSS, and
 * `display:none` at 1280px, because `.hidden` lands after the `sm:inline` rule at equal
 * specificity. Every test passed. Nothing renders a page and asks whether a control can
 * actually be seen, so nothing could have caught it.
 *
 * MEASURED, NOT REASONED, in a browser against the compiled stylesheet:
 *
 *   hidden sm:block        → block        ✓
 *   hidden sm:flex         → flex         ✓
 *   hidden sm:inline-flex  → inline-flex  ✓
 *   hidden sm:inline       → none         ✗
 *   hidden sm:inline-block → none         ✗
 *   hidden md:inline       → none         ✗
 *
 * So the two that lose are `inline` and `inline-block`, at any breakpoint. This refuses
 * them by name rather than trying to model Tailwind's emission order — if the ordering
 * ever changes, the honest response is to re-measure and rewrite this list, not to trust
 * a rule inferred from one observation.
 */
it('never hides a control behind a responsive display utility that cannot win', function (): void {
    $offenders = [];

    $root = __DIR__.'/../../';

    foreach (Finder::create()->files()->in([$root.'resources/views', $root.'modules'])->name('*.blade.php') as $file) {
        $contents = (string) file_get_contents($file->getRealPath());

        if (preg_match_all('/hidden\s+(?:sm|md|lg|xl|2xl):inline(?:-block)?(?=["\s])/', $contents, $matches) > 0) {
            $offenders[] = str_replace(realpath($root).'/', '', (string) $file->getRealPath()).': '.implode(', ', $matches[0]);
        }
    }

    expect($offenders)->toBe([], "these render as display:none at every width — use :block, :flex or :inline-flex instead:\n".implode("\n", $offenders));
});

/**
 * NO CLASS IN THE STYLESHEET THAT NOTHING WEARS.
 *
 * The port left eleven behind — `.cbx-sidebar`, `.cbx-toast`, `.cbx-flow*`,
 * `.cbx-help-panel` and the rest — all of them Alpine-era primitives whose React
 * replacements style themselves (the toast is `sonner` now, the help panel is a Radix
 * popper). One of them said so in its own comment: "that class stays until the last Volt
 * page that uses it is ported, and goes with it." The page was ported months before the
 * class was, because nothing was watching.
 *
 * Dead CSS is not just weight. It is a reader finding two ways to build the same control
 * and no way to tell which one is current — which is how `.cbx-help-panel` and
 * `.cbx-help-content` came to exist at the same time, positioned by two incompatible
 * mechanisms.
 */
// This suite does not boot the application, so `base_path()` is not available.
define('REPO', dirname(__DIR__, 2));

it('defines no cbx- class that nothing uses', function (): void {
    $css = (string) file_get_contents(REPO.'/resources/css/app.css');

    /*
     * COMMENTS FIRST, and this test caught itself on it: the note explaining why
     * `.cbx-help-panel` was removed names the class, so the sweep read its own epitaph as
     * a live selector and reported the class it had just deleted. A check that cannot tell
     * markup from prose fails on its own explanation.
     */
    $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);

    preg_match_all('/\.(cbx-[a-z0-9-]+)/', $css, $found);

    $defined = array_values(array_unique($found[1]));

    expect(count($defined))->toBeGreaterThan(50, 'the stylesheet sweep found almost no classes — did the file move?');

    /*
     * Everything that can wear one: the React tree, the two Blade documents left (the root
     * view and the error pages), and PHP — a controller may name a class in a prop.
     */
    $roots = array_filter([
        REPO.'/resources/js',
        REPO.'/resources/views',
        REPO.'/app',
        ...array_filter((array) glob(REPO.'/modules/*/resources/js'), 'is_string'),
        ...array_filter((array) glob(REPO.'/modules/*/src'), 'is_string'),
    ], 'is_dir');

    $markup = '';

    foreach ($roots as $root) {
        /** @var iterable<SplFileInfo> $files */
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($files as $file) {
            $path = (string) $file;

            // Wayfinder's generated route helpers are not markup and are gitignored.
            if (str_contains($path, '/resources/js/actions/') || str_contains($path, '/resources/js/routes/')) {
                continue;
            }

            if (preg_match('/\.(tsx|ts|php)$/', $path) === 1) {
                $markup .= (string) file_get_contents($path);
            }
        }
    }

    /*
     * …and the shell itself. CboxShell (`@cboxdk/cbox-ui`) draws the rail, the subnav and
     * the banners, so a rule here that adjusts one of those (a label that wraps in a long
     * language) is worn by the package's markup, not ours.
     */
    $shell = REPO.'/node_modules/@cboxdk/cbox-ui/dist/index.js';

    if (is_file($shell)) {
        $markup .= (string) file_get_contents($shell);
    }

    $unused = [];

    foreach ($defined as $class) {
        if (str_contains($markup, $class)) {
            continue;
        }

        /*
         * A MODIFIER MAY BE BUILT RATHER THAN WRITTEN. A component that composes
         * `cbx-thing--${size}` writes `cbx-thing--sm` in no source file and wears it
         * everywhere (the console's dialog did, until it became cbox-ui's sheet). Its
         * stem does appear, which is the signal — and requiring the stem keeps this
         * from degrading into "any class sharing a prefix with a used one is fine".
         */
        if (str_contains($class, '--') && str_contains($markup, strstr($class, '--', true).'--$')) {
            continue;
        }

        // The shell composes its banner's kind the same way: `cbx-banner-${banner.kind}`.
        $stem = (string) preg_replace('/-[a-z0-9]+$/', '', $class);

        if ($stem !== $class && str_contains($markup, $stem.'-${')) {
            continue;
        }

        $unused[] = $class;
    }

    expect($unused)->toBe([], "these classes are defined and worn by nothing:\n- ".implode("\n- ", $unused));
});
