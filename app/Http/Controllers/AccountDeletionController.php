<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\SignedOutController;
use App\Platform\CurrentUser;
use App\Platform\Lifecycle\AccountDeletion;
use App\Platform\PlatformAuth;
use App\Platform\Surfaces\ReturnUrl;
use App\Platform\Surfaces\SessionSurface;
use Cbox\Id\Identity\Exceptions\ErasureRefused;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * DELETE MY ACCOUNT — `/settings/delete-account`, the address an app opens when a person
 * asks it to delete their account (Apple's guideline 5.1.1(v) asks every app with sign-up
 * to let a person start that from inside it). A contract like `/settings/api-keys`: the
 * path stays.
 *
 * The page says what deletion does before anything happens: access ends in every Cbox
 * service, and each organization the person belongs to is shown with what becomes of it
 * ({@see AccountDeletion}). The delete is behind a fresh sign-in (`sudo`, on the route),
 * a confirmation the server checks, and is closed to a support session acting as the person.
 *
 * Afterwards the browser is signed out of the account and lands on the signed-out page,
 * which says the account is gone and, when an app sent the person here, offers the way
 * back to it.
 */
final readonly class AccountDeletionController extends PageController
{
    public function show(AccountDeletion $deletion, ReturnUrl $returns): Response
    {
        $me = app(CurrentUser::class);

        abort_unless($me->check(), 403);

        $organizations = $deletion->organizations($me->id());

        return $this->page('account/delete', __('console.account_delete_title'), [
            'email' => $me->email(),
            // What the person signs in with: "Cbox ID" in the realm, a customer's own name on theirs.
            'product' => $returns->ownLabel(),
            'organizations' => $organizations,
            'blocked' => array_any($organizations, static fn (array $organization): bool => AccountDeletion::blocks($organization['outcome'])),
            'destroyUrl' => route('account.delete.destroy'),
            'securityUrl' => route('account'),
        ]);
    }

    public function destroy(Request $request, AccountDeletion $deletion, PlatformAuth $auth, ReturnUrl $returns, SessionSurface $surface): RedirectResponse
    {
        $me = app(CurrentUser::class);

        abort_unless($me->check(), 403);

        // Checked here, not only by the page: a crafted request never sees the checkbox.
        $request->validate(['confirmed' => ['accepted']], ['confirmed.accepted' => __('console.account_delete_confirm_required')]);

        // Read before the session goes: the app that sent the person here.
        $back = $returns->current($request);

        try {
            $deletion->delete($me->id());
        } catch (ErasureRefused) {
            return back()->withErrors(['account' => __('console.account_delete_blocked')]);
        }

        $auth->logout($request);
        // The sign-out started a fresh session; mark it as this surface's, or the next
        // request takes it for another surface's and drops the flash below with it.
        $surface->bind($request);

        $request->session()->flash(SignedOutController::ACCOUNT_DELETED, [
            'back' => $back !== null && $back['label'] !== $returns->ownLabel($back['host'])
                ? ['url' => $back['url'], 'label' => $back['label']]
                : null,
        ]);

        return SignedOutController::landing(false);
    }
}
