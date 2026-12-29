<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Controllers\HostedEndSessionController;
use App\Platform\Appearance\BrandContext;
use App\Platform\Appearance\BrandImages;
use App\Platform\Appearance\NoBrandImages;
use App\Platform\BreachedPasswords;
use App\Platform\Console\DashboardCards;
use App\Platform\ConsoleSignIn\ConsoleClient;
use App\Platform\ConsoleSignIn\HttpIssuerTokens;
use App\Platform\ConsoleSignIn\IssuerTokens;
use App\Platform\CurrentEnvironment;
use App\Platform\CurrentUser;
use App\Platform\Directory\DirectoryReactivationHold;
use App\Platform\Directory\HeldReactivationSubjects;
use App\Platform\Directory\HoldingDirectorySync;
use App\Platform\EnvironmentAdminAuth;
use App\Platform\FrontendApi\AppearanceConfig;
use App\Platform\FrontendApi\SignInMethodsConfig;
use App\Platform\ImpersonationAwareAuditLog;
use App\Platform\Install\Contracts\PlatformInstaller;
use App\Platform\Install\Contracts\SetupTokens;
use App\Platform\Install\DatabasePlatformInstaller;
use App\Platform\Install\DatabaseSetupTokens;
use App\Platform\Install\EnvFile;
use App\Platform\Invitations\Contracts\OrganizationInvitations;
use App\Platform\Invitations\Contracts\TeamInvitations;
use App\Platform\Invitations\OrganizationInvitationService;
use App\Platform\Invitations\TeamInvitationService;
use App\Platform\Lifecycle\ActiveSubjectPipeTokens;
use App\Platform\Lifecycle\StandingDirectories;
use App\Platform\Lifecycle\WithdrawingPasswordReset;
use App\Platform\Locale\HostedLocales;
use App\Platform\Locale\HostedTranslations;
use App\Platform\OAuth\AuthorizationOrganizationService;
use App\Platform\OAuth\Contracts\AuthorizationOrganizations;
use App\Platform\OAuth\EnrolledClientOrganizations;
use App\Platform\OAuth\GrantWithdrawal;
use App\Platform\OAuth\SsoMandatedOrganizationSwitch;
use App\Platform\OAuth\StandingTokenIntrospector;
use App\Platform\OAuth\StandingTokenIssuer;
use App\Platform\OAuth\WithdrawingRefreshTokens;
use App\Platform\OpenEntitlements;
use App\Platform\OperatorMfa;
use App\Platform\Operators\OperatorAssurance;
use App\Platform\PlatformSignedInSession;
use App\Platform\PlatformSignedInSubject;
use App\Platform\RevokingAuthPolicies;
use App\Platform\Staff\ConsoleStaffRoles;
use App\Platform\Staff\Contracts\StaffRoles;
use App\Platform\SupportAccess\ConsoleSupportAccess;
use App\Platform\SupportAccess\Contracts\SupportAccess;
use App\Platform\TrustedHosts;
use Cbox\Id\Api\Http\Controllers\EndSessionController;
use Cbox\Id\Directory\Contracts\Directories;
use Cbox\Id\Directory\Contracts\DirectorySync;
use Cbox\Id\Directory\DatabaseDirectorySync;
use Cbox\Id\FrontendApi\Contracts\FrontendConfigContributor;
use Cbox\Id\Identity\Contracts\AuthPolicies;
use Cbox\Id\Identity\Contracts\BreachedPasswordCheck;
use Cbox\Id\Identity\Contracts\MfaMandate;
use Cbox\Id\Identity\Contracts\MfaVerification;
use Cbox\Id\Identity\Contracts\PasswordReset;
use Cbox\Id\Identity\Contracts\SessionManager;
use Cbox\Id\Identity\Contracts\SignedInSession;
use Cbox\Id\Identity\Contracts\SignedInSubject;
use Cbox\Id\Identity\Contracts\SubjectGrantRevoker;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Kernel\Audit\Contracts\AuditLog;
use Cbox\Id\Kernel\Authorization\CachedEntitlements;
use Cbox\Id\Kernel\Authorization\Contracts\EntitlementReader;
use Cbox\Id\Migration\Contracts\LegacyCredentialSource;
use Cbox\Id\Migration\Sources\DeclaredCredentialSource;
use Cbox\Id\OAuthServer\Contracts\ClientOrganizations;
use Cbox\Id\OAuthServer\Contracts\OrganizationSwitchPolicy;
use Cbox\Id\OAuthServer\Contracts\RefreshTokens;
use Cbox\Id\OAuthServer\Contracts\TokenIntrospector;
use Cbox\Id\OAuthServer\Contracts\TokenIssuer;
use Cbox\Id\OAuthServer\Models\AccessToken;
use Cbox\Id\OAuthServer\Models\Client;
use Cbox\Id\OAuthServer\Models\RefreshToken;
use Cbox\Id\Organization\Contracts\Memberships;
use Cbox\Id\Organization\Models\Environment;
use Cbox\Id\Pipes\Contracts\PipeTokens;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

final class PlatformServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->afterResolving('url', static fn (UrlGenerator $url) => $url->defaults(['targetEnvironment' => 'root']));
        $this->app->singleton(MfaMandate::class, OperatorMfa::class);
        $this->app->singleton(MfaVerification::class, OperatorMfa::class);

        // One instance per request: the authenticated subject + org context.
        $this->app->scoped(CurrentUser::class);

        // RP-initiated logout with nowhere accepted to go ends on the hosted signed-out
        // page, not on the framework's line of plain text.
        $this->app->bind(EndSessionController::class, HostedEndSessionController::class);

        // WHO IS SIGNED IN, for the package's own logout endpoints. Its default reads
        // Laravel's guard, which this application never populates — see
        // PlatformSignedInSubject for what that silently cost RP-initiated logout.
        $this->app->scoped(SignedInSubject::class, PlatformSignedInSubject::class);

        // AND WHICH SESSION, for RP-initiated logout without a verifiable hint: that may
        // end only this browser's session, and without this binding it ended none — the
        // row stayed active and no application heard the person had left.
        $this->app->scoped(SignedInSession::class, PlatformSignedInSession::class);

        // The customer's theme, on the Frontend API's public config document. Tagged
        // rather than referenced by the package: the framework owns the channel and
        // deliberately does not know what branding is. Without it a page can learn where
        // to POST and then renders the form in our colours, which is the tell that gives
        // away an embedded widget as somebody else's.
        $this->app->tag(AppearanceConfig::class, FrontendConfigContributor::class);
        // …and which methods to draw: a passkey or magic-link button the environment has
        // switched off would lead an embedded sign-in to a 403.
        $this->app->tag(SignInMethodsConfig::class, FrontendConfigContributor::class);

        // THE LEGACY LOGIN AN APP DECLARED, once a person has approved it. Bound
        // unconditionally because the source itself is inert without an approved row —
        // it answers null to everything, exactly as if nothing were configured — so
        // there is no state where binding it does something an operator did not ask for.
        //
        // Without this binding the whole feature is decorative: an operator could approve
        // a declaration and nothing would ever consult it.
        /*
         * ONE REGISTRY PER REQUEST. Every module pushes its dashboard card into this during
         * boot; resolved fresh each time, each provider would fill its own copy and the page
         * would read an empty one.
         */
        $this->app->singleton(DashboardCards::class);

        // Login-host mode: the console as a relying party of the login host. The client is
        // looked up once per request; the token endpoint is called over HTTP.
        $this->app->scoped(ConsoleClient::class);
        $this->app->bind(IssuerTokens::class, HttpIssuerTokens::class);

        $this->app->singleton(LegacyCredentialSource::class, DeclaredCredentialSource::class);

        // Read once per request: three view components label themselves with the current
        // environment, and one of them renders per deletable row.
        $this->app->scoped(CurrentEnvironment::class);

        /*
         * WHICH BRAND THIS REQUEST IS PAINTED IN — resolved once per request, and it has
         * to be `scoped` rather than transient because it is WRITTEN in one place and READ
         * in two others.
         *
         * A branded sign-in controller pins the organization; the root view emits its token
         * override into `<head>` before React exists, and the Inertia middleware shares the
         * name and logo as props. With a fresh instance per resolution the controller pins
         * one object and the other two read empty ones — which renders the platform's own
         * colours on a page whose whole purpose is to wear the customer's.
         */
        $this->app->scoped(BrandContext::class);

        // The uploaded logo and favicon. The white-label module binds the real store over
        // this from its own provider; without it nothing is stored and an upload is
        // refused with the reason. See BrandImages.
        $this->app->bindIf(BrandImages::class, NoBrandImages::class);

        /*
         * The same shape for the hosted pages' LANGUAGE: the controller marks which page
         * group is rendering and the Inertia middleware reads the mark to ship that group's
         * catalogue, so the two have to see one instance. The environment's language
         * settings are read once behind it.
         */
        $this->app->scoped(HostedLocales::class);
        $this->app->scoped(HostedTranslations::class);

        // One instance per request: the environment-admin session resolver. Consulted
        // by the persistent middleware, the layout, and each component boot() — scoping
        // it lets current() memoise instead of re-running ~3 identity queries per call.
        $this->app->scoped(EnvironmentAdminAuth::class);
        $this->app->scoped(OperatorAssurance::class);

        // …and its sibling for account membership, which was left out of that refactor. It
        // is asked by ConsoleScope, the rail's feature gates and every Identity platform
        // page's own guard, and each ask crosses into the platform root for the member row
        // and its account: measured at four resolutions on the projects page and nine on
        // the activity one. Without the `scoped` binding the memo it now carries would
        // never be hit, because every app() call would build a new object.

        // Replace the framework's deliberately-inert breach check with the real HIBP
        // k-anonymity lookup, so the tenant password policy's requireBreachCheck
        // actually consults a breach corpus rather than silently passing everything.
        $this->app->singleton(BreachedPasswordCheck::class, BreachedPasswords::class);

        // Dual-attribution audit for privileged impersonation: wrap the framework
        // audit logger so EVERY recorded event (framework-emitted included) carries
        // the acting operator in its context while a marker is active. Decorating
        // the existing binding means nothing can bypass it.
        $this->app->extend(AuditLog::class, function (AuditLog $inner): AuditLog {
            return new ImpersonationAwareAuditLog($inner);
        });

        // A directory push reactivates only an account the directory itself deactivated —
        // never one an administrator disabled (audit finding #29). A bridge until
        // cboxdk/laravel-id's own sync carries the rule: see DirectoryReactivationHold.
        $this->app->singleton(DirectoryReactivationHold::class);
        $this->app->extend(DirectorySync::class, static fn (DirectorySync $inner, Application $app): DirectorySync => new HoldingDirectorySync(
            $inner,
            $app->make(DirectoryReactivationHold::class),
        ));
        $this->app->when(DatabaseDirectorySync::class)->needs(Subjects::class)->give(static fn (Application $app): Subjects => new HeldReactivationSubjects(
            $app->make(Subjects::class),
            $app->make(DirectoryReactivationHold::class),
        ));

        // A tightened SSO mandate ends the sessions that predate it. Decorating the
        // CONTRACT rather than the console page that writes it: the mandate is the one
        // policy rule no live session is ever re-asked (see {@see RevokingAuthPolicies}),
        // and the policy that governs an ACCOUNT member's password — their organization's
        // override — has no write surface at all yet, so a rule bolted onto today's
        // writers would miss the population it exists for. Extend, not bind: the framework
        // resolves the concrete implementation with its per-request memo, and this wraps
        // whatever it registered rather than replacing it.
        $this->app->extend(AuthPolicies::class, fn (AuthPolicies $inner, Application $app): AuthPolicies => new RevokingAuthPolicies(
            $inner,
            $app->make(SessionManager::class),
            $app->make(Memberships::class),
            $app->make(GrantWithdrawal::class),
        ));

        // GRANTS AND TOKENS THAT OUTLIVE THE DECISION THAT ENDED THEM. One question each,
        // asked where every path already passes, rather than at each door:
        //  - the issuer mints nothing for a suspended or archived organization, by any
        //    grant ({@see StandingTokenIssuer});
        //  - introspection, which every first-party consumer and token exchange ask, calls
        //    a token inactive once its organization is closed or its app deleted
        //    ({@see StandingTokenIntrospector});
        //  - a withdrawn grant takes its app's access tokens with it, and a closed
        //    organization's refresh token is refused before it is consumed
        //    ({@see WithdrawingRefreshTokens});
        //  - a closed organization's SCIM token stops authenticating ({@see StandingDirectories});
        //  - a deactivated person's pipe tokens are neither leased nor renewed
        //    ({@see ActiveSubjectPipeTokens});
        //  - a password reset withdraws the person's app grants ({@see WithdrawingPasswordReset}).
        // A ROLE CHANGE IS NONE OF THESE: it revokes nothing (see boot()).
        $this->app->extend(TokenIssuer::class, static fn (TokenIssuer $inner): TokenIssuer => new StandingTokenIssuer($inner));
        $this->app->extend(TokenIntrospector::class, static fn (TokenIntrospector $inner): TokenIntrospector => new StandingTokenIntrospector($inner));
        $this->app->extend(RefreshTokens::class, static fn (RefreshTokens $inner): RefreshTokens => new WithdrawingRefreshTokens($inner));
        // A refresh switches into an organization only where its SSO mandate admits the grant's session.
        $this->app->bind(OrganizationSwitchPolicy::class, SsoMandatedOrganizationSwitch::class);
        // A product's app lists the organizations enrolled in its product in Billing (docs/decisions/0003).
        $this->app->bind(ClientOrganizations::class, EnrolledClientOrganizations::class);
        $this->app->extend(Directories::class, static fn (Directories $inner): Directories => new StandingDirectories($inner));
        $this->app->extend(PipeTokens::class, static fn (PipeTokens $inner, Application $app): PipeTokens => new ActiveSubjectPipeTokens($inner, $app->make(Subjects::class)));
        $this->app->extend(PasswordReset::class, static fn (PasswordReset $inner, Application $app): PasswordReset => new WithdrawingPasswordReset(
            $inner,
            $app->make(Subjects::class),
            $app->make(SubjectGrantRevoker::class),
        ));

        // Live feature defaults; hosted inclusive security is independent of billing admission.
        //
        // A fresh BIND rather than extend(): the framework registers
        // EntitlementReader and EntitlementWriter as two ALIASES of the same
        // CachedEntitlements singleton, and extend() resolves aliases — so
        // extending the reader would hand the writer an OpenEntitlements that does
        // not implement EntitlementWriter, and every write would fail. Binding the
        // reader abstract on its own leaves the writer alias pointing at the real
        // implementation, which is what we want: writes must always reach the
        // projection, only reads get a floor.
        $this->app->singleton(EntitlementReader::class, fn (Application $app): EntitlementReader => new OpenEntitlements(
            $app->make(CachedEntitlements::class),
            $app->make('config'),
        ));

        // Bootstrapping an empty deployment. Scoped rather than singleton: emptiness is
        // a fact about the database, and the middleware, the first-run screen and the
        // install command must all see the same answer WITHIN a request — but a
        // long-lived worker must not carry "this platform is empty" across the request
        // that stopped it being true.
        $this->app->scoped(PlatformInstaller::class, DatabasePlatformInstaller::class);

        // Inviting somebody into an organization — one service behind every surface that
        // does it. Scoped: it reads the environment the request stands in, and a worker
        // must not carry one request's scoped collaborators into the next.
        $this->app->scoped(OrganizationInvitations::class, OrganizationInvitationService::class);
        // The OTHER kind: onto a workspace's team (its administrators), from the console's
        // Team page and the workspace API alike. Runs in the platform root.
        $this->app->scoped(TeamInvitations::class, TeamInvitationService::class);
        $this->app->scoped(StaffRoles::class, ConsoleStaffRoles::class);
        $this->app->scoped(SupportAccess::class, ConsoleSupportAccess::class);

        // Which organizations an authorization may be bound to — the `organization`
        // parameter, the hosted picker and the hosted create step all ask this one
        // service. Scoped for the same reason: it reads the request's environment.
        $this->app->scoped(AuthorizationOrganizations::class, AuthorizationOrganizationService::class);

        // The setup token lives in the DATABASE, which every replica of a horizontally
        // scaled deployment shares — never on one replica's disk, where the look at
        // `/first-run` and the submit could land on different pods and disagree. Hashed at
        // rest and bounded by an expiry; see DatabaseSetupTokens.
        $this->app->singleton(SetupTokens::class, fn (Application $app): SetupTokens => new DatabaseSetupTokens(
            $app->make(LoggerInterface::class),
            max(1, $app->make('config')->integer('cbox-id.setup_token_ttl_minutes', 60)),
            // Opt-in, because the token is the entire authority to claim an unclaimed
            // platform and a centralised log aggregator is not a secret store. See
            // DatabaseSetupTokens::arm().
            (bool) config('cbox-id.log_setup_token'),
        ));

        // The env file this deployment actually booted from (`.env.production`, a
        // per-environment file, …) rather than a hard-coded `.env` — the installer
        // records the tenancy shape there, and writing it to a file nothing reads
        // would leave the deployment provisioned one way and configured another.
        $this->app->singleton(EnvFile::class, fn (): EnvFile => new EnvFile(app()->environmentFilePath()));
    }

    public function boot(): void
    {
        // Every view can read `$me` without each component wiring it up.
        View::share('me', $this->app->make(CurrentUser::class));

        // A ROLE CHANGE REVOKES NOTHING. A refresh token carries no roles: every refresh
        // mints its access token and ID Token from the roles held at that moment, so a
        // grant or a downgrade reaches the app on its next refresh (within one access-token
        // lifetime). Revoking refresh tokens here bought no freshness and signed out every
        // app that cannot silently sign in again, the Authenticator first among them.
        // WithdrawAccessOnOrganizationClosed is NOT listed here: Laravel discovers
        // app/Listeners by the handle() type, and naming it as well runs it twice per event.

        // The trusted-Host allow-list is derived from the `environments` table and cached
        // for the resolution TTL, and NOTHING invalidated it. The window that opened is
        // narrow and total: the instant a tenant's custom domain verifies, that host is a
        // real host serving a real environment — and `TrustHosts` runs ahead of routing,
        // so until the entry lapsed every request to it answered 400. A cleared domain had
        // the mirror problem, staying trusted after it stopped being ours.
        //
        // On the model rather than in the domain service, matching what the framework does
        // for the resolution cache: every write that can change which hosts we answer on
        // is a save or a delete of this row, so this is the one place a new call site
        // cannot route around. `saved` covers the verification stamp, the clear, and the
        // slug rename that moves a `{slug}.{base}` host.
        Environment::saved(static function (): void {
            TrustedHosts::forget();
        });

        Environment::deleted(static function (): void {
            TrustedHosts::forget();
        });

        /*
         * A DELETED APP'S TOKENS DIE WITH IT. Deleting an app (the console, `apps.delete`,
         * an RFC 7592 self-delete) removed the client row and left every access and refresh
         * token it had been issued live, so the app an administrator deleted to cut it off
         * kept pushing its manifest and being reported active until its tokens expired.
         * RFC 7592 §2.3: the server SHOULD invalidate them. On the model, like the framework's
         * own secret cleanup, so no delete path can route around it; introspection also
         * refuses a token whose app is gone ({@see StandingTokenIntrospector}).
         */
        Client::deleted(static function (Client $client): void {
            AccessToken::query()->where('client_id', $client->client_id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            RefreshToken::query()->where('client_id', $client->client_id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        });

        /*
         * TWO LIVEWIRE REGISTRATIONS USED TO LIVE HERE, and both are gone with it.
         *
         * The first was the PERSISTENT-MIDDLEWARE list. Livewire re-ran only the middleware
         * named there on `POST /livewire/update`, so every route-level guard in the app had
         * to be repeated in one place — and a guard left out of it enforced on the first
         * page load and then silently stopped. That is not a hazard a controller has: a
         * ported page's every interaction is its own request through its own stack, so the
         * stack IS the answer and there is no second list to keep in step with it.
         *
         * The second was a `call`-seam guard that made impersonation read-only. Route
         * middleware could not see individual component actions — all of them POSTed to the
         * one endpoint — so the guard hung off the seam and refused by method NAME, against
         * an allowlist of read primitives. {@see \App\Http\Middleware\ReadOnlyWhileImpersonating}
         * refuses on the HTTP VERB instead, which is deny-by-default rather than a list:
         * a write added tomorrow is refused without anybody remembering it exists.
         */
    }
}
