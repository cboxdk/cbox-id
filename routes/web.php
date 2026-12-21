<?php

declare(strict_types=1);

use App\Http\Controllers\AccountActivityController;
use App\Http\Controllers\AccountApiKeyController;
use App\Http\Controllers\AccountAppsController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountDeletionController;
use App\Http\Controllers\AccountPreferencesController;
use App\Http\Controllers\AdminPortalController;
use App\Http\Controllers\Api\CliBootstrapController;
use App\Http\Controllers\AppCatalogFeedController;
use App\Http\Controllers\AppCatalogIconController;
use App\Http\Controllers\AppFavoritesController;
use App\Http\Controllers\AppsController;
use App\Http\Controllers\AuditLogExportDownloadController;
use App\Http\Controllers\Auth\AccountsController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\ConsoleSignInController;
use App\Http\Controllers\Auth\ContinueController;
use App\Http\Controllers\Auth\InvitationAcceptController;
use App\Http\Controllers\Auth\LinkAccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\Auth\MobileApprovalController;
use App\Http\Controllers\Auth\NoOrganizationController;
use App\Http\Controllers\Auth\OperatorConfirmController;
use App\Http\Controllers\Auth\OperatorPasskeyLinkController;
use App\Http\Controllers\Auth\OtpStepUpController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\SignedOutController;
use App\Http\Controllers\Auth\SignupController;
use App\Http\Controllers\Auth\SudoController;
use App\Http\Controllers\ConnectedServiceController;
use App\Http\Controllers\Console\AccessReviewController;
use App\Http\Controllers\Console\AccountSettingsController;
use App\Http\Controllers\Console\AgentApprovalController;
use App\Http\Controllers\Console\AgentController;
use App\Http\Controllers\Console\ApiController;
use App\Http\Controllers\Console\ApiKeyController;
use App\Http\Controllers\Console\AppCatalogController;
use App\Http\Controllers\Console\AuditController;
use App\Http\Controllers\Console\AuditLogController;
use App\Http\Controllers\Console\AuthPolicyController;
use App\Http\Controllers\Console\BrandingController;
use App\Http\Controllers\Console\ClientController;
use App\Http\Controllers\Console\ClientPromotionController;
use App\Http\Controllers\Console\ClientScopesController;
use App\Http\Controllers\Console\ClientSecretsController;
use App\Http\Controllers\Console\ClientSettingsController;
use App\Http\Controllers\Console\ConnectionController;
use App\Http\Controllers\Console\ConsoleSearchController;
use App\Http\Controllers\Console\DashboardController;
use App\Http\Controllers\Console\DirectoryController;
use App\Http\Controllers\Console\DirectoryMemberController;
use App\Http\Controllers\Console\EnvironmentDomainController;
use App\Http\Controllers\Console\EnvironmentDomainsController;
use App\Http\Controllers\Console\EnvironmentGetStartedController;
use App\Http\Controllers\Console\EnvironmentHomeController;
use App\Http\Controllers\Console\EnvironmentKeyController;
use App\Http\Controllers\Console\EnvironmentOrganizationApiKeyController;
use App\Http\Controllers\Console\EnvironmentOrganizationController;
use App\Http\Controllers\Console\EnvironmentUserController;
use App\Http\Controllers\Console\FeatureFlagController;
use App\Http\Controllers\Console\FgaController;
use App\Http\Controllers\Console\FrontendKeyController;
use App\Http\Controllers\Console\GetStartedController;
use App\Http\Controllers\Console\HookController;
use App\Http\Controllers\Console\LegacyLoginController;
use App\Http\Controllers\Console\LegacyOrganizationPathController;
use App\Http\Controllers\Console\LogStreamController;
use App\Http\Controllers\Console\MemberApiKeyController;
use App\Http\Controllers\Console\MemberController;
use App\Http\Controllers\Console\MyApprovalController;
use App\Http\Controllers\Console\OperatorRosterController;
use App\Http\Controllers\Console\Organization\OrganizationApiKeysController;
use App\Http\Controllers\Console\Organization\OrganizationDomainsController;
use App\Http\Controllers\Console\Organization\OrganizationInvitationsController;
use App\Http\Controllers\Console\Organization\OrganizationMembersController;
use App\Http\Controllers\Console\Organization\OrganizationOverviewController;
use App\Http\Controllers\Console\Organization\OrganizationPortalLinkController;
use App\Http\Controllers\Console\Organization\OrganizationSettingsController;
use App\Http\Controllers\Console\Organization\OrganizationStandingApprovalsController;
use App\Http\Controllers\Console\Organization\OrganizationSupportController;
use App\Http\Controllers\Console\OrganizationHomeController;
use App\Http\Controllers\Console\OrganizationLookupController;
use App\Http\Controllers\Console\OrganizationPickerController;
use App\Http\Controllers\Console\OutboundSyncController;
use App\Http\Controllers\Console\PermissionController;
use App\Http\Controllers\Console\PipeController;
use App\Http\Controllers\Console\PlatformAdminMovedController;
use App\Http\Controllers\Console\PlatformCustomerController;
use App\Http\Controllers\Console\PlatformEnvironmentController;
use App\Http\Controllers\Console\PlatformOrganizationController;
use App\Http\Controllers\Console\PlatformQueuesController;
use App\Http\Controllers\Console\PlatformSearchController;
use App\Http\Controllers\Console\PlatformUsageController;
use App\Http\Controllers\Console\ProjectController;
use App\Http\Controllers\Console\RadarController;
use App\Http\Controllers\Console\RoleConflictController;
use App\Http\Controllers\Console\RoleController;
use App\Http\Controllers\Console\ServiceProviderController;
use App\Http\Controllers\Console\SettingsController;
use App\Http\Controllers\Console\SignInMethodsController;
use App\Http\Controllers\Console\SocialProviderController;
use App\Http\Controllers\Console\StaffController;
use App\Http\Controllers\Console\SupportSessionController;
use App\Http\Controllers\Console\UsageController;
use App\Http\Controllers\Console\UserPropertyNamespaceController;
use App\Http\Controllers\Console\VaultController;
use App\Http\Controllers\Console\WebhookController;
use App\Http\Controllers\ConsoleLocaleController;
use App\Http\Controllers\Dev\DesignSystemController;
use App\Http\Controllers\DeviceApprovalController;
use App\Http\Controllers\DocsRedirectController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\EnvironmentConsoleRedirectController;
use App\Http\Controllers\FirstRunController;
use App\Http\Controllers\FrontendApi\PasskeySignInController;
use App\Http\Controllers\FrontendApi\RegisterController;
use App\Http\Controllers\FrontendApi\SecondFactorController;
use App\Http\Controllers\FrontendApi\SignInController;
use App\Http\Controllers\FrontendApi\SmsChallengeController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LegacySettingsPathController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MagicLinkController;
use App\Http\Controllers\MovedOrganizationSettingsController;
use App\Http\Controllers\OAuthConsentController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\PasskeyController;
use App\Http\Controllers\Portal\PortalCertificateController;
use App\Http\Controllers\Portal\PortalDirectoryController;
use App\Http\Controllers\Portal\PortalDomainController;
use App\Http\Controllers\Portal\PortalHrisController;
use App\Http\Controllers\Portal\PortalLogStreamController;
use App\Http\Controllers\Portal\PortalSsoController;
use App\Http\Controllers\PortalAuditLogController;
use App\Http\Controllers\PortalSetupController;
use App\Http\Controllers\ProductSignupController;
use App\Http\Controllers\RealtimeAuthController;
use App\Http\Controllers\ServiceAccessController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SocialController;
use App\Http\Controllers\Sso\OAuth2CallbackController;
use App\Http\Controllers\Sso\OAuth2RedirectController;
use App\Http\Controllers\Sso\OidcCallbackController;
use App\Http\Controllers\Sso\OidcRedirectController;
use App\Http\Controllers\Sso\SamlAcsController;
use App\Http\Controllers\Sso\SamlIdpSsoController;
use App\Http\Controllers\Sso\SamlMetadataController;
use App\Http\Controllers\SupportLaunchController;
use App\Http\Middleware\AuthenticateOperator;
use App\Http\Middleware\BlockDuringImpersonation;
use App\Http\Middleware\EnforceImpersonationWindow;
use App\Http\Middleware\RedirectOldEnvironmentConsolePage;
use App\Http\Middleware\RedirectOutsideInertia;
use App\Http\Middleware\RefuseReadOfOperatorWrite;
use App\Http\Middleware\RequireSignInMethod;
use App\Http\Middleware\TargetEnvironment;
use App\Http\WebRateLimiters;
use App\Platform\Console\ConsoleRoutes;
use App\Platform\ConsoleSignIn\ConsoleSignIn;
use App\Platform\ConsoleSignIn\OrganizationHint;
use App\Platform\PlaneResolver;
use App\Platform\PlatformAuth;
use Cbox\Console\Kit\Facades\Console;
use Cbox\Id\Api\Http\Middleware\NoStore;
use Cbox\Id\Api\Http\Middleware\ResolveEnvironment;
use Cbox\Id\Api\Http\Middleware\ResolveEnvironment as ApiResolveEnvironment;
use Cbox\Id\FrontendApi\Http\Middleware\AuthenticateFrontendApi;
use Illuminate\Http\Request;
use Illuminate\Routing\RedirectController;
use Illuminate\Support\Facades\Route;

// EMBEDDED SIGN-IN — registered at the TOP LEVEL, deliberately outside every group.
//
// Nested inside the console group it inherited `Authenticate`, which refuses an anonymous
// caller — and an anonymous caller offering a password is the entire point of this
// endpoint. It carries the Frontend API's own door instead: a publishable key plus the
// origin allow-list, which is the gate a browser on somebody else's site can pass.
//
// `web` is needed for one narrow reason: `PlatformAuth::attemptPassword()` writes the
// session it establishes, and the controller reads it back in the same request to mint the
// ticket. The cookie itself never has to reach the caller.
//
// BEHIND THE SAME SWITCH AS THE REST OF THE CHANNEL. The framework gates `/config` and
// `/session` on `cbox-id.frontend_api.enabled` and says why: a feature that quietly appears
// on upgrade is one nobody reviewed. These three were registered unconditionally, so on an
// install that had never turned the channel on, an anonymous cross-origin password endpoint
// was live the moment anybody minted a key — and switching the flag off during an incident
// removed the two harmless documents and left these serving.
if (config('cbox-id.frontend_api.enabled') === true) {
    Route::middleware([
        'web',
        ResolveEnvironment::class,
        AuthenticateFrontendApi::class,
    ])->prefix('frontend/v1')->group(function (): void {
        Route::match(['post', 'options'], '/sign-in', SignInController::class)
            ->name('frontend.sign-in');

        // Sign-up from the app's own page: what the hosted /signup creates, answered as a
        // login ticket. Nothing that needs a challenge or SSO is created here.
        Route::match(['post', 'options'], '/sign-up', RegisterController::class)
            ->name('frontend.sign-up');

        // The factor the password did not satisfy. Same door, same key, same origin list —
        // the pending state travels as a token because a cross-origin page carries no
        // session cookie from the first request to this one.
        Route::match(['post', 'options'], '/sign-in/factor', SecondFactorController::class)
            ->name('frontend.sign-in.factor');
        // Text the code for `method: sms`. Spends one of the ticket's attempts per send.
        Route::match(['post', 'options'], '/sign-in/factor/sms', SmsChallengeController::class)
            ->name('frontend.sign-in.factor.sms');

        // Passkeys, in the two requests WebAuthn needs. The challenge travels as an opaque
        // handle rather than in a session cookie, for the same reason everything else here
        // does: the caller is on somebody else's origin.
        //
        // Throttled per (environment, address) on top of the channel's per-KEY ceiling: a
        // publishable key is public and shared by a customer's whole traffic, so its 600 a
        // minute is no limit on one caller minting challenges into the cache. The limiter
        // runs after the key door, so the environment it scopes to is the key's own.
        Route::match(['post', 'options'], '/sign-in/passkey/options', [PasskeySignInController::class, 'challenge'])
            ->middleware(['throttle:passkey', RequireSignInMethod::class.':passkeys'])
            ->name('frontend.sign-in.passkey.options');
        Route::match(['post', 'options'], '/sign-in/passkey', PasskeySignInController::class)
            ->middleware(['throttle:passkey', RequireSignInMethod::class.':passkeys'])
            ->name('frontend.sign-in.passkey');
    });
}

/*
 * THE DESIGN SYSTEM GALLERY. Every primitive the console is built from, drawn on one
 * page in both themes and at every breakpoint.
 *
 * It is registered ONLY on a local install, and that is the whole of its access control
 * — there is nothing here to authorize, because there is nothing here but the components
 * themselves rendering static sample data. `local` is a claim a developer's machine makes
 * about itself and a built image never does; DesignSystemRouteTest holds that the route
 * is absent in every other environment, so this cannot become a door by accident.
 *
 * `web` only — no plane gate, no auth. It has no session to read and nothing to leak, and
 * gating it on a plane would 404 it on exactly the host somebody is developing against.
 */
if (app()->environment('local')) {
    Route::middleware('web')
        ->get('/dev/design-system', DesignSystemController::class)
        ->name('dev.design-system');
}

/*
 * FIRST RUN — the only surface an unclaimed deployment serves, and one it stops serving
 * for good the moment it is claimed ({@see \App\Http\Middleware\PointAtFirstRun}, which
 * also points every other web route here while the platform is empty).
 *
 * DELIBERATELY NOT plane-gated, unlike everything below it. The plane bulkheads compare
 * the request host against the platform root — an environment that does not exist yet —
 * so gating this would 404 the one screen that can create it, and the operator would
 * have no door at all. The gate here is possession of the setup token, which does not
 * depend on any of the state being bootstrapped.
 */
Route::get('/first-run', [FirstRunController::class, 'show'])->middleware('locale')->name('first-run');
Route::post('/first-run', [FirstRunController::class, 'claim'])->middleware(['locale', 'throttle:first-run'])->name('first-run.claim');

/*
 * THE LANGUAGE PICKER on the hosted pages' footer. Remembers the choice in a cookie and
 * sends the person back to the page they were on, now in that language.
 *
 * No plane gate: the hosted pages it sits under live on every plane — sign-in on the
 * console host, consent on the issuer, sign-up on its own — and choosing a language
 * discloses nothing and changes nothing but the next render.
 */
Route::post('/locale', LocaleController::class)->middleware('throttle:30,1')->name('locale.update');

/*
 * The apex — one destination, because there is one console.
 *
 * This used to fork on the plane: the root sent people to the account console and every
 * other host to the tenant one. Both of those are the same console now — the account's
 * projects, keys and billing are an AREA of it ({@see \App\Providers\ConsoleServiceProvider}),
 * shown to whoever's organization owns identity providers — so the fork had nothing left
 * to choose between, and every version of it that ever shipped was a bug: it read
 * multi-tenancy as `base_domains !== []` and 404'd the account console's own front door
 * on a per-domain deployment, and it resolved the platform root config-first while
 * SetEnvironment resolved it database-first, so a deployment setting both had the apex
 * comparing against one root while its own request had resolved to another.
 *
 * `PlaneResolver` still answers "which plane is this?" for the surfaces that genuinely
 * differ — the issuer endpoints, the environment-admin door. The apex is no longer one
 * of them.
 */
Route::get('/', fn (Request $request) => app(ConsoleSignIn::class)->active($request)
    // Login-host mode: the app host has no `/login`. The console's gate sends a signed-out
    // browser to the login host, and `?organization=` (the app switcher) rides along.
    ? redirect()->route('dashboard', $request->only(OrganizationHint::PARAMETER))
    : redirect()->route(session()->has(PlatformAuth::SESSION_KEY) ? 'dashboard' : 'login'))->name('home');
// …and `/dashboard` sends a person on the app host to `/orgs/{org}` for the organization
// this browser last used ({@see OrganizationPickerController::home()}), so `/` lands there.

// The configured marketing host supplies its own crawl policy before web middleware.
Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow:\n", 200,
    ['Content-Type' => 'text/plain; charset=UTF-8']));

/*
 * SAML 2.0 Identity Provider — the SingleSignOnService endpoint downstream SPs
 * federate to. The host owns the interactive "authenticate the subject" step
 * (this app uses its own session guard, not Laravel's default), so it overrides
 * the framework's thin controller with one wired to PlatformAuth; the package
 * still parses/validates the AuthnRequest and mints/signs the Response.
 *
 * Both bindings are accepted: HTTP-Redirect (GET) and HTTP-POST (cross-site form
 * POST — exempted from CSRF in bootstrap/app.php, as the package documents). The
 * metadata (GET /sso/saml/idp/metadata) and SLO endpoints stay with the package.
 *
 * `plane:issuer`, like every other IdP surface: the platform root serves a console like
 * any other host, but it is an identity provider for nobody, so it must not answer as one.
 * The package's own SAML routes are gated identically via `cbox-id.api.middleware`; these
 * app overrides would otherwise be the one hole left in that wall.
 */
Route::match(['get', 'post'], '/sso/saml/idp/sso', SamlIdpSsoController::class)
    // Closed while impersonating, like `/oauth/authorize`: a signed assertion is a
    // credential at the service provider, and an impersonation is a read-only look at the
    // person, never a way to sign in somewhere else AS them. The HTTP-Redirect binding is
    // a GET, so the method-based read-only guard alone let it through.
    ->middleware(['plane:issuer', 'throttle:30,1', EnforceImpersonationWindow::class, BlockDuringImpersonation::class])
    ->name('sso.saml.idp.sso');

/*
 * INBOUND federation — the browser half. The package's own ACS/callback validate the
 * assertion and return the resulting session as JSON, on the explicit understanding
 * that a hosting app turns it into a cookie. Nothing did, so an enterprise user
 * authenticated at their IdP and landed on a raw JSON blob — never signed in. That is
 * the entire value proposition of B2B SSO, so these override the package routes (this
 * file is registered first, so the app's binding wins).
 *
 * Unauthenticated by design on both: the assertion signature / id_token IS the
 * authentication. The SAML ACS is a cross-site form POST from the IdP, so it is
 * CSRF-exempt in bootstrap/app.php exactly as the package's route was.
 *
 * NOT plane-gated, unlike the IdP endpoint above — and that is the point of the split.
 * `plane:issuer` gates the ISSUER surface: a host that is not an identity provider must
 * not advertise or answer as one. Inbound federation is the opposite role (this server as
 * the RELYING party), and the ACCOUNT plane genuinely does it: an account's organization
 * lives in the platform-root environment, so home-realm discovery on `/login` and
 * `/signup` sends the member to `/sso/{oidc,saml}/{connection}/...` on the very host they
 * are standing on. Gating these 404'd that redirect and its callback, and an account org
 * with SsoEnforcement::Required and a verified domain was then locked out of the console
 * it had just secured: the password is refused and the SSO door does not exist.
 *
 * The environment scope on `Connection` is the real boundary, and it holds on either
 * plane: the platform root IS an environment, so a tenant's connection id resolves to
 * nothing here just as it always did.
 */
//
// IN THE VISITOR'S LANGUAGE (`locale`): every one of these can end on the sign-in page with
// a sentence saying why it did not sign anybody in, or send a link-step code, and both have
// to be in the language the person was just reading.
//
// THROTTLED AND NoStore, matching the package routes these shadow. Re-registering them
// here to escape `plane:issuer` also escaped `ApiServiceProvider`'s middleware, and the
// two were lost silently: `route:list` showed `web` alone. These do XML signature
// verification and JWT validation on wholly unauthenticated input — the most expensive
// unauthenticated work the platform does — and their responses carry a freshly minted
// session, which no cache may keep.
Route::post('/sso/saml/{connection}/acs', SamlAcsController::class)
    ->middleware(['throttle:30,1', NoStore::class, 'locale'])
    ->name('sso.saml.acs');
// Our SP metadata, served from our half alone so a DRAFT's works — the framework's needs the
// identity provider's half too, which is what an IdP importing it has not handed out yet.
// The framework's throttle, kept for the same reason the pair above keeps theirs.
Route::get('/sso/saml/{connection}/metadata', SamlMetadataController::class)
    ->middleware('throttle:300,1')
    ->name('sso.saml.metadata');
// GET AND POST. `response_mode=form_post` means the provider POSTs the callback from
// its own origin instead of redirecting with a query string, and Apple switches to it by
// itself once any scope beyond `openid` is requested — so a GET-only redirect URI answers
// every Sign in with Apple with 405, which the person reads as a cancellation. The
// controller takes `state` and `code` from the query or the body indifferently. CSRF is
// exempted for this URI in bootstrap/app.php, where the reasoning lives.
// The button's own leg. The framework's controller answers a switched-off connection or an
// unreachable provider with JSON, which is right for an API and wrong for a button; this
// shadows it and turns those into the sign-in page and a sentence (see the controller).
Route::get('/sso/oidc/{connection}/redirect', OidcRedirectController::class)
    ->middleware(['throttle:30,1', NoStore::class, 'locale'])
    ->name('sso.oidc.redirect');
Route::match(['get', 'post'], '/sso/oidc/{connection}/callback', OidcCallbackController::class)
    ->middleware(['throttle:30,1', NoStore::class, 'locale'])
    ->name('sso.oidc.callback');

// The OAuth 2.0 pair — providers that are not OpenID Providers (GitHub, Discord,
// Facebook). Both halves live here rather than in the framework because turning a
// completed federation into a session cookie is this application's job, and because
// there is no id_token, `state` alone carries CSRF on the callback.
//
// Throttled and NoStore like the OIDC and SAML doors beside them: the redirect carries a
// fresh `state` and the callback a single-use `code` and then a freshly minted session —
// no cache, shared or browser, may keep either answer.
Route::get('/sso/oauth2/{connection}/redirect', OAuth2RedirectController::class)
    ->middleware(['throttle:30,1', NoStore::class, 'locale'])
    ->name('sso.oauth2.redirect');
Route::get('/sso/oauth2/{connection}/callback', OAuth2CallbackController::class)
    ->middleware(['throttle:30,1', NoStore::class, 'locale'])
    ->name('sso.oauth2.callback');

/*
 * Signup, which is two things depending on the host ({@see SignupController}).
 *
 * On the SaaS shape's platform root it is "create your identity platform": it provisions an
 * account + its first environment. On a TENANT environment it is the vendor's own
 * self-service sign-up — an end user of their app creating an account and their team —
 * and it is open only when that environment has switched it on; with the switch off the
 * page sends the person to sign in with an explanation, and the POST refuses. In the
 * single-tenant shape the gate is a no-op and it is a Tier-1 join.
 *
 * `plane:signup` rather than `plane:account`, which is what made every tenant's sign-in
 * page link to a 404.
 */
Route::middleware(['plane:signup', 'platform.auth:optional', 'locale', 'throttle:20,1'])->prefix('start')->group(function (): void {
    Route::get('/', [ProductSignupController::class, 'show'])->name('product-signup.show');
    Route::get('/identity', [ProductSignupController::class, 'identity'])->name('product-signup.identity');
    Route::get('/signin', [ProductSignupController::class, 'signin'])->name('product-signup.signin');
    Route::get('/switch', [ProductSignupController::class, 'switch'])->name('product-signup.switch');
    Route::post('/team', [ProductSignupController::class, 'team'])->name('product-signup.team');
    Route::post('/waitlist', [ProductSignupController::class, 'join'])->name('product-signup.join');
    Route::post('/invitation', [ProductSignupController::class, 'admit'])->name('product-signup.admit');
});

Route::middleware(['plane:signup', 'platform.guest', 'locale'])->group(function (): void {
    Route::get('/signup', [SignupController::class, 'show'])->name('signup');
    Route::post('/signup', [SignupController::class, 'register'])->name('signup.register');
});

/*
 * Guest — the sign-in surface, on `plane:console` and therefore on EVERY host this
 * deployment answers on, the platform root included.
 *
 * It used to be `plane:subject`, which meant "not the platform root", so `cboxid.com/login`
 * was a 404: the one host every account member already has an identity on was the one host
 * they could not sign in to as themselves. The root is a tenant like any other — what it
 * has that acme.cboxauth.com does not is the operator area and the account plane standing
 * alongside this console, not the absence of one. The IdP protocol surface it must NOT
 * serve moved to `plane:issuer`, which is the question that was actually being asked here.
 */
Route::middleware(['plane:console', 'platform.guest', 'locale'])->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    // The environment's own sign-in page, always — even when `/login` goes straight to the
    // identity provider the environment signs in through ({@see SignInThrough}). The way in
    // for the platform's operators when that provider is down.
    Route::get('/login/direct', [LoginController::class, 'direct'])->name('login.direct');
    // Identifier-first: the address alone, so its home realm can be discovered before a
    // password form is drawn. A server step, because the domain map is the server's.
    Route::post('/login/identify', [LoginController::class, 'identify'])->name('login.identify');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
    // Mails a sign-in link to whatever address is typed in: metered per (address, email) and
    // per address in front of the controller's own friendlier refusal ({@see WebRateLimiters}).
    Route::post('/login/magic-link', [LoginController::class, 'magicLink'])->middleware(['throttle:magic-link-send', RequireSignInMethod::class.':magic_link'])->name('login.magic-link');

    // The branded door: same page, painted in one organization's colours.
    Route::get('/o/{slug}/login', [LoginController::class, 'show'])->name('login.branded');
    // Opening the link renders a button; pressing it signs in. Mail scanners fetch every
    // link they see, so a GET that redeemed handed the session to the scanner. Only the
    // POST looks the token up, so only the POST is throttled ({@see WebRateLimiters}).
    // Behind the environment's magic-link switch, both halves: a link mailed before the
    // switch was turned off is closed with it (the framework refuses the redemption too).
    Route::get('/magic/{token}', [MagicLinkController::class, 'show'])->middleware(RequireSignInMethod::class.':magic_link')->name('magic.redeem');
    Route::post('/magic/{token}', [MagicLinkController::class, 'redeem'])->middleware(['throttle:link-token', RequireSignInMethod::class.':magic_link'])->name('magic.redeem.store');

    // Password reset — request a link, then choose a new password from the token.
    // Explicitly closed to an impersonator (the guest guard already bounces an
    // authenticated subject, but a credential change must be a provable no-op).
    Route::middleware(BlockDuringImpersonation::class)->group(function (): void {
        Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
        Route::post('/forgot-password', [PasswordResetController::class, 'send'])->name('password.email');
        Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
        // The token travels in the BODY here, not the path. A password in a form whose
        // action carries the token would put both in the same request either way, but a
        // token in a URL is also in the browser's history and in any referrer the page
        // emits — and this one is a live credential until it is spent.
        Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
    });

    // Passkey (WebAuthn) sign-in — no session required; the assertion is the proof. Both
    // halves are throttled: the first writes a fresh challenge into the session for any
    // anonymous caller, the second is a credential check ({@see WebRateLimiters}).
    Route::post('/passkeys/login/options', [PasskeyController::class, 'loginOptions'])->middleware(['throttle:passkey', RequireSignInMethod::class.':passkeys'])->name('passkeys.login.options');
    Route::post('/passkeys/login', [PasskeyController::class, 'login'])->middleware(['throttle:passkey', RequireSignInMethod::class.':passkeys'])->name('passkeys.login');

    // Social sign-in (Google, GitHub, Microsoft) over OAuth. NoStore for the same reason
    // as the SSO doors: a `state`, then a single-use `code` and a new session.
    Route::get('/auth/{provider}/redirect', [SocialController::class, 'redirect'])->middleware(NoStore::class)->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialController::class, 'callback'])->middleware(NoStore::class)->name('social.callback');
});

// The MFA challenge sits between password and a full session, so it is neither
// fully guest nor fully authenticated. The pending sign-in in the session is the
// authorization; there is no guard here that could ask a better question.
Route::get('/mfa', [MfaController::class, 'show'])->middleware('locale')->name('mfa');
Route::post('/mfa', [MfaController::class, 'verify'])->middleware('locale')->name('mfa.verify');
Route::match(['GET', 'POST'], '/mfa/mobile', MobileApprovalController::class)->defaults('purpose', 'login')->middleware(['throttle:60,1', BlockDuringImpersonation::class])->name('mfa.mobile');
Route::post('/mfa/recovery', [MfaController::class, 'recover'])->middleware('locale')->name('mfa.recover');
// A texted code: one request to send it, one to check it. Sending is bounded by the SMS
// toll-fraud guard and the OTP issue caps; checking shares the challenge's throttle.
Route::post('/mfa/sms/send', [MfaController::class, 'sendSms'])->middleware('locale')->name('mfa.sms.send');
Route::post('/mfa/sms', [MfaController::class, 'verifySms'])->middleware('locale')->name('mfa.sms.verify');

// The adaptive-risk step-up (emailed one-time code) sits in the same interstitial
// state: primary auth passed, but an elevated risk assessment demands a second
// factor before the session is established.
Route::get('/login/step-up', [OtpStepUpController::class, 'show'])->middleware('locale')->name('login.step-up');
Route::post('/login/step-up', [OtpStepUpController::class, 'verify'])->middleware('locale')->name('login.step-up.verify');
Route::post('/login/step-up/resend', [OtpStepUpController::class, 'resend'])->middleware('locale')->name('login.step-up.resend');

/*
 * THE LINK STEP — "Link your Google account to sn@cbox.dk?".
 *
 * A social or SSO sign-in came back vouching for an address that already belongs to an
 * account here, through an identity that is not linked to it yet. Never a silent merge and
 * never a dead end: the identity is held (signed, server-side, ten minutes, single use) and
 * the person proves the existing account is theirs — its second factor, its password, or a
 * code mailed to it — before the identity is linked and they are signed in. See
 * {@see \App\Platform\AccountLinking\AccountLinking}.
 *
 * The same in-between state as `/mfa` and the step-up above, so the same shape: no guard,
 * because the held link in the session IS the authorization and the page answers a missing
 * one by sending the person back to sign in with a sentence. The answers are throttled per
 * source here and per account inside.
 */
Route::middleware('locale')->group(function (): void {
    Route::get('/login/link', [LinkAccountController::class, 'show'])->name('login.link');
    Route::post('/login/link', [LinkAccountController::class, 'verify'])->middleware('throttle:20,1')->name('login.link.verify');
    Route::post('/login/link/code', [LinkAccountController::class, 'send'])->middleware('throttle:10,1')->name('login.link.code');
    Route::post('/login/link/cancel', [LinkAccountController::class, 'cancel'])->name('login.link.cancel');
});

// Invitation acceptance — the token is the proof; accepting signs the invitee in.
// Blocked during impersonation (defense-in-depth: never mutate account state, and
// never re-establish a session, while acting as someone).
//
// THE GET SPENDS NOTHING. It shows who is inviting whom to what, and the POST accepts:
// Outlook Safe Links and every other mail scanner fetch the link before the invitee does,
// and on a GET that fetch accepted the invitation and signed the SCANNER in.
Route::middleware([BlockDuringImpersonation::class, 'locale'])->group(function (): void {
    // Both verbs look the token up — the page to say who is inviting whom — so both are
    // metered, per (address, token) and per address ({@see WebRateLimiters}).
    Route::get('/invitations/{token}/accept', [InvitationController::class, 'show'])->middleware('throttle:link-token')->name('invitation.accept');
    Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])->middleware('throttle:link-token')->name('invitation.accept.store');

    // Email verification — the token is the proof; clickable while signed in or out. The
    // same two steps, for the same reason: a scanner confirming the address first left the
    // person holding a link that said it was invalid.
    Route::get('/verify-email/{token}', [EmailVerificationController::class, 'show'])->name('verification.verify');
    Route::post('/verify-email/{token}', [EmailVerificationController::class, 'verify'])->middleware('throttle:link-token')->name('verification.verify.store');
});

Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

/*
 * LOGIN-HOST MODE: the console's door. The app host serves no sign-in page; the console is
 * a relying party of the login host ({@see ConsoleSignIn}). `/auth/start` sends the browser
 * to `{login host}/oauth/authorize` as the console's own client, `/auth/callback` redeems
 * the code and starts the console's session. The same pair carries a step-up
 * (`?step_up=`), which is why an impersonator is kept out of it like the sudo screens.
 * Both answer 404 in single-host mode. `platform.auth:optional` only tells the controller
 * who, if anybody, this browser already is.
 */
Route::middleware(['plane:console', BlockDuringImpersonation::class, 'platform.auth:optional', 'locale', 'throttle:60,1'])
    ->prefix('auth')->group(function (): void {
        Route::get('/start', [ConsoleSignInController::class, 'start'])->name('console.auth.start');
        Route::get('/callback', [ConsoleSignInController::class, 'callback'])->name('console.auth.callback');
    });

// Where every sign-out lands, on every host — a page, not a door. Sending people to a sign-in
// door instead let an environment console's gate hand them straight back in
// ({@see SignedOutController}). Ungated: it must render whoever asks, and never redirect.
Route::get('/signed-out', [SignedOutController::class, 'show'])->middleware('locale')->name('signed-out');

// Exit impersonation. Gated on the marker (not operator auth) inside the
// controller — while impersonating the browser is purely the subject, with no
// operator key to authenticate against. CSRF-protected via the web group.
Route::post('/impersonation/exit', [ImpersonationController::class, 'exit'])->name('impersonation.exit');
// An environment console's impersonation, stepping onto the environment's own host: a
// signed, single-use link the console hands out ({@see ImpersonationController::launch()}).
Route::middleware(['plane:issuer', 'signed:relative', 'throttle:30,1', 'locale'])
    ->get('/impersonation/launch', [ImpersonationController::class, 'launch'])
    ->name('impersonation.launch');

/*
 * Interactive OIDC/OAuth consent — Cbox ID as an identity provider.
 *
 * Deliberately OUTSIDE `platform.auth`. OIDC Core §3.1.2.6 requires an unauthenticated
 * `prompt=none` request to return `error=login_required` TO THE CLIENT, and an auth
 * middleware redirects to /login before the component can answer. That broke silent
 * renew outright: oidc-client-ts, angular-auth-oidc-client and @auth0/auth0-spa-js all
 * load /authorize?prompt=none in a hidden iframe and await a postMessage — instead they
 * got the login page framed (or blocked by X-Frame-Options), the promise never resolved,
 * and the SPA signed the user out on every token refresh.
 *
 * The component authenticates for itself: prompt=none answers the client, anything else
 * redirects to sign-in with the intended URL preserved.
 */
Route::match(['get', 'post'], '/oauth/authorize', [OAuthConsentController::class, 'show'])
    /*
     * ONE ROUTE, BOTH METHODS. OIDC Core §3.1.2.1: "The Authorization Server MUST support
     * the use of the HTTP GET and POST methods." Form-POST is how a client sends a
     * `request` object, a `claims` payload or a long `login_hint` that will not survive a
     * URL length limit, and it is exercised by the OpenID basic-certification suite.
     *
     * The POST is CSRF-exempt by definition — it arrives cross-site from the relying party,
     * which has no Laravel token to send — and nothing is minted on it: the controller
     * re-validates client, redirect_uri, scope and PKCE from scratch on either method, and
     * approving is a separate request of its own.
     *
     * `platform.auth:optional` RESOLVES the signed-in subject without requiring one.
     * Removing the middleware outright was wrong: CurrentUser is populated only there, so
     * check() was permanently false and NO authorization code could be issued.
     *
     * BlockDuringImpersonation because this endpoint MINTS CREDENTIALS. Every other
     * credential-establishing route carries it — password reset, invitation, email
     * verification, sudo, org switch, passkey registration, social connect — and this one
     * issues the longest-lived credential of the set: a refresh token that outlives both
     * the impersonation window and the operator's session, attributed to the person being
     * impersonated.
     *
     * `plane:mcp-client`, not `plane:first-party`: at the platform root this also serves an
     * MCP client signing a person in for the root's `/mcp` (App\Platform\OAuth\RootMcpOAuth)
     * — the root is still nobody's identity provider. `throttle:oauth-authorize` meters that
     * per address there and nothing anywhere else ({@see \App\Http\WebRateLimiters}).
     */
    ->middleware(['plane:mcp-client', 'throttle:oauth-authorize', EnforceImpersonationWindow::class, BlockDuringImpersonation::class, 'platform.auth:optional', 'locale'])
    ->name('oauth.authorize');

/*
 * The two answers, each its own route.
 *
 * Under Volt these were component methods on the shared update endpoint, which is exactly
 * why the impersonation guard had to hang off Livewire's `call` event — and why it could
 * not see the consent-skip path, which reaches issuance from `mount()`. Both are ordinary
 * requests now, and the id in the URL names one PENDING request held server-side: the
 * browser never receives the client, the redirect URI, the scopes or the challenge, so it
 * cannot influence any of them.
 */
Route::post('/oauth/authorize/{authorization}/approve', [OAuthConsentController::class, 'approve'])
    ->middleware(['plane:mcp-client', 'throttle:oauth-authorize', EnforceImpersonationWindow::class, BlockDuringImpersonation::class, 'platform.auth:optional', 'locale'])
    ->name('oauth.authorize.approve');

Route::post('/oauth/authorize/{authorization}/deny', [OAuthConsentController::class, 'deny'])
    ->middleware(['plane:mcp-client', 'throttle:oauth-authorize', EnforceImpersonationWindow::class, BlockDuringImpersonation::class, 'platform.auth:optional', 'locale'])
    ->name('oauth.authorize.deny');

/*
 * The hosted organization steps, and the consent screen they lead back to.
 *
 * Same middleware as the answers above, for the same reasons: each can end in a code being
 * minted, so none may be reached while impersonating, and each names only a PENDING request
 * held server-side under an opaque id. The browser posts an organization id and a name —
 * never the client, the redirect URI or the challenge — and the id it posts is re-checked
 * against the membership tables on the request that uses it.
 *
 * The consent screen has a GET of its own because the steps POST: answering a POST with
 * the page would leave the browser on the step's URL, where a reload re-submits a choice
 * that was already spent.
 */
Route::middleware(['plane:mcp-client', 'throttle:oauth-authorize', EnforceImpersonationWindow::class, BlockDuringImpersonation::class, 'platform.auth:optional', 'locale'])
    ->group(function (): void {
        Route::get('/oauth/authorize/{authorization}', [OAuthConsentController::class, 'review'])
            ->name('oauth.authorize.review');
        Route::get('/oauth/authorize/{authorization}/organization', [OAuthConsentController::class, 'organization'])
            ->name('oauth.authorize.organization');
        Route::post('/oauth/authorize/{authorization}/organization', [OAuthConsentController::class, 'chooseOrganization'])
            ->name('oauth.authorize.organization.choose');
        Route::get('/oauth/authorize/{authorization}/organization/new', [OAuthConsentController::class, 'createOrganization'])
            ->name('oauth.authorize.organization.create');
        Route::post('/oauth/authorize/{authorization}/organization/new', [OAuthConsentController::class, 'storeOrganization'])
            ->middleware('throttle:20,1')
            ->name('oauth.authorize.organization.store');
    });

/*
 * THE "NO ORGANIZATION" SCREEN of the Cbox realm (App\Platform\Organizations\OrganizationRequired): a signed-in
 * person with no organization accepts an invitation or continues with a personal
 * organization, and is sent on to the authorization or console page that sent them here.
 * No plane: it is reached from the issuer's authorize endpoint and from the console alike.
 * Never during impersonation, which must not found or join anything for the person.
 * Behind the customer console's door like every signed-in page: a customer's own
 * environment has no such screen, and answers 404.
 */
Route::middleware([EnforceImpersonationWindow::class, BlockDuringImpersonation::class, 'platform.auth', 'locale', 'console.customer'])
    ->group(function (): void {
        Route::get('/organization-required', [NoOrganizationController::class, 'show'])->name('organization.required');
        Route::post('/organization-required/personal', [NoOrganizationController::class, 'personal'])
            ->middleware('throttle:20,1')
            ->name('organization.required.personal');
        Route::post('/organization-required/invitations/{invitation}/accept', [NoOrganizationController::class, 'accept'])
            ->middleware('throttle:20,1')
            ->name('organization.required.accept');
    });

/*
 * ON TO WHERE THIS BROWSER WAS GOING (App\Http\Controllers\Auth\ContinueController): the
 * authorization waiting in the session, else the app a mailed link named, else the console.
 * No plane, like the screen above: it is reached from the issuer's pages and from a person's
 * own. It reads nothing from its address. Through the customer console's door like every
 * signed-in route, which serves it: it belongs to no page, as a ceremony does.
 */
Route::middleware([EnforceImpersonationWindow::class, 'platform.auth', 'locale', 'console.customer'])
    ->get('/continue', ContinueController::class)
    ->name('app.continue');

/*
 * Admin Portal — a single-use setup link. An external IT admin opens it with
 * NO platform account and sets up what the link's intents cover for one org —
 * SSO, directory sync, domains, log streams, SAML certificate renewal — nothing
 * else. These live in the guest area and must never be reachable via a platform
 * session; the scoped portal session (distinct key) is the only thing that
 * unlocks /setup.
 *
 * `plane:console`, which is where the link is minted: /connections is a console page, so
 * the URL is always generated on the host whose console minted it, and redeemed on the
 * same one. That now includes the platform root, and correctly — the root has
 * organizations of its own with connections of their own, and until it had a console it
 * could mint a portal link nobody could open. The environment scope on the token's
 * organization is the real boundary and is unchanged: a tenant's link resolves to nothing
 * on another host, root included.
 */
Route::middleware(['plane:console', 'locale'])->group(function (): void {
    Route::get('/setup/expired', [PortalSetupController::class, 'expired'])->name('portal.expired');

    /*
     * "All set", OUTSIDE the portal session — because finishing ENDS that session. A
     * completion that re-rendered the setup screen would be answered by the middleware's
     * bounce to the expired page, which is the wrong sentence for somebody who has just
     * succeeded.
     */
    Route::get('/setup/done', [PortalSetupController::class, 'done'])->name('portal.done');

    Route::middleware('portal.session')->group(function (): void {
        // The checklist: one card per intent the link covers, each with its progress.
        Route::get('/setup', [PortalSetupController::class, 'show'])->name('portal.setup');

        /*
         * One page per intent, and each write its own route. Every write is an ACTION run as
         * the portal session's principal, which refuses whatever the link's intents do not
         * cover — a link opened for directory sync cannot add a domain by forming the
         * request — and each page 404s for a session whose link does not cover it.
         */
        Route::get('/setup/single-sign-on', [PortalSsoController::class, 'show'])->name('portal.sso');
        Route::post('/setup/connections', [PortalSsoController::class, 'store'])->name('portal.connections.store');
        Route::patch('/setup/connections/{connection}', [PortalSsoController::class, 'update'])->name('portal.connections.update');
        Route::post('/setup/connections/{connection}/metadata', [PortalSsoController::class, 'metadata'])->name('portal.connections.metadata');
        Route::post('/setup/connections/{connection}/activate', [PortalSsoController::class, 'activate'])->name('portal.connections.activate');

        Route::get('/setup/domains', [PortalDomainController::class, 'show'])->name('portal.domains');
        Route::post('/setup/domains', [PortalDomainController::class, 'store'])->name('portal.domains.store');
        Route::post('/setup/domains/{domain}/verify', [PortalDomainController::class, 'verify'])->name('portal.domains.verify');
        Route::delete('/setup/domains/{domain}', [PortalDomainController::class, 'destroy'])->name('portal.domains.destroy');

        Route::get('/setup/directory-sync', [PortalDirectoryController::class, 'show'])->name('portal.directories');
        Route::post('/setup/directories', [PortalDirectoryController::class, 'store'])->name('portal.directories.store');
        Route::post('/setup/directories/{directory}/rotate', [PortalDirectoryController::class, 'rotate'])->name('portal.directories.rotate');
        Route::get('/setup/hr-system', [PortalHrisController::class, 'show'])->name('portal.hris');
        Route::post('/setup/hr-system', [PortalHrisController::class, 'store'])->name('portal.hris.store');
        Route::post('/setup/hr-system/{directory}/sync', [PortalHrisController::class, 'sync'])->name('portal.hris.sync');

        Route::get('/setup/log-streams', [PortalLogStreamController::class, 'show'])->name('portal.log-streams');
        Route::post('/setup/log-streams', [PortalLogStreamController::class, 'store'])->name('portal.log-streams.store');
        Route::post('/setup/log-streams/{stream}/test', [PortalLogStreamController::class, 'test'])->name('portal.log-streams.test');
        Route::delete('/setup/log-streams/{stream}', [PortalLogStreamController::class, 'destroy'])->name('portal.log-streams.destroy');

        Route::get('/setup/certificates', [PortalCertificateController::class, 'show'])->name('portal.certificates');
        Route::post('/setup/certificates/{connection}', [PortalCertificateController::class, 'stage'])->name('portal.certificates.stage');
        Route::post('/setup/certificates/{connection}/activate', [PortalCertificateController::class, 'activate'])->name('portal.certificates.activate');

        Route::post('/setup/finish', [PortalSetupController::class, 'finish'])->name('portal.finish');

        // A link covering `audit_logs` opens the organization's audit events instead of a
        // setup screen: read-only, and a CSV of them streamed straight down (a GET, like
        // any download — it changes nothing). The organization is the portal session's.
        Route::get('/setup/audit-logs', [PortalAuditLogController::class, 'index'])->name('portal.audit-logs');
        Route::get('/setup/audit-logs/export', [PortalAuditLogController::class, 'export'])->name('portal.audit-logs.export');
    });

    // The link is pasted into mail, Slack or Teams, and every one of those previews it —
    // so opening it renders a button and only the POST spends it.
    // An audit-log export's CSV, behind the signed, minutes-long URL the export hands out —
    // the URL is the credential, so a backend holding only a management key can fetch it.
    // The export is environment-owned: a URL replayed on another environment's host finds
    // nothing.
    Route::get('/audit-logs/exports/{export}/download', AuditLogExportDownloadController::class)
        ->middleware(['signed', 'throttle:60,1'])
        ->name('audit-logs.exports.download');

    Route::get('/setup/{token}', [AdminPortalController::class, 'show'])->name('portal.enter');
    Route::post('/setup/{token}', [AdminPortalController::class, 'enter'])->middleware('throttle:link-token')->name('portal.enter.store');
});

/*
 * The authenticated console — every host, on `plane:console`.
 *
 * It used to be `plane:subject`, which meant "every host except the platform root", so a
 * person who signed in at the root had nowhere to land: `/dashboard`, `/account`,
 * `/settings` — the whole console — 404'd there. The root is a tenant, and its subjects
 * get the same console every other tenant's do. What the root still does not serve is the
 * IdP protocol surface (`plane:issuer`) and the environment-admin door
 * (`plane:environment`); those are different questions and are now asked as such.
 *
 * `console.customer` NARROWS IT ON A CUSTOMER'S ENVIRONMENT HOST, and nowhere else. There
 * the person signed in administers their company's organization inside somebody else's
 * product, and gets an admin portal (members, single sign-on and its domains, directory
 * sync, roles, the audit log) plus their own pages; the product's administration — apps,
 * webhooks, the vault and the rest — is the environment console's, at `/admin`. Every route
 * below stays REGISTERED, because on a single-tenant install and at the platform root this
 * group is the only console there is. See {@see \App\Platform\Console\CustomerConsole}.
 */
Route::get('/switch-app', AppsController::class)
    ->middleware(['plane:console', 'platform.auth', 'locale.console', 'console.customer'])->name('apps');
// A support session's step onto the environment's own host, from the console on the app
// host: a signed, single-use link ({@see SupportLaunchController}).
Route::middleware(['plane:issuer', 'signed:relative', 'throttle:30,1'])
    ->get('/support/launch/{session}', SupportLaunchController::class)
    ->name('support.launch');

// The console's own app switcher (`<cbox-app-switcher>`): the signed-in person's catalog as
// JSON, straight from the catalog. Not under `/apps`, which is the OAuth clients' page.
// Every console layout draws the switcher, the environment console's too, so nobody signed
// in to the console gets an empty list, as the shared prop it replaces gave them.
Route::get('/switch-app/catalog', AppCatalogFeedController::class)
    ->middleware(['plane:console', EnforceImpersonationWindow::class, 'platform.auth:optional'])->name('apps.catalog');

Route::middleware(['plane:console', EnforceImpersonationWindow::class, 'platform.auth', 'locale.console', 'console.customer', 'console.root'])->group(function (): void {
    Route::get('/support/session', App\Assistant\SessionController::class)->middleware('throttle:30,1')->name('support.session');
    Route::post('/interface-language', ConsoleLocaleController::class)->name('console.locale.update');
    // Switch app's favourites: the person's own, in Cbox ID's shared `app_switcher` property
    // (AppFavoritesController). Its list is Billing's, at `/switch-app/billing`
    // (App\Providers\ShellServiceProvider).
    Route::get('/switch-app/favorites', [AppFavoritesController::class, 'show'])->name('apps.favorites');
    Route::put('/switch-app/favorites', [AppFavoritesController::class, 'update'])->middleware('throttle:60,1')->name('apps.favorites.update');
    // Live updates: may this person's page listen on its channels? See RealtimeAuthController.
    Route::get('/realtime/auth', RealtimeAuthController::class)->middleware('throttle:120,1')->name('realtime.auth');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/checklist/dismiss', [DashboardController::class, 'dismissChecklist'])->name('dashboard.checklist.dismiss');

    // The guided first run. Deliberately NOT in the nav registry: it is where a fresh
    // organization is sent once, and where the dashboard checklist links back to —
    // an entry that would sit there dead for the rest of the org's life is clutter.
    Route::get('/get-started', [GetStartedController::class, 'index'])->name('get-started');
    Route::post('/get-started/dismiss', [GetStartedController::class, 'dismiss'])->name('get-started.dismiss');

    // ⌘K, confined to this person's organization. JSON for the palette.
    Route::get('/search', ConsoleSearchController::class)->name('search');

    // Multi-account: choose/switch among accounts signed in on this browser, or add
    // another. /accounts/add reuses the login screen but for an already-authenticated
    // user, so a new sign-in is ADDED (a switchable account) rather than replacing.
    Route::get('/settings/accounts', [AccountsController::class, 'index'])->middleware('locale')->name('accounts');
    // A POST, because it moves the session. A GET that changes who you are is a GET any
    // image tag on any page can make.
    Route::post('/settings/accounts', [AccountsController::class, 'switchTo'])->middleware('locale')->name('accounts.switch');
    /*
     * The SAME sign-in page, for somebody already signed in.
     *
     * It is the login controller and not a page of its own because "add another account"
     * IS a sign-in — the only difference is what the session does with the result, which
     * is a decision the sign-in POST makes rather than one the form has to know.
     */
    Route::get('/settings/accounts/add', [LoginController::class, 'show'])->middleware('locale')->name('accounts.add');

    // The forced password change. Inside the authenticated group on purpose: the hold
    // that sends people here (see {@see \App\Http\Middleware\Authenticate}) exempts this
    // one route, so it is reachable only by someone who is signed in and owes a change.
    Route::get('/password/change', [ChangePasswordController::class, 'edit'])->middleware('locale')->name('password.change');
    Route::post('/password/change', [ChangePasswordController::class, 'update'])->middleware('locale')->name('password.change.update');

    // My account — every user's self-service security center (password, 2FA,
    // passkeys, sessions). Available to members and admins alike.
    Route::get('/settings', [AccountController::class, 'show'])->name('account');
    Route::get('/settings/services', [ServiceAccessController::class, 'index'])->name('account.services');
    Route::post('/settings/services/{program}/waitlist/leave', [ServiceAccessController::class, 'leave'])->where('program', '[A-Za-z0-9_]{1,64}')->middleware('throttle:10,1')->name('account.services.leave');
    Route::post('/settings/services/{program}/waitlist', [ServiceAccessController::class, 'join'])->where('program', '[A-Za-z0-9_]{1,64}')->middleware('throttle:10,1')->name('account.services.join');

    /*
     * EVERY WRITE ON THAT PAGE EXCEPT THE NAME IS BEHIND `sudo`, ON THE ROUTE.
     *
     * Under Volt each action opened with a private `requiresSudo()` call, because every one
     * of them arrived at `/livewire/update` where route middleware could not distinguish
     * them. There is a route per write now, so the gate is the stack's — strictly stronger,
     * and impossible to forget in a new action.
     *
     * The display name is deliberately outside it: a name is not a credential and changing
     * it grants nothing, so making somebody re-enter their password to fix a typo would be
     * charging for nothing.
     */
    Route::patch('/settings/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    // Leaving one of your own organizations, from your own page: on the login host and on a
    // customer environment's host there is no People page to do it from. Not behind the
    // step-up, as the People page's own "Leave organization" is not: it gives up access.
    Route::post('/settings/organizations/{organization}/leave', [AccountController::class, 'leaveOrganization'])
        ->where('organization', '[A-Za-z0-9_]{1,64}')
        ->name('account.organizations.leave');
    // Renaming a passkey is outside the step-up for the same reason the name above is: a
    // label is not a credential, and changing it grants nothing. Adding and removing one
    // are behind it.
    Route::patch('/settings/two-factor/apps/{factor}', [AccountController::class, 'renameTotpDevice'])->name('account.mfa.totp.update');
    Route::patch('/settings/passkeys/{passkey}', [AccountController::class, 'renamePasskey'])->name('account.passkeys.update');
    // The console's "Send confirmation link" — the button the unconfirmed-email refusal
    // points at. Limited per person inside the action as well.
    Route::post('/settings/email/confirmation', [AccountController::class, 'sendEmailConfirmation'])
        ->middleware('throttle:verification-resend')
        ->name('account.email.confirmation');

    Route::middleware('sudo')->group(function (): void {
        Route::post('/settings/password', [AccountController::class, 'updatePassword'])->name('account.password.update');
        Route::delete('/settings/two-factor/apps/{factor}', [AccountController::class, 'removeTotpDevice'])->name('account.mfa.totp.destroy');
        Route::post('/settings/two-factor/enrol', [AccountController::class, 'enrolMfa'])->name('account.mfa.enrol');
        Route::post('/settings/two-factor/confirm', [AccountController::class, 'confirmMfa'])->name('account.mfa.confirm');
        Route::post('/settings/two-factor/recovery-codes', [AccountController::class, 'regenerateRecoveryCodes'])->name('account.mfa.recovery-codes');
        // A phone number as a second factor: enrol (text a code), confirm, remove.
        Route::post('/settings/two-factor/sms', [AccountController::class, 'enrolSms'])->name('account.mfa.sms.enrol');
        Route::post('/settings/two-factor/sms/confirm', [AccountController::class, 'confirmSms'])->name('account.mfa.sms.confirm');
        Route::delete('/settings/two-factor/sms', [AccountController::class, 'removeSms'])->name('account.mfa.sms.destroy');
        Route::delete('/settings/passkeys/{passkey}', [AccountController::class, 'removePasskey'])->name('account.passkeys.destroy');
        Route::delete('/settings/social/{provider}', [AccountController::class, 'unlinkProvider'])->name('account.social.destroy');
        // MY ACCOUNT › SIGN-IN METHODS. Disconnecting is an action (REST and MCP too);
        // connecting sends this browser to the provider through the environment's own
        // connection and links on the way back — a ceremony, so a GET that leaves.
        Route::delete('/settings/sign-in-methods/{identity}', [AccountController::class, 'disconnectSignInMethod'])
            ->middleware(BlockDuringImpersonation::class)
            ->name('account.sign-in-methods.destroy');
        Route::get('/settings/sign-in-methods/{connection}/connect', [AccountController::class, 'connectSignInMethod'])
            ->middleware(BlockDuringImpersonation::class)
            ->name('account.sign-in-methods.connect');
    });

    /*
     * DELETE MY ACCOUNT — the address apps open for Apple's in-app account deletion
     * (5.1.1(v)), so a contract: the path stays. Translated (`locale`), because the people
     * who land here are an app's own users. The delete is behind a fresh sign-in and closed
     * to a support session acting as the person ({@see AccountDeletionController}).
     */
    Route::get('/settings/delete-account', [AccountDeletionController::class, 'show'])
        ->middleware('locale')
        ->name('account.delete');
    Route::delete('/settings/delete-account', [AccountDeletionController::class, 'destroy'])
        ->middleware(['locale', 'sudo', BlockDuringImpersonation::class, 'throttle:5,1'])
        ->name('account.delete.destroy');

    // WHERE YOU ARE SIGNED IN, AND WHAT CAN ACT AS YOU. Its own page rather than a fourth
    // section on `/account`: that page is about the credentials you hold — password,
    // passkeys, 2FA — and this is about what is currently holding YOU. A person arrives
    // here with a different question ("is any of this not me?") and usually in a hurry.
    Route::get('/settings/activity', [AccountActivityController::class, 'index'])->name('account.activity');

    // YOUR APPS: every app this person may open, recently used first, grouped by what each
    // is for. The account's home where an environment publishes apps.
    Route::get('/settings/apps', [AccountAppsController::class, 'index'])->name('account.apps');
    // An invitation waiting for this person's address, accepted from their own page.
    Route::post('/settings/invitations/{invitation}/accept', [AccountController::class, 'acceptInvitation'])
        ->middleware(BlockDuringImpersonation::class)
        ->name('account.invitations.accept');
    // Language, regional format, time zone and theme, the account menu's four choices.
    Route::get('/settings/preferences', [AccountPreferencesController::class, 'index'])->name('account.preferences');

    // The three levers on that page, each its own route. Under Volt they shared
    // `/livewire/update` with every other action in the console, which is why each had to
    // re-derive the acting subject and re-check the target by hand; they still resolve
    // their target against the signed-in subject, because a route parameter is the
    // client's too.
    Route::post('/settings/sessions/{session}/revoke', [AccountActivityController::class, 'revokeSession'])
        ->name('account.sessions.revoke');
    /*
     * BEHIND `sudo`, unlike its two neighbours, and the difference is the blast radius.
     *
     * Signing out ONE session is targeted and costs its owner a sign-in; withdrawing one
     * application's grant costs it a re-approval. This ends every other session at once —
     * the account-wide lever — which is exactly what somebody at a borrowed, unlocked
     * laptop would pull to lock the real owner out while keeping the tab in front of them.
     *
     * The account page has always gated its copy of this button; the two pages share one
     * route now, so they share one answer, and it is the stricter one.
     */
    Route::post('/settings/sessions/revoke-others', [AccountActivityController::class, 'revokeOtherSessions'])
        ->middleware('sudo')
        ->name('account.sessions.revoke-others');
    Route::delete('/settings/applications/{client}', [AccountActivityController::class, 'revokeApplication'])
        ->name('account.applications.destroy');

    /*
     * API KEYS FOR THE APPS BUILT ON THIS ENVIRONMENT — the person's own, for the apps that
     * declared a key prefix. `?client_id=…&return_to=…` is the deep link the SDKs send
     * people to, and it is a contract: the path and both parameters stay.
     *
     * No `sudo` on creating one, deliberately — see AccountApiKeyController. The console is
     * read-only during a support session, so nobody acting as somebody else mints one.
     */
    Route::get('/settings/api-keys', [AccountApiKeyController::class, 'index'])->name('account.api-keys');
    Route::post('/settings/api-keys', [AccountApiKeyController::class, 'store'])->name('account.api-keys.store');
    Route::delete('/settings/api-keys/{key}', [AccountApiKeyController::class, 'destroy'])->name('account.api-keys.revoke');

    /*
     * CONNECTED SERVICES (Pipes) — the third-party accounts a person connected so an app
     * here may act through them, and the connect flow. HOSTED and translated (`locale`):
     * the people who land here are an app's end users, deep-linked from that app with
     * `?client_id=…&return_to=…`, which is a contract like the API keys page's.
     *
     * Closed to an impersonator: connecting would attach the IMPERSONATOR's GitHub to the
     * person, and disconnecting is theirs to decide. No `sudo` — this adds no way in, and
     * the provider's own consent screen is the confirmation.
     */
    Route::middleware('locale')->group(function (): void {
        Route::get('/settings/connected-services', [ConnectedServiceController::class, 'index'])->name('account.pipes');
        Route::get('/settings/connected-services/{provider}/connect', [ConnectedServiceController::class, 'consent'])->name('account.pipes.connect');
        Route::post('/settings/connected-services/{provider}/connect', [ConnectedServiceController::class, 'authorize'])
            ->middleware([BlockDuringImpersonation::class, 'throttle:30,1'])
            ->name('account.pipes.authorize');
        // The provider's registered redirect URI, so it keeps its v2 path: moving it would
        // break every provider app that lists it until somebody re-registers it there.
        Route::get('/account/connected-services/{provider}/callback', [ConnectedServiceController::class, 'callback'])
            ->middleware([BlockDuringImpersonation::class, NoStore::class])
            ->name('account.pipes.callback');
        Route::delete('/settings/connected-services/{provider}', [ConnectedServiceController::class, 'destroy'])
            ->middleware(BlockDuringImpersonation::class)
            ->name('account.pipes.destroy');
    });

    Route::get('/usage', [UsageController::class, 'index'])->name('usage');
    // THE TENANT DIRECTORY — everyone who can sign in to this organization, plus the
    // invitations nobody has accepted. Its own URI, because it is not the same page as
    // the administrator roster below.
    //
    // Both were registered on `/members` with the name `members`. Laravel keys the route
    // collection on `method|domain|uri`, so the second registration REPLACED this one:
    // the router held one route, this 600-line component was unreachable from any URL,
    // and — because two nav pages then named the same route — clicking "People" in the
    // rail lit up "Identity platform" instead, with an eyebrow to match and "Roles"
    // missing from the sub-nav.
    Route::get('/directory/members', [DirectoryMemberController::class, 'index'])->name('directory.members');
    Route::post('/directory/members/invitations', [DirectoryMemberController::class, 'invite'])->name('directory.members.invite');
    Route::post('/directory/members/invitations/{invitation}/resend', [DirectoryMemberController::class, 'resendInvitation'])->name('directory.members.invitations.resend');
    Route::delete('/directory/members/invitations/{invitation}', [DirectoryMemberController::class, 'revokeInvitation'])->name('directory.members.invitations.revoke');
    // Your own membership: leaving is its own verb, refused for the last owner.
    Route::post('/directory/members/leave', [DirectoryMemberController::class, 'leave'])->name('directory.members.leave');
    Route::patch('/directory/members/{member}/role', [DirectoryMemberController::class, 'changeRole'])->name('directory.members.role');
    Route::post('/directory/members/{member}/access', [DirectoryMemberController::class, 'setAccessRole'])->name('directory.members.access');
    // Ownership is TRANSFERRED, never picked from a role list — owner only.
    Route::post('/directory/members/{member}/transfer-ownership', [DirectoryMemberController::class, 'transferOwnership'])->name('directory.members.transfer-ownership');
    Route::delete('/directory/members/{member}', [DirectoryMemberController::class, 'remove'])->name('directory.members.remove');
    // Every API key this organization's people hold for its apps: seen and revoked by an
    // administrator, never minted for somebody else.
    Route::get('/directory/api-keys', [MemberApiKeyController::class, 'index'])->name('directory.api-keys');
    Route::delete('/directory/api-keys/{key}', [MemberApiKeyController::class, 'destroy'])->name('directory.api-keys.revoke');

    /*
     * IDENTITY PLATFORM — what an organization has because it OWNS identity providers.
     *
     * This was `/workspace`, a console of its own with its own prefix, its own shell and
     * its own sign-in. None of that was a plane: an account is an organization in tenant 1
     * that happens to own IdPs, and everything below is the same console page it always
     * was, standing in the one console beside the tenant's own.
     *
     * No `plane:account` gate, and that is the point of the move. The host decides which
     * SURFACES exist; whether an organization owns identity providers is a question about
     * the organization, and it has an answer on every host — no on all but the root's own
     * accounts. {@see \App\Platform\Console\ConsoleScope::accountRole()} is that answer,
     * and it is what the rail reads, so on `acme.cboxauth.com` the area is simply absent
     * rather than gated: the same mechanism that already drops an area with no pages.
     */

    /*
     * THE ORGANIZATION CONSOLE, at `/orgs/{org}` — the same address every Cbox app uses.
     *
     * `{org}` is the organization's slug (the linked `cbox` organization's, see
     * {@see \App\Platform\Organizations\OrganizationLinks}), and `orgs.bind` resolves it
     * against the signed-in person's own memberships: somebody else's organization is a
     * 404, and the session never decides which organization a page acts on.
     *
     * The v2 paths (`/projects`, `/team`, `/keys`, `/workspace-settings`, `/billing`,
     * `/environment-domains`) answer with a redirect into the last-used organization
     * ({@see LegacyOrganizationPathController}), because ID is live and those URLs are in
     * bookmarks, docs and e-mails.
     */
    Route::get('/orgs', [OrganizationPickerController::class, 'index'])->name('orgs.index');
    // Switching is a URL change; this answers "the same page in the other organization, or
    // its list". Blocked while impersonating: a support session is pinned to one organization.
    Route::post('/orgs/switch', [OrganizationPickerController::class, 'switch'])
        ->middleware(BlockDuringImpersonation::class)
        ->name('orgs.switch');
    // The v2 address of the switch, for a page an old tab still has open.
    Route::post('/organization/switch', [OrganizationPickerController::class, 'switch'])
        ->middleware(BlockDuringImpersonation::class)
        ->name('organization.switch');

    Route::middleware('orgs.bind')->prefix('/orgs/{org}')->name('orgs.')->group(function (): void {
        Route::get('/', [OrganizationPickerController::class, 'show'])->name('show');

        // Live updates for the organization in the address (its channel, and the person's own).
        Route::get('/realtime/auth', RealtimeAuthController::class)->middleware('throttle:120,1')->name('realtime.auth');

        // ⌘K's records on an organization page: in the organization the address names, for
        // somebody who administers it. JSON for the shared shell's palette.
        Route::get('/search', ConsoleSearchController::class)->name('search');

        Route::get('/overview', OrganizationHomeController::class)->name('overview');

        Route::get('/projects', [ProjectController::class, 'index'])->name('projects');
        Route::get('/projects/new', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        // Before `/projects/{project}`, so the literal segment is never read as an id.
        Route::post('/projects/verification/resend', [ProjectController::class, 'resendVerification'])
            ->middleware('throttle:verification-resend')
            ->name('projects.verification.resend');
        Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::patch('/projects/{project}', [ProjectController::class, 'rename'])->name('projects.rename');
        Route::post('/projects/{project}/environments', [ProjectController::class, 'storeEnvironment'])
            ->name('projects.environments.store');
        // Behind the step-up, like closing an organization: it removes the environment's
        // people, apps and keys for good, and a stale session must not be enough for that.
        Route::delete('/projects/{project}/environments/{environment}', [ProjectController::class, 'destroyEnvironment'])
            ->middleware('sudo')
            ->name('projects.environments.destroy');
        Route::post('/projects/{project}/suspend', [ProjectController::class, 'suspend'])->name('projects.suspend');
        Route::post('/projects/{project}/reactivate', [ProjectController::class, 'reactivate'])->name('projects.reactivate');
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');

        Route::get('/settings', [AccountSettingsController::class, 'edit'])->name('settings');
        Route::patch('/settings', [AccountSettingsController::class, 'update'])->name('settings.update');

        // The team: who may administer this organization in Cbox ID.
        Route::get('/settings/members', [MemberController::class, 'index'])->name('settings.members');
        Route::post('/settings/members/invitations', [MemberController::class, 'invite'])->name('settings.members.invite');
        Route::post('/settings/members/invitations/{invitation}/resend', [MemberController::class, 'resendInvite'])
            ->name('settings.members.invitations.resend');
        Route::delete('/settings/members/invitations/{invitation}', [MemberController::class, 'revokeInvite'])
            ->name('settings.members.invitations.revoke');
        Route::patch('/settings/members/{member}/role', [MemberController::class, 'changeRole'])->name('settings.members.role');
        Route::put('/settings/members/{member}/access', [MemberController::class, 'saveAccess'])->name('settings.members.access');
        Route::post('/settings/members/{member}/transfer-ownership', [MemberController::class, 'makeOwner'])
            ->name('settings.members.transfer-ownership');
        Route::delete('/settings/members/{member}', [MemberController::class, 'removeMember'])->name('settings.members.remove');

        /*
         * KEYS — one page, the type as a tab, the tab in the URL: environment keys first,
         * because they are what a developer reaches for, and the organization's own keys
         * second. Before `/settings/api-keys/{key}`, so `organization` is never read as a key.
         */
        Route::get('/settings/api-keys', [EnvironmentKeyController::class, 'index'])->name('settings.api-keys');
        Route::post('/settings/api-keys', [EnvironmentKeyController::class, 'store'])->name('settings.api-keys.store');
        Route::get('/settings/api-keys/organization', [ApiKeyController::class, 'index'])->name('settings.api-keys.organization');
        Route::post('/settings/api-keys/organization', [ApiKeyController::class, 'store'])->name('settings.api-keys.organization.store');
        Route::delete('/settings/api-keys/organization/{key}', [ApiKeyController::class, 'destroy'])->name('settings.api-keys.organization.destroy');
        Route::delete('/settings/api-keys/{key}', [EnvironmentKeyController::class, 'destroy'])->name('settings.api-keys.destroy');

        Route::get('/environment-domains', [EnvironmentDomainController::class, 'index'])->name('environment-domains');
        Route::post('/environment-domains', [EnvironmentDomainController::class, 'store'])->name('environment-domains.store');
        Route::post('/environment-domains/verify', [EnvironmentDomainController::class, 'verify'])->name('environment-domains.verify');
        Route::delete('/environment-domains', [EnvironmentDomainController::class, 'destroy'])->name('environment-domains.destroy');
    });

    // The v2 addresses of the pages above. See LegacyOrganizationPathController.
    foreach (LegacyOrganizationPathController::PREFIXES as $legacy => $_) {
        $name = 'legacy.orgs.'.trim($legacy, '/');
        Route::any($legacy, LegacyOrganizationPathController::class)->name($name);
        Route::any($legacy.'/{rest}', LegacyOrganizationPathController::class)->where('rest', '.*')->name($name.'.rest');
    }

    // Open an environment: its console's path on this host. Kept for old links; the
    // project pages link to the path directly.
    Route::get('/open/{environment}', [EnvironmentConsoleRedirectController::class, 'open'])
        ->defaults(RedirectOutsideInertia::LEAVES, true)
        ->name('environment.open');

    /*
     * KEYS — one page, the type as a tab, the tab in the URL.
     *
     * These were two pages two rail entries apart, "API keys" and "Environment keys", and
     * "API keys" was also half of "Apps & API keys" under Developers — three places to look
     * for a credential, one of them not a key at all. The management keys come first
     * because they are what a developer reaches for; the workspace's own keys are the
     * second tab. The environment console's Keys page is the same shape with its own tabs.
     */
    // Retired into Logs › Activity log, which reads the SAME hash-chained entries scoped
    // to the same organization — and reads them better: two filters and a search against
    // this page's one, plus a help topic, and it already served both console planes. Two
    // pages over one trail meant an operator could look in the wrong one and conclude
    // nothing had happened.
    //
    // A redirect rather than a deletion: this URL is in bookmarks and in links from the
    // organization pages, and the destination is the same information.
    Route::get('/activity', RedirectController::class)
        ->defaults('destination', '/audit')->defaults('status', 301)->name('activity');
    // `/billing` is NOT here. It is the billing module's route, registered by
    // {@see \Cbox\Id\Billing\BillingServiceProvider} through the same ConsoleRoutes
    // socket a third-party plugin would use — so a deployment that does not bill, or an
    // operator who turns the module off, has no route rather than a route that 404s
    // somewhere deeper. See modules/billing.
    // Single sign-on: the SAME components the environment plane serves. The routable
    // index/new/show shape wins over the organization plane's single page — a connection
    // URL is something you send to whoever runs the identity provider — and this plane
    // gains the edit, disable and delete it never had, while domain verification and the
    // Admin Portal invite come with it onto the environment plane.
    Route::get('/single-sign-on', [ConnectionController::class, 'index'])->name('connections');
    // The organization's verified domains on a page of their own; the writes are the SSO
    // page's, below. See ConnectionController::domains().
    Route::get('/domains', [ConnectionController::class, 'domains'])->name('domains');
    Route::post('/single-sign-on/invite', [ConnectionController::class, 'invite'])->name('connections.invite');
    Route::post('/single-sign-on/domains', [ConnectionController::class, 'addDomain'])->name('connections.domains.store');
    Route::post('/single-sign-on/domains/{domain}/verify', [ConnectionController::class, 'verifyDomain'])->name('connections.domains.verify');
    Route::post('/single-sign-on/domains/{domain}/capture', [ConnectionController::class, 'toggleCapture'])->name('connections.domains.capture');
    Route::delete('/single-sign-on/domains/{domain}', [ConnectionController::class, 'removeDomain'])->name('connections.domains.destroy');
    Route::get('/single-sign-on/new', [ConnectionController::class, 'create'])->name('connections.create');
    Route::post('/single-sign-on/import', [ConnectionController::class, 'importMetadata'])->name('connections.import');
    Route::post('/single-sign-on', [ConnectionController::class, 'store'])->name('connections.store');
    Route::get('/single-sign-on/{connection}', [ConnectionController::class, 'show'])->name('connections.show');
    Route::patch('/single-sign-on/{connection}', [ConnectionController::class, 'update'])->name('connections.update');
    Route::post('/single-sign-on/{connection}/activate', [ConnectionController::class, 'activate'])->name('connections.activate');
    Route::post('/single-sign-on/{connection}/disable', [ConnectionController::class, 'disable'])->name('connections.disable');
    Route::post('/single-sign-on/{connection}/require-sso', [ConnectionController::class, 'requireSso'])->name('connections.require-sso');
    Route::delete('/single-sign-on/{connection}', [ConnectionController::class, 'destroy'])->name('connections.destroy');

    // The provider catalogue — Google, GitHub, Apple and the rest, per tenant. A sibling
    // of Single sign-on rather than a section inside it: connecting the company's own
    // identity provider and offering consumer accounts as buttons are different jobs,
    // done by different people, at different times.
    Route::get('/social-sign-in', [SocialProviderController::class, 'index'])->name('social-providers');
    Route::post('/social-sign-in', [SocialProviderController::class, 'store'])->name('social-providers.store');
    // Whether this organization's page offers one of the ENVIRONMENT's providers. Before
    // `/{connection}`, so the literal segment is never read as an id.
    Route::put('/social-sign-in/inherited/{provider}', [SocialProviderController::class, 'inherit'])->name('social-providers.inherit');
    Route::patch('/social-sign-in/{connection}', [SocialProviderController::class, 'update'])->name('social-providers.update');
    Route::post('/social-sign-in/{connection}/enable', [SocialProviderController::class, 'enable'])->name('social-providers.enable');
    Route::post('/social-sign-in/{connection}/disable', [SocialProviderController::class, 'disable'])->name('social-providers.disable');
    Route::delete('/social-sign-in/{connection}', [SocialProviderController::class, 'destroy'])->name('social-providers.destroy');

    // Sync users in (inbound directories): the SAME components the environment plane
    // serves. The routable index/new/show shape wins over the organization plane's single
    // page — a directory URL is something you send to whoever runs the identity provider,
    // and the reveal-once bearer token needs somewhere to land that is not the row you
    // just submitted. This plane gains rename, pause, rotate and delete with it; the
    // environment plane gains the two pull providers it never had.
    Route::get('/sync-in', [DirectoryController::class, 'index'])->name('directories');
    Route::post('/sync-in/invite', [DirectoryController::class, 'invite'])->name('directories.invite');
    Route::get('/sync-in/new', [DirectoryController::class, 'create'])->name('directories.create');
    Route::post('/sync-in', [DirectoryController::class, 'store'])->name('directories.store');
    Route::post('/sync-in/connect', [DirectoryController::class, 'connect'])->name('directories.connect');
    Route::post('/sync-in/hris', [DirectoryController::class, 'connectHris'])->name('directories.hris');
    Route::get('/sync-in/{directory}', [DirectoryController::class, 'show'])->name('directories.show');
    Route::patch('/sync-in/{directory}', [DirectoryController::class, 'update'])->name('directories.update');
    Route::post('/sync-in/{directory}/rotate', [DirectoryController::class, 'rotate'])->name('directories.rotate');
    Route::post('/sync-in/{directory}/toggle', [DirectoryController::class, 'toggle'])->name('directories.toggle');
    Route::post('/sync-in/{directory}/map', [DirectoryController::class, 'map'])->name('directories.map');
    Route::post('/sync-in/{directory}/sync', [DirectoryController::class, 'sync'])->name('directories.sync');
    Route::patch('/sync-in/{directory}/sync-settings', [DirectoryController::class, 'syncSettings'])->name('directories.sync-settings');
    Route::put('/sync-in/{directory}/credentials', [DirectoryController::class, 'credentials'])->name('directories.credentials');
    Route::delete('/sync-in/{directory}', [DirectoryController::class, 'destroy'])->name('directories.destroy');
    // Roles: the SAME components the environment plane serves. The routable index/new/show
    // shape wins over the organization plane's single page — a role URL is something you
    // send to whoever owns the access — and this plane gains rename, delete and permission
    // editing with it, none of which a tenant admin could do to their own roles before.
    Route::get('/roles', [RoleController::class, 'index'])->name('roles');
    // The same controller the environment plane routes at `environment.permissions`. It
    // was environment-only, so an organization administrator could assign roles without
    // ever seeing the permissions those roles are made of. What the two planes AUTHOR
    // differs and the plane decides it: a manual permission written here belongs to the
    // acting organization alone, one written there is shared with every tenant.
    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions');
    Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.store');
    Route::patch('/permissions/{permission}', [PermissionController::class, 'update'])->name('permissions.update');
    Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy');
    Route::get('/roles/new', [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{role}', [RoleController::class, 'show'])->name('roles.show');
    Route::patch('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::post('/roles/{role}/definition/activate', [RoleController::class, 'activateDefinition'])->name('roles.definition.activate');
    // Grant or revoke ONE permission, said explicitly rather than toggled. Both the
    // detail page's checkbox and the list's picker post here, and a toggle turns a
    // double-click — or a retried request — into a silent flip back.
    Route::post('/roles/{role}/permissions', [RoleController::class, 'permissions'])->name('roles.permissions');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    // Apps & API keys (OAuth clients): the SAME components the environment plane serves.
    // The routable index/new/show shape wins over the organization plane's single page —
    // an app has a lifecycle worth linking to, and the reveal-once client secret needs
    // somewhere to land that is not the form you just submitted. This plane gains editing
    // an app's details and rotating its secret with it; the other gains the roles manifest.
    Route::get('/apps', [ClientController::class, 'index'])->name('clients');
    // Publishable keys and the legacy-login declaration are NOT here, on any host. Both are owned
    // by the environment and have no organization column, so on this plane every
    // organization's administrator would be administering every other organization's —
    // revoking their keys, or approving where the whole environment's passwords are sent.
    // They live on the environment plane alone; see ConsoleScope::assertMayAdministerEnvironment().
    Route::get('/apps/new', [ClientController::class, 'create'])->name('clients.create');
    Route::post('/apps', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/apps/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::patch('/apps/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::put('/apps/{client}/manifest', [ClientController::class, 'saveManifest'])->name('clients.manifest');
    Route::post('/apps/{client}/sync', [ClientController::class, 'sync'])->name('clients.sync');
    // The app's other three pages — its scopes, its secrets, its settings — each a URL of
    // its own, on the same header as the overview. See App\Platform\Console\AppTabs.
    Route::get('/apps/{client}/scopes', [ClientScopesController::class, 'show'])->name('clients.scopes');
    Route::put('/apps/{client}/scopes', [ClientScopesController::class, 'update'])->name('clients.scopes.update');
    Route::get('/apps/{client}/secrets', [ClientSecretsController::class, 'index'])->name('clients.secrets');
    Route::post('/apps/{client}/rotate', [ClientSecretsController::class, 'rotate'])->name('clients.rotate');
    Route::delete('/apps/{client}/secrets/{secret}', [ClientSecretsController::class, 'revoke'])->name('clients.secrets.revoke');
    Route::get('/apps/{client}/sign-in', [ClientSettingsController::class, 'signIn'])->name('clients.sign-in');
    Route::get('/apps/{client}/settings', [ClientSettingsController::class, 'show'])->name('clients.settings');
    Route::put('/apps/{client}/settings/lifetime', [ClientSettingsController::class, 'lifetime'])->name('clients.settings.lifetime');
    Route::put('/apps/{client}/settings/token-exchange', [ClientSettingsController::class, 'exchange'])->name('clients.settings.exchange');
    Route::put('/apps/{client}/settings/logout', [ClientSettingsController::class, 'logout'])->name('clients.settings.logout');
    Route::put('/apps/{client}/settings/api-keys', [ClientSettingsController::class, 'apiKeys'])->name('clients.settings.api-keys');
    Route::get('/apps/{client}/blueprint', [ClientPromotionController::class, 'blueprint'])->name('clients.blueprint');
    Route::delete('/apps/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');
    // Webhooks: the SAME components the environment plane serves. The routable
    // index/new/show shape wins over the organization plane's single page with its inline
    // form, and this plane gains resume, secret rotation, subscription editing and delete
    // with it — a tenant admin who paused an endpoint previously had no way to start it
    // again, and none at all to re-key one whose secret had leaked.
    /*
     * Webhooks — list, create, detail, and the five mutations the detail page offers.
     *
     * Each write is its OWN route now rather than an action on one component posted to a
     * shared endpoint, which is what lets the console-wide guards — the impersonation
     * read-only rule, the step-ups — be enforced by middleware instead of by every page
     * remembering to ask. See {@see \App\Http\Controllers\Console\WebhookController}.
     */
    Route::middleware('console.admin')->group(function (): void {
        Route::get('/webhooks', [WebhookController::class, 'index'])->name('webhooks');
        Route::get('/webhooks/new', [WebhookController::class, 'create'])->name('webhooks.create');
        Route::post('/webhooks', [WebhookController::class, 'store'])->name('webhooks.store');
        Route::get('/webhooks/{webhook}', [WebhookController::class, 'show'])->name('webhooks.show');
        Route::patch('/webhooks/{webhook}', [WebhookController::class, 'update'])->name('webhooks.update');
        Route::post('/webhooks/{webhook}/pause', [WebhookController::class, 'pause'])->name('webhooks.pause');
        Route::post('/webhooks/{webhook}/resume', [WebhookController::class, 'resume'])->name('webhooks.resume');
        Route::post('/webhooks/{webhook}/rotate', [WebhookController::class, 'rotate'])->name('webhooks.rotate');
        Route::post('/webhooks/{webhook}/signature-scheme', [WebhookController::class, 'scheme'])->name('webhooks.scheme');
        Route::post('/webhooks/{webhook}/id-format', [WebhookController::class, 'idFormat'])->name('webhooks.id-format');
        Route::delete('/webhooks/{webhook}', [WebhookController::class, 'destroy'])->name('webhooks.destroy');
    });
    // Activity log: the SAME component the environment plane serves. The row scoping is
    // what differs per plane and the component asks ConsoleScope for it — an
    // organization's trail is never another's.
    Route::get('/audit', [AuditController::class, 'index'])->name('audit');
    // Audit logs: the events the app built on this environment sends about THIS
    // organization — read by its own administrators, exported through the same action the
    // API runs. Never another organization's: the console scope is the organization.
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs');
    Route::post('/audit-logs/exports', [AuditLogController::class, 'export'])->name('audit-logs.exports.store');
    // Log streaming was environment-plane-only. It ships an environment's audit trail to
    // a SIEM, which is a compliance obligation the organization carries — so the plane
    // that answers for compliance could not see, let alone configure, the shipping.
    Route::get('/log-streaming', [LogStreamController::class, 'index'])->name('audit-streams');
    // Creation behind the step-up, because it mints a signing key and points a copy of the
    // audit trail somewhere new. The rest of the page is ordinary reading.
    Route::get('/log-streaming/new', [LogStreamController::class, 'create'])->middleware('sudo')->name('audit-streams.create');
    Route::post('/log-streaming', [LogStreamController::class, 'store'])->middleware('sudo')->name('audit-streams.store');
    Route::get('/log-streaming/{stream}', [LogStreamController::class, 'show'])->name('audit-streams.show');
    // Editing behind the same step-up as creating: repointing a stream or swapping its
    // credential sends the trail somewhere new just as surely.
    Route::get('/log-streaming/{stream}/edit', [LogStreamController::class, 'edit'])->middleware('sudo')->name('audit-streams.edit');
    Route::patch('/log-streaming/{stream}', [LogStreamController::class, 'update'])->middleware('sudo')->name('audit-streams.update');
    Route::post('/log-streaming/{stream}/test', [LogStreamController::class, 'test'])->name('audit-streams.test');
    Route::post('/log-streaming/{stream}/toggle', [LogStreamController::class, 'toggle'])->name('audit-streams.toggle');
    Route::delete('/log-streaming/{stream}', [LogStreamController::class, 'destroy'])->name('audit-streams.destroy');
    // Settings: the SAME component the environment plane serves. The organization's own
    // record is on both planes, bounded by whichever organization the scope resolves; the
    // environment's identity is on the environment plane alone.
    Route::get('/organization', [SettingsController::class, 'show'])->name('settings');
    Route::patch('/organization', [SettingsController::class, 'rename'])->name('settings.rename');
    // The owner closes their own organization — typed-name confirmation on the page, a
    // fresh password on the route.
    Route::delete('/organization', [SettingsController::class, 'destroyOrganization'])
        ->middleware('sudo')
        ->name('settings.organization.destroy');
    // The v2 writes of this page, while an old tab still has them open
    // ({@see \App\Http\Controllers\MovedOrganizationSettingsController}).
    Route::patch('/settings', MovedOrganizationSettingsController::class)->name('legacy.settings.rename');
    Route::delete('/settings/organization', MovedOrganizationSettingsController::class)->name('legacy.settings.organization.destroy');
    // Branding: the SAME component the environment plane serves — the sign-in theme, the
    // logo and favicon, and (with the white-label module) the name, sender and palette.
    // What is being branded is the page's address: this organization's own here.
    Route::get('/branding', [BrandingController::class, 'edit'])->name('branding');
    Route::post('/branding', [BrandingController::class, 'update'])->name('branding.update');
    Route::post('/branding/profile', [BrandingController::class, 'updateProfile'])->name('branding.profile.update');
    // Sign-in rules: the SAME component the environment plane serves, and the half of
    // this pair that never existed. `AuthPolicies::setForOrganization()` had no caller
    // anywhere in the product while both sign-in doors enforced what it writes, so a
    // tenant could be governed by a per-organization policy that nobody — not even the
    // operator — had a way to author.
    // Every way in, on one page — the organization console has it too: on a single-tenant
    // install this console is the whole administration, and "is magic link on?" was a
    // question it had no page for.
    Route::get('/sign-in-methods', SignInMethodsController::class)->name('sign-in-methods');
    Route::get('/sign-in-rules', [AuthPolicyController::class, 'edit'])->name('auth-policy');
    Route::put('/sign-in-rules', [AuthPolicyController::class, 'update'])->name('auth-policy.update');
    Route::delete('/sign-in-rules', [AuthPolicyController::class, 'inherit'])->name('auth-policy.inherit');
    // The ENVIRONMENT's sign-in methods, session lengths and SMS policy, from the organization
    // console — served only where its administrator administers the environment: a
    // single-tenant install, where this console is the whole administration. Everywhere else
    // the controller refuses ({@see \App\Platform\Console\ConsoleScope::administersEnvironment()}).
    Route::put('/sign-in-rules/methods', [AuthPolicyController::class, 'methods'])->name('auth-policy.methods');
    Route::put('/sign-in-rules/sms', [AuthPolicyController::class, 'sms'])->name('auth-policy.sms');

    // Access governance (IGA): certification reviews + Segregation-of-Duties policies.
    // The SAME components the environment plane serves. The routable index/new/show
    // shape wins over the organization plane's single page: a campaign URL is something
    // you send to a reviewer, and losing it would be a real regression.
    Route::get('/access-reviews', [AccessReviewController::class, 'index'])->name('governance');
    Route::get('/access-reviews/new', [AccessReviewController::class, 'create'])->name('governance.create');
    Route::post('/access-reviews', [AccessReviewController::class, 'store'])->name('governance.store');
    Route::get('/access-reviews/{campaign}', [AccessReviewController::class, 'show'])->name('governance.show');
    // One decision endpoint rather than certify and revoke as separate routes: they are
    // one act with two answers, and a reviewer moves between them.
    Route::post('/access-reviews/{campaign}/items/{item}', [AccessReviewController::class, 'item'])->name('governance.item');
    Route::post('/access-reviews/{campaign}/close', [AccessReviewController::class, 'close'])->name('governance.close');
    Route::get('/role-conflicts', [RoleConflictController::class, 'index'])->name('sod-policies');
    Route::get('/role-conflicts/new', [RoleConflictController::class, 'create'])->name('sod-policies.create');
    Route::post('/role-conflicts', [RoleConflictController::class, 'store'])->name('sod-policies.store');
    Route::get('/role-conflicts/{policy}', [RoleConflictController::class, 'show'])->name('sod-policies.show');
    // Activate and deactivate as ONE endpoint: two states, and the record already knows
    // which it is in.
    Route::post('/role-conflicts/{policy}/toggle', [RoleConflictController::class, 'toggle'])->name('sod-policies.toggle');
    Route::delete('/role-conflicts/{policy}', [RoleConflictController::class, 'destroy'])->name('sod-policies.destroy');

    // Outbound SCIM provisioning connections (push users OUT to downstream apps).
    // The SAME components the environment plane serves. The routable index/new/show
    // shape wins over the organization plane's single page with its inline form, and
    // this plane gains resume and delete with it — a tenant admin who paused a
    // connection previously had no way to start it again from their own console.
    Route::get('/sync-out', [OutboundSyncController::class, 'index'])->name('provisioning');
    Route::get('/sync-out/new', [OutboundSyncController::class, 'create'])->name('provisioning.create');
    Route::post('/sync-out', [OutboundSyncController::class, 'store'])->name('provisioning.store');
    Route::get('/sync-out/{sync}', [OutboundSyncController::class, 'show'])->name('provisioning.show');
    // Pause and resume as ONE endpoint: two states, and the record already knows which it
    // is in.
    Route::post('/sync-out/{sync}/toggle', [OutboundSyncController::class, 'toggle'])->name('provisioning.toggle');
    Route::delete('/sync-out/{sync}', [OutboundSyncController::class, 'destroy'])->name('provisioning.destroy');

    // AI token vault — the SAME components the environment plane serves, on the routable
    // index/new/show shape. Storing, rotating and granting a downstream credential is
    // sensitive, so every page is behind the sudo step-up gate — as is its mirror on the
    // environment plane, which for a long time had no step-up at all.
    /*
     * EVERY ROUTE BEHIND THE STEP-UP, reads included. The list names the downstream
     * providers this organization integrates with and the detail page names the clients
     * authorized to lease each credential — both are worth a fresh password on their own,
     * and gating only the writes would leave the inventory open to a borrowed session.
     */
    Route::middleware('sudo')->group(function (): void {
        Route::get('/token-vault', [VaultController::class, 'index'])->name('vault');
        Route::get('/token-vault/new', [VaultController::class, 'create'])->name('vault.create');
        Route::post('/token-vault', [VaultController::class, 'store'])->name('vault.store');
        Route::get('/token-vault/{secret}', [VaultController::class, 'show'])->name('vault.show');
        Route::post('/token-vault/{secret}/rotate', [VaultController::class, 'rotate'])->name('vault.rotate');
        Route::post('/token-vault/{secret}/grants', [VaultController::class, 'grant'])->name('vault.grants.store');
        Route::delete('/token-vault/{secret}/grants/{client}', [VaultController::class, 'revokeGrant'])->name('vault.grants.destroy');
        Route::post('/token-vault/{secret}/revoke', [VaultController::class, 'revoke'])->name('vault.revoke');
    });
    // Inline hooks: the SAME components the environment plane serves. The routable
    // index/new/show shape wins over the organization plane's single page — an endpoint
    // has a lifecycle worth linking to, and the one-time signing secret needs somewhere
    // to land that is not the row you just submitted.
    Route::get('/inline-hooks', [HookController::class, 'index'])->name('hooks');
    Route::get('/inline-hooks/new', [HookController::class, 'create'])->name('hooks.create');
    Route::post('/inline-hooks', [HookController::class, 'store'])->name('hooks.store');
    Route::get('/inline-hooks/{hook}', [HookController::class, 'show'])->name('hooks.show');
    // Pause and resume as ONE endpoint. There are two states and the record already knows
    // which it is in, so a posted intent would only add a way for the button and the row
    // to disagree about what is being asked for.
    Route::post('/inline-hooks/{hook}/toggle', [HookController::class, 'toggle'])->name('hooks.toggle');
    Route::delete('/inline-hooks/{hook}', [HookController::class, 'destroy'])->name('hooks.destroy');

    // SIEM audit-stream export.

    // Agent approvals (OIDC CIBA): where a signed-in user approves/denies a
    // backchannel request an agent started on their behalf.
    Route::get('/approvals', [MyApprovalController::class, 'index'])->name('approvals');
    Route::post('/approvals/{request}/approve', [MyApprovalController::class, 'approve'])->name('approvals.approve');
    Route::post('/approvals/{request}/deny', [MyApprovalController::class, 'deny'])->name('approvals.deny');

    // RFC 8628 device grant: where a signed-in person approves a device's user_code. A
    // HOSTED page (`oauth/device`), so it speaks the visitor's language like the other
    // doors — whoever scanned the TV's QR code, not an administrator.
    Route::middleware('locale')->group(function (): void {
        Route::get('/device', [DeviceApprovalController::class, 'show'])->name('device');
        Route::post('/device/lookup', [DeviceApprovalController::class, 'lookup'])->name('device.lookup');
        Route::post('/device/approve', [DeviceApprovalController::class, 'approve'])->name('device.approve');
        // The emailed code a Radar challenge on the approval asks for.
        Route::post('/device/verify', [DeviceApprovalController::class, 'verify'])->name('device.verify');
        Route::post('/device/deny', [DeviceApprovalController::class, 'deny'])->name('device.deny');
    });

    // Step-up re-authentication ("sudo mode") gate for sensitive actions. Blocked
    // while impersonating: an impersonator must never be able to clear the gate
    // that protects credential changes.
    Route::middleware(BlockDuringImpersonation::class)->group(function (): void {
        Route::get('/sudo', [SudoController::class, 'show'])->name('sudo');
        Route::post('/sudo', [SudoController::class, 'confirm'])->name('sudo.confirm');
        Route::match(['GET', 'POST'], '/sudo/mobile', MobileApprovalController::class)->defaults('purpose', 'organization')->middleware(['throttle:60,1', BlockDuringImpersonation::class])->name('sudo.mobile');
    });

    // Blocked while impersonating: the subject session is pinned to the one org the
    // operator was authorized to enter. Pivoting to another of the subject's orgs
    // would escape that scope, so it is an unambiguous 403 (not a silent no-op).

    // Passkey enrolment (adds a credential to the signed-in subject). Adding a
    // credential is persistence — gate it behind a fresh step-up, symmetric with
    // the sudo required to REMOVE a passkey in settings. BlockDuringImpersonation
    // runs first so an impersonator gets an unambiguous 403, never a step-up prompt.
    Route::post('/passkeys/register/options', [PasskeyController::class, 'registerOptions'])->middleware([BlockDuringImpersonation::class, 'sudo', 'throttle:passkey', RequireSignInMethod::class.':passkeys'])->name('passkeys.register.options');
    Route::post('/passkeys/register', [PasskeyController::class, 'register'])->middleware([BlockDuringImpersonation::class, 'sudo', RequireSignInMethod::class.':passkeys'])->name('passkeys.register');

    // Explicit account linking — connect a social provider to the signed-in user.
    // Also a new way in, so it likewise requires a fresh step-up (and is closed to
    // an impersonator).
    Route::get('/settings/connect/{provider}/redirect', [SocialController::class, 'connect'])->middleware([BlockDuringImpersonation::class, 'sudo'])->name('social.connect');
    // The link is a NEW, durable sign-in method, established here at callback time —
    // gate it with the same fresh step-up + impersonation bulkhead as the start, so a
    // flow begun under sudo can't complete after it lapses, and an impersonator can't
    // plant a provider link.
    Route::get('/settings/connect/{provider}/callback', [SocialController::class, 'connectCallback'])
        ->middleware([BlockDuringImpersonation::class, 'sudo'])
        ->name('social.connect.callback');
});

/*
 * A person's own settings moved from `/account` and `/accounts` to `/settings`. Registered
 * after the console, so the one v2 path that stays real (the connected-services callback,
 * which providers hold as a redirect URI) is matched first. No sign-in gate: the redirect
 * discloses nothing, and the page it lands on asks for one.
 */
Route::middleware('plane:console')->group(function (): void {
    foreach (LegacySettingsPathController::PREFIXES as $legacy => $_) {
        Route::any($legacy, LegacySettingsPathController::class);
        Route::any($legacy.'/{rest}', LegacySettingsPathController::class)->where('rest', '.*');
    }
});

/*
|--------------------------------------------------------------------------
| The ENVIRONMENT CONSOLE — on the app host, under the environment's own path.
|--------------------------------------------------------------------------
|
| `/orgs/{org}/projects/{project}/environments/{environment}/…` for a customer's
| environment, `/admin/environment/…` for the platform root's. One route set, one set of
| names (`environment.*`): the path in front is the `environmentPath` parameter, which
| {@see \App\Http\Middleware\ResolveEnvironmentFromPath} resolves, authorizes and then
| sets as the URL default, so every `route('environment.…')` a console request builds
| stays in its environment. See {@see ConsoleRoutes::environment()}.
|
| It used to be `/admin/…` on each environment's own host, reached through a signed
| handoff from the account host. A tenant's host is the customer's brand and carries only
| what their end users see now; its old `/admin` addresses answer with a redirect here
| (below), until they have seen no traffic for a week.
*/
Route::middleware([RefuseReadOfOperatorWrite::class, 'plane:environment', 'multi.tenant'])->prefix('admin')->group(function (): void {
    // A read is redirected; a v2 tab's write is answered by
    // {@see EnvironmentConsoleRedirectController::write()}.
    Route::match(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE'], '/{path?}', EnvironmentConsoleRedirectController::class)
        ->where('path', '(?!platform(?:/|$)|environment(?:/|$)).*')
        // Matched LAST, after every route that still answers under `/admin` (platform
        // admin, the moved-page aliases), whatever order they were registered in.
        ->fallback()
        ->name('admin.moved');
});

ConsoleRoutes::environment(function (): void {
    Route::get('/support/session', App\Assistant\SessionController::class)->middleware('throttle:30,1')->name('environment.support.session');
    // Live updates for this environment's console. A GET, so a read-only role can listen.
    Route::get('/realtime/auth', RealtimeAuthController::class)->middleware('throttle:120,1')->name('environment.realtime.auth');
    Route::post('/interface-language', ConsoleLocaleController::class)->name('environment.locale.update');
    // `admin.login` is the name every "send them to the door" redirect uses — the
    // handoff's refusals, logout, the sudo screen. It is BEHIND the gate on purpose:
    // the gate IS the door now. Unauthenticated, `AuthenticateEnvironmentAdmin`
    // bounces to the account host's open-environment handoff; already signed in,
    // there is nothing to sign into and the console's front page is where they meant
    // to be. It used to be a Volt credential form that no correctly-configured
    // deployment could reach — single-tenant 404s this whole prefix, and multi-tenant
    // redirected away from it in mount() — so it was a second account-credential
    // store openable only on a deployment that is already
    // {@see App\Platform\PlaneResolver::misconfigured()}, a state the first-run screen
    // and `cbox-id:doctor` both already name and refuse to install into.
    Route::get('/login', fn () => redirect()->route('environment.home'))->name('admin.login');

    Route::get('/', [EnvironmentHomeController::class, 'index'])->name('environment.home');

    // ⌘K: users, organizations, apps, keys and audit entries in THIS environment, as JSON
    // for the palette. And the guided first run — framework → app → first sign-in.
    Route::get('/search', ConsoleSearchController::class)->name('environment.search');
    Route::get('/get-started', [EnvironmentGetStartedController::class, 'index'])->name('environment.get-started');
    Route::post('/get-started/app', [EnvironmentGetStartedController::class, 'createApp'])->name('environment.get-started.app');
    Route::post('/get-started/dismiss', [EnvironmentGetStartedController::class, 'dismiss'])->name('environment.get-started.dismiss');
    Route::delete('/get-started/dismiss', [EnvironmentGetStartedController::class, 'restore'])->name('environment.get-started.restore');

    /*
     * The organizations of this environment, a page at a time, for the "For which
     * organization?" fields and the Organization filter chips. A JSON endpoint because
     * the set is unbounded and the controls have to stay bounded whatever it does.
     */
    Route::get('/lookup/organizations', OrganizationLookupController::class)->name('environment.lookup.organizations');

    // Organizations — routable list → create → the organization's own page (the hub,
    // below), deep-linkable tab by tab.
    Route::get('/organizations', [EnvironmentOrganizationController::class, 'index'])->name('environment.organizations');
    Route::get('/organizations/new', [EnvironmentOrganizationController::class, 'create'])->name('environment.organizations.create');
    Route::post('/organizations', [EnvironmentOrganizationController::class, 'store'])->name('environment.organizations.store');

    /*
     * THE ORGANIZATION'S OWN PAGE — one tab per URL ({@see \App\Platform\Console\OrganizationTabs}).
     *
     * Everything here acts on the organization in the address and no other: `console.org`
     * checks it against this environment (404 otherwise) and binds it for the request.
     * That is what replaced the console header's "acting organization", which answered
     * the same question from the session. Some tabs are the environment-wide pages
     * (Enterprise SSO, Roles, the audit log…) narrowed to this organization, and the
     * writes that only ever made sense for ONE organization — its SSO domains, an Admin
     * Portal link, its branding and its sign-in rules — moved here with them, keeping
     * their route names.
     */
    Route::middleware('console.org')->prefix('/organizations/{organization}')->group(function (): void {
        Route::get('/', [OrganizationOverviewController::class, 'show'])->name('environment.organizations.show');

        // Every write about the organization, under its own URL like its pages — the
        // organization re-resolved by `console.org`, and each member, invitation, domain or
        // key it names re-resolved INSIDE the organization by the action that runs.
        Route::patch('/', [EnvironmentOrganizationController::class, 'update'])->name('environment.organizations.update');
        Route::post('/suspend', [EnvironmentOrganizationController::class, 'suspend'])->name('environment.organizations.suspend');
        Route::post('/reactivate', [EnvironmentOrganizationController::class, 'reactivate'])->name('environment.organizations.reactivate');
        Route::delete('/', [EnvironmentOrganizationController::class, 'destroy'])->name('environment.organizations.destroy');

        // The roster. Every id is in the URL of its own mutation, so each one re-resolves
        // the member INSIDE the organization rather than trusting the page it came from.
        Route::post('/members', [EnvironmentOrganizationController::class, 'addMember'])->name('environment.organizations.members.store');
        Route::patch('/members/{member}/role', [EnvironmentOrganizationController::class, 'changeMemberRole'])->name('environment.organizations.members.role');
        Route::post('/members/{member}/access', [EnvironmentOrganizationController::class, 'setAccessRole'])->name('environment.organizations.members.access');
        Route::delete('/members/{member}', [EnvironmentOrganizationController::class, 'removeMember'])->name('environment.organizations.members.remove');
        // Ownership is transferred, not picked from the role list — this is also how an
        // organization created here, which starts with no owner, gets its first one.
        Route::post('/members/{member}/transfer-ownership', [EnvironmentOrganizationController::class, 'transferOwnership'])->name('environment.organizations.members.transfer-ownership');

        Route::post('/invitations', [EnvironmentOrganizationController::class, 'invite'])->name('environment.organizations.invitations.store');
        Route::post('/invitations/{invitation}/resend', [EnvironmentOrganizationController::class, 'resendInvitation'])->name('environment.organizations.invitations.resend');
        Route::delete('/invitations/{invitation}', [EnvironmentOrganizationController::class, 'revokeInvitation'])->name('environment.organizations.invitations.revoke');

        Route::post('/domains', [EnvironmentOrganizationController::class, 'addDomain'])->name('environment.organizations.domains.store');
        Route::post('/domains/{domain}/verify', [EnvironmentOrganizationController::class, 'verifyDomain'])->name('environment.organizations.domains.verify');
        Route::post('/domains/{domain}/capture', [EnvironmentOrganizationController::class, 'toggleCapture'])->name('environment.organizations.domains.capture');
        Route::delete('/domains/{domain}', [EnvironmentOrganizationController::class, 'removeDomain'])->name('environment.organizations.domains.remove');
        Route::delete('/api-keys/{key}', [EnvironmentOrganizationApiKeyController::class, 'destroy'])->name('environment.organizations.api-keys.revoke');

        Route::get('/members', [OrganizationMembersController::class, 'index'])->name('environment.organizations.members');
        Route::get('/invitations', [OrganizationInvitationsController::class, 'index'])->name('environment.organizations.invitations');

        Route::get('/single-sign-on', [ConnectionController::class, 'index'])->name('environment.organizations.sso');
        Route::post('/single-sign-on/invite', [ConnectionController::class, 'invite'])->name('environment.connections.invite');
        Route::post('/single-sign-on/domains', [ConnectionController::class, 'addDomain'])->name('environment.connections.domains.store');
        Route::post('/single-sign-on/domains/{domain}/verify', [ConnectionController::class, 'verifyDomain'])->name('environment.connections.domains.verify');
        Route::post('/single-sign-on/domains/{domain}/capture', [ConnectionController::class, 'toggleCapture'])->name('environment.connections.domains.capture');
        Route::delete('/single-sign-on/domains/{domain}', [ConnectionController::class, 'removeDomain'])->name('environment.connections.domains.destroy');

        Route::get('/directory-sync', [DirectoryController::class, 'index'])->name('environment.organizations.directory-sync');
        Route::post('/directory-sync/invite', [DirectoryController::class, 'invite'])->name('environment.directories.invite');

        Route::get('/domains', [OrganizationDomainsController::class, 'index'])->name('environment.organizations.domains');
        Route::get('/roles', [RoleController::class, 'index'])->name('environment.organizations.roles');
        Route::get('/api-keys', [OrganizationApiKeysController::class, 'index'])->name('environment.organizations.api-keys');
        Route::get('/standing-approvals', [OrganizationStandingApprovalsController::class, 'index'])->name('environment.organizations.standing-approvals');
        Route::delete('/standing-approvals/{grant}', [OrganizationStandingApprovalsController::class, 'destroy'])->name('environment.organizations.standing-approvals.revoke');

        Route::get('/branding', [BrandingController::class, 'edit'])->name('environment.organizations.branding');
        Route::post('/branding', [BrandingController::class, 'update'])->name('environment.organizations.branding.update');
        Route::post('/branding/profile', [BrandingController::class, 'updateProfile'])->name('environment.organizations.branding.profile.update');

        Route::get('/policy', [AuthPolicyController::class, 'edit'])->name('environment.organizations.policy');
        Route::put('/policy', [AuthPolicyController::class, 'update'])->name('environment.organizations.policy.update');
        Route::delete('/policy', [AuthPolicyController::class, 'inherit'])->name('environment.auth-policy.inherit');

        Route::get('/support', [OrganizationSupportController::class, 'index'])->name('environment.organizations.support');
        Route::get('/audit', [AuditController::class, 'index'])->name('environment.organizations.audit');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('environment.organizations.audit-logs');
        Route::get('/settings', [OrganizationSettingsController::class, 'show'])->name('environment.organizations.settings');

        // The header's "Admin Portal link": a one-time link for the customer's IT admin.
        Route::post('/portal-links', [OrganizationPortalLinkController::class, 'store'])->name('environment.organizations.portal-links.store');
        // …and withdrawing one, from the Overview's list of the links still outstanding.
        Route::delete('/portal-links/{link}', [OrganizationPortalLinkController::class, 'destroy'])->name('environment.organizations.portal-links.revoke');

        // The organization's own token vault — a collection separate from the
        // environment's, so it has an address of its own rather than a toggle on the
        // environment's page. Behind the same step-up as the environment's vault.
        Route::middleware('env.sudo')->group(function (): void {
            Route::get('/token-vault', [VaultController::class, 'index'])->name('environment.organizations.vault');
            Route::get('/token-vault/new', [VaultController::class, 'create'])->name('environment.organizations.vault.create');
            Route::post('/token-vault', [VaultController::class, 'store'])->name('environment.organizations.vault.store');
            Route::get('/token-vault/{secret}', [VaultController::class, 'show'])->name('environment.organizations.vault.show');
            Route::post('/token-vault/{secret}/rotate', [VaultController::class, 'rotate'])->name('environment.organizations.vault.rotate');
            Route::post('/token-vault/{secret}/grants', [VaultController::class, 'grant'])->name('environment.organizations.vault.grants.store');
            Route::delete('/token-vault/{secret}/grants/{client}', [VaultController::class, 'revokeGrant'])->name('environment.organizations.vault.grants.destroy');
            Route::post('/token-vault/{secret}/revoke', [VaultController::class, 'revoke'])->name('environment.organizations.vault.revoke');
        });
    });

    // Users — routable list → create → detail. Every lifecycle action names the user
    // in its own URL, so each one re-resolves them through the environment-scoped
    // model rather than trusting the page that drew the button.
    Route::get('/users', [EnvironmentUserController::class, 'index'])->name('environment.users');
    Route::get('/users/new', [EnvironmentUserController::class, 'create'])->name('environment.users.create');
    Route::post('/users', [EnvironmentUserController::class, 'store'])->name('environment.users.store');
    Route::get('/users/{user}', [EnvironmentUserController::class, 'show'])->name('environment.users.show');
    Route::patch('/users/{user}', [EnvironmentUserController::class, 'update'])->name('environment.users.update');
    Route::patch('/users/{user}/properties/{namespace}', [EnvironmentUserController::class, 'updateProperties'])->where('namespace', '[a-z][a-z0-9_-]{0,63}')->name('environment.users.properties.update');

    Route::post('/users/{user}/password', [EnvironmentUserController::class, 'setPassword'])->name('environment.users.password');
    Route::post('/users/{user}/password-reset', [EnvironmentUserController::class, 'sendPasswordReset'])->name('environment.users.password-reset');
    Route::post('/users/{user}/verification', [EnvironmentUserController::class, 'resendVerification'])->name('environment.users.verification');
    Route::post('/users/{user}/verify', [EnvironmentUserController::class, 'markVerified'])->name('environment.users.verify');
    Route::post('/users/{user}/two-factor/reset', [EnvironmentUserController::class, 'resetMfa'])->name('environment.users.mfa');
    Route::post('/users/{user}/two-factor/sms/remove', [EnvironmentUserController::class, 'removeSms'])->name('environment.users.mfa.sms');
    Route::post('/users/{user}/deactivate', [EnvironmentUserController::class, 'deactivate'])->name('environment.users.deactivate');
    Route::post('/users/{user}/reactivate', [EnvironmentUserController::class, 'reactivate'])->name('environment.users.reactivate');
    Route::post('/users/{user}/erase', [EnvironmentUserController::class, 'erase'])->name('environment.users.erase');

    Route::delete('/users/{user}/sessions', [EnvironmentUserController::class, 'revokeAllSessions'])->name('environment.users.sessions.revoke-all');
    Route::delete('/users/{user}/sessions/{session}', [EnvironmentUserController::class, 'revokeSession'])->name('environment.users.sessions.revoke');

    Route::post('/users/{user}/organizations', [EnvironmentUserController::class, 'assignOrganization'])->name('environment.users.organizations.store');
    Route::patch('/users/{user}/organizations/{organization}/role', [EnvironmentUserController::class, 'changeMembershipRole'])->name('environment.users.organizations.role');
    Route::post('/users/{user}/organizations/{organization}/access', [EnvironmentUserController::class, 'setAccessRole'])->name('environment.users.organizations.access');
    Route::delete('/users/{user}/organizations/{organization}', [EnvironmentUserController::class, 'removeMembership'])->name('environment.users.organizations.remove');

    Route::post('/users/{user}/roles', [EnvironmentUserController::class, 'setEnvironmentRole'])->name('environment.users.roles');

    // Support access — "sign in to <app> as <user>". Starting one asks for a fresh
    // password in the controller (after validation) and hands the browser to the app.
    Route::post('/users/{user}/support-sessions', [SupportSessionController::class, 'store'])->name('environment.users.support-sessions.store');
    Route::delete('/support-sessions/{session}', [SupportSessionController::class, 'destroy'])->name('environment.support-sessions.end');

    // Staff — roles held across the whole environment, by its own people. This console
    // only: an organization's administrators never grant one.
    Route::get('/staff', [StaffController::class, 'index'])->name('environment.staff');
    Route::post('/staff', [StaffController::class, 'store'])->name('environment.staff.store');
    Route::delete('/staff/{user}/{role}', [StaffController::class, 'destroy'])->name('environment.staff.destroy');

    // SSO connections — routable list → create → detail, on the merged component. The
    // URL keeps its old spelling so existing links and bookmarks still resolve; the
    // route names are what the two planes disagree on, and both are preserved.
    Route::get('/single-sign-on', [ConnectionController::class, 'index'])->name('environment.connections');

    // The SAME component the organization plane serves. It shipped on one plane only
    // — reachable, but not by the person who owns the environment, who holds an
    // account session rather than a subject one and would have had to impersonate one
    // of their own users to reach their own feature.
    Route::get('/social-sign-in', [SocialProviderController::class, 'index'])->name('environment.social-providers');
    Route::post('/social-sign-in', [SocialProviderController::class, 'store'])->name('environment.social-providers.store');
    Route::put('/social-sign-in/inherited/{provider}', [SocialProviderController::class, 'inherit'])->name('environment.social-providers.inherit');
    Route::patch('/social-sign-in/{connection}', [SocialProviderController::class, 'update'])->name('environment.social-providers.update');
    Route::post('/social-sign-in/{connection}/enable', [SocialProviderController::class, 'enable'])->name('environment.social-providers.enable');
    Route::post('/social-sign-in/{connection}/disable', [SocialProviderController::class, 'disable'])->name('environment.social-providers.disable');
    Route::delete('/social-sign-in/{connection}', [SocialProviderController::class, 'destroy'])->name('environment.social-providers.destroy');
    Route::get('/single-sign-on/new', [ConnectionController::class, 'create'])->name('environment.connections.create');
    Route::post('/single-sign-on/import', [ConnectionController::class, 'importMetadata'])->name('environment.connections.import');
    Route::post('/single-sign-on', [ConnectionController::class, 'store'])->name('environment.connections.store');
    Route::get('/single-sign-on/{connection}', [ConnectionController::class, 'show'])->name('environment.connections.show');
    Route::patch('/single-sign-on/{connection}', [ConnectionController::class, 'update'])->name('environment.connections.update');
    Route::post('/single-sign-on/{connection}/activate', [ConnectionController::class, 'activate'])->name('environment.connections.activate');
    Route::post('/single-sign-on/{connection}/disable', [ConnectionController::class, 'disable'])->name('environment.connections.disable');
    Route::post('/single-sign-on/{connection}/require-sso', [ConnectionController::class, 'requireSso'])->name('environment.connections.require-sso');
    Route::delete('/single-sign-on/{connection}', [ConnectionController::class, 'destroy'])->name('environment.connections.destroy');

    // SAML applications (downstream service providers) — routable list → create →
    // detail. The URL keeps its old spelling so existing links still resolve.
    Route::get('/saml-apps', [ServiceProviderController::class, 'index'])->name('environment.sso-providers');
    Route::get('/saml-apps/new', [ServiceProviderController::class, 'create'])->name('environment.sso-providers.create');
    Route::post('/saml-apps', [ServiceProviderController::class, 'store'])->name('environment.sso-providers.store');
    Route::get('/saml-apps/{provider}', [ServiceProviderController::class, 'show'])->name('environment.sso-providers.show');
    Route::patch('/saml-apps/{provider}', [ServiceProviderController::class, 'update'])->name('environment.sso-providers.update');
    Route::delete('/saml-apps/{provider}', [ServiceProviderController::class, 'destroy'])->name('environment.sso-providers.destroy');

    // Sync users in — routable list → create → detail, on the merged component. The
    // URL keeps its old spelling so existing links and bookmarks still resolve; the
    // route names are what the two planes disagree on, and both are preserved.
    Route::get('/sync-in', [DirectoryController::class, 'index'])->name('environment.directories');
    Route::get('/sync-in/new', [DirectoryController::class, 'create'])->name('environment.directories.create');
    Route::post('/sync-in', [DirectoryController::class, 'store'])->name('environment.directories.store');
    Route::post('/sync-in/connect', [DirectoryController::class, 'connect'])->name('environment.directories.connect');
    Route::post('/sync-in/hris', [DirectoryController::class, 'connectHris'])->name('environment.directories.hris');
    Route::get('/sync-in/{directory}', [DirectoryController::class, 'show'])->name('environment.directories.show');
    Route::patch('/sync-in/{directory}', [DirectoryController::class, 'update'])->name('environment.directories.update');
    Route::post('/sync-in/{directory}/rotate', [DirectoryController::class, 'rotate'])->name('environment.directories.rotate');
    Route::post('/sync-in/{directory}/toggle', [DirectoryController::class, 'toggle'])->name('environment.directories.toggle');
    Route::post('/sync-in/{directory}/map', [DirectoryController::class, 'map'])->name('environment.directories.map');
    Route::post('/sync-in/{directory}/sync', [DirectoryController::class, 'sync'])->name('environment.directories.sync');
    Route::patch('/sync-in/{directory}/sync-settings', [DirectoryController::class, 'syncSettings'])->name('environment.directories.sync-settings');
    Route::put('/sync-in/{directory}/credentials', [DirectoryController::class, 'credentials'])->name('environment.directories.credentials');
    Route::delete('/sync-in/{directory}', [DirectoryController::class, 'destroy'])->name('environment.directories.destroy');

    // Outbound sync (provisioning connections) — routable list → create → detail.
    Route::get('/sync-out', [OutboundSyncController::class, 'index'])->name('environment.provisioning');
    Route::get('/sync-out/new', [OutboundSyncController::class, 'create'])->name('environment.provisioning.create');
    Route::post('/sync-out', [OutboundSyncController::class, 'store'])->name('environment.provisioning.store');
    Route::get('/sync-out/{sync}', [OutboundSyncController::class, 'show'])->name('environment.provisioning.show');
    Route::post('/sync-out/{sync}/toggle', [OutboundSyncController::class, 'toggle'])->name('environment.provisioning.toggle');
    Route::delete('/sync-out/{sync}', [OutboundSyncController::class, 'destroy'])->name('environment.provisioning.destroy');

    // Roles — routable list → create → detail (permission editor), on the merged
    // component. The route names are what the two planes disagree on, and both are
    // preserved.
    Route::get('/roles', [RoleController::class, 'index'])->name('environment.roles');
    Route::get('/roles/new', [RoleController::class, 'create'])->name('environment.roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('environment.roles.store');
    Route::get('/roles/{role}', [RoleController::class, 'show'])->name('environment.roles.show');
    Route::patch('/roles/{role}', [RoleController::class, 'update'])->name('environment.roles.update');
    Route::post('/roles/{role}/definition/activate', [RoleController::class, 'activateDefinition'])->name('environment.roles.definition.activate');
    Route::post('/roles/{role}/permissions', [RoleController::class, 'permissions'])->name('environment.roles.permissions');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('environment.roles.destroy');

    // Permissions — the catalog roles draw from. App-declared permissions arrive
    // via an app's manifest (SDK/API); manual ones are authored here for orgs that
    // don't run an SDK integration.
    Route::get('/permissions', [PermissionController::class, 'index'])->name('environment.permissions');
    Route::post('/permissions', [PermissionController::class, 'store'])->name('environment.permissions.store');
    Route::patch('/permissions/{permission}', [PermissionController::class, 'update'])->name('environment.permissions.update');
    Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->name('environment.permissions.destroy');

    // Fine-grained authorization — the environment's own relationship model: the
    // overview (schema at a glance, tuples, a check playground) and, behind `env.sudo`
    // because it decides every check at once, the schema editor.
    Route::get('/authorization', [FgaController::class, 'index'])->name('environment.fga');
    Route::post('/authorization/tuples', [FgaController::class, 'storeTuple'])->name('environment.fga.tuples.store');
    Route::delete('/authorization/tuples', [FgaController::class, 'destroyTuple'])->name('environment.fga.tuples.destroy');
    Route::middleware('env.sudo')->group(function (): void {
        Route::get('/authorization/schema', [FgaController::class, 'schema'])->name('environment.fga.schema');
        Route::put('/authorization/schema', [FgaController::class, 'updateSchema'])->name('environment.fga.schema.update');
    });

    // Access reviews (certification campaigns) — routable list → create → detail.
    Route::get('/access-reviews', [AccessReviewController::class, 'index'])->name('environment.governance');
    Route::get('/access-reviews/new', [AccessReviewController::class, 'create'])->name('environment.governance.create');
    Route::post('/access-reviews', [AccessReviewController::class, 'store'])->name('environment.governance.store');
    Route::get('/access-reviews/{campaign}', [AccessReviewController::class, 'show'])->name('environment.governance.show');
    Route::post('/access-reviews/{campaign}/items/{item}', [AccessReviewController::class, 'item'])->name('environment.governance.item');
    Route::post('/access-reviews/{campaign}/close', [AccessReviewController::class, 'close'])->name('environment.governance.close');

    // Conflict rules (segregation-of-duties) — routable list → create → detail.
    Route::get('/role-conflicts', [RoleConflictController::class, 'index'])->name('environment.sod-policies');
    Route::get('/role-conflicts/new', [RoleConflictController::class, 'create'])->name('environment.sod-policies.create');
    Route::post('/role-conflicts', [RoleConflictController::class, 'store'])->name('environment.sod-policies.store');
    Route::get('/role-conflicts/{policy}', [RoleConflictController::class, 'show'])->name('environment.sod-policies.show');
    Route::post('/role-conflicts/{policy}/toggle', [RoleConflictController::class, 'toggle'])->name('environment.sod-policies.toggle');
    Route::delete('/role-conflicts/{policy}', [RoleConflictController::class, 'destroy'])->name('environment.sod-policies.destroy');

    // Apps & API keys (OAuth clients) — routable list → create → detail, on the
    // merged component. The URLs keep their old spelling so existing links and
    // bookmarks still resolve; the route names are what the two planes disagree on,
    // and both are preserved.
    Route::get('/apps', [ClientController::class, 'index'])->name('environment.clients');
    // Keys — this environment's management keys, and its frontend keys, as the two
    // tabs of one page. The management keys used to be reachable only from the
    // workspace, on another host, behind an environment picker — the one credential a
    // developer standing in this console needs was the one it did not have.
    Route::get('/keys', [EnvironmentKeyController::class, 'index'])->name('environment.keys');
    Route::post('/keys', [EnvironmentKeyController::class, 'store'])->name('environment.keys.store');
    Route::get('/keys/frontend', [FrontendKeyController::class, 'index'])->name('environment.keys.frontend');
    Route::post('/keys/frontend', [FrontendKeyController::class, 'store'])->name('environment.keys.frontend.store');
    Route::put('/keys/frontend/{key}/origins', [FrontendKeyController::class, 'origins'])->name('environment.keys.frontend.origins');
    Route::delete('/keys/frontend/{key}', [FrontendKeyController::class, 'destroy'])->name('environment.keys.frontend.destroy');
    Route::delete('/keys/{key}', [EnvironmentKeyController::class, 'destroy'])->name('environment.keys.destroy');
    // A successor with the same name, scopes and approval policy; the old key keeps
    // working for a grace period. Behind the step-up inside the controller, like minting.
    Route::post('/keys/{key}/rotate', [EnvironmentKeyController::class, 'rotate'])->name('environment.keys.rotate');
    // Behind sudo, like the token vault and log-stream creation: the button on this
    // page decides where every un-migrated address and the password typed with it is
    // sent. The design deliberately put a person in the loop, and a person who has
    // not proved they are still at the keyboard in the last fifteen minutes is a
    // hijacked or clickjacked session, not a person. The component asks again inside
    // the action, because a Livewire call after the first page load never re-runs
    // route middleware.
    // `env.sudo`, not `sudo`. They are different session keys on purpose — a
    // confirmation on one plane must never satisfy the other — and this page is on the
    // ENVIRONMENT plane, where the person is a platform-root subject. Gated on the
    // organization plane's step-up, the page was unreachable: `RequireSudo` sent them
    // to `/sudo`, which resolves the subject under the ambient tenant scope, finds
    // nothing, and bounces to the tenant end-user login. There is no path from there
    // back. The vault two lines below has said this since the planes merged.
    Route::middleware('env.sudo')->group(function (): void {
        Route::get('/legacy-login', [LegacyLoginController::class, 'show'])->name('environment.legacy-login');
        Route::post('/legacy-login/probe', [LegacyLoginController::class, 'probe'])->name('environment.legacy-login.probe');
        Route::post('/legacy-login/approve', [LegacyLoginController::class, 'approve'])->name('environment.legacy-login.approve');
        Route::post('/legacy-login/revoke', [LegacyLoginController::class, 'revoke'])->name('environment.legacy-login.revoke');
    });
    Route::get('/apps/new', [ClientController::class, 'create'])->name('environment.clients.create');
    Route::post('/apps', [ClientController::class, 'store'])->name('environment.clients.store');
    Route::get('/apps/{client}', [ClientController::class, 'show'])->name('environment.clients.show');
    Route::patch('/apps/{client}', [ClientController::class, 'update'])->name('environment.clients.update');
    Route::put('/apps/{client}/manifest', [ClientController::class, 'saveManifest'])->name('environment.clients.manifest');
    Route::post('/apps/{client}/sync', [ClientController::class, 'sync'])->name('environment.clients.sync');
    Route::get('/apps/{client}/scopes', [ClientScopesController::class, 'show'])->name('environment.clients.scopes');
    Route::put('/apps/{client}/scopes', [ClientScopesController::class, 'update'])->name('environment.clients.scopes.update');
    Route::get('/apps/{client}/secrets', [ClientSecretsController::class, 'index'])->name('environment.clients.secrets');
    Route::post('/apps/{client}/rotate', [ClientSecretsController::class, 'rotate'])->name('environment.clients.rotate');
    Route::delete('/apps/{client}/secrets/{secret}', [ClientSecretsController::class, 'revoke'])->name('environment.clients.secrets.revoke');
    Route::get('/apps/{client}/sign-in', [ClientSettingsController::class, 'signIn'])->name('environment.clients.sign-in');
    Route::get('/apps/{client}/settings', [ClientSettingsController::class, 'show'])->name('environment.clients.settings');
    Route::put('/apps/{client}/settings/lifetime', [ClientSettingsController::class, 'lifetime'])->name('environment.clients.settings.lifetime');
    Route::put('/apps/{client}/settings/token-exchange', [ClientSettingsController::class, 'exchange'])->name('environment.clients.settings.exchange');
    Route::put('/apps/{client}/settings/logout', [ClientSettingsController::class, 'logout'])->name('environment.clients.settings.logout');
    Route::put('/apps/{client}/settings/api-keys', [ClientSettingsController::class, 'apiKeys'])->name('environment.clients.settings.api-keys');
    Route::get('/apps/{client}/blueprint', [ClientPromotionController::class, 'blueprint'])->name('environment.clients.blueprint');
    // Promotion between environments of one project — this console's alone, because an
    // organization has no other environment to copy its app into.
    Route::post('/apps/{client}/copy', [ClientPromotionController::class, 'copy'])->name('environment.clients.copy');
    Route::delete('/apps/{client}', [ClientController::class, 'destroy'])->name('environment.clients.destroy');

    // APIs — the resource servers tokens are minted for, and the scopes each owns.
    // THIS CONSOLE ONLY in this version: an API identifier and a scope key are first
    // come per environment, so letting an organization's administrator register them
    // would let one organization squat the audience or scopes another meant to use.
    // An API an organization owns is registered here and assigned to it.
    Route::get('/apis', [ApiController::class, 'index'])->name('environment.apis');
    Route::get('/apis/new', [ApiController::class, 'create'])->name('environment.apis.create');
    Route::post('/apis', [ApiController::class, 'store'])->name('environment.apis.store');
    Route::get('/apis/{api}', [ApiController::class, 'show'])->name('environment.apis.show');
    Route::patch('/apis/{api}', [ApiController::class, 'update'])->name('environment.apis.update');
    Route::post('/apis/{api}/scopes', [ApiController::class, 'storeScope'])->name('environment.apis.scopes.store');
    Route::patch('/apis/{api}/scopes/{scope}', [ApiController::class, 'updateScope'])->name('environment.apis.scopes.update');
    Route::delete('/apis/{api}/scopes/{scope}', [ApiController::class, 'destroyScope'])->name('environment.apis.scopes.destroy');
    Route::delete('/apis/{api}', [ApiController::class, 'destroy'])->name('environment.apis.destroy');

    // User properties — the namespaces apps keep data about a person in, and which apps
    // may read and write each. This console only: a namespace and its documents are the
    // person's across every organization of the environment.
    Route::get('/user-properties', [UserPropertyNamespaceController::class, 'index'])->name('environment.user-properties');
    Route::post('/user-properties', [UserPropertyNamespaceController::class, 'store'])->name('environment.user-properties.store');
    Route::get('/user-properties/{namespace}', [UserPropertyNamespaceController::class, 'show'])->where('namespace', '[a-z][a-z0-9_-]{0,63}')->name('environment.user-properties.show');
    Route::put('/user-properties/{namespace}', [UserPropertyNamespaceController::class, 'update'])->where('namespace', '[a-z][a-z0-9_-]{0,63}')->name('environment.user-properties.update');

    // Webhooks — routable list → create → detail, on the merged component. The URLs
    // are unchanged so existing links and bookmarks still resolve; the route names
    // are what the two planes disagree on, and both are preserved.
    Route::middleware('console.admin')->group(function (): void {
        Route::get('/webhooks', [WebhookController::class, 'index'])->name('environment.webhooks');
        Route::get('/webhooks/new', [WebhookController::class, 'create'])->name('environment.webhooks.create');
        Route::post('/webhooks', [WebhookController::class, 'store'])->name('environment.webhooks.store');
        Route::get('/webhooks/{webhook}', [WebhookController::class, 'show'])->name('environment.webhooks.show');
        Route::patch('/webhooks/{webhook}', [WebhookController::class, 'update'])->name('environment.webhooks.update');
        Route::post('/webhooks/{webhook}/pause', [WebhookController::class, 'pause'])->name('environment.webhooks.pause');
        Route::post('/webhooks/{webhook}/resume', [WebhookController::class, 'resume'])->name('environment.webhooks.resume');
        Route::post('/webhooks/{webhook}/rotate', [WebhookController::class, 'rotate'])->name('environment.webhooks.rotate');
        Route::post('/webhooks/{webhook}/signature-scheme', [WebhookController::class, 'scheme'])->name('environment.webhooks.scheme');
        Route::post('/webhooks/{webhook}/id-format', [WebhookController::class, 'idFormat'])->name('environment.webhooks.id-format');
        Route::delete('/webhooks/{webhook}', [WebhookController::class, 'destroy'])->name('environment.webhooks.destroy');
    });
    // Inline hooks — routable list → create → detail, on the merged component. The
    // URL keeps its old spelling so existing links and bookmarks still resolve; the
    // route names are what the two planes disagree on, and both are preserved.
    Route::get('/inline-hooks', [HookController::class, 'index'])->name('environment.hooks');
    Route::get('/inline-hooks/new', [HookController::class, 'create'])->name('environment.hooks.create');
    Route::post('/inline-hooks', [HookController::class, 'store'])->name('environment.hooks.store');
    Route::get('/inline-hooks/{hook}', [HookController::class, 'show'])->name('environment.hooks.show');
    Route::post('/inline-hooks/{hook}/toggle', [HookController::class, 'toggle'])->name('environment.hooks.toggle');
    Route::delete('/inline-hooks/{hook}', [HookController::class, 'destroy'])->name('environment.hooks.destroy');

    // Feature flags — the switches the environment's apps ask about per user and
    // organization. This console only: a flag is read by every app and organization in
    // the environment, so it is the environment's to define.
    Route::get('/app-catalog', [AppCatalogController::class, 'index'])->name('environment.app-catalog');
    Route::get('/app-catalog/lookup', [AppCatalogController::class, 'lookup'])->name('environment.app-catalog.lookup');
    Route::get('/app-catalog/new', [AppCatalogController::class, 'create'])->name('environment.app-catalog.create');
    Route::get('/app-catalog/{key}/edit', [AppCatalogController::class, 'edit'])->name('environment.app-catalog.edit');
    Route::put('/app-catalog/{key}', [AppCatalogController::class, 'save'])->name('environment.app-catalog.save');
    Route::delete('/app-catalog/{key}', [AppCatalogController::class, 'destroy'])->name('environment.app-catalog.destroy');

    Route::get('/feature-flags', [FeatureFlagController::class, 'index'])->name('environment.feature-flags');
    Route::get('/feature-flags/new', [FeatureFlagController::class, 'create'])->name('environment.feature-flags.create');
    Route::post('/feature-flags', [FeatureFlagController::class, 'store'])->name('environment.feature-flags.store');
    Route::get('/feature-flags/{flag}', [FeatureFlagController::class, 'show'])->name('environment.feature-flags.show');
    Route::patch('/feature-flags/{flag}', [FeatureFlagController::class, 'update'])->name('environment.feature-flags.update');
    Route::delete('/feature-flags/{flag}', [FeatureFlagController::class, 'destroy'])->name('environment.feature-flags.destroy');

    // Token vault — routable list → create → detail, on the merged component. The URL
    // keeps its old spelling so existing links and bookmarks still resolve; the route
    // names are what the two planes disagree on, and both are preserved.
    //
    // BEHIND `env.sudo`, which did not exist until this pair was merged. These pages
    // rotate, re-grant and revoke downstream provider credentials for any organization
    // in the environment, and the identical actions on the organization plane have
    // always demanded a fresh password. The asymmetry meant the more privileged door
    // was the one with no step-up behind it.
    Route::middleware('env.sudo')->group(function (): void {
        Route::get('/token-vault', [VaultController::class, 'index'])->name('environment.vault');
        Route::get('/token-vault/new', [VaultController::class, 'create'])->name('environment.vault.create');
        Route::post('/token-vault', [VaultController::class, 'store'])->name('environment.vault.store');
        Route::get('/token-vault/{secret}', [VaultController::class, 'show'])->name('environment.vault.show');
        Route::post('/token-vault/{secret}/rotate', [VaultController::class, 'rotate'])->name('environment.vault.rotate');
        Route::post('/token-vault/{secret}/grants', [VaultController::class, 'grant'])->name('environment.vault.grants.store');
        Route::delete('/token-vault/{secret}/grants/{client}', [VaultController::class, 'revokeGrant'])->name('environment.vault.grants.destroy');
        Route::post('/token-vault/{secret}/revoke', [VaultController::class, 'revoke'])->name('environment.vault.revoke');
    });

    // Pipes — the third-party providers people connect their own accounts at, so the
    // environment's apps can call those APIs as them. Behind `env.sudo` with the vault:
    // a pipe holds a client secret, and a grant hands an app every connected person's
    // token at that provider.
    Route::middleware('env.sudo')->group(function (): void {
        Route::get('/pipes', [PipeController::class, 'index'])->name('environment.pipes');
        Route::get('/pipes/new', [PipeController::class, 'create'])->name('environment.pipes.create');
        Route::post('/pipes', [PipeController::class, 'store'])->name('environment.pipes.store');
        Route::get('/pipes/{pipe}', [PipeController::class, 'show'])->name('environment.pipes.show');
        Route::patch('/pipes/{pipe}', [PipeController::class, 'update'])->name('environment.pipes.update');
        Route::delete('/pipes/{pipe}', [PipeController::class, 'destroy'])->name('environment.pipes.destroy');
        Route::post('/pipes/{pipe}/grants', [PipeController::class, 'grant'])->name('environment.pipes.grants.store');
        Route::delete('/pipes/{pipe}/grants/{client}', [PipeController::class, 'revokeGrant'])->name('environment.pipes.grants.destroy');
        Route::delete('/pipes/{pipe}/connections/{connection}', [PipeController::class, 'disconnect'])->name('environment.pipes.connections.destroy');
    });

    // Step-up re-authentication for this plane. Inside the env-admin group — only an
    // administrator has anything to step up FROM — but never behind `env.sudo` itself,
    // which would be a gate in front of its own key.
    //
    // BlockDuringImpersonation, which both sibling step-ups carry and this one was
    // missing: an impersonator must never be able to CLEAR the gate that protects
    // credential changes. Clearing it here would have opened the widest of the three
    // planes, where one confirmation covers every tenant in the environment.
    Route::middleware(BlockDuringImpersonation::class)->group(function (): void {
        Route::get('/sudo', [SudoController::class, 'showEnvironment'])->name('environment.sudo');
        Route::post('/sudo', [SudoController::class, 'confirmEnvironment'])->name('environment.sudo.confirm');
        Route::match(['GET', 'POST'], '/sudo/mobile', MobileApprovalController::class)->defaults('purpose', 'environment')->middleware(['throttle:60,1', BlockDuringImpersonation::class])->name('environment.sudo.mobile');
    });

    // Activity log — the merged component. The route NAME is preserved on both
    // planes; only the component behind it is now shared.
    Route::get('/audit', [AuditController::class, 'index'])->name('environment.audit');

    // Audit logs — the app's own events about its customers. The list (every
    // organization's, with a chip), its export, and the environment's own decisions about
    // them: the schemas events are checked against and how long they are kept. `new`
    // before `{action}`, so the create form is never read as a schema called "new".
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('environment.audit-logs');
    Route::post('/audit-logs/exports', [AuditLogController::class, 'export'])->name('environment.audit-logs.exports.store');
    Route::get('/audit-logs/schemas', [AuditLogController::class, 'schemas'])->name('environment.audit-logs.schemas');
    Route::get('/audit-logs/schemas/new', [AuditLogController::class, 'create'])->name('environment.audit-logs.schemas.create');
    Route::post('/audit-logs/schemas', [AuditLogController::class, 'store'])->name('environment.audit-logs.schemas.store');
    Route::get('/audit-logs/schemas/{action}', [AuditLogController::class, 'edit'])->name('environment.audit-logs.schemas.edit');
    Route::put('/audit-logs/schemas/{action}', [AuditLogController::class, 'update'])->name('environment.audit-logs.schemas.update');
    Route::delete('/audit-logs/schemas/{action}', [AuditLogController::class, 'destroy'])->name('environment.audit-logs.schemas.destroy');
    Route::patch('/audit-logs/settings', [AuditLogController::class, 'settings'])->name('environment.audit-logs.settings.update');

    // Radar — adaptive protection at sign-in and sign-up: the decisions explorer, the
    // rules (built-in and the environment's own, in order) and the allow and deny lists.
    // `new` and `order` before `{rule}`, so neither is read as a rule id. The mode switch
    // is behind `env.sudo`: turning enforcement on or off is the environment's security
    // posture, the same reason the action is Critical.
    Route::get('/radar', [RadarController::class, 'index'])->name('environment.radar');
    Route::get('/radar/rules', [RadarController::class, 'rules'])->name('environment.radar.rules');
    Route::get('/radar/rules/new', [RadarController::class, 'create'])->name('environment.radar.rules.create');
    Route::post('/radar/rules', [RadarController::class, 'store'])->name('environment.radar.rules.store');
    Route::put('/radar/rules/order', [RadarController::class, 'order'])->name('environment.radar.rules.order');
    Route::get('/radar/rules/{rule}', [RadarController::class, 'edit'])->name('environment.radar.rules.edit');
    Route::patch('/radar/rules/{rule}', [RadarController::class, 'update'])->name('environment.radar.rules.update');
    Route::delete('/radar/rules/{rule}', [RadarController::class, 'destroy'])->name('environment.radar.rules.destroy');
    Route::patch('/radar/settings', [RadarController::class, 'settings'])->name('environment.radar.settings.update');
    Route::get('/radar/lists', [RadarController::class, 'lists'])->name('environment.radar.lists');
    Route::post('/radar/lists', [RadarController::class, 'addEntry'])->name('environment.radar.lists.store');
    Route::delete('/radar/lists/{entry}', [RadarController::class, 'removeEntry'])->name('environment.radar.lists.destroy');
    Route::put('/radar/mode', [RadarController::class, 'mode'])->middleware('env.sudo')->name('environment.radar.mode.update');

    // Log streaming (SIEM) — routable list → create → detail.
    //
    // The create page is BEHIND `env.sudo`, because registering a stream mints its
    // HMAC signing key (or echoes the token you supply) and reveals it once, which is
    // the same class of credential every other console create page now asks for a
    // password before minting. Gated on the ROUTE rather than in the component, and
    // deliberately so: this page is the environment plane's alone — it is not one of
    // the merged pair-per-plane components — and ConsoleStepUp resolves the plane from
    // the session, which answers "organization" for a browser that happens to hold a
    // subject session on this host. Naming the plane here is the only way to be sure
    // the widest of the three windows is the one that has to be open.
    Route::get('/log-streaming', [LogStreamController::class, 'index'])->name('environment.audit-streams');
    Route::get('/log-streaming/new', [LogStreamController::class, 'create'])->middleware('env.sudo')->name('environment.audit-streams.create');
    Route::post('/log-streaming', [LogStreamController::class, 'store'])->middleware('env.sudo')->name('environment.audit-streams.store');
    Route::get('/log-streaming/{stream}', [LogStreamController::class, 'show'])->name('environment.audit-streams.show');
    Route::get('/log-streaming/{stream}/edit', [LogStreamController::class, 'edit'])->middleware('env.sudo')->name('environment.audit-streams.edit');
    Route::patch('/log-streaming/{stream}', [LogStreamController::class, 'update'])->middleware('env.sudo')->name('environment.audit-streams.update');
    Route::post('/log-streaming/{stream}/test', [LogStreamController::class, 'test'])->name('environment.audit-streams.test');
    Route::post('/log-streaming/{stream}/toggle', [LogStreamController::class, 'toggle'])->name('environment.audit-streams.toggle');
    Route::delete('/log-streaming/{stream}', [LogStreamController::class, 'destroy'])->name('environment.audit-streams.destroy');
    // The SHARED usage page, under the slug the organization console uses. It was
    // `/admin/analytics` and `environment.analytics`, while `/analytics` on the other
    // console was the analytics module's sign-in activity — one word, two pages.
    Route::get('/usage', [UsageController::class, 'index'])->name('environment.usage');
    Route::get('/approvals', [AgentApprovalController::class, 'index'])->name('environment.approvals');
    Route::post('/approvals/{request}/deny', [AgentApprovalController::class, 'deny'])->name('environment.approvals.deny');
    // An agent's held ACTION, answered from the console instead of the phone — the same
    // CIBA request, so the agent's poll and repeat are unchanged. Approve is the
    // approver's own; deny is any administrator's, because it withholds.
    Route::post('/approvals/actions/{approval}/approve', [AgentApprovalController::class, 'approveAction'])->name('environment.approvals.actions.approve');
    Route::post('/approvals/actions/{approval}/deny', [AgentApprovalController::class, 'denyAction'])->name('environment.approvals.actions.deny');
    // AI agents: this environment's management keys as the agents holding them, the
    // create flow (behind the step-up — it mints a credential shown once), and how to
    // point an MCP client here. Every write is a key action, on the routes above.
    Route::get('/agents', [AgentController::class, 'index'])->name('environment.agents');
    Route::get('/agents/new', [AgentController::class, 'create'])->middleware('env.sudo')->name('environment.agents.create');
    // Its own name rather than `environment.agents.connect`: a page on the rail of its
    // own, and the rail lights a page for every route under its name.
    Route::get('/agents/connect', [AgentController::class, 'connect'])->name('environment.agent-connect');
    // Settings — the merged component. The route NAME is preserved on both planes;
    // only the component behind it is now shared.
    Route::get('/settings', [SettingsController::class, 'show'])->name('environment.settings');
    // Sign-in rules — the merged component. This plane writes the BASELINE every
    // organization inherits; the organization plane writes one organization's
    // override. Same page, same controls, different level — which is the only
    // difference there has ever been between the two, and until now the organization
    // half of it had no surface at all.
    // Sign-in methods — every way in, whether it is on, and the page that changes it.
    // Read-only: each row links to its one writer.
    Route::get('/sign-in-methods', SignInMethodsController::class)->name('environment.sign-in-methods');
    // Every organization's claimed email domains, one list — verified and captured on
    // each organization's own Domains tab, which every row links to.
    Route::get('/domains', EnvironmentDomainsController::class)->name('environment.domains');
    Route::get('/sign-in-rules', [AuthPolicyController::class, 'edit'])->name('environment.auth-policy');
    Route::put('/sign-in-rules', [AuthPolicyController::class, 'update'])->name('environment.auth-policy.update');
    // The environment's self-service sign-up switch — environment plane only: it
    // decides who may create an account anywhere in the environment.
    Route::put('/sign-in-rules/self-service-signup', [AuthPolicyController::class, 'selfServiceSignup'])->name('environment.auth-policy.self-service-signup');
    // Whether the sign-in page carries the link for administrators to this console.
    Route::put('/sign-in-rules/admin-link', [AuthPolicyController::class, 'adminLink'])->name('environment.auth-policy.admin-link');
    // Text-message codes as a second factor — environment plane only, like sign-up: the
    // countries an environment texts are a cost and fraud decision for the environment.
    Route::put('/sign-in-rules/sms', [AuthPolicyController::class, 'sms'])->name('environment.auth-policy.sms');
    // Passkeys, magic links, the bot challenge and session lengths — environment plane
    // only, like the two above: they are decided before anybody's organization is known.
    Route::put('/sign-in-rules/methods', [AuthPolicyController::class, 'methods'])->name('environment.auth-policy.methods');
    // Branding — the environment default every organization inherits. One page for
    // the sign-in theme, the logo and favicon, and the white-label name and palette.
    Route::get('/branding', [BrandingController::class, 'edit'])->name('environment.branding');
    Route::post('/branding', [BrandingController::class, 'update'])->name('environment.branding.update');
    Route::post('/branding/profile', [BrandingController::class, 'updateProfile'])->name('environment.branding.profile.update');

    // Step into a subject's session for support (env-admin actor). Authorized in
    // the controller by env-scoped membership; owners/admins refused; reason required.
    // Behind `env.sudo`, like the support session it sits beside: stepping into a person is
    // privileged access, and a stale, unattended or hijacked console session must not be
    // enough to start one (on the platform root's console with the operator rule on, the
    // same middleware asks for a fresh passkey instead).
    Route::post('/impersonate/{user}', [ImpersonationController::class, 'startAsEnvAdmin'])->middleware('env.sudo')->name('environment.impersonate');
});

/*
|--------------------------------------------------------------------------
| Platform admin — the pages that need authority over the deployment, under `/admin/platform`.
|--------------------------------------------------------------------------
|
| Not a console. An AREA of the console an operator administers from, and the
| distinction is the whole point: these pages sign in through the same door, render in
| the same shell and sit in the same rail as every other page — they are simply the ones
| that need authority over the deployment, the way Billing needs authority over an
| account.
|
| UNDER `/admin`, because that is where an operator administers. On a multi-tenant
| deployment the root host's `/admin` is the platform's own environment console — the
| sign-in every workspace owner and operator uses — and these pages are its "Platform"
| area: the operator signs in once, lands in one console, and suspends a workspace two
| clicks from the page that turns Google on for cboxid.com. They used to be a second
| console at `/platform`, with a rail, an amber strip and a brand label of their own, so
| an operator had two consoles on one host and a door between them in the account menu.
| On a single-tenant install there is no environment console (the root environment IS
| the product, administered from the organization console), so the same pages are a
| "Platform" area of that console's rail instead — same paths, same names. Which shell
| draws them is {@see \App\Platform\Console\ShellPayload}'s decision, not the route's.
|
| THE ROUTE NAMES DID NOT MOVE. `platform.orgs` is still `platform.orgs`: the
| actions that declare these writes as their console routes, the parity sweep that holds
| every write to one Action, and every `route()` call keep naming the same thing. Only
| the path changed, and every old GET answers 301 (the moved-pages table below).
|
| `plane:operator` is the host bulkhead: the root's own host on a multi-tenant
| deployment, any host on a single-tenant one — the same gate the queue monitor under
| these pages carries. Without it `acme.cboxauth.com/admin/platform` would reach the
| operator gate on a tenant's host and answer it with a sign-in redirect; with it, the
| address does not exist there, which is what a tenant's host should say about the
| deployment's staff pages.
|
| The API plane's name is unchanged: `/api/v1/platform` (routes/api.php) is a different
| surface, and every write here runs the same Action it does.
*/
/*
 * Bookmarks. `/operator` was this section's address until the pages stopped being a
 * console of their own, and `/operator/login` was a door of its own before that. Kept as
 * redirects rather than deleted, for the reason the login redirect was kept when the door
 * went: somebody who has had one of these in their bar for a year should land on the page
 * that works, not on a 404 that reads as "it moved and nobody said where".
 *
 * No plane gate on the two sign-in redirects — they disclose nothing a `Location` header
 * to a public sign-in does not. `/operator` itself is in the moved-pages table below, with
 * the gate of the pages it points at.
 */
// BREAK-GLASS: a one-time link on which a named operator enrols a passkey, issued from the
// command line (`php artisan cbox-id:operator:passkey-link`). Open to a visitor with no
// session, because the operator it is for cannot get one; the link's token is the whole
// authority and is re-read at every step ({@see \App\Platform\Operators\OperatorPasskeyLinks}).
// Served where the root signs in (`login/*`: the login host in login-host mode), because
// a passkey belongs to the host it is made on.
Route::prefix('/login/direct/passkey/{token}')->where(['token' => '[a-f0-9]{64}'])
    ->middleware(['plane:console', 'locale', 'throttle:20,1'])->group(function (): void {
        Route::get('/', [OperatorPasskeyLinkController::class, 'show'])->name('login.direct.passkey');
        Route::post('/register/options', [OperatorPasskeyLinkController::class, 'options'])->name('login.direct.passkey.options');
        Route::post('/register', [OperatorPasskeyLinkController::class, 'register'])->name('login.direct.passkey.register');
    });

Route::redirect('/operator/login', '/login/direct');
Route::redirect('/operator/login/mfa', '/login/direct');

// The old addresses: `/admin/platform/…` → `/admin/…`, counted, until a week without traffic.
// A v2 tab's write there too: a 308, so the method and body go along.
Route::match(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE'], '/admin/platform/{path?}', PlatformAdminMovedController::class)
    ->where('path', '.*')->middleware('plane:operator')->name('platform.moved');

Route::prefix('admin')->middleware([RedirectOldEnvironmentConsolePage::class, 'plane:operator'])->group(function (): void {
    // `platform.auth:optional` RESOLVES the one session without requiring one, then
    // AuthenticateOperator asks whether the person it resolved runs this deployment.
    // Both are needed and in this order — the authority question is asked of CurrentUser,
    // which only the first populates.
    //
    // Optional, not required, because the two refusals are different and only the gate
    // knows which is which: no session at all is a step the visitor can take (the sign-in
    // page), while a session that simply is not an operator's must 404 rather than
    // confirm that this deployment has a staff console at that address. A required
    // `platform.auth` would answer the first case itself, with the subject plane's
    // redirect, and the gate's own reasoning would never run.
    //
    // NOT `env.admin`, although on the root these pages are drawn in the environment
    // console. That gate marks the request as the root environment's console, and the
    // pages below READ the environment the operator has pointed them at (TargetEnvironment)
    // — the two cannot both be the ambient environment. The shell is told which console it
    // is drawing by the route and the host instead ({@see ShellPayload::onPlatformAdmin()}).
    //
    // TargetEnvironment comes last: the console's chosen plane must not be ambient while
    // the operator's own (platform-root) session is being looked up.
    Route::middleware(['platform.auth:optional', AuthenticateOperator::class, 'locale.console'])->group(function (): void {
        Route::post('/interface-language', ConsoleLocaleController::class)->name('platform.locale.update');

        // The operator plane's own step-up: a passkey, not a password. Inside the gate (only
        // a signed-in operator reaches it) and exempt from the proof it grants
        // ({@see \App\Platform\Operators\OperatorGate::admit()}).
        Route::get('/confirm', [SudoController::class, 'showOperator'])->name('operator.sudo');
        Route::post('/confirm/options', [OperatorConfirmController::class, 'options'])->middleware(['throttle:passkey', BlockDuringImpersonation::class])->name('operator.sudo.options');
        Route::post('/confirm', [OperatorConfirmController::class, 'confirm'])->middleware(['throttle:passkey', BlockDuringImpersonation::class])->name('operator.sudo.confirm');
        // The area's own address lands on its first page, the way the rail's icon does.
        // Inside the gate, so a non-operator gets the same 404 here as on every page behind
        // it; a redirect controller rather than a closure, like every console route.
        Route::get('/', RedirectController::class)
            ->defaults('destination', '/admin/organizations')->defaults('status', 302)->name('platform.home');

        // ORGANIZATIONS — the customers on the install, each an organization of the platform
        // root. `/workspaces` and `/customers` before; the old paths redirect (see
        // PlatformAdminMovedController and the moved-pages table below), and the writes,
        // which nothing bookmarks, simply moved.
        Route::get('/organizations', [PlatformCustomerController::class, 'index'])->name('platform.orgs');
        Route::post('/organizations', [PlatformCustomerController::class, 'store'])->name('platform.orgs.store');

        // `platform.orgs.show`, not `platform.workspace`. The console derives both the
        // eyebrow above the page title and the lit rail entry from the route name by the
        // same prefix rule ({@see \App\Platform\Navigation\NavPage::owns()}), so a detail
        // page named as a CHILD of its list gets "Platform" over its heading and keeps
        // Workspaces lit in the rail without a single hand-written label. `platform.organization`
        // predates that rule and has to pass its own eyebrow; this one does not.
        Route::get('/organizations/{organization}', [PlatformCustomerController::class, 'show'])->name('platform.orgs.show');
        Route::post('/organizations/{organization}/status', [PlatformCustomerController::class, 'toggle'])->name('platform.orgs.toggle');
        Route::post('/organizations/{organization}/environments/{environment}/target', [PlatformCustomerController::class, 'target'])->name('platform.orgs.target');
        Route::post('/organizations/{organization}/environments/{environment}/open', [PlatformCustomerController::class, 'open'])->name('platform.orgs.open');

        // ENVIRONMENTS — every environment on the install. It was the section's front page
        // (`/platform`), which is why the old bare address lands here rather than on the
        // area's first page.
        Route::get('/environments', [PlatformEnvironmentController::class, 'index'])->name('platform.environments');
        Route::post('/environments', [PlatformEnvironmentController::class, 'store'])->name('platform.environments.store');
        Route::post('/environments/{environment}/provision', [PlatformEnvironmentController::class, 'provision'])->name('platform.environments.provision');
        Route::post('/environments/switch', [OperatorController::class, 'switchEnvironment'])->name('platform.environment.switch');

        Route::prefix('/environments/{targetEnvironment}')->middleware(TargetEnvironment::class)->group(function (): void {
            Route::get('/organizations', [PlatformOrganizationController::class, 'index'])->name('platform.organizations');
            Route::post('/organizations', [PlatformOrganizationController::class, 'store'])->name('platform.organizations.store');
            Route::get('/organizations/{organization}', [PlatformOrganizationController::class, 'show'])->name('platform.organization');
            Route::post('/organizations/{organization}/status', [PlatformOrganizationController::class, 'toggle'])->name('platform.organizations.toggle');
            Route::post('/organizations/{organization}/parent', [PlatformOrganizationController::class, 'reparent'])->name('platform.organizations.reparent');

            Route::post('/impersonate/{user}', [ImpersonationController::class, 'start'])->name('platform.impersonate');
        });

        Route::get('/operators', [OperatorRosterController::class, 'index'])->name('platform.operators');
        Route::post('/operators', [OperatorRosterController::class, 'store'])->name('platform.operators.store');
        Route::post('/operators/{operator}/status', [OperatorRosterController::class, 'toggle'])->name('platform.operators.toggle');

        // Support impersonation — step into a tenant member's session. Authorized by
        // membership in the operator's currently-pinned plane (see the controller).

        Route::get('/usage', PlatformUsageController::class)->name('platform.usage');
        // The queue workers' state. The job-by-job monitor it links to is registered by
        // cboxdk/laravel-queue-monitor under `/admin/queues/monitor`, behind the
        // same operator gate plus the host bulkhead — see config/queue-monitor.php.
        Route::get('/queues', PlatformQueuesController::class)->name('platform.queues');
        Route::get('/search', PlatformSearchController::class)->name('platform.search');

        // Cross-plane jump: a search result lives in some plane B; the tenant detail
        // page is plane-scoped, so we first re-point the console at the result's
        // environment, then hand off to the (now in-plane) org detail page.
        Route::get('/search/jump/{organization}', [OperatorController::class, 'jumpToOrganization'])->name('platform.search.jump');
    });
});

/*
 * Retired: `/platform/security` enrolled an operator TOTP factor nothing verified. A
 * permanent redirect rather than a deletion, because operators have it bookmarked and the
 * honest destination exists — their own account security, which the sign-in path actually
 * checks. See the note in ConsoleServiceProvider. On `plane:operator`, like the section it
 * was part of.
 */
Route::get('/platform/security', RedirectController::class)
    ->defaults('destination', '/account')->defaults('status', 301)->middleware('plane:operator')->name('platform.security');

/*
|--------------------------------------------------------------------------
| Account invitations — the one door the account plane still owns.
|--------------------------------------------------------------------------
|
| Everything else that lived under `/workspace` is gone: the console pages moved into
| the one console, and the sign-in doors were duplicates of doors that already serve on
| every host — `/login`, `/mfa`, `/forgot-password`, `/reset-password/{token}`,
| `/password/change`, `/sudo`. An account member is an ordinary subject in the platform
| root and the SUBJECT is the credential of record, so those doors were the same doors
| wearing account clothes.
|
| This one is not a duplicate, and it cannot become one yet. An account invitation is
| its own aggregate — a signed link naming an `AccountMember` row with an `AccountRole`
| — while `/invitations/{token}/accept` mints an organization `Membership`. Reconciling
| them means folding AccountMember into Membership, which is the next step and a data
| migration, not a route change. So it keeps its own door and loses only its prefix.
|
| `plane:console`, like every other door: the host decides which surfaces exist, and
| this one exists wherever the console does.
*/
Route::middleware(['plane:console', 'locale'])->group(function (): void {
    // Guest-accessible but gated by a signed URL (the token IS the signature; no token
    // table needed). The invitee sets their password and is signed in. The component
    // locks the token so it cannot be swapped after the signed load.
    //
    // Throttled on BOTH verbs, unlike the other mailed links: this page looks the token up
    // to say who is inviting whom, so the GET is a lookup too ({@see WebRateLimiters}).
    Route::get('/invite/{token}/accept', [InvitationAcceptController::class, 'show'])
        ->middleware(['signed', 'throttle:link-token'])
        ->name('organization.invite.accept');

    // SIGNED TOO, and not as belt-and-braces. The token is the whole credential, and the
    // signature on the page above is what stops a guessed one being tried — so a write
    // that accepted a bare token would hand back exactly what that signature refuses.
    // The form posts to a URL signed on the page it was rendered from.
    Route::post('/invite/{token}/accept', [InvitationAcceptController::class, 'store'])
        ->middleware(['signed', 'throttle:link-token'])
        ->name('organization.invite.accept.store');
});

/*
 * Bookmarks into the retired `/workspace` prefix.
 *
 * Two, not thirty. Nobody is running against this yet, so a path is preserved only where
 * a link plausibly exists OUTSIDE the browser — the console root somebody pinned, and the
 * sign-in address that has been in mails and docs. Everything else is deleted rather than
 * redirected: a redirect table is a second, silent statement of what the console contains,
 * and it outlives the memory of why each line is there.
 *
 * No plane gate, matching the pages they point at, and they disclose nothing a `Location`
 * header to a public sign-in does not.
 */
Route::redirect('/workspace', '/projects');
Route::redirect('/workspace/login', '/login');

/*
 * THE DOCUMENTATION'S ADDRESS ON THIS HOST. `/docs` is where people look for it, and the
 * docs are published elsewhere (config/docs.php) — so it is a redirect, on every host,
 * to the page the console's "Read the guide" links name. No plane gate and no auth: it
 * discloses nothing but the public docs URL. See DocsRedirectController.
 */
Route::get('/docs/{page?}', DocsRedirectController::class)
    ->where('page', '[A-Za-z0-9_\\-/]+(?:\\.md)?')
    ->name('docs');

/*
 * ONE URL PER PAGE — and the old spellings, answered with a 301.
 *
 * The two consoles served the same component under different paths: `/sod-policies` here
 * and `/admin/conflict-rules` there, `/hooks` beside `/admin/event-hooks`, `/clients`
 * beside `/admin/applications`, and `/analytics` meaning sign-in activity on one console
 * and usage on the other. A link pasted from one console was nonsense in the other, and a
 * support reply had to know which console the reader was in. Every page now has ONE slug,
 * the same on both — the environment console's is that slug under `/admin` — and the slug
 * is the page's name as the rail says it.
 *
 * Every old GET keeps working, because these are in bookmarks, runbooks and the replies
 * support already sent. Writes are not redirected: a 301 turns a POST into a GET, and a
 * form rendered before the move re-renders from the new page on its next visit.
 *
 * Module pages that moved (sign-in activity, trusted devices, branding) keep their old
 * spelling beside the new one, in the module's own routes file.
 */
foreach ([
    // The organization and workspace console.
    '/clients' => '/apps',
    '/clients/new' => '/apps/new',
    '/clients/{client}' => '/apps/{client}',
    '/connections' => '/single-sign-on',
    '/connections/new' => '/single-sign-on/new',
    '/connections/{connection}' => '/single-sign-on/{connection}',
    '/social-providers' => '/social-sign-in',
    '/directories' => '/sync-in',
    '/directories/new' => '/sync-in/new',
    '/directories/{directory}' => '/sync-in/{directory}',
    '/provisioning' => '/sync-out',
    '/provisioning/new' => '/sync-out/new',
    '/provisioning/{sync}' => '/sync-out/{sync}',
    '/governance' => '/access-reviews',
    '/governance/new' => '/access-reviews/new',
    '/governance/{campaign}' => '/access-reviews/{campaign}',
    '/sod-policies' => '/role-conflicts',
    '/sod-policies/new' => '/role-conflicts/new',
    '/sod-policies/{policy}' => '/role-conflicts/{policy}',
    '/hooks' => '/inline-hooks',
    '/hooks/new' => '/inline-hooks/new',
    '/hooks/{hook}' => '/inline-hooks/{hook}',
    '/vault' => '/token-vault',
    '/vault/new' => '/token-vault/new',
    '/vault/{secret}' => '/token-vault/{secret}',
    '/members' => '/team',
    '/api-keys' => '/keys/workspace',
    '/environment-keys' => '/keys',
    '/organization-settings' => '/workspace-settings',

    // PLATFORM ADMIN MOVED INTO `/admin`, where an operator administers everything else
    // (see the section's own comment above). Every page an operator could have bookmarked,
    // or a runbook, a support reply or an email could have linked: the list pages, every
    // detail page by its id, and the queue monitor's own pages. Each answers on the hosts
    // its destination does (`plane:operator`), keeps its query string, and lands on the
    // page itself — never on a second hop through another old address.
    '/operator' => '/admin',
    '/platform' => '/admin/environments',
    '/platform/workspaces' => '/admin/organizations',
    '/platform/workspaces/{organization}' => '/admin/organizations/{organization}',
    '/platform/organizations' => '/admin/environments/root/organizations',
    '/platform/organizations/{organization}' => '/admin/environments/root/organizations/{organization}',
    '/platform/operators' => '/admin/operators',
    '/platform/usage' => '/admin/usage',
    '/platform/queues' => '/admin/queues',
    '/platform/queues/monitor' => '/admin/queues/monitor',
    '/platform/queues/monitor/job/{uuid}' => '/admin/queues/monitor/job/{uuid}',
    '/platform/search' => '/admin/search',
    '/platform/search/jump/{organization}' => '/admin/search/jump/{organization}',
    // …and the platform section's older word for a workspace, straight to where it is now.
    '/platform/customers' => '/admin/organizations',
    '/platform/customers/{organization}' => '/admin/organizations/{organization}',

    // The environment console.
    '/admin/applications' => '/admin/apps',
    '/admin/applications/new' => '/admin/apps/new',
    '/admin/applications/{client}' => '/admin/apps/{client}',
    '/admin/login-methods' => '/admin/saml-apps',
    '/admin/login-methods/new' => '/admin/saml-apps/new',
    '/admin/login-methods/{provider}' => '/admin/saml-apps/{provider}',
    '/admin/directories' => '/admin/sync-in',
    '/admin/directories/new' => '/admin/sync-in/new',
    '/admin/directories/{directory}' => '/admin/sync-in/{directory}',
    '/admin/outbound-sync' => '/admin/sync-out',
    '/admin/outbound-sync/new' => '/admin/sync-out/new',
    '/admin/outbound-sync/{sync}' => '/admin/sync-out/{sync}',
    '/admin/conflict-rules' => '/admin/role-conflicts',
    '/admin/conflict-rules/new' => '/admin/role-conflicts/new',
    '/admin/conflict-rules/{policy}' => '/admin/role-conflicts/{policy}',
    '/admin/event-hooks' => '/admin/inline-hooks',
    '/admin/event-hooks/new' => '/admin/inline-hooks/new',
    '/admin/event-hooks/{hook}' => '/admin/inline-hooks/{hook}',
    '/admin/stored-tokens' => '/admin/token-vault',
    '/admin/stored-tokens/new' => '/admin/token-vault/new',
    '/admin/stored-tokens/{secret}' => '/admin/token-vault/{secret}',
    '/admin/frontend-keys' => '/admin/keys/frontend',
    '/admin/analytics' => '/admin/usage',
    // The organization lookup that used to sit beside the header's "acting organization".
    '/admin/acting-organization' => '/admin/lookup/organizations',

    // Appearance and the white-label Branding page became ONE Branding page.
    '/appearance' => '/branding',
    '/admin/appearance' => '/admin/branding',
    '/admin/organizations/{organization}/appearance' => '/admin/organizations/{organization}/branding',
] as $from => $to) {
    ConsoleRoutes::moved($from, $to);
}

/*
 * What the `cbox` CLI needs before it can sign in here — the environment's
 * issuer and the client id it should present.
 *
 * NOT in routes/api.php: that file is mounted under `/api`, and a `.well-known`
 * document at `/api/.well-known/…` is not a well-known document. Registered the
 * same way the authenticator's bootstrap is, on the environment resolved from
 * the host, unauthenticated because a public client's id is not a credential.
 */
Route::middleware(['api', ApiResolveEnvironment::class, 'throttle:60,1'])
    ->get('/.well-known/cbox-cli', CliBootstrapController::class)
    ->name('cli.bootstrap');

Route::get('/app-icons/{id}/{hash}', AppCatalogIconController::class)->middleware(ApiResolveEnvironment::class)->where('hash', '[a-f0-9]{64}')->name('app-catalog.icon');

/*
|--------------------------------------------------------------------------
| The shared shell's endpoints (laravel-console-kit)
|--------------------------------------------------------------------------
|
| The header's menus, ⌘K and the preferences: `/shell/switch` (the same page in another
| organization, project or environment, or its list), `/shell/context/{level}` (the lazy
| lists and inline "New …"), `/shell/search`, `/shell/notifications` and
| `/shell/preferences`. Behind the console's own sign-in, on the console host. A customer
| environment's host keeps its own chrome and its own switch (`orgs.switch`).
*/
Console::shellRoutes('shell', ['web', 'plane:console', EnforceImpersonationWindow::class, 'platform.auth', 'locale.console', 'console.customer']);
