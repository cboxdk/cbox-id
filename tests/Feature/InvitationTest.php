<?php

declare(strict_types=1);

use App\Platform\CurrentUser;
use App\Platform\PlatformAuth;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Organization\Contracts\Invitations;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Enums\MembershipRole;

it('grants membership only after the invitee accepts the emailed link', function () {
    [, $org] = actingAsRole(MembershipRole::Owner);
    $pending = app(Invitations::class)->invite($org->id, 'joiner@acme.test', MembershipRole::Member, invitedBy: app(CurrentUser::class)->id());

    // No membership yet — only a pending invitation.
    expect(app(Memberships::class)->forOrganization($org->id))->toHaveCount(1);

    $this->post('/invitations/'.$pending->token.'/accept')->assertRedirect(route('dashboard'));

    $subject = app(Subjects::class)->findByEmail('joiner@acme.test');
    expect($subject)->not->toBeNull()
        ->and(app(Memberships::class)->of($org->id, $subject->id)?->role?->value)->toBe('member')
        ->and(session()->has(PlatformAuth::SESSION_KEY))->toBeTrue();
});

it('rejects an unknown or reused invitation token', function () {
    [, $org] = actingAsRole(MembershipRole::Owner);
    $pending = app(Invitations::class)->invite($org->id, 'once@acme.test', MembershipRole::Member);

    $this->post('/invitations/'.$pending->token.'/accept')->assertRedirect(route('dashboard'));

    // Reusing the token fails — on the page and on the button alike.
    $this->post('/invitations/'.$pending->token.'/accept')->assertRedirect(route('login'));
    $this->get('/invitations/'.$pending->token.'/accept')->assertRedirect(route('login'));
    $this->post('/invitations/inv_does_not_exist/accept')->assertRedirect(route('login'));
});

it('lets an admin revoke a pending invitation', function () {
    [, $org] = actingAsRole(MembershipRole::Owner);
    $pending = app(Invitations::class)->invite($org->id, 'revoke@acme.test', MembershipRole::Member);

    test()->from(route('directory.members'))
        ->delete(route('directory.members.invitations.revoke', $pending->invitation->id))
        ->assertSessionHasNoErrors();

    expect(app(Invitations::class)->pending($org->id))->toBeEmpty();
});

it('asks somebody an invitation signed in with no password to choose one before anything else', function () {
    [, $org] = actingAsRole(MembershipRole::Owner);
    $pending = app(Invitations::class)->invite($org->id, 'newcomer@acme.test', MembershipRole::Member);

    $this->post('/invitations/'.$pending->token.'/accept')->assertRedirect(route('dashboard'));

    // Held, including on My account, where the step-up would ask for a password they do not have.
    $this->get('/dashboard')->assertRedirect(route('password.change'));
    $this->get('/settings')->assertRedirect(route('password.change'));
    $this->get(route('password.change'))->assertOk()->assertInertia(fn ($page) => $page->where('first', true));

    $this->post(route('password.change.update'), [
        'password' => 'a-first-passphrase-of-my-own',
        'password_confirmation' => 'a-first-passphrase-of-my-own',
    ])->assertRedirect(route('dashboard'));

    $subject = app(Subjects::class)->findByEmail('newcomer@acme.test');
    expect(app(Subjects::class)->verifyPassword($subject->id, 'a-first-passphrase-of-my-own'))->toBeTrue();
    $this->get('/dashboard')->assertOk();

    // Once set, the page that sets a password without asking for the current one is closed again.
    $this->post(route('password.change.update'), [
        'password' => 'somebody-elses-passphrase',
        'password_confirmation' => 'somebody-elses-passphrase',
    ])->assertForbidden();
});

it('does not hold somebody an invitation signed in who already has a password', function () {
    [, $org] = actingAsRole(MembershipRole::Owner);
    $existing = app(Subjects::class)->create('returning@acme.test', null, 'an-existing-passphrase');
    // Confirmed: an unconfirmed account is handed to the link's holder with its password withdrawn.
    app(Subjects::class)->markEmailVerified($existing->id, 'returning@acme.test');
    $pending = app(Invitations::class)->invite($org->id, 'returning@acme.test', MembershipRole::Member);

    $this->post('/invitations/'.$pending->token.'/accept')->assertRedirect(route('dashboard'));

    $this->get('/dashboard')->assertOk();
});
