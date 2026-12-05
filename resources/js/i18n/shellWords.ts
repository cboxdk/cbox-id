import { type CboxTranslator, interpolate } from '@cboxdk/cbox-ui';
import { useCallback } from 'react';
import { absoluteTime } from '@/lib/time';
import { useTranslator } from './index';
import { SHELL_MESSAGES } from './shell';

/**
 * cbox-ui's own words in the page's language: the shell (rail, header, account menu, ⌘K,
 * Help) and the controls it draws anywhere (the date picker's months and "Today", a
 * select's "Nothing matches."). cbox-ui asks in English, the catalogue answers
 * ({@see SHELL_MESSAGES}). A line the catalogue does not hold stays English rather than
 * showing a key.
 *
 * What a layout hands to `CboxLocalizationProvider`. The page needs the `shell` catalogue
 * for it (`HostedTranslations::namespacesFor`).
 */
export function useShellWords(): {
    locale: string;
    translate: CboxTranslator;
    formatDate: (value: string) => string;
} {
    const { t, locale } = useTranslator();

    const translate = useCallback<CboxTranslator>(
        (message, values) => {
            const key = SHELL_MESSAGES[message];

            return interpolate(key === undefined ? message : t(key), values);
        },
        [t],
    );
    const formatDate = useCallback((value: string) => absoluteTime(value, locale), [locale]);

    return { locale, translate, formatDate };
}
