<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Platform\Locale\ConsolePreferences;
use Cbox\Id\UserProperties\ValueObjects\PropertySnapshot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Switch app's favourites: the signed-in person's `favorites` in Cbox ID's shared
 * `app_switcher` property ({@see ConsolePreferences::APP_SWITCHER}), so a star set here
 * is the same in every Cbox app. `version` is the document's; a save with an older one
 * answers 409 and the switcher reads again.
 */
final class AppFavoritesController
{
    public function show(ConsolePreferences $preferences): JsonResponse
    {
        return self::answer($preferences->appSwitcher());
    }

    public function update(Request $request, ConsolePreferences $preferences): JsonResponse
    {
        $request->validate([
            'version' => ['required', 'integer', 'min:0'],
            'favorites' => ['present', 'array', 'list', 'max:50'],
            'favorites.*' => ['string', 'distinct', 'max:64'],
        ]);

        /** @var list<string> $favorites */
        $favorites = $request->input('favorites');

        try {
            return self::answer($preferences->saveFavorites($request->integer('version'), $favorites));
        } catch (ConflictHttpException) {
            return response()->json(['error' => 'version_conflict'], 409);
        }
    }

    private static function answer(PropertySnapshot $snapshot): JsonResponse
    {
        $favorites = $snapshot->data->favorites ?? [];

        return response()->json([
            'version' => $snapshot->version,
            'favorites' => is_array($favorites) ? array_values(array_filter($favorites, is_string(...))) : [],
        ])->header('Cache-Control', 'private, no-store');
    }
}
