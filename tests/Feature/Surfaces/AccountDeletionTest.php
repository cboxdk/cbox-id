<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\SignedOutController;
use App\Platform\Billing\OrganizationSettlement;
use App\Platform\Sudo;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Identity\Models\User;
use Cbox\Id\Kernel\Audit\Models\AuditEntry;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\Enums\OrganizationStatus;
use Cbox\Id\Organization\ValueObjects\NewOrganization;
use Cbox\Id\Platform\PlatformRoot;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * DELETE MY ACCOUNT, `/settings/delete-account`: the page apps open for in-app deletion.
 * Organizations the person is the only owner of close with the account, for everybody in
 * them; one that owns products blocks it; the erasure is the operator's own (`user.erased`).
 */

/** An organization in the realm, with these people in it. */
function adtOrganization(string $name, array $members): string
{
    return app(PlatformRoot::class)->run(function () use ($name, $members): string {
        $organization = app(Organizations::class)->create(new NewOrganization($name, str($name)->slug()->toString()));

        foreach ($members as $subjectId => $role) {
            app(Memberships::class)->add($organization->id, $subjectId, $role);
        }

        return $organization->id;
    });
}

function adtPerson(string $email): string
{
    return app(PlatformRoot::class)->run(
        fn (): string => app(Subjects::class)->create($email, 'Person', 'a-strong-unbreached-passphrase')->id,
    );
}

/** A person of the realm signed in on the login host, with sudo freshly confirmed. */
function adtSignIn(string $subjectId): void
{
    signInAsMember($subjectId);
    session()->put('cbox.surface', 'login');
    app(Sudo::class)->confirm();
}

function adtUrl(): string
{
    return 'https://'.LOGIN_HOST.'/settings/delete-account';
}

it('shows what deleting does to each organization, and offers it when nothing blocks', function (): void {
    loginHostMode();
    $me = adtPerson('me@realm.example');
    $other = adtPerson('other@realm.example');
    $personal = adtOrganization('Mine', [$me => MembershipRole::Owner]);
    $team = adtOrganization('Team', [$other => MembershipRole::Owner, $me => MembershipRole::Member]);
    adtSignIn($me);

    $this->get(adtUrl())->assertOk()->assertInertia(fn ($page) => $page
        ->component('account/delete')
        ->where('blocked', false)
        ->where('organizations.0.id', $personal)
        ->where('organizations.0.outcome', 'close')
        ->where('organizations.1.id', $team)
        ->where('organizations.1.outcome', 'leave'));

    // Linked from the security page.
    $this->get('https://'.LOGIN_HOST.'/settings')->assertOk()
        ->assertInertia(fn ($page) => $page->where('urls.deleteAccount', adtUrl()));
});

it('deletes the account: closes the organization they are alone in, leaves the rest, signs out', function (): void {
    loginHostMode();
    $me = adtPerson('me@realm.example');
    $other = adtPerson('other@realm.example');
    $personal = adtOrganization('Mine', [$me => MembershipRole::Owner]);
    $team = adtOrganization('Team', [$other => MembershipRole::Owner, $me => MembershipRole::Member]);
    adtSignIn($me);

    $this->from(adtUrl())->delete(adtUrl(), ['confirmed' => true])
        ->assertRedirect(route('signed-out'))
        ->assertSessionHas(SignedOutController::ACCOUNT_DELETED);

    app(PlatformRoot::class)->run(function () use ($me, $other, $personal, $team): void {
        expect(app(Organizations::class)->find($personal)->status)->toBe(OrganizationStatus::Deleted)
            ->and(app(Organizations::class)->find($team)->status)->toBe(OrganizationStatus::Active)
            ->and(app(Memberships::class)->of($team, $other))->not->toBeNull()
            ->and(app(Memberships::class)->forUser($me))->toHaveCount(0)
            ->and(User::query()->whereKey($me)->value('email'))->not->toBe('me@realm.example')
            // The same erasure the operator runs, which webhooks and SCIM answer.
            ->and(AuditEntry::query()->where('action', 'user.erased')->where('target_id', $me)->exists())->toBeTrue();
    });

    // The landing says the account is gone, and the session is.
    $this->get('https://'.LOGIN_HOST.'/signed-out')->assertOk()->assertInertia(fn ($page) => $page->where('accountDeleted', true));
    $this->get(adtUrl())->assertRedirect();
});

it('closes an organization they solely own for everybody in it, and says so first', function (): void {
    loginHostMode();
    $me = adtPerson('me@realm.example');
    $other = adtPerson('other@realm.example');
    $shared = adtOrganization('Shared', [$me => MembershipRole::Owner, $other => MembershipRole::Member]);
    adtSignIn($me);

    $this->get(adtUrl())->assertOk()->assertInertia(fn ($page) => $page
        ->where('blocked', false)
        ->where('organizations.0.outcome', 'close_shared'));

    $this->from(adtUrl())->delete(adtUrl(), ['confirmed' => true])->assertRedirect(route('signed-out'));

    app(PlatformRoot::class)->run(function () use ($me, $other, $shared): void {
        expect(app(Organizations::class)->find($shared)->status)->toBe(OrganizationStatus::Deleted)
            // The other member's account is untouched; only the organization is gone.
            ->and(User::query()->whereKey($other)->value('email'))->toBe('other@realm.example')
            ->and(User::query()->whereKey($me)->value('email'))->not->toBe('me@realm.example');
    });
});

it('refuses while they are the only owner of an organization that owns products', function (): void {
    loginHostMode();
    $account = provisionAccount('me@acme.example');
    adtSignIn($account['subjectId']);

    $this->get(adtUrl())->assertOk()->assertInertia(fn ($page) => $page
        ->where('blocked', true)
        ->where('organizations.0.outcome', 'managed'));

    // The server asks again: a crafted request changes nothing.
    $this->from(adtUrl())->delete(adtUrl(), ['confirmed' => true])
        ->assertRedirect(adtUrl())
        ->assertSessionHasErrors('account');

    app(PlatformRoot::class)->run(function () use ($account): void {
        expect(app(Organizations::class)->find($account['organization']->id)->status)->toBe(OrganizationStatus::Active)
            ->and(User::query()->whereKey($account['subjectId'])->value('email'))->toBe('me@acme.example');
    });
});

it('asks for the confirmation and a fresh sign-in before anything is deleted', function (): void {
    loginHostMode();
    $me = adtPerson('me@realm.example');
    adtOrganization('Mine', [$me => MembershipRole::Owner]);
    adtSignIn($me);

    $this->from(adtUrl())->delete(adtUrl(), [])->assertSessionHasErrors('confirmed');

    session()->forget(Sudo::SESSION_KEY);
    $this->from(adtUrl())->delete(adtUrl(), ['confirmed' => true])->assertRedirect();

    expect(app(PlatformRoot::class)->run(fn () => User::query()->whereKey($me)->value('email')))->toBe('me@realm.example');
});

it('deletes the account at once while an organization it closes still owes Billing, and closes that once paid', function (): void {
    loginHostMode();
    $me = adtPerson('me@realm.example');
    $other = adtPerson('other@realm.example');
    $shared = adtOrganization('Shared', [$me => MembershipRole::Owner, $other => MembershipRole::Member]);
    $billing = new class implements OrganizationSettlement
    {
        public bool $paid = false;

        public function settle(string $organizationId): bool
        {
            return $this->paid;
        }
    };
    app()->instance(OrganizationSettlement::class, $billing);
    adtSignIn($me);

    $this->from(adtUrl())->delete(adtUrl(), ['confirmed' => true])->assertRedirect(route('signed-out'));

    // The account is gone now; the organization is closed to everyone and waits for its bill.
    app(PlatformRoot::class)->run(function () use ($me, $other, $shared): void {
        expect(User::query()->whereKey($me)->value('email'))->not->toBe('me@realm.example')
            ->and(app(Organizations::class)->find($shared)->status)->toBe(OrganizationStatus::Suspended)
            ->and(app(Memberships::class)->of($shared, $other))->not->toBeNull();
    });

    $billing->paid = true;
    $this->artisan('organizations:finish-closing')->assertSuccessful();

    // Paid: closed for good, and the erased owner's membership, kept while it was closing, is gone.
    app(PlatformRoot::class)->run(function () use ($me, $shared): void {
        expect(app(Organizations::class)->find($shared)->status)->toBe(OrganizationStatus::Deleted)
            ->and(app(Memberships::class)->forUser($me))->toHaveCount(0);
    });
});
