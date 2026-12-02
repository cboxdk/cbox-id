<?php

declare(strict_types=1);

use App\Mail\EmailVerificationMail;
use App\Platform\FrontendApi\LoginTicket;
use Cbox\Id\FrontendApi\Contracts\PublishableKeys;
use Cbox\Id\FrontendApi\Enums\KeyMode;
use Cbox\Id\FrontendApi\FrontendApiServiceProvider;
use Cbox\Id\Identity\Contracts\BreachedPasswordCheck;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Identity\NeverBreachedCheck;
use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Enums\ClientType;
use Cbox\Id\OAuthServer\ValueObjects\NewClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

/**
 * An unauthenticated, cross-origin request that CREATES an account. It must create no more
 * than the hosted form does, behind no fewer checks, and hand back no more than a ticket.
 */
beforeEach(function (): void {
    $this->app['config']->set('cbox-id.frontend_api.enabled', true);
    $this->app['config']->set('cbox-id.signup.mode', 'open');
    (new FrontendApiServiceProvider($this->app))->boot();
    app()->instance(BreachedPasswordCheck::class, new NeverBreachedCheck);
    Mail::fake();

    $this->key = app(PublishableKeys::class)->issue('Site', KeyMode::Test, ['https://app.acme.test']);
});

function frontendSignUp(array $fields, string $origin = 'https://app.acme.test'): TestResponse
{
    return test()->withHeaders([
        'X-Cbox-Publishable-Key' => test()->key->key,
        'Origin' => $origin,
    ])->postJson('/frontend/v1/sign-up', [
        'organization' => 'Acme',
        'name' => 'Ada Lovelace',
        'email' => 'ada@acme.test',
        'password' => 'a-strong-unbreached-passphrase',
        ...$fields,
    ]);
}

it('creates the account and hands back a ticket, never a token', function (): void {
    $body = frontendSignUp([])->assertCreated()->assertJsonPath('status', 'ok')->json();

    expect($body)->toHaveKey('login_ticket')
        ->and($body)->not->toHaveKey('access_token')
        ->and($body)->not->toHaveKey('id_token')
        ->and($body)->not->toHaveKey('code')
        ->and(app(Subjects::class)->findByEmail('ada@acme.test')?->name)->toBe('Ada Lovelace')
        ->and(LoginTicket::query()->count())->toBe(1);
});

it('mails a confirmation that leads back to the app the page names', function (): void {
    $app = app(ClientRegistry::class)->register(new NewClient(
        'Cbox Brain',
        ClientType::Confidential,
        redirectUris: ['https://app.brain.test/login/callback'],
        grantTypes: ['authorization_code'],
        scopes: ['openid'],
        firstParty: true,
    ))->client;

    frontendSignUp(['client_id' => $app->client_id])->assertCreated();

    Mail::assertQueued(EmailVerificationMail::class, fn (EmailVerificationMail $mail): bool => str_contains($mail->url, 'app='.$app->client_id));
});

it('does not let the page name an app nobody registered', function (): void {
    frontendSignUp(['client_id' => 'cid_made_up'])->assertCreated();

    Mail::assertQueued(EmailVerificationMail::class, fn (EmailVerificationMail $mail): bool => ! str_contains($mail->url, 'app='));
});

it('creates nothing for an address that already has an account', function (): void {
    app(Subjects::class)->create('ada@acme.test', 'Ada', 'a-strong-unbreached-passphrase');

    frontendSignUp([])->assertStatus(409)->assertJsonPath('status', 'account_exists');

    expect(LoginTicket::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

it('refuses without a key or from an origin nobody allow-listed, before creating anything', function (): void {
    $this->postJson('/frontend/v1/sign-up', ['email' => 'ada@acme.test'])->assertStatus(401);
    frontendSignUp([], 'https://evil.test')->assertStatus(401);

    expect(app(Subjects::class)->findByEmail('ada@acme.test'))->toBeNull();
});

it('creates nothing when sign-up is closed', function (): void {
    config()->set('cbox-id.signup.mode', 'closed');

    frontendSignUp([])->assertForbidden()->assertJsonPath('status', 'closed');

    expect(app(Subjects::class)->findByEmail('ada@acme.test'))->toBeNull();
});

it('answers field errors the page can draw', function (): void {
    frontendSignUp(['email' => 'not-an-address', 'password' => 'short'])
        ->assertStatus(422)
        ->assertJsonPath('status', 'invalid_fields')
        ->assertJsonStructure(['errors' => ['email', 'password']]);
});
