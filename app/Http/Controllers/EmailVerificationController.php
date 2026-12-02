<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Props\Auth\LinkConfirmationProps;
use App\Platform\OAuth\AppSignIn;
use App\Platform\OAuth\AppSignIns;
use App\Platform\PlatformAuth;
use App\Platform\SignupProvisioner;
use Cbox\Id\Identity\Contracts\EmailVerification;
use Cbox\Id\Identity\Exceptions\InvalidEmailVerification;
use Cbox\Id\Organization\Contracts\Memberships;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Confirming an address from the link mailed to it.
 *
 * TWO REQUESTS, and the first one spends nothing. Confirming used to happen on the GET, so
 * the mail scanner that fetched the link before anybody read the message was the one that
 * confirmed it — and the person who then clicked was told the link was invalid, about an
 * address that was in fact now verified. The GET renders a button; the POST verifies.
 *
 * BACK TO THE APP IT WAS FOR. An account created from an app's authorization (`prompt=create`,
 * or "Create an account" under its sign-in) went straight back to the app unconfirmed, and
 * the app asked the person to confirm their address. Confirming then left them on their
 * Cbox ID account pages — profile, security — when all they wanted was the product. The link
 * names that app ({@see AppSignIns::carry()}), and confirming sends the person to the app's
 * own sign-in, which finds the address confirmed. Only an app this environment's own
 * administrators registered ({@see AppSignIns::named()}), so the link cannot be made to send
 * anybody anywhere else.
 */
final readonly class EmailVerificationController extends PageController
{
    public function show(Request $request, string $token): Response
    {
        $app = $this->app($request);

        return $this->page('auth/confirm-email', __('auth.confirm_email.title'), [
            'confirmation' => new LinkConfirmationProps(
                heading: __('auth.confirm_email.heading'),
                lead: $app === null
                    ? __('auth.confirm_email.lead')
                    : __('auth.confirm_email.lead_for_app', ['app' => $app->clientName]),
                actionLabel: $app === null
                    ? __('auth.confirm_email.action')
                    : __('auth.confirm_email.action_for_app', ['app' => $app->clientName]),
                actionUrl: route('verification.verify.store', $app === null ? ['token' => $token] : ['token' => $token, AppSignIns::PARAMETER => $app->clientId]),
            ),
        ]);
    }

    public function verify(
        Request $request,
        string $token,
        EmailVerification $verification,
        Memberships $members,
        SignupProvisioner $provisioner,
    ): RedirectResponse|HttpResponse {
        try {
            $subjectId = $verification->verify($token);
        } catch (InvalidEmailVerification) {
            return redirect()->route('login')->with('error', __('auth.confirm_email.invalid'));
        }

        // An owner verifying their address is the moment their first environment is
        // finally stood up — self-serve signup deliberately defers it until here, so an
        // unverified (bot) signup never provisions an IdP. Idempotent: a replayed link
        // finds the environment already there and does nothing.
        $membership = $members->forUser($subjectId)->first();
        $environment = $membership === null ? null : $provisioner->releaseEnvironment($membership->organization_id, $subjectId);

        // On to the app the account was made for: its sign-in starts a new authorization,
        // which a session in this browser answers at once and another browser signs in to
        // — either way the app is told the address is confirmed. A full visit, as the app
        // is another origin an Inertia request cannot follow a redirect to.
        $home = $this->app($request)?->homeUrl;

        if ($home !== null) {
            return $this->inertia->location($home);
        }

        if ($membership === null) {
            return redirect()->route('login')->with('status', __('auth.confirm_email.verified'));
        }

        // The ONE session, asked at the cookie rather than through CurrentUser: this
        // route is deliberately outside the auth middleware (the token is the proof,
        // clickable signed in or out), so nothing has resolved an identity here. It
        // decides where to land, not whether to admit — a wrong guess costs a
        // redundant sign-in page, never access.
        return session()->has(PlatformAuth::SESSION_KEY)
            ? redirect()->route($environment === null ? 'account' : 'orgs.projects')->with('status', __('auth.confirm_email.verified'))
            : redirect()->route('login')->with('status', __('auth.confirm_email.verified_sign_in'));
    }

    /** The app the link names, when it is one of this environment's own with a home to go to. */
    private function app(Request $request): ?AppSignIn
    {
        $app = app(AppSignIns::class)->named($request->query(AppSignIns::PARAMETER), environmentWide: true);

        return $app?->homeUrl === null ? null : $app;
    }
}
