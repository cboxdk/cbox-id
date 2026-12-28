<?php

declare(strict_types=1);
use App\Platform\Otp\BrandedEmailOtpChannel;
use Cbox\Id\Identity\Models\User;

return [

    /*
     * The token issuer / base URL, published in OIDC discovery and used to build
     * endpoint URLs. Falls back to the app URL when unset.
     */
    'issuer' => env('CBOX_ID_ISSUER'),

    /*
     * Organization keys are minted `cbid_ws_` through v3.0, as v2 minted them: the released
     * cbox-cli refuses a `cbid_org_` key. Both prefixes are resolved
     * (App\Platform\Keys\OrganizationKeyPrefixes); minting switches to `cbid_org_` once a
     * cbox-cli release reads it. The 1.x `cbid_org_` keys were revoked in October and stay
     * revoked (see UPGRADING).
     */
    'management_keys' => [
        'organization_prefix' => 'cbid_ws_',
    ],

    'oauth' => [
        /*
         * This app DOES serve the interactive /authorize endpoint (routes/web.php), so
         * it tells the framework where it lives. A PATH, not an absolute URL: it is
         * joined to the per-environment issuer, so every tenant advertises its own
         * authorize endpoint on its own host.
         *
         * An absolute URL would pin all environments to one host — and since RFC 9207
         * (`iss` on the authorization response) is advertised alongside it, a
         * mix-up-hardened client would then compare the two, find them different, and
         * abort every login outside the platform root.
         *
         * Configured here rather than left to an env var because it is a property of
         * this app's routes, not of a deployment: a docs-following deploy that never set
         * the variable served a discovery document with no authorization_endpoint at
         * all — a field OpenID Connect Discovery marks REQUIRED.
         */
        'authorization_endpoint_path' => '/oauth/authorize',

        // Explicit caller-client -> exact resource audiences. Requires laravel-id 1.27.
        // Empty by default; ordinary own-client introspection does not need a grant.
        'introspection' => [
            'resource_servers' => (array) json_decode((string) env('CBOX_ID_INTROSPECTION_RESOURCE_SERVERS', '{}'), true),
        ],

        /*
         * Dynamic Client Registration (RFC 7591) at `/oauth/register`, in the `mcp`
         * profile by default: anybody may register, but only a PUBLIC client (no secret,
         * PKCE at /authorize), with the authorization-code and refresh grants, https or
         * loopback redirect URIs, and the scopes of the resources open to self-registered
         * clients — this app's `/mcp` (see App\Mcp\McpProtectedResources) — plus the
         * protocol scopes. It is how Claude Code and other MCP clients sign a person in
         * knowing nothing but the server's URL.
         *
         * Nothing such a client receives is the person's without their say: the consent
         * screen can never be skipped for it, and every call is bounded by what the person
         * may do themselves. `max_per_ip_per_hour` (CBOX_ID_DCR_MAX_PER_IP_PER_HOUR, 20)
         * caps how many one address registers, and the prune below sweeps the ones nobody
         * uses.
         *
         * The framework default is `disabled`. `CBOX_ID_DCR_MODE` still wins:
         * `disabled`, `protected` (initial access token required — pair with
         * CBOX_ID_DCR_INITIAL_ACCESS_TOKEN) or `open` (any client, any grant on the
         * allow-list — what a self-hosted `cbox` CLI that registers ITSELF with the device
         * grant needs; provisioning it with `php artisan cbox-id:cli:client` is better).
         */
        'dynamic_registration' => [
            'mode' => env('CBOX_ID_DCR_MODE', 'mcp'),
        ],

        /*
         * Client ID Metadata Documents: an MCP client may present the https URL of a JSON
         * document describing itself as its `client_id`, and skip registration. ON here
         * (the framework's default is off): it is the MCP specification's preferred way in,
         * and nothing is stored — the document is fetched through the SSRF guard, cached,
         * and the client is always shown on the consent screen with the host that
         * published it. `CBOX_ID_CIMD_ENABLED=false` turns it off; the fetch limits keep
         * the framework's `CBOX_ID_CIMD_*` defaults.
         */
        'client_id_metadata_documents' => [
            'enabled' => (bool) env('CBOX_ID_CIMD_ENABLED', true),
        ],

        /*
         * Resource servers of OTHER Cbox apps that sign people in here, e.g. an app's own
         * MCP server, declared by the deployment: `CBOX_ID_PROTECTED_RESOURCES` is a JSON
         * list of the framework's entries. With `dynamic_clients`, a client that
         * registered itself (Claude, ChatGPT) may be audienced to it, and the person still
         * consents on every such sign-in:
         *
         *   [{"identifier":"https://studio.cboxsites.com/mcp","name":"Cbox Sites",
         *     "scopes":["mcp:read","mcp:write"],"dynamic_clients":true}]
         *
         * The resource serves its own RFC 9728 document; this side only issues the
         * audienced tokens. This app's `/mcp` is added on top (App\Mcp\McpProtectedResources).
         */
        'protected_resources' => array_values(array_filter(
            (array) json_decode((string) env('CBOX_ID_PROTECTED_RESOURCES', '[]'), true),
            'is_array',
        )),

        /*
         * Clients that may hold a scope in a resource's namespace that the resource does not
         * list (App\Platform\OAuth\ResourceScopeNamespaces refuses everyone else). Name why.
         */
        'unlisted_scope_exempt_clients' => [
            // pentest-fullscope: the security test client registers every scope it can.
            'cid_01mac0s2r1cx7920gcgbgk1jf9',
        ],
    ],

    /*
     * Mail a person when an approval is waiting for them and no phone will tell them.
     *
     * A CIBA request, or an action a key's approval policy held, is pushed to the person's
     * enrolled Cbox Authenticator. Somebody without the app hears nothing from Cbox ID —
     * only from the agent that asked. This mails them a link to their Approvals page.
     *
     * `fallback` (default): only when no enrolled device can take the push.
     * `always`: every request, push or not.
     * `off`: never — the agent is the only notice.
     */
    'approvals' => [
        'email' => env('CBOX_ID_APPROVAL_EMAIL', 'fallback'),
    ],

    /*
     * The retention sweep. Only the key this app changes is restated; every other table
     * keeps the framework's default and its `CBOX_ID_PRUNE_*` variable.
     *
     * `oauth_clients`: SELF-REGISTERED clients (RFC 7591) nobody has used for this many
     * days and that hold no live refresh token are removed. Open registration in the `mcp`
     * profile means anyone can create one, so the table would otherwise grow with every
     * agent somebody tried once. The framework leaves it off; 30 days here. A client an
     * administrator registered is never swept. CBOX_ID_PRUNE_UNUSED_DYNAMIC_CLIENTS=null
     * keeps them all.
     */
    'prune' => [
        'retention_days' => [
            'oauth_clients' => env('CBOX_ID_PRUNE_UNUSED_DYNAMIC_CLIENTS', 30),
        ],
    ],

    /*
     * The IdP PROTOCOL surface the framework registers — OIDC discovery, JWKS, the
     * RFC 8414 / RFC 9728 metadata, every `/oauth/*` endpoint, SAML and SCIM — is
     * confined to the SUBJECT plane.
     *
     * The platform root (cboxid.com) serves a console like any other host — its subjects
     * sign in and administer their organizations there. What it is NOT is an ISSUER: it
     * mints no tokens, signs no assertions and has no relying parties, so the interactive
     * `/oauth/authorize` is `plane:issuer` and absent there. Without this gate the root
     * still answered discovery, advertising `issuer: https://cboxid.com` alongside an
     * `authorization_endpoint` that 404s, so a conformant client followed the document
     * straight into a dead end. Half an IdP is worse than none: it is discoverable.
     *
     * `plane:issuer` is the SAME gate the app's own `/oauth/authorize` and SAML IdP
     * overrides use, so there is one answer to "is this host an identity provider", not
     * two that can drift. It is deliberately NOT the gate the console uses: those were one
     * plane once, and the console went missing from the platform root as a result. In the
     * single-tenant / self-hosted shape the gate is a no-op and the one host serves the
     * whole surface, exactly as before.
     *
     * `GET /up` is registered outside this group by the framework — a liveness probe
     * must answer on every host, including a kubelet hitting the pod directly.
     *
     * Three routes of the group are registered again in routes/mcp.php behind
     * `plane:mcp-discovery` instead: `/.well-known/oauth-protected-resource/{path}`,
     * `/.well-known/oauth-authorization-server` and `POST /oauth/register`. That plane is
     * this one everywhere except the platform root, where it serves the MCP slice of each
     * — for the root's own `/mcp` — while `api.mcp.root_oauth` is on. Discovery and the
     * rest of this surface stay here.
     */
    'api' => [
        'middleware' => ['plane:issuer'],

        /*
         * The TOKEN endpoints (`/oauth/token`, `/oauth/revoke`) sit one notch wider than
         * the rest of the surface, and only on the platform root.
         *
         * The root is not an identity provider and everything above stays absent there.
         * But it IS a tenant whose people sign in — every customer's owner and every
         * operator is an ordinary subject of it — and the console it serves them offers
         * trusted devices at `/account/devices`. Enrolling one is an authorization-code
         * flow against the host they are standing on, so the root has to be able to issue
         * that one client its tokens.
         *
         * `plane:first-party` is `plane:issuer` plus exactly that: on the root it admits a
         * PLATFORM-OWNED first-party client and refuses every other, which matters because
         * an organization admin signed in at the root can create OAuth clients there from
         * Developers › Apps. Without the first-party test this key would let a customer
         * turn the buyer host into an identity provider for their own app.
         *
         * It was a live 404: `.well-known/cbox-authenticator` advertised
         * `issuer: https://cboxid.com` with a real client_id while every endpoint that
         * document implies was absent on that host — so scanning the enrolment QR worked
         * on a tenant subdomain and failed on the root.
         *
         * `plane:mcp-client` is `plane:first-party` plus MCP clients at the root: one that
         * registered itself there in the `mcp` profile, or a client ID metadata document,
         * while `api.mcp.root_oauth` is on — every token such a client is issued audienced
         * to the root's `/mcp` and nothing else (App\Platform\OAuth\RootMcpOAuth). An
         * administrator's client is still refused; the device grant stays `plane:first-party`
         * (routes/mcp.php).
         */
        'first_party_middleware' => ['plane:mcp-client'],

        /*
         * The PUBLIC VERIFICATION KEYS (`/.well-known/jwks.json`), on their own plane —
         * and this line is the whole fix, because leaving it out is what broke it.
         *
         * Unset, the package falls back to `first_party_middleware`, and that gate reads a
         * `client_id` off the request to decide whether the platform root may answer. A key
         * set names no client and carries none, so on the root it hit the empty-client
         * branch and 404'd — while `/oauth/token` one line above happily issued signed
         * tokens to the authenticator. A host that signs a token and withholds the key to
         * verify it has shipped half an IdP, which is the exact sentence `plane:keys` was
         * written to enforce; `EnforcePlane` had the name, `PlaneResolver` had
         * `servesVerificationKeys()`, and no route ever carried it. The whole seam existed
         * except for this line.
         *
         * Verified as a live 404 on https://cboxid.com/.well-known/jwks.json before the fix.
         *
         * `plane:keys` is issuer OR platform-root, deliberately WIDER than the first-party
         * gate and safe to be: public key material discloses nothing, and it invites no
         * federation the way discovery, dynamic registration, SCIM and the SAML bindings
         * do — those stay on `plane:issuer` and stay absent on the root.
         */
        'verification_keys_middleware' => ['plane:keys'],
    ],

    /*
     * Override a package model with your own subclass to add relations, casts or
     * behaviour. Your class must extend the package model; the platform still owns
     * the schema. Extend the pattern to other models as you need them.
     */
    'models' => [
        'user' => User::class,
    ],

    /*
     * Whole-product branding for a self-hosted instance — override without
     * touching Blade. `name` replaces "Cbox ID" in the wordmark and page titles;
     * `tagline` is the sign-in hero headline. `trust_line` is free text under the
     * hero and is EMPTY by default on purpose: a self-hosted deployment must only
     * claim what it can back — never ship an unearned certification badge.
     */
    'branding' => [
        'name' => env('CBOX_ID_BRAND_NAME', 'Cbox ID'),
        'tagline' => env('CBOX_ID_BRAND_TAGLINE', 'One identity layer for every app you ship.'),
        'trust_line' => env('CBOX_ID_BRAND_TRUST_LINE', ''),
    ],

    /*
     * The languages the HOSTED surfaces speak — sign-in, sign-up, consent, the Admin
     * Portal, and the mail those flows send. The admin console is English regardless.
     *
     * These are the deployment's defaults. An environment may narrow or reorder them in
     * its own settings (`default_locale`, `enabled_locales`), which is where a vendor
     * whose end users are all in one country says so; see docs/guides/languages.md.
     *
     * `enabled` is a comma-separated list of codes from HostedLocale.
     * A code outside that list is ignored rather than trusted: there is no catalogue
     * to show for it, and a page in a half-supported language is worse than English.
     */
    /*
     * One-time codes by EMAIL go out as Cbox ID's own mail — branded, in the reader's
     * language, HTML with a text part, and worded for what the code is for — rather than
     * the framework's plain English default. Only the `email` key is set here; the rest of
     * the `otp` block (lengths, lifetimes, rate limits, the `sms` channel) is the
     * framework's, merged in underneath. See App\Platform\Otp\BrandedEmailOtpChannel.
     */
    'otp' => [
        'channels' => [
            'email' => BrandedEmailOtpChannel::class,
        ],
    ],

    'locales' => [
        'default' => env('CBOX_ID_DEFAULT_LOCALE', 'en'),
        'enabled' => env('CBOX_ID_LOCALES', 'en,da,de,sv,nb,fi,fr,es,it,nl,pt,pl,ro,cs,hu,el,bg,hr,sk,tr,uk'),
    ],

    /*
     * How an organization's "SSO required" policy is applied.
     *
     * Off (per person): any membership of an organization that requires SSO closes every
     * local sign-in to that person in the whole environment. On (per organization): the
     * person signs in however the environment allows, and an organization that requires
     * SSO is entered (its console, an app authorized for it) only on a session established
     * through that organization's own enterprise connection; a session that was not is
     * sent through the connection first. The single-realm cutover turns it on.
     */
    'sso' => [
        'mandate_per_organization' => (bool) env('CBOX_ID_SSO_MANDATE_PER_ORGANIZATION', false),
    ],

    /*
     * Self-service signup mode — who may create an account + organization at
     * /signup:
     *   - 'open'        anyone may sign up (the default).
     *   - 'invite_only' the public signup is closed; new accounts arrive only
     *                   through admin invitations (which keep working).
     *   - 'closed'      no self-service signup at all.
     * Admin-initiated provisioning (invitations, the operator console) is never
     * gated by this — it is not self-service.
     */
    'signup' => [
        'mode' => env('CBOX_ID_SIGNUP_MODE', 'open'),

        /*
         * In the Cbox realm (the platform root of a multi-tenant deployment): whether a
         * person who signs up without an invitation gets a personal organization, and
         * whether a signed-in person with no organization is shown the "no organization"
         * screen before an app or the console. Off until the single-realm cutover turns
         * it on. Customer environments and single-tenant installs never read it.
         */
        'personal_organization' => (bool) env('CBOX_ID_SIGNUP_PERSONAL_ORGANIZATION', false),

        /*
         * The realm's own apps granted a personal organization WITHOUT the "no organization"
         * screen (docs/decisions/0002): `/oauth/authorize` founds it in the person's session,
         * named the app's way. JSON keyed by client id, an operator's grant per app:
         *
         *   {"<client_id>": {"name": "{first_name_possessive} stald", "fallback": "Min stald"}}
         *
         * Honoured only for a platform-owned, operator-registered first-party client in the
         * realm. Empty by default: every app meets the screen.
         */
        'personal_organization_apps' => json_decode((string) env('CBOX_ID_PERSONAL_ORGANIZATION_APPS', '{}'), true) ?: [],
    ],

    /*
     * Whether the first-run setup token is written into the application log.
     *
     * OFF, because that token is the whole of the authority to claim an unclaimed
     * deployment and the log is the one place a secret reliably escapes the box it was
     * written on: shipped to a central aggregator, it hands everyone with log access the
     * ability to claim the platform first. `php artisan cbox-id:setup-token` mints one and
     * prints it, on any instance of the deployment.
     *
     * A single-container deploy where `docker logs` genuinely is the operator's only view
     * of the box can turn it back on — an explicit choice by whoever knows where those
     * logs end up.
     */
    'log_setup_token' => (bool) env('CBOX_ID_LOG_SETUP_TOKEN', false),

    /*
     * How long a first-run setup token stays valid, in minutes.
     *
     * The token is kept (hashed) in the database, so every replica accepts it; bounding
     * it means a copy that escaped — a terminal scrollback, an opted-in log line — stops
     * mattering on its own. Nothing is lost by a short one: the next look at `/first-run`
     * re-arms an expired token, and `cbox-id:setup-token` always mints a fresh one.
     */
    'setup_token_ttl_minutes' => (int) env('CBOX_ID_SETUP_TOKEN_TTL', 60),

    /*
     * Passkeys / WebAuthn. `rp_id` is the Relying Party ID (the domain credentials are
     * scoped to — no scheme, no port); `origin` is the exact origin the browser reports.
     * Both are asserted during verification — a mismatch is rejected.
     *
     * UNSET is the right default, and the working one. These used to derive from APP_URL,
     * which fixed the older bug (no defaults at all meant the refusing verifier, so a
     * shipped, documented, real-vector-tested security feature was simply off) and left a
     * worse one: APP_URL is ONE origin, and this platform serves the account root, every
     * tenant subdomain and every verified custom domain. Pinned to cboxid.com, every
     * tenant's passkeys were rejected for origin mismatch — the whole customer base.
     *
     * Unset, each request derives the pair from the environment's own issuer, so the same
     * "a control that is off by default is worse than one that was never claimed" reading
     * holds, per host instead of per deployment. Set them only if this deployment truly
     * has one passkey origin AND it is not the issuer; they are then honoured wherever the
     * deployment-wide issuer holds and ignored on an environment with a host of its own,
     * because a pin the browser contradicts can only produce a failed ceremony.
     * `php artisan cbox-id:doctor` reports which answer is in force.
     */
    'webauthn' => [
        'rp_id' => env('CBOX_ID_WEBAUTHN_RP_ID'),
        'origin' => env('CBOX_ID_WEBAUTHN_ORIGIN'),
    ],

    /*
     * The operator plane (`/admin` and the platform root environment's own console).
     *
     * `phishing_resistant` (off by default) makes the plane demand a passkey or security
     * key with user verification: an operator must hold one, the plane opens only after a
     * passkey sign-in or a passkey confirmation, and a time-based code no longer counts.
     * See docs/operations/operator-plane.md before turning it on: every operator needs a
     * passkey first, and `php artisan cbox-id:operator:passkey-link` is the way back in.
     *
     * `session` caps how long a passkey proof opens the plane, whatever the deployment's
     * session lifetime is: `absolute_minutes` since the passkey was used, `idle_minutes`
     * since the last request on the plane. Past either, the operator confirms with the
     * passkey again; the session itself is not ended.
     *
     * `reconfirm_seconds` is how fresh the passkey proof must be for a destructive or
     * critical action on the plane, for anything behind a step-up there, and for starting
     * an impersonation.
     *
     * `enrolment_link_minutes` is the default lifetime of a break-glass enrolment link.
     */
    'operators' => [
        'phishing_resistant' => (bool) env('CBOX_ID_OPERATORS_PHISHING_RESISTANT', false),
        'session' => [
            'absolute_minutes' => (int) env('CBOX_ID_OPERATORS_SESSION_ABSOLUTE_MINUTES', 60),
            'idle_minutes' => (int) env('CBOX_ID_OPERATORS_SESSION_IDLE_MINUTES', 15),
        ],
        'reconfirm_seconds' => (int) env('CBOX_ID_OPERATORS_RECONFIRM_SECONDS', 300),
        'enrolment_link_minutes' => (int) env('CBOX_ID_OPERATORS_ENROLMENT_LINK_MINUTES', 15),
    ],

    /*
     * Entitlement keys that gate the enterprise self-serve surfaces (SSO & SCIM).
     * These are NAMESPACED so they never clash with the entitlements a tenant
     * product pushes through the same billing-fed projection.
     *
     * `mode` decides what an UNSET key means:
     *
     *   open     (default) — unset means granted. No billing plane, no limits: a
     *                        self-hosted deployment gets every feature. An explicit
     *                        row still wins, so per-org differentiation by hand
     *                        (including revoking with `enabled: false`) keeps working.
     *   inclusive          — SSO, SCIM and audit access are included on every plan.
     *                        Other absent keys are denied; explicit rows still win.
     *                        Product admission and environment allowances are
     *                        checked separately against central Billing.
     *   metered            — unset means denied, and the billing projection is the
     *                        only thing that grants (legacy deployment policy).
     *
     * See App\Platform\OpenEntitlements for why widening this is not an isolation
     * concern: authorization resolves from the relationship store, not from here.
     */
    'entitlements' => [
        'mode' => env('CBOX_ID_ENTITLEMENTS', 'open'),
        'sso' => env('CBOX_ID_ENTITLEMENT_SSO', 'cbox-id-sso'),
        'scim' => env('CBOX_ID_ENTITLEMENT_SCIM', 'cbox-id-scim'),
        // The organization's own view of the audit events an app sends about it — in the
        // hosted Admin Portal, under a link that covers `audit_logs`.
        'audit_logs' => env('CBOX_ID_ENTITLEMENT_AUDIT_LOGS', 'cbox-id-audit-logs'),
    ],

    /*
     * Admin Portal setup links — the short-lived, single-use URL an entitled org
     * admin hands to an external IT admin so they can set up that one org's SSO,
     * directory sync, domains, log streams or SAML certificate without a platform
     * account. `ttl_minutes` is how long a generated link stays redeemable when its
     * minter does not choose (they may pick 5 minutes to 7 days); `session_minutes`
     * is how long the setup session it opens lasts, counted from the redemption.
     *
     * `certificate_alerts` is the daily scan for SAML signing certificates about to
     * expire: a `connection.certificate_expiring` webhook at each threshold (days
     * before expiry), and — unless `mail_admins` is off — a mail to the
     * organization's owners and admins.
     */
    'portal' => [
        'ttl_minutes' => (int) env('CBOX_ID_PORTAL_TTL_MINUTES', 30),
        'session_minutes' => (int) env('CBOX_ID_PORTAL_SESSION_MINUTES', 120),
        'certificate_alerts' => [
            'thresholds' => [30, 7],
            'mail_admins' => (bool) env('CBOX_ID_CERTIFICATE_ALERT_MAIL', true),
        ],
    ],

    /*
     * AUDIT LOGS — the audit events an app built on an environment sends about its own
     * customers (`POST /api/v1/audit-logs/events`), kept per organization in a hash chain
     * and shown to that organization's administrators. See docs/guides/audit-logs.md.
     *
     * `retention_days` is the default an environment keeps events for, counted from when
     * they were RECEIVED; each environment may set its own (`audit_logs.settings.update`).
     * The daily `audit-logs:prune` applies it. `export_disk` is the filesystem disk a CSV
     * export is written to — private, the file is only ever handed out through a signed,
     * short-lived URL — and `export_ttl_hours` how long a finished export stays there. The
     * queue writes the file and a web process streams it, so with more than one machine
     * (or pod) it must be a disk they share: `r2` (config/filesystems.php) on production.
     * `portal_export_limit` bounds the CSV the hosted Admin Portal streams directly.
     */
    'audit_logs' => [
        'retention_days' => (int) env('CBOX_ID_AUDIT_LOGS_RETENTION_DAYS', 365),
        'export_disk' => env('CBOX_ID_AUDIT_LOGS_EXPORT_DISK', 'local'),
        'export_ttl_hours' => (int) env('CBOX_ID_AUDIT_LOGS_EXPORT_TTL_HOURS', 72),
        'portal_export_limit' => (int) env('CBOX_ID_AUDIT_LOGS_PORTAL_EXPORT_LIMIT', 50000),
    ],

    /*
     * LOG STREAMS to an Amazon S3 bucket through an ASSUMED ROLE: the customer's role trusts
     * this platform's own AWS principal — the IAM user whose key is `SIEM_AWS_ACCESS_KEY_ID`
     * (laravel-siem's `siem.aws.*`, allowed nothing but `sts:AssumeRole`) — and requires the
     * stream's external ID. The key does not say which user it belongs to, so its ARN is
     * stated here, and the trust policy the console and the Admin Portal hand the customer
     * names it. Unset, the policy shows a placeholder. Not a secret. See
     * docs/guides/log-streams.md.
     */
    'log_streams' => [
        'aws_principal_arn' => env('SIEM_AWS_PRINCIPAL_ARN'),
    ],

    /*
     * The adaptive-risk decision trail (`risk_decisions`) — the durable record of
     * every score the risk engine produced, and the evidence a `RISK_MODE=enforce`
     * threshold is set from. See docs/security/adaptive-risk.md.
     *
     * `retention_days` bounds it; the sweep is Laravel's own `model:prune`, scheduled
     * daily in routes/console.php. Set the env var EMPTY to disable pruning entirely
     * and keep the trail indefinitely (a compliance choice, not a default — this table
     * takes a row per pre-auth sign-in attempt, including from unauthenticated
     * traffic, so unbounded growth is driven by strangers).
     */
    'risk_trail' => [
        'retention_days' => env('CBOX_ID_RISK_TRAIL_RETENTION_DAYS', 90),
    ],

    /*
     * RADAR — adaptive protection at sign-in and sign-up, on top of the risk score:
     * IP intelligence, a first-party device cookie, velocity counters, impossible travel,
     * disposable mail domains, built-in and custom rules, allow/deny lists, and a
     * monitor/enforce switch per environment. See docs/guides/radar.md.
     *
     * `ip_intelligence.driver` is `none` (the default — geo, ASN and network flags are
     * simply unknown, and the rules that need them never fire), `maxmind` (local GeoLite2 /
     * GeoIP2 database FILES the operator downloads under MaxMind's licence; nothing is
     * fetched at runtime) or `ipinfo` (one HTTPS call per uncached address to IPinfo with
     * the operator's token). Lookups are cached for `cache_ttl` seconds under a keyed
     * pseudonym of the address, never the address itself.
     *
     * `cache_store` is where the velocity counters and the lookup cache live. It must be
     * SHARED between replicas (redis, database) or every pod counts only its own traffic;
     * null is the application's default store.
     *
     * `device_cookie` is the first-party, HttpOnly cookie that recognises a browser. It
     * holds a random identifier and nothing else; only a keyed pseudonym of it is stored.
     *
     * `device_retention_days` bounds the remembered devices (and the coarse location of
     * the last successful sign-in on each), swept by `model:prune`.
     *
     * `disposable_domains_path` is the refreshed list `radar:refresh-disposable-domains`
     * writes (merged with the bundled one); `disposable_domains_url` is where it reads from.
     */
    'radar' => [
        'ip_intelligence' => [
            'driver' => env('CBOX_ID_RADAR_IP_INTELLIGENCE', 'none'),
            'cache_ttl' => (int) env('CBOX_ID_RADAR_IP_CACHE_TTL', 86400),
            'maxmind' => [
                'city_database' => env('CBOX_ID_RADAR_MAXMIND_CITY_DB'),
                'asn_database' => env('CBOX_ID_RADAR_MAXMIND_ASN_DB'),
                'anonymous_database' => env('CBOX_ID_RADAR_MAXMIND_ANONYMOUS_DB'),
            ],
            'ipinfo' => [
                'token' => env('CBOX_ID_RADAR_IPINFO_TOKEN'),
                'base_url' => env('CBOX_ID_RADAR_IPINFO_URL', 'https://ipinfo.io'),
                'timeout' => (float) env('CBOX_ID_RADAR_IPINFO_TIMEOUT', 1.5),
            ],
        ],
        'cache_store' => env('CBOX_ID_RADAR_CACHE_STORE'),
        'device_cookie' => env('CBOX_ID_RADAR_DEVICE_COOKIE', 'cbox_device'),
        'device_retention_days' => env('CBOX_ID_RADAR_DEVICE_RETENTION_DAYS', 180),
        'impossible_travel_min_km' => (int) env('CBOX_ID_RADAR_TRAVEL_MIN_KM', 300),
        'disposable_domains_path' => env('CBOX_ID_RADAR_DISPOSABLE_DOMAINS_PATH', storage_path('app/radar/disposable-domains.txt')),
        'disposable_domains_url' => env('CBOX_ID_RADAR_DISPOSABLE_DOMAINS_URL', 'https://raw.githubusercontent.com/disposable-email-domains/disposable-email-domains/main/disposable_email_blocklist.conf'),
    ],

    /*
     * Whether this deployment is MULTI-TENANT, stated rather than inferred.
     *
     * The default shape of this product is a single-tenant identity provider: one
     * install, one IdP, one host. Multi-tenancy — an account plane that provisions
     * workspaces and IdPs, tenant subdomains, billing — is a mode you switch ON.
     *
     * It used to be derived from whether `environments.base_domains` happened to be
     * non-empty, and that is a dangerous thing to infer, because the mode decides
     * whether the host bulkheads exist at all: in single-tenant, every "does this host
     * serve X" question returns true UNCONDITIONALLY. A deployment that had not yet
     * listed its base domains was therefore serving the staff console on every host it
     * answered to, and nothing said so — the config that turned the bulkheads off was a
     * domain list nobody thought of as a security control.
     *
     * A NEW top-level key on purpose. Laravel merges published package config only at
     * the top level, so adding `multi_tenant` under the package's existing
     * `environments` array here would replace that whole array — taking `base_domains`,
     * the resolution cache and the rest with it.
     *
     * Unset (null) keeps the old derivation, so an existing deployment does not change
     * shape on upgrade. Set it explicitly and it wins. Once every deployment states it,
     * the fallback goes and the default becomes single-tenant.
     */
    'tenancy' => [
        'multi_tenant' => env('CBOX_ID_MULTI_TENANT'),

        /*
         * The host the ACCOUNT console lives on — where an account member signs in to
         * manage their workspaces, IdPs and billing.
         *
         * Its own setting because it is its own fact. It used to be read as
         * `environments.base_domains[0]`, which conflated two unrelated questions: "under
         * which domains do we resolve a subdomain to an environment" and "where is the
         * account console". Those coincide in the subdomain shape and not otherwise.
         *
         * Multi-tenancy without subdomains is a real deployment: every tenant gets its own
         * domain (id.customer.example) resolved by an exact match, and `base_domains` is
         * empty. Deriving the account host from an empty list produced null there — which
         * silently sent the environment console's sign-in handoff to a local door instead
         * of the account plane, and dropped the account host out of the CSP `form-action`
         * list so cross-plane logout was refused by the browser.
         *
         * Unset falls back to the first base domain, so the subdomain shape needs nothing.
         */
        'account_host' => env('CBOX_ID_CONSOLE_HOST'),

        /*
         * THE TENANT BASE DOMAIN is `environments.base_domains`
         * (`CBOX_ID_ENVIRONMENT_BASE_DOMAINS`), an ordered comma list: the FIRST base is
         * canonical (issuers and every printed address are `{slug}.{first}`), every later
         * one is an older base that keeps resolving. See
         * {@see \App\Platform\Environments\TenantBaseDomain}. With more than one base
         * listed, set `CBOX_ID_CONSOLE_HOST` too: unset, the account host falls back to the
         * first base.
         *
         * This decides what a BROWSER gets on `{slug}.{older base}`: true sends a
         * navigation to the environment's canonical host, false serves the page on the old
         * name as before. Metadata is redirected either way, and API calls, form posts,
         * signed links and SAML endpoints are never redirected.
         */
        'redirect_legacy_base_domains' => (bool) env('CBOX_ID_REDIRECT_LEGACY_BASE_DOMAINS', true),
    ],

    /*
     * THE ORGANIZATION EVERY CBOX APP SHARES.
     *
     * Work, Billing and the other Cbox apps keep their organizations in this environment
     * and address them at `/orgs/{slug}`. Cbox ID's own console addresses the same
     * organization by the same slug: a platform-root organization is linked to its
     * organization here (`organization_links`), and the link decides the slug in every
     * console URL. The slug of the environment, not its id, so a fresh install and the
     * hosted service read the same value. Unset or missing, the console falls back to the
     * platform-root organization's own slug.
     */
    'cbox_environment' => env('CBOX_ID_CBOX_ENVIRONMENT', 'cbox'),

    /*
     * THE API HOST. `https://{api}/v1` serves every management plane (organization,
     * environment, account, admin), with the environment taken from the credential rather
     * than from the host ({@see \App\Http\Middleware\ResolveApiEnvironment}). It answers
     * nothing else: no session, no CSRF, no pages.
     *
     * Production sets `CBOX_ID_API_HOST=api.cboxid.com` (infra, before the deploy; see
     * docs/operations/v3-api-host-infra.md). Production has no default: until the variable
     * is set, nothing advertises a host that does not exist — the CLI and the Authenticator
     * keep being handed the issuer's own `/api/v1`. The local default needs only an
     * `/etc/hosts` line, and `/api/v1` keeps answering on every host until it is retired.
     */
    'hosts' => [
        // Blank counts as unset: `.env.example` ships `CBOX_ID_API_HOST=` and `env()` reads that as ''.
        'api' => (is_string(env('CBOX_ID_API_HOST')) && trim((string) env('CBOX_ID_API_HOST')) !== '')
            ? env('CBOX_ID_API_HOST')
            : (env('APP_ENV') === 'production' ? null : 'api.cboxid.test'),

        /*
         * THE LOGIN HOST. Unset (the default), one host serves sign-in, the issuer and the
         * console together, exactly as before: single-host mode.
         *
         * Set (`CBOX_ID_LOGIN_HOST=login.example.com`), the default environment is issued
         * from this host and from no other: hosted sign-in, sign-up and consent,
         * `/oauth/*`, discovery and JWKS, the frontend API and a person's own security
         * pages live here, and the app host (`CBOX_ID_CONSOLE_HOST`) serves the console
         * and the operator plane only. A host that is neither, nor the API host, nor a
         * tenant environment's, serves the health probes and nothing else. Each host keeps
         * its own session cookie. See App\Platform\Surfaces\Surfaces.
         *
         * Set `CBOX_ID_ISSUER` to `https://{login host}` and `CBOX_ID_CONSOLE_HOST` to the
         * app host with it; `cbox-id:doctor` refuses the combination otherwise.
         */
        'login' => (is_string(env('CBOX_ID_LOGIN_HOST')) && trim((string) env('CBOX_ID_LOGIN_HOST')) !== '')
            ? env('CBOX_ID_LOGIN_HOST')
            : null,

        /*
         * NAMES THE DEFAULT ENVIRONMENT USED TO BE ISSUED UNDER (`CBOX_ID_LEGACY_LOGIN_HOSTS`,
         * a comma list). Read in login-host mode only.
         *
         * Such a host issues nothing and renders nothing. A page (`/login`, `/signup`,
         * `/settings/*`, discovery, JWKS) answers GET and HEAD with a 308 to the same path
         * on the host that serves it now, so a bookmark or a mailed link still arrives and
         * a client that reads discovery there finds a document naming the login host as
         * issuer. `/oauth/token`, every other write and every call that carries a
         * credential answer 410 with an RFC 9457 problem naming the new issuer. `/admin`
         * and the rest of the console are absent (404). See
         * App\Http\Middleware\RedirectLegacyLoginHost.
         *
         * Remove a name from the list to retire it: it then serves the health probes only.
         */
        'legacy_login' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('CBOX_ID_LEGACY_LOGIN_HOSTS', '')),
        ))),
    ],

    /*
     * THE CONSOLE AS A RELYING PARTY (login-host mode only; unused while
     * `CBOX_ID_LOGIN_HOST` is unset).
     *
     * With a login host, the console on the app host signs people in at the login host as
     * an OAuth client of its own: authorization code with PKCE, a confidential first-party
     * client. `php artisan cbox-id:console:client` registers that client (and keeps its
     * redirect, sign-out and back-channel logout addresses in line with the app host) and
     * prints its secret once; `client_secret` is where the deployment keeps it. Until both
     * exist the console answers "sign-in is not set up" instead of a sign-in.
     *
     * `step_up` is what a step-up asks the login host for. `max_age` is how old the
     * authentication may be, in seconds (0: sign in again now). `acr` names, per step-up
     * plane, the authentication context the answer must reach; a plane left out asks for
     * freshness alone.
     */
    'console' => [
        'client_secret' => env('CBOX_ID_CONSOLE_CLIENT_SECRET'),
        'step_up' => [
            'max_age' => (int) env('CBOX_ID_CONSOLE_STEP_UP_MAX_AGE', 0),
            'acr' => [
                'organization' => env('CBOX_ID_CONSOLE_STEP_UP_ACR'),
                'environment' => env('CBOX_ID_CONSOLE_STEP_UP_ACR'),
                // The operator plane's step-up proves a passkey or security key.
                'operator' => env('CBOX_ID_CONSOLE_OPERATOR_STEP_UP_ACR', 'urn:cbox-id:phr'),
            ],
        ],
    ],

    /*
     * THE OLD `/api/v1` PATHS, while callers move to the API host.
     *
     * Every `/api/v1` response says it is deprecated (RFC 9745 `Deprecation`, RFC 8594
     * `Sunset`) and is counted per caller in `cbox_id_legacy_api_requests_total`. The
     * paths are removed only after seven days with no traffic on that counter, so the
     * sunset date is the earliest removal, not a promise to remove.
     *
     * `legacy_mcp_audience` keeps accepting tokens audienced to an issuer's own `/mcp`
     * on the management planes. Turning it off is the contract step: such a token is then
     * refused with a 401 that names the resource to request instead.
     */
    'api_transition' => [
        'deprecated_since' => env('CBOX_ID_API_V1_DEPRECATED_SINCE', '2026-11-11'),
        'sunset' => env('CBOX_ID_API_V1_SUNSET', '2027-02-01'),
        'legacy_mcp_audience' => (bool) env('CBOX_ID_LEGACY_MCP_AUDIENCE', true),
    ],

    /*
     * SLUGS NO ENVIRONMENT MAY HAVE. An environment is served at `{slug}.{tenant base
     * domain}`, and every listed base domain resolves, so one called `api`, `app` or `login`
     * would answer for the platform's own hosts, and `admin` or `www` would pass for them.
     * A migration refuses to run while an environment holds a listed slug (the platform
     * root is exempt: it is not served by its slug), so adding a name here is a data check
     * on live first. Every create path derives the slug from a name, and a derived one that
     * lands here gets a suffix ({@see \App\Platform\Environments\ReservedEnvironmentSlugs});
     * changing a slug to one is refused.
     *
     * `reserved_environment_slugs_extra` (`CBOX_ID_RESERVED_ENVIRONMENT_SLUGS`, a comma
     * list) adds names per deployment without a release. It is how `cbox` gets reserved:
     * an environment holds that slug until the single-realm cutover, so the cutover sets
     * `CBOX_ID_RESERVED_ENVIRONMENT_SLUGS=cbox` once that environment is the platform root.
     * The extra names are not checked by the migration; they only stop a new environment
     * taking one and an existing one being renamed to it.
     */
    'reserved_environment_slugs' => ['api', 'app', 'login', 'admin', 'www'],

    'reserved_environment_slugs_extra' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CBOX_ID_RESERVED_ENVIRONMENT_SLUGS', '')),
    ))),

    /*
     * THE SINGLE REALM: what a customer environment's own host serves, and what may exist
     * in the platform's own environment.
     */
    'realm' => [
        /*
         * Whether a customer's environment host (`{slug}.{tenant base domain}` or a custom
         * domain) of a MULTI-TENANT deployment still serves the persistent customer console:
         * Members, Roles, Single sign-on, Domains, Directory sync and the Audit log for the
         * customer's own administrator.
         *
         * Off (the default), such a host serves sign-in, the person's own pages (Account,
         * their Approvals) and the time-limited setup link `/setup/{token}`. An
         * organization is administered by the environment's owner in the environment
         * console on the app host. A single-tenant install is not asked: its organization
         * console is the only console and stays whole.
         */
        'tenant_customer_console' => (bool) env('CBOX_ID_TENANT_CUSTOMER_CONSOLE', false),

        /*
         * NO CUSTOMER-CREATED OAUTH CLIENTS IN THE PLATFORM'S OWN ENVIRONMENT.
         *
         * On, the default environment of a multi-tenant deployment holds only clients the
         * environment itself owns: creating one for an organization is refused by the
         * console, the API and MCP, and `/oauth/*` answers 404 for an organization's client
         * that is already there. Customers' own environments are unaffected, and so is a
         * single-tenant install. Off by default; the single-realm cutover turns it on.
         * See {@see \App\Platform\OAuth\PlatformRealmClients}.
         */
        'platform_clients_only' => (bool) env('CBOX_ID_REALM_PLATFORM_CLIENTS_ONLY', false),
    ],

    /*
     * THE SHAPE OF THIS DEPLOYMENT, as its manifest declares it — read by `cbox-id:doctor`.
     *
     * How many copies of the web process run. The application cannot count its siblings,
     * so the manifest that decides it says it here too (production's web Deployment and
     * the local cbox.yaml each set the replica count and `CBOX_ID_REPLICAS` together). It
     * changes nothing at runtime; it is what the doctor asks before it calls a
     * per-process cache or session store a fault: on one replica
     * a file cache is a smell, on two it splits every rate limit, single-use token and
     * replay guard in half. The queue manager's cluster mode
     * (`QUEUE_AUTOSCALE_CLUSTER_ENABLED`) says the same thing about the workers.
     */
    'deployment' => [
        'replicas' => (int) env('CBOX_ID_REPLICAS', 1),
    ],

    'crypto' => [

        /*
         * Master key for envelope encryption (SecretBox). A base64-encoded,
         * 32-byte key. Generate one with:
         *
         *     php -r "echo base64_encode(random_bytes(32)).PHP_EOL;"
         *
         * Losing this key makes all sealed secrets (including private signing
         * keys) unrecoverable. Back it up separately from the database.
         */
        'key' => env('CBOX_ID_CRYPTO_KEY'),

        /*
         * Previous master keys, kept ONLY to open secrets sealed before a rotation —
         * comma-separated, same form as the key above. See "Rotating the crypto master
         * key" in docs/operations/operations.md.
         */
        'previous_keys' => env('CBOX_ID_CRYPTO_PREVIOUS_KEYS'),

    ],

];
