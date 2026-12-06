import type { ShellAppFavorites } from '@cboxdk/cbox-ui';
import { useCallback, useEffect, useRef, useState } from 'react';

/** `App\Http\Controllers\AppFavoritesController`'s answer. */
type Favorites = { version: number; favorites: string[] };

const URL = '/switch-app/favorites';

function request(init: RequestInit = {}): Promise<Response> {
    return fetch(URL, {
        credentials: 'same-origin',
        cache: 'no-store',
        ...init,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN':
                document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
        },
    });
}

/**
 * Switch app's favourites, kept in Cbox ID's shared `app_switcher` property (`favorites`), so
 * they are the same in every Cbox app. Undefined until they are read, and when they cannot be:
 * the switcher then shows no stars rather than stars that do not save.
 */
export function useAppFavorites(userId: string | null): ShellAppFavorites | undefined {
    // Whose favourites these are, so another person's never show after a switch.
    const [read, setRead] = useState<{ userId: string; favorites: Favorites } | null>(null);
    const current = read !== null && read.userId === userId ? read.favorites : null;
    const latest = useRef<Favorites | null>(null);

    useEffect(() => {
        latest.current = current;
    }, [current]);

    useEffect(() => {
        if (userId === null) {
            return;
        }

        let live = true;

        request()
            .then(async (response) => (response.ok ? ((await response.json()) as Favorites) : null))
            .then((next) => {
                if (live && next !== null) {
                    setRead({ userId, favorites: next });
                }
            })
            .catch(() => undefined);

        return () => {
            live = false;
        };
    }, [userId]);

    const onChange = useCallback(
        (favorites: string[]) => {
            const before = latest.current;

            if (before === null || userId === null) {
                return;
            }

            const show = (next: Favorites) => setRead({ userId, favorites: next });

            // Shown at once; the saved answer replaces it, and a refusal puts the old list back.
            show({ ...before, favorites });

            const save = (version: number): Promise<Response> =>
                request({ method: 'PUT', body: JSON.stringify({ version, favorites }) });

            void (async () => {
                let response = await save(before.version);

                if (response.status === 409) {
                    // Another device or app saved first: take its version, keep this choice.
                    const fresh = await request();

                    if (fresh.ok) {
                        response = await save(((await fresh.json()) as Favorites).version);
                    }
                }

                if (!response.ok) {
                    throw new Error('not saved');
                }

                show((await response.json()) as Favorites);
            })().catch(() => show(before));
        },
        [userId],
    );

    return current === null ? undefined : { keys: current.favorites, onChange };
}
