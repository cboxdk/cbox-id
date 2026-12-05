import { useSyncExternalStore } from 'react';

/** The same cookie `App\Platform\Console\NavPin` reads for the first paint. */
const COOKIE = 'cbox-nav-pinned';
const YEAR = 60 * 60 * 24 * 365;

/**
 * ROOM FOR THE LABELLED RAIL. Under this width the rail's labels (222px) and an area's
 * list of pages (210px) leave a page 340px of an 820px tablet: a phone's width, on a
 * screen that is not one.
 */
const ROOMY = '(min-width: 1024px)';

/** What this person chose for the rail in this browser: pinned, unpinned, or nothing yet. */
export function navPinChoice(cookies: string = document.cookie): boolean | null {
    const value = cookies
        .split(';')
        .map((pair) => pair.trim().split('='))
        .find(([name]) => name === COOKIE)?.[1];

    return value === '1' ? true : value === '0' ? false : null;
}

/**
 * WHETHER THE RAIL IS DRAWN WITH ITS LABELS.
 *
 * A choice the person made holds on every width. Until they make one, the rail is pinned
 * open where there is room for it and is the strip of icons where there is not. The
 * active area's name still heads the list of pages beside it, and opening the rail (a
 * hover, a focus, the account button at its foot) shows every label and the pin.
 */
export function railPinned(choice: boolean | null, roomy: boolean): boolean {
    return choice ?? roomy;
}

/** {@link railPinned} for this window, following it as it is resized or turned. */
export function useRailPinned(): boolean {
    const roomy = useSyncExternalStore(
        (changed) => {
            const media = window.matchMedia(ROOMY);
            media.addEventListener('change', changed);

            return () => media.removeEventListener('change', changed);
        },
        () => window.matchMedia(ROOMY).matches,
    );

    return railPinned(navPinChoice(), roomy);
}

/** Records the choice, for the server's next first paint and for the document on screen. */
export function setNavPinned(pinned: boolean): void {
    const secure = location.protocol === 'https:' ? '; secure' : '';

    document.cookie = `${COOKIE}=${pinned ? '1' : '0'}; path=/; max-age=${YEAR}; samesite=lax${secure}`;
    document.documentElement.classList.toggle('cbx-nav-pinned', pinned);
}
