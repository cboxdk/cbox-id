<?php

declare(strict_types=1);

use App\Http\Controllers\Webhooks\CboxBillingWebhookController;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\OAuthServer\Contracts\ClientRegistry;
use Cbox\Id\OAuthServer\Contracts\RefreshTokens;
use Cbox\Id\OAuthServer\Enums\ClientType;
use Cbox\Id\OAuthServer\Models\Client;
use Cbox\Id\OAuthServer\ValueObjects\NewClient;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Contracts\Organizations;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\ValueObjects\NewOrganization;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/**
 * docs/decisions/0003: a product's app lists the organizations that are enrolled in its
 * product in Cbox Billing, and nobody else's. Billing reports enrollments with signed
 * `product.enrolled` and `product.left` webhooks; the newest report wins.
 */
const POS_SECRET = 'whsec_product_organizations_test';

beforeEach(function (): void {
    config(['services.cbox_billing.webhook_secret' => POS_SECRET]);
});

function posWebhook(string $type, string $organizationId, string $product, string $occurredAt, ?string $secret = POS_SECRET): TestResponse
{
    $body = json_encode(['type' => $type, 'data' => [
        'enrollment_id' => 'agr_1', 'product' => $product, 'organization_id' => 'cust_1',
        'cbox_org_id' => $organizationId, 'subject' => 'usr_1', 'occurred_at' => $occurredAt,
    ]], JSON_THROW_ON_ERROR);

    return test()->call('POST', '/webhooks/cbox-billing', [], [], [], [
        'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_CBOX_SIGNATURE' => CboxBillingWebhookController::sign((string) $secret, $body, now()->getTimestamp()),
    ], $body);
}

/** @return array<string, bool> enrolled per product for the organization */
function posEnrolled(string $organizationId): array
{
    return DB::table('product_enrollments')->where('organization_id', $organizationId)
        ->pluck('enrolled', 'product')->map(fn (mixed $v): bool => (bool) $v)->all();
}

it('records an enrollment and a later leave, and ignores an older report that arrives late', function (): void {
    posWebhook('product.enrolled', '01ORGFAMILY', 'cbox-minder', '2026-12-28T10:00:00+00:00')->assertStatus(202);
    expect(posEnrolled('01orgfamily'))->toBe(['cbox-minder' => true]);

    posWebhook('product.left', '01orgfamily', 'cbox-minder', '2026-12-28T12:00:00+00:00')->assertStatus(202);
    posWebhook('product.enrolled', '01orgfamily', 'cbox-minder', '2026-12-28T11:00:00+00:00')->assertStatus(202);

    expect(posEnrolled('01orgfamily'))->toBe(['cbox-minder' => false]);
});

it('refuses a bad signature, and does not exist without a secret', function (): void {
    posWebhook('product.enrolled', '01orgfamily', 'cbox-minder', '2026-12-28T10:00:00+00:00', 'whsec_wrong')->assertStatus(401);
    expect(posEnrolled('01orgfamily'))->toBe([]);

    config(['services.cbox_billing.webhook_secret' => '']);
    posWebhook('product.enrolled', '01orgfamily', 'cbox-minder', '2026-12-28T10:00:00+00:00')->assertNotFound();
});

it('refuses an enrollment that names no organization, so Billing retries it', function (): void {
    posWebhook('product.enrolled', '', 'cbox-minder', '2026-12-28T10:00:00+00:00')->assertStatus(422);
});

/**
 * Pat belongs to a family enrolled in Minder, a company that is not, and a home the grant is
 * bound to, which is not enrolled either.
 *
 * @return array{person: string, home: string, family: string, company: string}
 */
function posPerson(): array
{
    $person = app(Subjects::class)->create('pat@family.test', 'Pat Doe', 'a-strong-unbreached-passphrase')->id;
    $ids = ['person' => $person];

    foreach (['home' => 'Pat Doe', 'family' => 'Test', 'company' => 'Hubhus'] as $key => $name) {
        $ids[$key] = app(Organizations::class)->create(new NewOrganization($name, $key.'-'.uniqid()))->id;
        app(Memberships::class)->add($ids[$key], $person, MembershipRole::Owner);
    }

    return $ids;
}

function posApp(): Client
{
    return app(ClientRegistry::class)->register(new NewClient(
        'Minder iOS',
        ClientType::Public,
        redirectUris: ['https://minder.test/cb'],
        grantTypes: ['authorization_code', 'refresh_token'],
        scopes: ['openid', 'offline_access', 'organizations'],
        firstParty: true,
    ))->client;
}

/** @return list<string> the organization ids UserInfo lists for a fresh token of `$app` bound to Home */
function posListed(Client $app, array $pat): array
{
    $refresh = app(RefreshTokens::class)->issue($app, $pat['person'], $pat['home'], ['openid', 'offline_access', 'organizations']);
    $token = test()->postJson('/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => $app->client_id, 'refresh_token' => $refresh])
        ->assertOk()->json('access_token');

    return collect(test()->withToken($token)->getJson('/oauth/userinfo')->assertOk()->json('organizations'))
        ->pluck('id')->sort()->values()->all();
}

it('lists a product\'s app the organizations enrolled in its product, plus the one it is bound to', function (): void {
    $pat = posPerson();
    $app = posApp();
    config(['services.cbox_billing.client_products' => [$app->client_id => 'cbox-minder']]);

    posWebhook('product.enrolled', $pat['family'], 'cbox-minder', '2026-12-28T10:00:00+00:00')->assertStatus(202);
    posWebhook('product.enrolled', $pat['company'], 'cbox-foderplan', '2026-12-28T10:00:00+00:00')->assertStatus(202);

    expect(posListed($app, $pat))->toBe(collect([$pat['home'], $pat['family']])->sort()->values()->all());
});

it('lists every organization to an app with no product', function (): void {
    $pat = posPerson();

    expect(posListed(posApp(), $pat))->toHaveCount(3);
});

it('advertises scope upgrade on refresh, which it only can while every refresh-token decorator forwards it', function (): void {
    config(['cbox-id.oauth.refresh_scope_upgrade.enabled' => true]);

    $this->getJson('/.well-known/openid-configuration')
        ->assertOk()->assertJsonPath('refresh_token_scope_upgrade_supported', true);
});
