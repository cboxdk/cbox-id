<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\AccountDeletionController;
use App\Http\Controllers\PageController;
use App\Platform\ConsoleSignIn\ConsoleSignIn;
use App\Platform\OAuth\AppSignIns;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * "YOU'RE SIGNED OUT" — where every sign-out lands, on every host.
 *
 * It used to be a sign-in door. The account console sent people to `/login`, which is
 * harmless; an environment's admin console sent them to `admin.login`, which is its GATE —
 * and the gate's job is to get a signed-out administrator back in, so it bounced them to
 * the account host's open-environment door, which minted a handoff and put them straight
 * back in the console they had just left. A page that does nothing is the only landing
 * that cannot re-enter anything by itself. The Sign in button is there for when they mean
 * it.
 *
 * Rendered for anybody, signed in or not, and never redirects: a page that sent a
 * signed-in visitor on to a console would be the same bug one hop later.
 */
final readonly class SignedOutController extends PageController
{
    /** Signed out of an environment's admin console: "Sign in" goes back through its gate. */
    public const FROM_CONSOLE = 'console';

    /**
     * Flashed by {@see AccountDeletionController} once the account is
     * erased: the page then says the account is gone, not merely signed out. A flash and not
     * a query parameter, so no link can tell somebody their account was deleted.
     */
    public const ACCOUNT_DELETED = 'signed_out.account_deleted';

    /**
     * End the request that signed somebody out: here, on this same host, with the
     * browser's page history cleared, so Back cannot redraw a console page the server
     * would now refuse.
     *
     * @param  bool  $fromConsole  whether what ended was an environment admin console session
     */
    public static function landing(bool $fromConsole): RedirectResponse
    {
        Inertia::clearHistory();

        return redirect()->route('signed-out', $fromConsole ? ['from' => self::FROM_CONSOLE] : [])
            ->withHeaders(['Cache-Control' => 'no-store', 'Pragma' => 'no-cache']);
    }

    public function show(Request $request): Response
    {
        // Everybody signs in on this host's own page — the environment consoles too, which
        // live on the app host now and sign in there.
        // In login-host mode the console's sign-in is its door to the login host.
        $door = app(ConsoleSignIn::class);
        $signIn = $door->active($request) ? $door->startUrl() : route('login');

        $deleted = $request->session()->get(self::ACCOUNT_DELETED);
        $deleted = is_array($deleted) ? $deleted : null;

        $response = $this->page('auth/signed-out', __($deleted !== null ? 'auth.signed_out.deleted_title' : 'auth.signed_out.title'), [
            'signInUrl' => $signIn,
            'accountDeleted' => $deleted !== null,
            // Signed out from an app ({@see \App\Http\Controllers\HostedEndSessionController}):
            // the way back to it. Only an app the environment's administrators registered,
            // and only its own home, so the address of this page can send nobody anywhere.
            // After a deletion, the app that sent the person to delete it, validated then.
            'backToApp' => $this->backToApp($request) ?? $this->backAfterDeletion($deleted),
        ])->toResponse($request);

        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }

    /**
     * @param  array<mixed>|null  $deleted
     * @return array{url: string, label: string}|null
     */
    private function backAfterDeletion(?array $deleted): ?array
    {
        $back = $deleted['back'] ?? null;

        return is_array($back) && is_string($back['url'] ?? null) && is_string($back['label'] ?? null)
            ? ['url' => $back['url'], 'label' => __('oauth.failure.back', ['name' => $back['label']])]
            : null;
    }

    /** @return array{url: string, label: string}|null */
    private function backToApp(Request $request): ?array
    {
        $app = app(AppSignIns::class)->named($request->query(AppSignIns::PARAMETER), environmentWide: true);

        return $app?->homeUrl === null
            ? null
            : ['url' => $app->homeUrl, 'label' => __('oauth.failure.back', ['name' => $app->clientName])];
    }
}
