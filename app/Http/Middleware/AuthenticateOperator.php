<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Platform\Console\ConsoleScope;
use App\Platform\Console\EnvironmentConsolePath;
use App\Platform\ConsoleSignIn\ConsoleSignIn;
use App\Platform\Operators\OperatorAssurance;
use App\Platform\Operators\OperatorGate;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate the platform pages on operator AUTHORITY, not on a second sign-in.
 *
 * This used to check `OperatorAuth::check()` — a session key written by a login form of
 * its own, against a credential store of its own. That was never a security boundary
 * worth having: `platform_operators` held an email and a bcrypt hash and nothing else, so
 * the widest reach in the product sat behind the weakest door, and it was weakest
 * *because* it was separate. Everything that protects a sign-in here — password policy,
 * breached-password refusal, lockout, TOTP, passkeys, step-up, session revocation — lives
 * on the subject, and the operator had none of it.
 *
 * The operator is a subject now. So there is one sign-in, and this asks the question the
 * separate door was standing in for: does the person already signed in run this
 * deployment?
 *
 * Two different refusals, deliberately:
 *
 *  - Nobody signed in → the sign-in page, because that is a step the visitor can take.
 *  - Signed in, not an operator → 404, not 403. A 403 confirms the page exists and that
 *    this deployment has a staff console at that address; anyone with any account on the
 *    platform could enumerate it. 404 is what a route they may not see should look like,
 *    and it is what the plane bulkheads already answer with.
 *
 * Both questions go to {@see ConsoleScope}, and that is the point rather than tidiness.
 * The first version asked `CurrentUser::check()` — the SUBJECT session — while the scope
 * resolved operators from a second, account-member one. The gate pointed at the account
 * door, which wrote only the member key, so an operator who did exactly what it told them
 * to was refused and sent straight back to it. Forever. Two places answering "who is
 * signed in" is how that happens; there is one session and one door now, and this sends
 * people to it without asking what shape the deployment is — `/login` answers on every
 * host, which is the whole of what the account door's `plane:account` gate got wrong.
 */
final class AuthenticateOperator
{
    public function __construct(private readonly ConsoleScope $scope, private readonly OperatorGate $gate) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->scope->signedIn()) {
            // Login-host mode: the console's door is the login host.
            //
            // `guest()`, so the page they opened is where the sign-in ends
            // ({@see \App\Platform\IntendedUrl::pullForSubject()} honours `/admin` on this
            // host). A plain redirect dropped it: an operator who followed a runbook's link
            // to an organization signed out, signed in, and stood on their own
            // organization's overview with the link to find again.
            return ($door = app(ConsoleSignIn::class))->active($request)
                ? $door->refuse($request)
                : redirect()->guest(route('login'));
        }

        abort_unless($this->scope->isPlatformOperator(), 404);

        // The plane's own proof, on top of the sign-in: a passkey, used recently enough
        // ({@see OperatorGate}). Off unless `cbox-id.operators.phishing_resistant` is on.
        $request->attributes->set(OperatorAssurance::PLANE_ATTRIBUTE, true);

        $asked = $this->gate->admit($request);

        if ($asked !== null) {
            return $asked;
        }

        // Platform admin is drawn in the platform environment's console: its rail links to
        // that console's pages, which live under `/admin/environment`.
        URL::defaults(['environmentPath' => EnvironmentConsolePath::ROOT]);

        return $next($request);
    }
}
