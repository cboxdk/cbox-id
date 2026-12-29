<?php

declare(strict_types=1);

namespace App\Platform\Actions;

use App\Http\Middleware\AuthenticateEnvironmentApi;
use App\Platform\Actions\Principal\AppTokenPrincipal;
use App\Platform\Integrations\IntegrationReach;
use App\Platform\ScopeCatalog;
use App\Platform\Scopes\ScopeRegistry;
use Cbox\Id\Platform\Contracts\ManagementScopes;
use Cbox\Id\Platform\EnumManagementScopes;
use Cbox\Id\Platform\Enums\EnvironmentApiScope;

/**
 * Every scope a management key may carry: the framework's core set
 * ({@see EnvironmentApiScope}) plus the scopes this app's own actions guard.
 *
 * Bound as {@see ManagementScopes}, so the framework refuses to mint a key carrying
 * anything not listed here, and the key form, the middleware and the action runner all
 * read the same vocabulary. An area that becomes actions adds its scopes to
 * {@see self::APP_SCOPES} — with the label and description the key form shows — and the
 * action contract test fails until it does.
 */
class AppManagementScopes extends EnumManagementScopes
{
    /**
     * `critical` marks a scope whose action cannot be undone — offered like any other, but
     * the key form flags it, because ticking it hands a credential the power to destroy
     * something nothing brings back.
     *
     * `reads` marks a scope that only reads although its name does not end in `:read`.
     *
     * `machine` marks a scope an app's own client-credentials token may carry on the
     * environment plane, beside a key ({@see AuthenticateEnvironmentApi}).
     * An administrator grants it to the app in the console ({@see ScopeCatalog}).
     *
     * @var array<string, array{label: string, description: string, critical?: bool, reads?: bool, machine?: bool}>
     */
    public const array APP_SCOPES = [
        'app_catalog:read' => ['label' => 'Read app catalog', 'description' => 'Read app publication and visibility settings.'],
        'app_catalog:write' => ['label' => 'Manage app catalog', 'description' => 'Publish, change and remove app catalog entries.'],
        'app_catalog:resolve' => [
            'label' => 'Resolve a person\'s app catalog',
            'description' => 'Read the apps one person sees in the app switcher for one of their organizations. What an app\'s backend asks with its own client-credentials token, so its switcher needs no grant from the person.',
            'reads' => true,
            'machine' => true,
        ],
        'signals_source:read' => [
            'label' => 'Read identity security source',
            'description' => 'Read this environment’s opted-in identity event feed, including pre-organization sign-ins and short-lived IP context.',
        ],
        'keys:read' => [
            'label' => 'Read management keys',
            'description' => 'List this environment\'s management keys: names, scopes, expiry and last use — never their values.',
        ],
        'keys:write' => [
            'label' => 'Manage management keys',
            'description' => 'Mint, rotate and revoke management keys, never wider than the key doing it.',
        ],
        'user_property_namespaces:read' => [
            'label' => 'Read user-property namespaces',
            'description' => 'Read the app and webhook grants for user-property namespaces.',
        ],
        'user_property_namespaces:write' => [
            'label' => 'Manage user-property namespaces',
            'description' => 'Grant or revoke app and webhook access to shared user preferences and private metadata namespaces.',
            'critical' => true,
        ],
        'webhooks:read' => [
            'label' => 'Read webhooks',
            'description' => 'List this environment\'s webhook endpoints: where they point, what they subscribe to and whether they are paused — never their signing secrets.',
        ],
        'webhooks:write' => [
            'label' => 'Manage webhooks',
            'description' => 'Register, repoint, pause, resume, re-key and delete webhook endpoints. A new or rotated signing secret is shown once.',
        ],
        'hooks:read' => [
            'label' => 'Read hooks',
            'description' => 'List the hooks called during sign-in and token issuance, and whether each is active.',
        ],
        'hooks:write' => [
            'label' => 'Manage hooks',
            'description' => 'Register, pause, activate and remove hooks — endpoints that can add claims to tokens or refuse a sign-in.',
        ],
        'log_streams:read' => [
            'label' => 'Read log streams',
            'description' => 'List the SIEM destinations this environment\'s audit trail is streamed to, and whether each is enabled.',
        ],
        'log_streams:write' => [
            'label' => 'Manage log streams',
            'description' => 'Create, disable, resume and delete audit log streams. A generated signing key is shown once.',
        ],
        'events:read' => [
            'label' => 'Read events',
            'description' => 'Read this environment\'s domain events — the same events webhooks deliver — with a cursor.',
        ],
        'audit:read' => [
            'label' => 'Read the audit log',
            'description' => 'Read this environment\'s audit trail: who did what, to what, and when.',
        ],
        'audit_logs:write' => [
            'label' => 'Send audit log events',
            'description' => 'Record audit events your app\'s users cause, for the organizations (your customers) they happen in. What a backend that sends events needs, and nothing more.',
        ],
        'audit_logs:read' => [
            'label' => 'Read audit logs',
            'description' => 'Read the audit events your app sent and the exports made of them, verify an organization\'s chain, and read the schemas and retention they are kept under.',
        ],
        'audit_logs:export' => [
            'label' => 'Export audit logs',
            'description' => 'Start CSV exports of the audit events your app sent — the same events the read scope lists, in one file.',
        ],
        'audit_logs:manage' => [
            'label' => 'Manage audit log schemas and retention',
            'description' => 'Define, replace and delete the schemas audit events are validated against, and change how long they are kept — shortening retention deletes older events for good.',
            'critical' => true,
        ],
        'fga:read' => [
            'label' => 'Read fine-grained authorization',
            'description' => 'Read the authorization schema and its tuples, and ask checks and list queries — "may this user edit this document?", "which documents can they see?". What an app\'s backend needs to enforce access, and nothing more.',
        ],
        'fga:write' => [
            'label' => 'Write relationship tuples',
            'description' => 'Write and delete relationship tuples — who owns, edits or views which of your app\'s resources. Grants and revokes access in your app the moment it is written.',
        ],
        'fga:schema' => [
            'label' => 'Change the authorization schema',
            'description' => 'Replace the authorization schema — the resource types and how each relation is decided. Changes the answer to every check in this environment at once.',
            'critical' => true,
        ],
        'signin:read' => [
            'label' => 'Read the authentication policy',
            'description' => 'Read the authentication policy, the social login providers and the legacy login declaration — never a provider\'s secret.',
        ],
        'signin:write' => [
            'label' => 'Change how people sign in',
            'description' => 'Change password, MFA and SSO rules, self-service sign-up, social login providers and the legacy login approval.',
        ],
        'radar:read' => [
            'label' => 'Read Radar',
            'description' => 'Read Radar\'s mode, built-in and custom rules, allow and deny lists, and the decisions explorer — why a sign-in or sign-up was allowed, challenged or blocked. Never an IP or address from a decision.',
        ],
        'radar:write' => [
            'label' => 'Change Radar rules and lists',
            'description' => 'Write, reorder and delete Radar rules, tune the built-in ones, and add to or remove from the allow and deny lists.',
        ],
        'radar:manage' => [
            'label' => 'Switch Radar enforcement',
            'description' => 'Switch Radar between monitor (record only) and enforce (block and challenge) — the environment\'s sign-in protection, on or off.',
            'critical' => true,
        ],
        'frontend_keys:read' => [
            'label' => 'Read publishable keys',
            'description' => 'List the publishable keys browser apps present to the Frontend API, with their allowed origins.',
        ],
        'frontend_keys:write' => [
            'label' => 'Manage publishable keys',
            'description' => 'Create publishable keys, change which origins may present them, and revoke them.',
        ],
        'saml_apps:read' => [
            'label' => 'Read SAML apps',
            'description' => 'List the applications that trust this environment as their SAML identity provider — never their certificates.',
        ],
        'saml_apps:write' => [
            'label' => 'Manage SAML apps',
            'description' => 'Register, change and remove the applications people sign in to with their account here.',
        ],
        'branding:read' => [
            'label' => 'Read branding',
            'description' => 'Read the hosted sign-in theme and branding of the environment and its organizations.',
        ],
        'branding:write' => [
            'label' => 'Change branding',
            'description' => 'Change the hosted sign-in theme and branding of the environment and its organizations.',
        ],
        'domains:read' => [
            'label' => 'Read custom domains',
            'description' => 'Read this environment\'s custom domain and the DNS record that proves it.',
        ],
        'domains:write' => [
            'label' => 'Manage custom domains',
            'description' => 'Add, verify and remove the custom domain this environment is served on.',
        ],
        'users:erase' => [
            'label' => 'Erase users',
            'description' => 'Erase a person for good (GDPR Art. 17): their credentials, sessions, memberships and personal data are deleted and their account pseudonymised. Cannot be undone.',
            'critical' => true,
        ],
        'role_definitions:write' => [
            'label' => 'Define roles and permissions',
            'description' => 'Create, rename, re-permission and delete roles, and author the manual permissions they are composed of. Granting roles to people is `roles:write`.',
        ],
        'sso:read' => [
            'label' => 'Read single sign-on',
            'description' => 'List the SAML and OIDC connections organizations sign in through, and the email domains that route people to them — never a certificate, client secret or signing key.',
        ],
        'sso:write' => [
            'label' => 'Manage single sign-on',
            'description' => 'Create, change, enable, disable and delete SSO connections, require SSO for an organization, and verify and capture its email domains. Changes how people sign in.',
        ],
        'directory_sync:read' => [
            'label' => 'Read directory sync',
            'description' => 'List the directories (SCIM, Google Workspace, Microsoft Entra) that sync people in, their groups and sync errors — never a bearer token or provider credentials.',
        ],
        'directory_sync:write' => [
            'label' => 'Manage directory sync',
            'description' => 'Connect, rename, pause, re-key and delete inbound directories, and map their groups onto roles. A new or rotated SCIM bearer token is shown once.',
        ],
        'provisioning:read' => [
            'label' => 'Read outbound provisioning',
            'description' => 'List the downstream SCIM targets this environment pushes people to, and whether each is failing — never their credentials.',
        ],
        'provisioning:write' => [
            'label' => 'Manage outbound provisioning',
            'description' => 'Register, pause, resume and delete the SCIM targets this environment sends people\'s data to.',
        ],
        'governance:read' => [
            'label' => 'Read access governance',
            'description' => 'Read role-conflict (segregation of duties) rules and access reviews, with every item a review asks someone to certify.',
        ],
        'governance:write' => [
            'label' => 'Manage access governance',
            'description' => 'Define, switch and remove role-conflict rules; open access reviews, record decisions and close them — closing applies every revoke.',
        ],
        'token_vault:read' => [
            'label' => 'Read the token vault',
            'description' => 'List the downstream credentials stored in the token vault and which apps may lease each — never a stored value.',
        ],
        'token_vault:write' => [
            'label' => 'Manage the token vault',
            'description' => 'Store, rotate and revoke downstream credentials, and grant or withdraw an app\'s right to lease one. Not the vault.manage / vault.lease scopes an app\'s own token carries.',
        ],
        'feature_flags:read' => [
            'label' => 'Read feature flags',
            'description' => 'List feature flags with their targeting, and evaluate every flag for a user in an organization — what an app\'s backend asks when it has no token in hand.',
        ],
        'feature_flags:write' => [
            'label' => 'Manage feature flags',
            'description' => 'Define, switch, retarget and delete feature flags — which features which users and organizations get.',
        ],
        'pipes:read' => [
            'label' => 'Read pipes',
            'description' => 'List the third-party providers people can connect their accounts to, which apps may lease those tokens, and who has connected — never a client secret or a token.',
        ],
        'pipes:write' => [
            'label' => 'Manage pipes',
            'description' => 'Configure, change and remove pipes, grant or withdraw an app\'s right to lease people\'s connected-account tokens, and disconnect a person\'s account.',
        ],
        'portal_links:read' => [
            'label' => 'Read Admin Portal links',
            'description' => 'List an organization\'s recent Admin Portal links: what each opens, who minted it, whom it was mailed to and where it stands — never the link itself.',
        ],
        'portal_links:write' => [
            'label' => 'Manage Admin Portal links',
            'description' => 'Mint a one-time Admin Portal link that lets an organization\'s IT administrator set up its SSO, domains or directory sync without an account, and withdraw one. A new link is shown once.',
        ],
        'approvals:read' => [
            'label' => 'Read approvals',
            'description' => 'List the pending requests from agents to act as one of this environment\'s people (OIDC CIBA): which app, for whom, and what it asks.',
        ],
        'approvals:write' => [
            'label' => 'Deny approvals',
            'description' => 'Deny a pending approval request. Denying grants nothing; approving is only ever the person\'s own act.',
        ],
    ];

    public function knows(string $scope): bool
    {
        return ScopeRegistry::satisfiedBy($scope, fn (string $name): bool => isset(self::APP_SCOPES[$name]) || parent::knows($name));
    }

    /**
     * The name the vocabulary files $scope under — itself, or the old name a new one stands
     * for ({@see ScopeRegistry}).
     */
    public static function resolve(string $scope): string
    {
        foreach (ScopeRegistry::equivalents($scope) as $name) {
            if (isset(self::APP_SCOPES[$name]) || EnvironmentApiScope::tryFrom($name) !== null) {
                return $name;
            }
        }

        return $scope;
    }

    public function all(): array
    {
        return array_values(array_unique([...parent::all(), ...array_keys(self::APP_SCOPES)]));
    }

    public function offerable(): array
    {
        return array_values(array_unique([...parent::offerable(), ...array_keys(self::APP_SCOPES)]));
    }

    /** The label the key form shows for $scope. */
    public static function label(string $scope): string
    {
        $known = self::resolve($scope);

        return self::APP_SCOPES[$known]['label'] ?? EnvironmentApiScope::tryFrom($known)?->label() ?? $scope;
    }

    /** Whether $scope lets a key do something that cannot be undone. */
    public static function critical(string $scope): bool
    {
        return self::APP_SCOPES[self::resolve($scope)]['critical'] ?? false;
    }

    /** Whether a credential carrying $scope can change data: anything but a read. */
    public static function writes(string $scope): bool
    {
        $known = self::resolve($scope);

        return ! str_ends_with($known, ':read') && ! (self::APP_SCOPES[$known]['reads'] ?? false);
    }

    /**
     * Scopes an app's own client-credentials token may also carry: what a billing or CRM
     * backend needs to keep its customers and the environment's organizations one to one,
     * with nobody approving each write, and to receive the changes as they happen on a webhook
     * it registers itself. Under the write scopes the token reaches only
     * {@see self::MACHINE_WRITES}; every other write under them (delete, suspend, domains,
     * ownership, standing approvals) stays a key's or a person's. Its webhooks are only those on
     * its own origins ({@see IntegrationReach::appOrigins()}). `members:read` lets Cbox Billing check
     * that the person enrolling an organization in a product is its owner (cbox-billing ADR 0006):
     * a read, weaker than the invitations it may already send.
     *
     * @var list<string>
     */
    public const array MACHINE_SCOPES = ['organizations:read', 'organizations:write', 'invitations:write', 'members:read', 'webhooks:read', 'webhooks:write'];

    /**
     * The only writes an app's own token may run ({@see AppTokenPrincipal::authorize()}): it
     * creates an organization, invites its people, and keeps the webhook it receives on. It
     * cannot remove, suspend or hand over an organization, so a leaked app secret adds
     * organizations and invitations and points events at the app's own origin, nothing more —
     * each one in the audit trail under the app's name.
     *
     * @var list<string>
     */
    public const array MACHINE_WRITES = ['organizations.create', 'invitations.send', 'invitations.resend', 'webhooks.create', 'webhooks.update', 'webhooks.delete', 'webhooks.resume'];

    /** Whether an app's own client-credentials token may carry $scope on the environment plane. */
    public static function machine(string $scope): bool
    {
        $known = self::resolve($scope);

        return (self::APP_SCOPES[$known]['machine'] ?? false) || in_array($known, self::MACHINE_SCOPES, true);
    }
}
