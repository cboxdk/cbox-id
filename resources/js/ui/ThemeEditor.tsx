import { useTranslator as usePublicTranslator } from '@/i18n';
import { useTranslator as useConsoleTranslator } from '@/i18n';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
    type FontStacks,
    HEX,
    type Theme,
    type ThemeCatalogue,
    type ThemeMode,
    exportedCss,
    fontLabel,
    radiusLabel,
    readout,
    themeVars,
} from '@/lib/appearance';
import type { HelpContent } from '@/types';
import { Badge } from './Badge';
import { Button } from './Button';
import { Icon } from './Icon';
import { Input } from './Input';
import { PageHeader } from './PageHeader';

export interface ThemeEditorProps {
    /** The theme as stored. The editor works on a copy, reported through `onChange`. */
    value: Theme;
    presets: ThemeCatalogue;
    fonts: FontStacks;
    radii: string[];
    /** The tenant base domain the preview's address hangs off; null shows this host. */
    baseDomain?: string | null;
    help?: HelpContent;
    title?: React.ReactNode;
    description?: React.ReactNode;
    /** Which thing is being themed, for the sentence under the preview. */
    scope?: 'environment' | 'organization';
    /** The server's refusal, if the last save was rejected for contrast. */
    error?: string | null;
    /** The server's refusal of an image, per image. */
    imageErrors?: Partial<Record<ImageKind, string>>;
    /** Each face's own name, from `ThemeFont::labels()`. */
    fontLabels?: Record<string, string>;
    /**
     * A remote logo URL saved before logos became uploads — no longer drawn anywhere. The
     * editor asks for an upload until one is made (or the logo is removed).
     */
    remoteLogoIgnored?: boolean;
    /** Whether this install can store images at all (the white-label module). */
    imagesAccepted?: boolean;
    /**
     * Every edit, as it happens: the draft theme and the images that CHANGED — a data URI
     * to store, null to remove. An image the administrator did not touch is absent, so
     * saving the colours never re-uploads it.
     *
     * The editor has no Save of its own. It had one, in the page header, while the name &
     * email panel below it had another — and a logo chosen here was discarded by whoever
     * pressed the one nearer to them. The page that holds the editor saves everything on
     * it at once, from a bar that appears where the change was made.
     */
    onChange: (theme: Theme, images: ImageChanges) => void;
}

export type ImageKind = 'logo' | 'favicon';

/** Stable defaults: an object literal as a default prop is a new object every render. */
const NO_IMAGE_ERRORS: Partial<Record<ImageKind, string>> = {};
const NO_FONT_LABELS: Record<string, string> = {};
export type ImageChanges = Partial<Record<ImageKind, string | null>>;

/**
 * The twin of `App\Platform\Appearance\BrandImage`: what the server will accept, checked
 * here first so a wrong file is refused in the dialog rather than after an upload. The
 * server checks the BYTES again — this is a courtesy, not the rule.
 */
const IMAGE_RULES: Record<ImageKind, { maxBytes: number; types: string[]; formats: string }> = {
    logo: {
        maxBytes: 1024 * 1024,
        types: ['image/png', 'image/jpeg', 'image/webp'],
        formats: 'PNG / JPEG / WebP',
    },
    favicon: {
        maxBytes: 256 * 1024,
        types: ['image/png', 'image/webp', 'image/x-icon', 'image/vnd.microsoft.icon'],
        formats: 'PNG / ICO / WebP',
    },
};

/**
 * THE HOSTED SIGN-IN THEME EDITOR — presets, colours, corners and type, against a live
 * preview of the page being themed.
 *
 * Editing and previewing are entirely client-side, and that is the point: a theme picker
 * that round-trips per keystroke is a theme picker nobody explores. The server is asked
 * once, on Save, and it is the server that refuses an unreadable palette — see
 * `AppearanceController` for why that refusal is a refusal and not a warning.
 */
export function ThemeEditor({
    value,
    presets,
    fonts,
    radii,
    baseDomain = null,
    help,
    title,
    description,
    scope,
    error = null,
    imageErrors = NO_IMAGE_ERRORS,
    fontLabels = NO_FONT_LABELS,
    remoteLogoIgnored = false,
    imagesAccepted = true,
    onChange,
}: ThemeEditorProps) {
    const { t: tc } = usePublicTranslator();
    const { t: consoleFinalText } = useConsoleTranslator();

    const { t: consoleText } = useConsoleTranslator();
    const { rich: consoleRich } = useConsoleTranslator();
    const { t: consoleT } = useConsoleTranslator();
    const [draft, setDraft] = useState<Theme>(value);
    const [images, setImages] = useState<ImageChanges>({});

    // Reported after every edit — and once on mount, so the page's idea of the draft is
    // the editor's own from the first frame (after a Discard, too). `onChange` is expected
    // to be stable; a new one every render only reports the same draft again.
    useEffect(() => onChange(draft, images), [draft, images, onChange]);

    const pickImage = useCallback((kind: ImageKind, next: string | null) => {
        setImages((current) => ({ ...current, [kind]: next }));
        setDraft((current) => ({ ...current, [kind]: next ?? '' }));
    }, []);

    const nameOf = (font: string): string => fontLabels[font] ?? fontLabel(font);
    const [mode, setMode] = useState<'light' | 'dark'>('light');
    const [copied, setCopied] = useState<'css' | 'json' | ''>('');
    const copyTimer = useRef<ReturnType<typeof setTimeout>>(undefined);

    useEffect(() => () => clearTimeout(copyTimer.current), []);

    const m = draft[mode];
    const aa = useMemo(() => readout(m), [m]);
    const vars = useMemo(() => themeVars(draft, mode, fonts), [draft, mode, fonts]);

    const applyPreset = useCallback(
        (id: string) => {
            const preset = presets[id];

            if (preset === undefined) {
                return;
            }

            setDraft((current) => ({
                ...current,
                preset: id,
                radius: preset.radius,
                font: preset.font,
                light: { ...preset.light },
                dark: { ...preset.dark },
            }));
        },
        [presets],
    );

    const setColor = useCallback(
        (token: keyof ThemeMode, next: string) => {
            if (!HEX.test(next)) {
                return;
            }

            setDraft((current) => ({
                ...current,
                [mode]: { ...current[mode], [token]: next.toLowerCase() },
            }));
        },
        [mode],
    );

    const copy = useCallback(
        (kind: 'css' | 'json') => {
            const text =
                kind === 'json' ? JSON.stringify(draft, null, 2) : exportedCss(draft, fonts);

            // `?.` because the clipboard API is absent entirely outside a secure context,
            // which is exactly where a self-hosted install over plain http lands.
            const write = navigator.clipboard?.writeText(text);

            if (write === undefined) {
                return;
            }

            write
                .then(() => {
                    setCopied(kind);
                    clearTimeout(copyTimer.current);
                    copyTimer.current = setTimeout(() => setCopied(''), 1500);
                })
                .catch(() => {});
        },
        [draft, fonts],
    );

    const slug = (draft.name || 'your-app')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');
    const host =
        baseDomain !== null && baseDomain !== ''
            ? `${slug}.${baseDomain}`
            : typeof window === 'undefined'
              ? slug
              : window.location.host;

    return (
        <div>
            <PageHeader title={title} help={help} description={description} />

            {/*
                The server's refusal, shown where the person who caused it is looking.
                An unreadable palette is rejected rather than warned about: the people who
                cannot then read the sign-in page are not the administrator choosing the
                colours, they are that organization's users.
            */}
            {error !== null && (
                <p
                    className="mt-6 rounded-lg px-3 py-2 text-sm"
                    style={{
                        background: 'var(--destructive-soft)',
                        color: 'var(--destructive)',
                    }}
                    role="alert"
                >
                    {error}
                </p>
            )}

            {/*
                THE OLD REMOTE LOGO. It was an https URL drawn as-is on the sign-in page,
                which made it a beacon: every visitor's browser reported to whoever hosted
                the image. It is no longer drawn, and the page says so here — the one place
                the administrator can fix it — instead of leaving them to find their own
                sign-in page suddenly logo-less.
            */}
            {remoteLogoIgnored && images.logo === undefined && (
                <output
                    className="mt-6 rounded-lg px-3.5 py-3 text-sm flex items-start gap-2.5"
                    style={{
                        background: 'var(--warning-soft)',
                        color: 'var(--warning-strong)',
                        border: '1px solid color-mix(in srgb, var(--warning) 35%, transparent)',
                    }}
                >
                    <Icon name="warning" className="w-4 h-4 mt-0.5 shrink-0" />
                    <span>
                        {consoleRich(
                            'console._part1_a_logo_linked_from_another_site_told_that_site_a_dcac9b85',
                            {
                                part1: (
                                    <b>
                                        {consoleT(
                                            'console.upload_your_logo_remote_logo_urls_are_no_longer_shown_8077b388',
                                        )}
                                    </b>
                                ),
                                part2: <i>{consoleT('console.logo_favicon_13a23ce8')}</i>,
                            },
                        )}
                    </span>
                </output>
            )}

            <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,360px)_1fr] items-start">
                <div className="space-y-5 lg:sticky lg:top-6">
                    <section className="card p-4">
                        <p className="idc-nav-group mb-3">{consoleT('console.presets_954f93fe')}</p>
                        <div className="grid grid-cols-2 gap-2">
                            {Object.entries(presets).map(([id, preset]) => (
                                <button
                                    key={id}
                                    type="button"
                                    onClick={() => applyPreset(id)}
                                    aria-pressed={draft.preset === id}
                                    // Named explicitly: the swatch beside the label is
                                    // aria-hidden, so without this the button's name is
                                    // whatever survives of the visible text.
                                    aria-label={consoleFinalText('console._part1_preset_5d1debef', {
                                        part1: preset.label,
                                    })}
                                    className="group flex items-center gap-2.5 rounded-lg border p-2 text-left transition"
                                    style={
                                        draft.preset === id
                                            ? {
                                                  borderColor: 'var(--accent)',
                                                  boxShadow: '0 0 0 1px var(--accent)',
                                              }
                                            : { borderColor: 'var(--control-border)' }
                                    }
                                >
                                    <span
                                        className="grid grid-cols-2 grid-rows-2 w-8 h-8 rounded-md overflow-hidden shrink-0"
                                        style={{ border: '1px solid var(--border)' }}
                                        aria-hidden="true"
                                    >
                                        <span style={{ background: preset.light.background }} />
                                        <span style={{ background: preset.light.primary }} />
                                        <span style={{ background: preset.dark.background }} />
                                        <span style={{ background: preset.dark.primary }} />
                                    </span>
                                    <span className="min-w-0">
                                        <span className="block text-[13px] font-medium truncate">
                                            {preset.label}
                                        </span>
                                        <span
                                            className="block text-[11px] break-words"
                                            style={{ color: 'var(--muted-foreground)' }}
                                        >
                                            {radiusLabel(preset.radius)} · {nameOf(preset.font)}
                                        </span>
                                    </span>
                                </button>
                            ))}
                        </div>
                    </section>

                    <section className="card p-4">
                        <div className="flex items-center justify-between mb-3">
                            <p className="idc-nav-group" style={{ margin: 0 }}>
                                {consoleT('console.colours_88f20221')}
                            </p>
                            <fieldset
                                className="inline-flex rounded-lg p-0.5"
                                style={{
                                    background: 'var(--secondary)',
                                    border: 0,
                                    padding: '2px',
                                }}
                            >
                                <legend className="sr-only">
                                    {consoleT('console.which_mode_to_edit_1359ffa8')}
                                </legend>
                                {(['light', 'dark'] as const).map((candidate) => (
                                    <button
                                        key={candidate}
                                        type="button"
                                        onClick={() => setMode(candidate)}
                                        aria-pressed={mode === candidate}
                                        className="cbx-theme-seg px-2.5 py-1 rounded-md text-[12px] font-medium transition"
                                        style={
                                            mode === candidate
                                                ? {
                                                      background: 'var(--card)',
                                                      boxShadow: 'var(--shadow-sm)',
                                                  }
                                                : { color: 'var(--muted-foreground)' }
                                        }
                                    >
                                        {candidate === 'light'
                                            ? consoleT('console.light_dbcd5e7b')
                                            : consoleT('console.dark_60acc53f')}
                                    </button>
                                ))}
                            </fieldset>
                        </div>

                        <div className="space-y-2.5">
                            {(['primary', 'background', 'foreground', 'muted'] as const).map(
                                (token) => (
                                    <ColorRow
                                        key={token}
                                        token={token}
                                        value={m[token]}
                                        onChange={(next) => setColor(token, next)}
                                    />
                                ),
                            )}
                        </div>

                        <div
                            className="mt-3 flex items-center justify-between rounded-lg px-3 py-2"
                            style={{ background: 'var(--secondary)' }}
                        >
                            <span
                                className="text-[12px]"
                                style={{ color: 'var(--muted-foreground)' }}
                            >
                                {consoleT('console.contrast_primary_background_138e6edf')}
                            </span>
                            <span className="inline-flex items-center gap-1.5 text-[12px] font-semibold">
                                <span className="mono">{aa.ratio}:1</span>
                                <Badge tone={aa.pass ? 'success' : 'warn'}>{aa.level}</Badge>
                            </span>
                        </div>
                    </section>

                    <section className="card p-4 space-y-4">
                        <div>
                            <p className="idc-nav-group mb-2">
                                {consoleT('console.corners_1d3cc47e')}
                            </p>
                            <fieldset
                                className="flex flex-wrap gap-1.5"
                                style={{ border: 0, padding: 0 }}
                            >
                                <legend className="sr-only">
                                    {consoleT('console.corners_1d3cc47e')}
                                </legend>
                                {radii.map((radius) => (
                                    <button
                                        key={radius}
                                        type="button"
                                        onClick={() =>
                                            setDraft((current) => ({ ...current, radius }))
                                        }
                                        aria-pressed={draft.radius === radius}
                                        className="cbx-theme-pick px-2.5 py-1 rounded-md text-center text-[12px] font-medium transition border"
                                        style={
                                            draft.radius === radius
                                                ? {
                                                      borderColor: 'var(--accent)',
                                                      color: 'var(--accent-strong)',
                                                      background: 'var(--accent-soft)',
                                                  }
                                                : {
                                                      borderColor: 'var(--control-border)',
                                                      color: 'var(--muted-foreground)',
                                                  }
                                        }
                                    >
                                        {radiusLabel(radius)}
                                    </button>
                                ))}
                            </fieldset>
                        </div>

                        <div>
                            <p className="idc-nav-group mb-2">
                                {consoleT('console.typeface_3a8c1076')}
                            </p>
                            {/*
                                Each option is drawn IN its face, so the choice is made by
                                looking rather than by reading a name. Every face is
                                self-hosted (public/fonts), so what this button shows is what
                                a visitor's browser will draw, on any operating system.
                            */}
                            <fieldset
                                className="grid grid-cols-2 gap-1.5"
                                style={{ border: 0, padding: 0 }}
                            >
                                <legend className="sr-only">
                                    {consoleT('console.typeface_3a8c1076')}
                                </legend>
                                {Object.entries(fonts).map(([key, stack]) => (
                                    <button
                                        key={key}
                                        type="button"
                                        onClick={() =>
                                            setDraft((current) => ({ ...current, font: key }))
                                        }
                                        aria-pressed={draft.font === key}
                                        className="cbx-theme-pick flex items-center gap-2 px-2.5 py-2 rounded-lg text-[13px] font-medium transition border text-left"
                                        style={{
                                            fontFamily: stack,
                                            ...(draft.font === key
                                                ? {
                                                      borderColor: 'var(--accent)',
                                                      background: 'var(--accent-soft)',
                                                  }
                                                : { borderColor: 'var(--control-border)' }),
                                        }}
                                    >
                                        <span
                                            aria-hidden="true"
                                            className="text-[17px] leading-none"
                                        >
                                            {consoleT('console.aa_81acaafb')}
                                        </span>
                                        <span className="min-w-0 break-words">{nameOf(key)}</span>
                                    </button>
                                ))}
                            </fieldset>
                        </div>
                    </section>

                    {/*
                        UPLOADS, NOT URLS. An image on the sign-in page is fetched by every
                        visitor, so it is stored here and served by this application — a URL
                        to somebody else's server would tell that server who they all are.
                    */}
                    <section className="card p-4 space-y-4" aria-labelledby="theme-images">
                        <p id="theme-images" className="idc-nav-group" style={{ margin: 0 }}>
                            {consoleT('console.logo_favicon_13a23ce8')}
                        </p>
                        {imagesAccepted ? (
                            <>
                                <ImagePicker
                                    kind="logo"
                                    label={consoleT('console.logo_d707dc2f')}
                                    hint={consoleT(
                                        'console.shown_above_the_sign_in_form_and_in_emails_png_jpeg_or_a92637fe',
                                    )}
                                    value={draft.logo}
                                    error={imageErrors.logo}
                                    onChange={(next) => pickImage('logo', next)}
                                />
                                <ImagePicker
                                    kind="favicon"
                                    label={consoleT('console.favicon_42955289')}
                                    hint={consoleT(
                                        'console.the_browser_tab_icon_on_your_sign_in_pages_a_square_png_04f6f405',
                                    )}
                                    value={draft.favicon}
                                    error={imageErrors.favicon}
                                    onChange={(next) => pickImage('favicon', next)}
                                />
                            </>
                        ) : (
                            <p className="text-[13px]" style={{ color: 'var(--muted-foreground)' }}>
                                {consoleT(
                                    'console.image_uploads_need_the_white_label_module_which_is_not_4c170783',
                                )}
                            </p>
                        )}
                    </section>

                    <section className="card p-4">
                        <p className="idc-nav-group mb-3">
                            {consoleT('console.export_reset_28cd7936')}
                        </p>
                        <div className="grid grid-cols-2 gap-2">
                            <Button size="sm" icon="copy" onClick={() => copy('css')}>
                                {copied === 'css'
                                    ? consoleText('console.copied_8d525e5f')
                                    : consoleText('console.copy_css_cd5fa760')}
                            </Button>
                            <Button size="sm" icon="copy" onClick={() => copy('json')}>
                                {copied === 'json'
                                    ? consoleText('console.copied_8d525e5f')
                                    : consoleText('console.copy_json_7708c6e2')}
                            </Button>
                        </div>
                        <Button
                            size="sm"
                            icon="refresh"
                            className="w-full mt-2"
                            style={{ color: 'var(--muted-foreground)' }}
                            onClick={() => applyPreset(draft.preset)}
                        >
                            {consoleRich('console.reset_to_part1_0e701612', {
                                part1: presets[draft.preset]?.label ?? draft.preset,
                            })}
                        </Button>
                    </section>
                </div>

                {/* ═══ Live preview ═══ */}
                <div className="lg:sticky lg:top-6">
                    <div className="flex items-center justify-between mb-2">
                        <p className="idc-nav-group" style={{ margin: 0 }}>
                            {consoleT('console.live_preview_f65ddc1f')}
                        </p>
                        <span className="text-[11px]" style={{ color: 'var(--faint)' }}>
                            {consoleRich('console.editing_the_part1_theme_fd4c9579', {
                                part1: mode,
                            })}
                        </span>
                    </div>

                    <div
                        className="rounded-2xl overflow-hidden"
                        style={{
                            border: '1px solid var(--border)',
                            boxShadow: 'var(--shadow-lg)',
                        }}
                    >
                        <div
                            className="flex items-center gap-2 px-3.5 h-9 shrink-0"
                            style={{
                                background: 'var(--secondary)',
                                borderBottom: '1px solid var(--border)',
                            }}
                        >
                            <span className="flex gap-1.5" aria-hidden="true">
                                <span
                                    className="w-2.5 h-2.5 rounded-full"
                                    style={{ background: '#ff5f57' }}
                                />
                                <span
                                    className="w-2.5 h-2.5 rounded-full"
                                    style={{ background: '#febc2e' }}
                                />
                                <span
                                    className="w-2.5 h-2.5 rounded-full"
                                    style={{ background: '#28c840' }}
                                />
                            </span>
                            <span
                                className="mx-auto inline-flex items-center gap-1.5 rounded-md px-3 h-5 text-[11px] mono"
                                style={{
                                    background: 'var(--card)',
                                    color: 'var(--muted-foreground)',
                                    border: '1px solid var(--border)',
                                }}
                            >
                                {consoleRich('console._part1_part2_cboxid_com_e4bea547', {
                                    part1:
                                        draft.favicon !== '' ? (
                                            <img
                                                src={draft.favicon}
                                                alt=""
                                                className="w-3 h-3 object-contain"
                                            />
                                        ) : (
                                            <Icon name="shield" className="w-3 h-3" />
                                        ),
                                    part2: host,
                                })}
                            </span>
                        </div>

                        {/*
                            A static mockup of the hosted sign-in screen, not a form: every
                            control inside is tabbable-out and the input is readonly. Exposed
                            to a screen reader it announced a second "Sign in to…" heading
                            and an unusable email field, so it is hidden and described by the
                            line above it instead.
                        */}
                        <p className="sr-only">
                            {consoleRich(
                                'console.live_preview_of_your_hosted_sign_in_screen_in_part1_mod_805f3e24',
                                {
                                    part1: consoleT(
                                        mode === 'dark'
                                            ? 'console.dark_60acc53f'
                                            : 'console.light_dbcd5e7b',
                                    ),
                                },
                            )}
                        </p>
                        <div
                            className="p-8 sm:p-12 transition-colors"
                            aria-hidden="true"
                            data-testid="appearance-preview"
                            style={{
                                ...(vars as React.CSSProperties),
                                background: m.background,
                                color: m.foreground,
                                /*
                                 * THE TYPEFACE, APPLIED. The variables above include
                                 * `--font-sans`, but setting a custom property does not
                                 * change any element's font: everything in here inherited
                                 * the COMPUTED family from <body>, which read the console's
                                 * own `--font-sans`. So the typeface buttons changed nothing
                                 * in the preview. The heading below reads `--font-display`,
                                 * which the variables now set too.
                                 */
                                fontFamily: 'var(--font-sans)',
                                minHeight: '30rem',
                            }}
                        >
                            <div className="mx-auto w-full" style={{ maxWidth: '22rem' }}>
                                {draft.logo !== '' ? (
                                    <img
                                        src={draft.logo}
                                        alt={draft.name}
                                        style={{ maxHeight: '2rem', maxWidth: '11rem' }}
                                    />
                                ) : (
                                    <div className="inline-flex items-center gap-2">
                                        <span
                                            className="grid place-items-center w-8 h-8 rounded-lg text-sm font-bold"
                                            style={{
                                                background: 'var(--accent)',
                                                color: 'var(--accent-foreground)',
                                            }}
                                        >
                                            {(draft.name || 'A').charAt(0).toUpperCase()}
                                        </span>
                                        <span className="font-semibold">
                                            {draft.name || tc('console.acme_37036cd8')}
                                        </span>
                                    </div>
                                )}

                                <div className="mt-8">
                                    <h2
                                        className="text-xl font-bold tracking-tight"
                                        style={{ fontFamily: 'var(--font-display)' }}
                                    >
                                        {consoleRich('console.sign_in_to_part1_de5fd86c', {
                                            part1: draft.name || 'Acme',
                                        })}
                                    </h2>
                                    <p
                                        className="mt-1 text-sm"
                                        style={{ color: 'var(--muted-foreground)' }}
                                    >
                                        {consoleT(
                                            'console.welcome_back_please_sign_in_to_continue_c8c5c82c',
                                        )}
                                    </p>

                                    <div className="mt-6 space-y-2.5">
                                        <span
                                            className="btn btn-secondary w-full"
                                            style={{ justifyContent: 'center' }}
                                        >
                                            {consoleRich(
                                                'console._part1_continue_with_sso_bf7d0a7c',
                                                {
                                                    part1: (
                                                        <Icon name="shield" className="w-4 h-4" />
                                                    ),
                                                },
                                            )}
                                        </span>
                                    </div>

                                    <div
                                        className="my-5 flex items-center gap-3 text-[11px] uppercase tracking-wide"
                                        style={{ color: 'var(--faint)' }}
                                    >
                                        {consoleRich('console._part1_or_part2_ee970dec', {
                                            part1: (
                                                <span
                                                    className="h-px flex-1"
                                                    style={{ background: 'var(--border)' }}
                                                />
                                            ),
                                            part2: (
                                                <span
                                                    className="h-px flex-1"
                                                    style={{ background: 'var(--border)' }}
                                                />
                                            ),
                                        })}
                                    </div>

                                    <p className="label">
                                        {consoleT('console.email_address_f2488fd4')}
                                    </p>
                                    <span className="input block">
                                        {consoleT('console.you_company_com_652740e1')}
                                    </span>
                                    <span
                                        className="btn btn-primary w-full mt-4"
                                        style={{ justifyContent: 'center' }}
                                    >
                                        {consoleT('console.continue_31fbef16')}
                                    </span>

                                    <p
                                        className="mt-6 text-center text-[13px]"
                                        style={{ color: 'var(--muted-foreground)' }}
                                    >
                                        {consoleRich(
                                            'console.don_t_have_an_account_part1_part2_e9168424',
                                            {
                                                part1: ' ',
                                                part2: (
                                                    <span
                                                        style={{
                                                            color: 'var(--accent-strong)',
                                                            fontWeight: 600,
                                                        }}
                                                    >
                                                        {consoleT('console.sign_up_5e2b8e96')}
                                                    </span>
                                                ),
                                            },
                                        )}
                                    </p>
                                </div>

                                <div
                                    className="mt-8 flex items-center gap-1.5 text-[11px]"
                                    style={{ color: 'var(--faint)' }}
                                >
                                    {consoleRich('console._part1_secured_by_cbox_id_19c3ee96', {
                                        part1: <Icon name="shield" className="w-3 h-3" />,
                                    })}
                                </div>
                            </div>
                        </div>
                    </div>

                    <p className="mt-3 text-[12px]" style={{ color: 'var(--faint)' }}>
                        {scope === 'environment'
                            ? consoleText(
                                  'console.this_is_your_environment_s_default_sign_in_an_organizat_d17d58dd',
                              )
                            : scope === 'organization'
                              ? consoleText(
                                    'console.this_overrides_your_environment_s_default_for_your_orga_41bfb686',
                                )
                              : consoleText(
                                    'console.this_is_exactly_how_your_sign_in_renders_the_preview_sh_a4878600',
                                )}
                    </p>
                </div>
            </div>
        </div>
    );
}

/**
 * One uploaded image: its thumbnail, a button that opens the file picker, and Remove.
 *
 * The file is read as a `data:` URI in the browser — that IS the preview, and it is also
 * what is sent on Save, so the server checks exactly the bytes that were shown. Nothing
 * leaves the page until Save.
 */
function ImagePicker({
    kind,
    label,
    hint,
    value,
    error,
    onChange,
}: {
    kind: ImageKind;
    label: string;
    hint: string;
    value: string;
    error?: string;
    onChange: (next: string | null) => void;
}) {
    const { t: consoleText } = useConsoleTranslator();
    const { t: consoleT } = useConsoleTranslator();
    const input = useRef<HTMLInputElement>(null);
    const [problem, setProblem] = useState<string | null>(null);
    const rules = IMAGE_RULES[kind];
    const id = `theme-${kind}`;
    const message = problem ?? error ?? null;

    const choose = (file: File | undefined): void => {
        if (file === undefined) {
            return;
        }

        if (!rules.types.includes(file.type)) {
            setProblem(
                file.type.includes('svg')
                    ? consoleT('console.image_svg_not_allowed', { formats: rules.formats })
                    : consoleT('console.image_allowed_formats', { formats: rules.formats }),
            );

            return;
        }

        if (file.size > rules.maxBytes) {
            setProblem(
                consoleT('console.image_file_too_large', {
                    limit: rules.maxBytes / 1024 >= 1024 ? '1 MB' : `${rules.maxBytes / 1024} KB`,
                }),
            );

            return;
        }

        const reader = new FileReader();
        reader.onload = () => {
            if (typeof reader.result === 'string') {
                setProblem(null);
                onChange(reader.result);
            }
        };
        reader.readAsDataURL(file);
    };

    return (
        <div>
            <p className="label" id={`${id}-label`}>
                {label}
            </p>
            <div className="flex items-center gap-3">
                <span
                    className="grid place-items-center rounded-lg shrink-0 overflow-hidden"
                    style={{
                        width: kind === 'logo' ? '5.5rem' : '2.5rem',
                        height: '2.5rem',
                        border: '1px solid var(--border)',
                        background: 'var(--secondary)',
                    }}
                >
                    {value !== '' ? (
                        <img
                            src={value}
                            alt={label}
                            className="max-w-full max-h-full object-contain"
                        />
                    ) : (
                        <Icon name="image" className="w-4 h-4" style={{ color: 'var(--faint)' }} />
                    )}
                </span>
                <div className="flex flex-wrap gap-1.5">
                    <Button
                        size="sm"
                        icon="upload"
                        aria-describedby={`${id}-hint`}
                        onClick={() => input.current?.click()}
                    >
                        {value !== ''
                            ? consoleText('console.replace_95e15439')
                            : consoleText('console.upload_865e89de')}
                    </Button>
                    {value !== '' && (
                        <Button
                            size="sm"
                            style={{ color: 'var(--muted-foreground)' }}
                            onClick={() => {
                                setProblem(null);
                                onChange(null);
                            }}
                        >
                            {consoleT('console.remove_c3812fc4')}
                        </Button>
                    )}
                </div>
                <input
                    ref={input}
                    id={id}
                    type="file"
                    className="sr-only"
                    tabIndex={-1}
                    aria-labelledby={`${id}-label`}
                    accept={rules.types.join(',')}
                    onChange={(event) => {
                        choose(event.target.files?.[0]);
                        // Cleared so choosing the same file again after a Remove still fires.
                        event.target.value = '';
                    }}
                />
            </div>
            <p id={`${id}-hint`} className="mt-1.5 text-[12px]" style={{ color: 'var(--faint)' }}>
                {hint}
            </p>
            {message !== null && (
                <p className="field-error mt-1" role="alert">
                    {message}
                </p>
            )}
        </div>
    );
}

/**
 * One colour: a swatch that opens the native picker, and the hex beside it.
 *
 * The text field holds its own draft. Committing on every keystroke would reject "#0e" as
 * an invalid hex and snap the value back while somebody was still typing it.
 */
function ColorRow({
    token,
    value,
    onChange,
}: {
    token: keyof ThemeMode;
    value: string;
    onChange: (next: string) => void;
}) {
    const { t: consoleFinalText } = useConsoleTranslator();
    const name = {
        primary: consoleFinalText('console.primary_efe10c80'),
        background: consoleFinalText('console.theme_colour_background'),
        foreground: consoleFinalText('console.theme_colour_foreground'),
        muted: consoleFinalText('console.theme_colour_muted'),
    }[token];

    const [typed, setTyped] = useState(value);
    const [committed, setCommitted] = useState(value);

    // Adjusted DURING RENDER rather than in an effect, which is React's own idiom for
    // "this state derives from a prop": an effect would paint the stale hex for one frame
    // every time a preset changes all four colours at once.
    if (value !== committed) {
        setCommitted(value);
        setTyped(value);
    }

    return (
        <div className="flex items-center gap-3">
            <label className="flex items-center self-stretch gap-2.5 flex-1 min-w-0 cursor-pointer">
                <span
                    className="relative w-8 h-8 rounded-lg shrink-0 overflow-hidden"
                    style={{ border: '1px solid var(--border)' }}
                >
                    <span className="absolute inset-0" style={{ background: value }} />
                    <input
                        type="color"
                        className="absolute inset-0 opacity-0 cursor-pointer"
                        aria-label={consoleFinalText('console._part1_colour_21d2f91e', {
                            part1: name,
                        })}
                        value={value}
                        onChange={(event) => onChange(event.target.value.toLowerCase())}
                    />
                </span>
                <span className="text-[13px]">{name}</span>
            </label>

            <Input
                className="cbx-theme-hex mono"
                spellCheck={false}
                aria-label={consoleFinalText('console._part1_hex_ac7233c8', { part1: name })}
                value={typed}
                onChange={(event) => {
                    setTyped(event.target.value);
                    onChange(event.target.value);
                }}
                onBlur={() => setTyped(value)}
            />
        </div>
    );
}
