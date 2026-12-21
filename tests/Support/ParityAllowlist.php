<?php

declare(strict_types=1);

namespace Tests\Support;

use Tests\Feature\Actions\ActionParityTest;

/**
 * Console writes that are not an action: the deliberate UI-only ones, each with the reason
 * it stays one, and the debt the parity test holds to a number that only goes down
 * ({@see ActionParityTest}).
 *
 * Kept in kinds, because only the last is debt:
 *
 *  - CEREMONIES a person performs in a browser: signing in, a second factor, consenting,
 *    accepting an invitation, confirming a password, registering a passkey. They are UI by
 *    nature; an API for them would be an API for impersonating the person.
 *  - The ADMIN PORTAL's own steps, taken by a customer's IT admin holding a one-time link.
 *    What a machine needs there is the LINK, which is an action of its own.
 *  - FILE DOWNLOADS: a POST that streams a file to the browser. The data behind it is a
 *    read; the request shape is the browser's.
 *  - UI PREFERENCES: what the console remembers about how a person looks at it — a
 *    dismissed checklist, the console or organization they are viewing. Nothing changes
 *    for anyone else.
 *  - VENDOR UI from a package (the queue monitor's dashboard), with its own routes.
 *  - PENDING: real management writes with no action yet. Every one is something an agent
 *    cannot do. Moving one into an action removed it from this list — and the list is now
 *    empty, held there by the parity test.
 */
final class ParityAllowlist
{
    /** The most PENDING entries there may be: none — the debt is paid, and stays paid. */
    public const int BASELINE = 0;

    /** @return list<string> */
    public static function ceremonies(): array
    {
        return [
            // Payment-provider consent/3DS requires this browser's pending setup state.
            // Account and stored-card management remain Workspace actions.
            'orgs.settings.billing.setup',
            'orgs.settings.billing.complete',
            // Project checkout binds its short-lived economic quote and confirmation
            // to this authenticated browser, actor and explicitly named workspace.
            'orgs.settings.billing.preview',
            'orgs.settings.billing.confirm',
            // Connecting a third-party account (Pipes): the person consents at the provider
            // in THIS browser, which carries the flow's state and PKCE verifier. A REST call
            // has no browser to send to GitHub.
            'account.pipes.authorize',
            // Turning on a second factor: the authenticator itself has to take part.
            'account.mfa.confirm',
            'account.mfa.enrol',
            // New recovery codes are shown once, to the person, behind a fresh password.
            'account.mfa.recovery-codes',
            // Adding a phone number as a second factor: the phone itself has to receive the
            // code that proves it. (Removing it is `account.mfa.sms.remove`.)
            'account.mfa.sms.confirm',
            'account.mfa.sms.enrol',
            // A password is only ever typed by its owner.
            'account.password.update',
            // Deleting your own account: behind a fresh sign-in in this browser, which a
            // token cannot give, and irreversible. As a scope, a leaked app token could erase
            // the person; apps send them to `/settings/delete-account` instead.
            'account.delete.destroy',
            // The person's own answer to an agent asking to act as them (CIBA): approving IS
            // their consent, and the redeemed token is minted for them — so only they give it,
            // on their device or this page. An administrator's denial is `approvals.deny`.
            'approvals.approve',
            'approvals.deny',
            // The reviewer's own phone-verification ceremony: fixed subject/client, no
            // caller-supplied authority, and the polling secret is discarded. Machine
            // clients already initiate real CIBA through the OAuth backchannel endpoint;
            // this browser exercise deliberately cannot obtain an access token.
            'account.authenticator.review.send',
            // The device-authorization flow (RFC 8628): the person types the code they were shown.
            'device.approve',
            'device.deny',
            'device.lookup',
            // …and the emailed code a Radar challenge on that approval asks for.
            'device.verify',
            // A person answering an agent's held action — the same consent their phone
            // gives. As an action, a credential could approve its own held requests.
            'environment.approvals.actions.approve',
            'environment.approvals.actions.deny',
            // A fresh password before a sensitive change, on either console.
            'environment.sudo.confirm',
            // An environment administrator stepping into a person's own BROWSER session — the
            // session is swapped under this browser, and a REST call has no browser to swap.
            // An agent that must act as a customer's user starts a support session
            // (`support_sessions.start`) for a named staff member instead.
            'environment.impersonate',
            // The console's "sign in to <app> as <user>" hands THIS browser to the app with a
            // one-time handoff only the same administrator's browser can redeem. The machine
            // twin is `support_sessions.start`, which names a staff member as the actor.
            'environment.users.support-sessions.store',
            'sudo.confirm',
            // The operator plane's step-up: a passkey asserted in this browser, for this origin.
            'operator.sudo.options',
            'operator.sudo.confirm',
            // Stepping into somebody's session for support, and back out: a browser session by
            // definition, never a credential an API could hand out.
            'impersonation.exit',
            'platform.impersonate',
            // The first sign-in of a fresh install claims it as its operator.
            'first-run.claim',
            // The hosted sign-in for frontend apps: a person proving who they are.
            'frontend.sign-in',
            'frontend.sign-in.factor',
            'frontend.sign-in.factor.sms',
            'frontend.sign-in.passkey',
            'frontend.sign-in.passkey.options',
            'frontend.sign-up',
            // Accepting an invitation is the invitee's own act, proved by the link they hold.
            'invitation.accept.store',
            'organization.invite.accept.store',
            // Signing in, and every step of it.
            'login.attempt',
            'login.identify',
            // The link step: a provider vouched for an address that already has an account,
            // and the person proves that account is theirs before the identity is linked.
            'login.link.cancel',
            'login.link.code',
            'login.link.verify',
            'login.magic-link',
            'login.step-up.resend',
            'login.step-up.verify',
            'logout',
            'magic.redeem.store',
            'mfa.recover',
            'mfa.sms.send',
            'mfa.sms.verify',
            'mfa.verify',
            'passkeys.login',
            'passkeys.login.options',
            'sso.saml.acs',
            // OAuth consent: the person granting an app access to themselves.
            'oauth.authorize.approve',
            'oauth.authorize.deny',
            'oauth.authorize.organization.choose',
            'oauth.authorize.organization.store',
            // Registering a passkey: the authenticator signs a challenge in the browser.
            'passkeys.register',
            'passkeys.register.options',
            // Opening the step-up window before the Authenticator enrolment code is shown:
            // it changes nothing — the phone's own sign-in and scan are the ceremony.
            'devices.mine.enrolment',
            // …and the break-glass link on which a named operator enrols one. The link is
            // issued at the command line (`cbox-id:operator:passkey-link`); the ceremony is
            // the authenticator's.
            'login.direct.passkey.options',
            'login.direct.passkey.register',
            // A forced password change, forgot-password and reset: typed by the owner.
            'password.change.update',
            'password.email',
            'password.update',
            // The customer's IT admin entering and finishing the hosted admin portal.
            'portal.enter.store',
            'portal.finish',
            // An OWNER closing their own organization from inside it, behind a fresh password
            // and the organization's name typed out, then landed somewhere they still belong.
            // The environment's authority archives one with `organizations.delete`.
            'settings.organization.destroy',
            // …and its v2 address, a 308 to it while an old tab still has the form open.
            'legacy.settings.organization.destroy',
            // Creating an account for yourself.
            'signup.register',
            // The product's signup ceremony: found/select your own team in this browser
            // and redeem the invitation kept in its session. No management of another person.
            'product-signup.team',
            'product-signup.admit',
            // The realm's "no organization" screen: a signed-in person accepts an invitation
            // sent to them, or continues with a personal organization of their own, and goes
            // on to the app that was waiting. Their own act, in the browser that was signing in.
            'organization.required.accept',
            'organization.required.personal',
            // The same acceptance from the person's own security page, for an invitation
            // waiting for their confirmed address while they already belong somewhere.
            'account.invitations.accept',
            // Proving an email address is yours, with the link sent to it.
            'verification.verify.store',
        ];
    }

    /** @return list<string> */
    public static function adminPortal(): array
    {
        return [
            // The portal's hosted steps, under a one-time link. The link is an action, and so is
            // every step: each runs the console's own action as the portal session's principal
            // (PortalPrincipal), which a console route cannot claim — it is not the console's.
            'portal.certificates.activate',
            'portal.certificates.stage',
            'portal.connections.activate',
            'portal.connections.metadata',
            'portal.connections.store',
            'portal.connections.update',
            'portal.directories.rotate',
            'portal.directories.store',
            'portal.domains.destroy',
            'portal.domains.store',
            'portal.domains.verify',
            'portal.hris.store',
            'portal.hris.sync',
            'portal.log-streams.destroy',
            'portal.log-streams.store',
            'portal.log-streams.test',
        ];
    }

    /** @return list<string> */
    public static function fileDownloads(): array
    {
        return [
            // A subject's data export (GDPR art. 15/20), streamed to the browser as a JSON
            // file and recorded as `compliance.subject_export`.
            'compliance.data-exports.download',
            'environment.compliance.data-exports.download',
            'environment.organizations.compliance.data-exports.download',
        ];
    }

    /** @return list<string> */
    public static function uiPreferences(): array
    {
        return [
            // Which signed-in account this browser shows.
            'accounts.switch',
            // Hiding the dashboard's setup checklist, and the guided first run.
            'dashboard.checklist.dismiss',
            'get-started.dismiss',
            'environment.get-started.dismiss',
            'environment.get-started.restore',
            // Which organization the environment console is looking at.
            // The hosted pages' language picker: a cookie for the next render, nothing more.
            'locale.update',
            // The signed-in person's display language, on each console plane.
            'console.locale.update',
            'environment.locale.update',
            'platform.locale.update',
            // The signed-in person's favourite apps in Switch app (their shared `app_switcher`).
            'apps.favorites.update',
            // The shared shell's own preferences (theme, pinned rail, Help open) and marking
            // its bell read: the signed-in person's chrome, not a management write.
            'console.shell.preferences',
            'console.shell.notifications.read',
            // Which organization the console is looking at: a redirect to the same page in
            // another `/orgs/{org}`. The API names its organization instead.
            'orgs.switch',
            // …and its v2 address, kept for a page an old tab still has open.
            'organization.switch',
            // Which environment the operator's console is pointed at — from the switcher, or
            // from a workspace's own page. The operator API names its environment instead.
            'platform.environment.switch',
            'platform.orgs.open',
            'platform.orgs.target',
        ];
    }

    /** @return list<string> */
    public static function vendorUi(): array
    {
        return [
            // cboxdk/laravel-queue-monitor's own dashboard, behind the operator gate.
            'queue-monitor.dashboard.batch.delete',
            'queue-monitor.dashboard.batch.replay',
            'queue-monitor.dashboard.job.destroy',
            'queue-monitor.dashboard.job.replay',
            'queue-monitor.dashboard.stuck-jobs.resolve',
            'queue-monitor.dashboard.stuck-jobs.resolve-all',
            // cboxdk/laravel-console-kit's header "New …": the levels run the same actions the
            // Projects page runs (CreateProject, CreateEnvironment) or the self-serve
            // organization create, so the write is an action behind the vendor route.
            'console.shell.context.create',
        ];
    }

    /**
     * CLOSED: every management write the console makes is an action. A new console write is
     * an action from its first commit, or — only if it is one of the kinds above — listed
     * there with its reason.
     *
     * @return list<string>
     */
    public static function pending(): array
    {
        return [];
    }

    /** @return list<string> */
    public static function all(): array
    {
        return [...self::ceremonies(), ...self::adminPortal(), ...self::fileDownloads(), ...self::uiPreferences(), ...self::vendorUi(), ...self::pending()];
    }
}
