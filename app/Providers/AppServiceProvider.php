<?php

namespace App\Providers;

use App\Http\ApiRateLimiters;
use App\Http\Controllers\Api\DecisionController;
use App\Http\Controllers\Api\Discovery\AuthorizationServerMetadataController as AppAuthorizationServerMetadataController;
use App\Http\Controllers\Api\Discovery\OpenIdConfigurationController;
use App\Http\Middleware\HostAwareResolveEnvironment;
use App\Http\WebRateLimiters;
use App\Listeners\SuppressSandboxMail;
use App\Mcp\McpCaller;
use App\Mcp\McpProtectedResources;
use App\Platform\Actions\ActionRegistry;
use App\Platform\Actions\ActionTrail;
use App\Platform\Actions\AppManagementScopes;
use App\Platform\Actions\Principal\DelegatedTokens;
use App\Platform\Actions\Principal\OAuthDelegatedTokens;
use App\Platform\Agents\ApprovalMail;
use App\Platform\Agents\MailingBackchannelAuthentication;
use App\Platform\AuthoritativeDnsResolver;
use App\Platform\Billing\NoOrganizationSettlement;
use App\Platform\Billing\NoPlanOffers;
use App\Platform\Billing\NoProjectSubscriptions;
use App\Platform\Billing\OrganizationSettlement;
use App\Platform\Billing\PlanOffers;
use App\Platform\Billing\ProjectSubscriptions;
use App\Platform\ClaimingPasswordReset;
use App\Platform\Connect\ActionSnippets;
use App\Platform\Console\ConsoleScope;
use App\Platform\CspNonce;
use App\Platform\Database\PersistentDatabaseConnections;
use App\Platform\DelegatedApiContext;
use App\Platform\EnvironmentApiContext;
use App\Platform\EnvironmentKeyAuditLog;
use App\Platform\Environments\ReservedEnvironmentSlugs;
use App\Platform\Erasure\AppErasureSteps;
use App\Platform\Erasure\ClosingMembershipsErasureStep;
use App\Platform\Health\LoginHostHealthCheck;
use App\Platform\Health\ProductionConfigDoctorCheck;
use App\Platform\Health\SchedulerDoctorCheck;
use App\Platform\Health\TenancyHealthCheck;
use App\Platform\Integrations\SsrfToggles;
use App\Platform\Keys\TransitionalOrganizationApiKeys;
use App\Platform\Mfa\PhoneApprovalOrigin;
use App\Platform\OAuth\PlatformRealmClients;
use App\Platform\OAuth\ResourceScopeNamespaces;
use App\Platform\OAuth\RootMcpAudiences;
use App\Platform\OAuth\RootMcpSelfRegisteredScopes;
use App\Platform\OrganizationApiContext;
use App\Platform\Organizations\OrganizationLinks;
use App\Platform\Passkeys\RecordsPasskeyUse;
use App\Platform\PlatformMailboxProof;
use App\Platform\PublicIds\BareIdDeliveryPolicy;
use App\Platform\PublicIds\WebhookIdFormat;
use App\Platform\SsoMandateOnJoin;
use App\Platform\StandingApprovals\StandingApprovals;
use App\Platform\StandingApprovals\StandingApprovalTokenExchange;
use App\Platform\StandingApprovals\StandingApprovalTokenIssuer;
use App\Platform\Surfaces\Surfaces;
use App\Platform\Surfaces\SurfaceUrls;
use App\Routing\PublicIdUrlGenerator;
use App\SignalsData\Bundled\IdMachineCredential;
use App\SignalsData\Bundled\IdManagedSources;
use Cbox\Id\Api\Http\Controllers\AuthorizationServerMetadataController;
use Cbox\Id\Api\Http\Controllers\DiscoveryController;
use Cbox\Id\Api\Http\Middleware\ResolveEnvironment;
use Cbox\Id\Console\HealthChecks;
use Cbox\Id\Devices\Contracts\ApprovalOriginResolver;
use Cbox\Id\Federation\Contracts\DnsResolver;
use Cbox\Id\Identity\Contracts\ErasureSteps;
use Cbox\Id\Identity\Contracts\MailboxProof;
use Cbox\Id\Identity\Contracts\Passkeys;
use Cbox\Id\Identity\Contracts\PasswordReset;
use Cbox\Id\Identity\Contracts\Subjects;
use Cbox\Id\Identity\Erasure\Steps\MembershipsErasureStep;
use Cbox\Id\Kernel\Audit\Contracts\AuditLog;
use Cbox\Id\Kernel\Tenancy\Contracts\IssuerResolver;
use Cbox\Id\OAuthServer\Contracts\AudienceResolver;
use Cbox\Id\OAuthServer\Contracts\BackchannelAuthentication;
use Cbox\Id\OAuthServer\Contracts\ProtectedResources;
use Cbox\Id\OAuthServer\Contracts\TokenExchange;
use Cbox\Id\OAuthServer\Contracts\TokenIntrospector;
use Cbox\Id\OAuthServer\Models\Client;
use Cbox\Id\OAuthServer\Support\SelfRegisteredScopes;
use Cbox\Id\Organization\Enums\MembershipRole;
use Cbox\Id\Organization\Models\Membership;
use Cbox\Id\Platform\Contracts\ManagementScopes;
use Cbox\Id\Platform\Contracts\OrganizationApiKeys;
use Cbox\Id\Webhooks\Contracts\WebhookDeliveryPolicy;
use Cbox\Signals\Contracts\ManagedCredential;
use Cbox\Signals\Contracts\ManagedSources;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Before anything asks for the database: the connection is kept between requests
        // under php-fpm. See the class for why it is decided here and not in the config.
        PersistentDatabaseConnections::apply($this->app->make('config'), PHP_SAPI);

        // One per request: it remembers the default environment across a page's URLs.
        $this->app->scoped(SurfaceUrls::class);

        // A deployment without the billing module has no per-project plans; the module
        // binds its own answer over this one.
        $this->app->bindIf(ProjectSubscriptions::class, NoProjectSubscriptions::class);
        $this->app->bindIf(OrganizationSettlement::class, NoOrganizationSettlement::class);
        $this->app->bindIf(PlanOffers::class, NoPlanOffers::class);

        // Where a phone approval was asked from — city, country, browser, the app being
        // signed in to — and the approver's language, for the push and the approvals API.
        $this->app->bind(ApprovalOriginResolver::class, PhoneApprovalOrigin::class);

        // Console URLs carry public ids (`usr_01j…`), wherever a URL is built.
        $this->app->extend('url', static fn (UrlGenerator $url): PublicIdUrlGenerator => PublicIdUrlGenerator::from($url));

        $this->app->bind(\Cbox\Id\Api\Http\Controllers\DecisionController::class, DecisionController::class);

        // The MCP server at `/mcp` is a protected resource of every environment's issuer,
        // declared beside whatever config declares (RFC 9728 metadata, RFC 8707 audience).
        $this->app->extend(ProtectedResources::class, fn (ProtectedResources $configured, Application $app): ProtectedResources => new McpProtectedResources(
            $configured,
            $app->make(IssuerResolver::class),
            $app->make(ActionRegistry::class),
        ));

        // MCP clients signing a person in at the PLATFORM ROOT are held to its `/mcp`: every
        // token a self-registered client is issued there is audienced to it, and such a
        // client may hold its scopes and `offline_access` alone — no `openid`, because the
        // root is nobody's identity provider. Both inert everywhere but the root of a
        // multi-tenant deployment. See App\Platform\OAuth\RootMcpOAuth.
        $this->app->extend(AudienceResolver::class, fn (AudienceResolver $inner): AudienceResolver => new RootMcpAudiences($inner));

        // Cbox Infra's standing CI approvals (ADR-0017 Addendum A): the token exchange also
        // issues a plan-bound approval for a machine client an organization owner's standing
        // approval covers. Every other exchange is the framework's, unchanged.
        $this->app->extend(TokenExchange::class, fn (TokenExchange $inner, Application $app): TokenExchange => new StandingApprovalTokenExchange(
            $inner,
            $app->make(TokenIntrospector::class),
            $app->make(StandingApprovals::class),
            $app->make(StandingApprovalTokenIssuer::class),
        ));

        // On the API host the credential names the environment, not the host: every route
        // that resolves its environment through the framework's middleware does so there too.
        $this->app->bind(ResolveEnvironment::class, HostAwareResolveEnvironment::class);
        $this->app->bind(SelfRegisteredScopes::class, RootMcpSelfRegisteredScopes::class);

        // Domain-ownership verification reads the challenge TXT from the domain's
        // authoritative nameservers, not the framework's default recursive
        // resolver — so a freshly published record verifies immediately instead of
        // waiting out a recursive resolver's negative cache. The authoritative
        // resolver comes from cboxdk/laravel-dns's config-driven Dns front door
        // (transport, timeout, and SSRF posture live in config/dns.php). Overrides
        // the framework's SystemDnsResolver binding (app providers load last).
        // Discovered once per process: every door reads the same list.
        $this->app->singleton(ActionRegistry::class);
        // Which console page hosts which action, worked out once per route table.
        $this->app->singleton(ActionSnippets::class);

        // The last owner of a CLOSING organization may be erased, as of an archived one.
        $this->app->bind(MembershipsErasureStep::class, ClosingMembershipsErasureStep::class);

        // The tables this app adds that name a person, so erasing one reaches them too —
        // in the framework's transaction, after the framework's own steps.
        $this->callAfterResolving(ErasureSteps::class, static function (ErasureSteps $steps, Application $app): void {
            AppErasureSteps::register($steps, $app);
        });

        // The scopes a management key may carry: the framework's core set plus the ones
        // this app's actions guard. The framework refuses to mint anything else.
        $this->app->singleton(ManagementScopes::class, AppManagementScopes::class);
        // NOT YET: ScopeAliases stays laravel-id's NoScopeAliases. RegistryScopeAliases is
        // ready, but binding it under laravel-id 2.5 (a) makes the device grant refuse any
        // request naming an old scope (it compares the request to the CANONICALISED grant,
        // so the released cbox CLI's sign-in fails with invalid_scope), and (b) rewrites
        // every grant to the v3 names, which v3.0 promises pre-v3 clients it will not
        // (RootMcpOAuthTest). Bind it once laravel-id fixes (a) and keeps the requested
        // spelling in grants, or at v3.1 when the old names go.
        // Organization keys: `cbid_ws_` minted through v3.0, `cbid_org_` resolved too.
        $this->app->singleton(OrganizationApiKeys::class, TransitionalOrganizationApiKeys::class);

        // Bundled Cbox Signals integration: this deployment enrols its live source
        // environments itself, authenticating as a confidential Cbox ID client.
        $this->app->bind(ManagedSources::class, IdManagedSources::class);
        $this->app->bind(ManagedCredential::class, static function (Application $app): IdMachineCredential {
            $resource = config('signals.bundled.resource');

            return new IdMachineCredential($app->make(Factory::class), $app->make(Repository::class), config()->string('signals.bundled.client_id', ''), config()->string('signals.bundled.client_secret', ''), config()->string('signals.bundled.token_url', ''), is_string($resource) && $resource !== '' ? $resource : null);
        });

        $this->app->singleton(DnsResolver::class, function (Application $app): DnsResolver {
            // Short queries under one deadline per verification: a zone's owner picks its
            // nameservers, and silent ones held a web worker for every address listed.
            return AuthoritativeDnsResolver::bounded();
        });

        // The authenticated account API key for the request — shared between the
        // auth middleware that sets it and the controllers that read it.
        $this->app->scoped(OrganizationApiContext::class);
        // Per request: it memoises addresses, and a link written by one request must be
        // read by the next.
        $this->app->scoped(OrganizationLinks::class);

        // Its environment-plane counterpart: the authenticated environment API key
        // for the request (the environment itself is host-resolved separately).
        $this->app->scoped(EnvironmentApiContext::class);

        // The person a delegated token speaks for, on the planes no key reaches (platform,
        // account) — and what turns a bearer into one: the platform root's token at the
        // root and on the global planes, an environment's own on its host.
        $this->app->scoped(DelegatedApiContext::class);
        $this->app->bindIf(DelegatedTokens::class, OAuthDelegatedTokens::class);

        // Who is calling the MCP server on this request — set by AuthenticateMcp, read by
        // every tool. Scoped and cleared after the request, like the key context above.
        $this->app->scoped(McpCaller::class);

        // The door and approval of the action running now, for the audit decorator below.
        $this->app->scoped(ActionTrail::class);

        // …and what it does is recorded as ITS act: the framework services behind the
        // management API write their own audit entries, mostly with no actor at all.
        $this->app->extend(AuditLog::class, fn (AuditLog $inner): AuditLog => new EnvironmentKeyAuditLog($inner));

        // Proving a mailbox hands an unverified account to its holder (sign-in link,
        // invitation). The framework's default cannot see this app's wrapped account
        // store or its login tickets — see PlatformMailboxProof.
        $this->app->singleton(MailboxProof::class, PlatformMailboxProof::class);

        // …and so does an emailed password reset, which is the same proof (ClaimingPasswordReset).
        $this->app->extend(PasswordReset::class, fn (PasswordReset $inner, Application $app): PasswordReset => new ClaimingPasswordReset(
            $inner,
            $app->make(Subjects::class),
            $app->make(MailboxProof::class),
            $app->make(AuditLog::class),
        ));

        // A CIBA request mails the person when no phone will tell them — see ApprovalMail.
        $this->app->extend(BackchannelAuthentication::class, fn (BackchannelAuthentication $inner, Application $app): BackchannelAuthentication => new MailingBackchannelAuthentication(
            $inner,
            $app->make(ApprovalMail::class),
            $app->make(LoggerInterface::class),
        ));

        // When each passkey last signed somebody in, for My account's list — stamped at
        // every door a passkey signs in at, because they all go through this contract.
        $this->app->extend(Passkeys::class, fn (Passkeys $inner): Passkeys => new RecordsPasskeyUse($inner));

        // A stored delivery to an endpoint that receives public ids is read with bare ids
        // again before each attempt, so the policy finds the subject it names.
        $this->app->extend(WebhookDeliveryPolicy::class, static fn (WebhookDeliveryPolicy $inner): WebhookDeliveryPolicy => new BareIdDeliveryPolicy($inner));

        // One CSP nonce per request. `scoped` and not `singleton`: on a long-lived worker
        // a singleton would hand the same value to every request the process ever serves,
        // which is a nonce in name only — anyone who saw one page could predict the value
        // guarding the next.
        $this->app->scoped(CspNonce::class);

        // The console's one answer to "who is acting, on which organization, and what
        // may they do". Scoped, not singleton: on the environment plane the organization
        // is the one THIS request's URL or form names, and a singleton would carry it into
        // the next request on a long-lived worker. Released when the request ends as well,
        // for a process that reuses the container without flushing scoped instances.
        $this->app->scoped(ConsoleScope::class);
        $this->app->terminating(function (): void {
            if ($this->app->resolved(ConsoleScope::class)) {
                $this->app->make(ConsoleScope::class)->releaseOrganization();
            }
        });

        // Discovery, plus what THIS application's `/oauth/authorize` does with `prompt`.
        // Bound over the framework's controllers so its routes keep their middleware.
        $this->app->bind(DiscoveryController::class, OpenIdConfigurationController::class);
        $this->app->bind(AuthorizationServerMetadataController::class, AppAuthorizationServerMetadataController::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Every SSRF guard toggle as the boolean the guards agree it means (`1`, `on` = on),
        // after every package merged its config and before any reader compares it
        // `=== true`. See the class.
        SsrfToggles::apply($this->app->make('config'));

        // In login-host mode a named route's URL carries the host that serves it.
        SurfaceUrls::register($this->app->make('url'));

        // An endpoint that asked for public ids receives them (`usr_01j…`); the rest keep bare ids.
        WebhookIdFormat::register();

        // With a login host, a pinned passkey origin is that host's origin and no other.
        Surfaces::pinPasskeyOrigin();

        // No environment takes a slug the platform's own hosts use (`api`, `app`, …).
        ReservedEnvironmentSlugs::guard();
        PlatformRealmClients::guard();

        // No client is stored holding a scope its resource would silently drop from every token.
        Client::saving(static fn (Client $client) => app(ResourceScopeNamespaces::class)->assertListed($client));

        // Contributed to `cbox-id:doctor` rather than shipped as a second health command.
        // A deployment claiming a shape it cannot serve fails silently, so the only thing
        // that makes it visible is a command someone actually runs.
        //
        // There was a console-parity check here too, failing the doctor whenever the
        // organization and environment consoles offered different pages. They do now, on
        // purpose: a customer's organization console is an admin portal and the product's
        // administration is the environment console's (see CustomerConsole).
        // One organization everywhere: a platform-root organization gets its `cbox`
        // organization the moment its first owner joins it, inside the same transaction,
        // whichever door created it (signup, product signup, inline "New organization",
        // the operator). See OrganizationLinks::ensureForNewOrganization().
        Membership::created(static function (Membership $membership): void {
            if ($membership->role === MembershipRole::Owner) {
                app(OrganizationLinks::class)->ensureForNewOrganization($membership->organization_id);
            }
        });

        // An organization's owner and administrators reach every environment it owns,
        // including ones created later. On the model, so every door that writes a
        // membership keeps it, and every reader of the flag (the framework's
        // `accessibleEnvironmentIds()` among them) gives the same answer. Environment grants
        // narrow members only.
        //
        // DEMOTED, THEY START WITH NONE. An owner or administrator moved to a role that is
        // scoped reaches no environment until somebody grants them some: the flag would
        // otherwise carry "every environment" into the narrower role, and grant rows left
        // from before they were promoted would come back. Whoever demotes them chooses.
        Membership::saving(static function (Membership $membership): void {
            if (! $membership->role->supportsEnvironmentScoping()) {
                $membership->all_environments = true;

                return;
            }

            $original = $membership->exists && $membership->isDirty('role') ? $membership->getRawOriginal('role') : null;
            $was = is_string($original) ? MembershipRole::tryFrom($original) : null;

            if ($was !== null && ! $was->supportsEnvironmentScoping()) {
                $membership->all_environments = false;
                $membership->environments()->detach();
            }
        });

        // Joining an organization that requires SSO ends the person's local sessions, the
        // way the mandate switching on does (see SsoMandateOnJoin). On the model, so every
        // door that adds or reactivates a membership is covered.
        Membership::saved(static function (Membership $membership): void {
            if ($membership->wasRecentlyCreated || $membership->wasChanged('status')) {
                app(SsoMandateOnJoin::class)->joined($membership);
            }
        });

        $checks = $this->app->make(HealthChecks::class);
        $checks->add($this->app->make(TenancyHealthCheck::class));
        $checks->add($this->app->make(LoginHostHealthCheck::class));
        $checks->add($this->app->make(SchedulerDoctorCheck::class));
        $checks->add($this->app->make(ProductionConfigDoctorCheck::class));

        // Real email never leaves a sandbox environment.
        Event::listen(MessageSending::class, SuppressSandboxMail::class);

        // The REST management API's named rate limiters. Without these registered,
        // `throttle:api-workspace` would be read as a numeric limit of 0.
        ApiRateLimiters::register();

        // The browser doors' named limiters — single-use links and passkey ceremonies.
        // Same failure mode if one is missing: `throttle:link-token` unregistered is a
        // numeric limit of zero, and every mailed link would answer 429.
        WebRateLimiters::register();
    }
}
