import { type RefObject, useEffect, useRef } from 'react';

/**
 * Tells a sideways-scrolling row which of its edges hide more: `data-more-start` and
 * `data-more-end`, which `.cbx-scroll-x` turns into a fade (resources/css/app.css).
 *
 * WHY A FADE. A table or a row of tabs wider than a phone was cut off at the edge like a
 * finished thing: the audit log showed two of its five columns and nothing said there were
 * three more, with the time of each entry among them. A fade is the cue that the row goes
 * on, and it is absent exactly when nothing is hidden, so a row that fits looks as before.
 *
 * Attributes rather than state, so scrolling paints without rendering React.
 */
export function useScrollEdges<T extends HTMLElement>(): RefObject<T | null> {
    const ref = useRef<T>(null);

    useEffect(() => {
        const element = ref.current;

        if (element === null) {
            return;
        }

        const update = (): void => {
            const hidden = element.scrollWidth - element.clientWidth;

            element.toggleAttribute('data-more-start', element.scrollLeft > 1);
            element.toggleAttribute('data-more-end', element.scrollLeft < hidden - 1);
        };

        update();
        element.addEventListener('scroll', update, { passive: true });

        // The row's own width changes with the window; its content's with the data.
        const observer = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(update);

        observer?.observe(element);

        for (const child of element.children) {
            observer?.observe(child);
        }

        return () => {
            element.removeEventListener('scroll', update);
            observer?.disconnect();
        };
    }, []);

    return ref;
}
