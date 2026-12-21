<?php

declare(strict_types=1);

/*
 * THE SIGN-IN GROUP — every page under resources/js/pages/auth/ that is drawn in the
 * sign-in layout, and the PHP that speaks on them: page titles, validation and flash
 * messages. One top-level section per page; shared wording lives in `common` and
 * `password_field`.
 *
 * English is the source of truth for which keys exist (`php artisan i18n:types` types
 * them for React; LangParityTest holds the other languages to the same set). This file
 * merges over the framework's own lang/en/auth.php, so `failed`, `password` and
 * `throttle` are reserved names here.
 */
return [
    'common' => [
        'email' => 'Email',
        'password' => 'Password',
        'new_password' => 'New password',
        'confirm_new_password' => 'Confirm new password',
        'sign_in' => 'Sign in',
        'back_to_sign_in' => 'Back to sign in',
        'check_your_inbox' => 'Check your inbox',
        'verify' => 'Verify',
        'cancel_and_sign_out' => 'Cancel and sign out',
        // Keep singular and plural forms separate for translated countdowns.
        'too_many_attempts' => 'Too many attempts. Try again in :count second.|Too many attempts. Try again in :count seconds.',
        'too_many_requests' => 'Too many requests. Try again in :count second.|Too many requests. Try again in :count seconds.',
        'could_not_process' => 'We could not process this request. Please try again later.',
        'code_incorrect' => 'That code is incorrect or has expired.',
    ],

    'password_field' => [
        'show' => 'Show password',
        'hide' => 'Hide password',
        // The live length check under a new password, and the placeholder that says the
        // same thing before anything is typed. The floor is always well above one.
        'policy' => 'At least :count characters',
    ],

    'login' => [
        'title' => 'Sign in',
        'purpose' => [
            'default' => 'Sign in to your account to continue.',
            'device' => 'Sign in to approve the device that is waiting.',
            'app' => 'Sign in to continue to :app.',
            'passkey' => 'Confirm it\'s you with your passkey or security key to continue.',
        ],
        'magic' => [
            'sent_to' => 'We sent a one-time sign-in link to :email.',
            'dev_note' => "Shown because email isn't configured in this environment.",
        ],
        'mandate' => [
            'heading' => ':organization requires single sign-on',
            'continue' => 'Continue to :organization',
            'no_provider' => 'No identity provider is connected for :organization yet, so there is nowhere to send you. Ask an administrator to finish setting up single sign-on.',
            // Stands in for the organization's name in the lines above, when the lookup
            // that names it comes back empty.
            'your_organization' => 'Your organization',
            /*
             * What the person had just proved when the mandate refused them — one per door
             * ({@see \App\Platform\Enums\RefusedFactor}). Each opens by confirming that
             * what they did worked, because it did.
             */
            'reasons' => [
                'password' => "Your password is correct — it is just not a way in here any more. Sign in through your organization's identity provider instead.",
                'magic_link' => "That sign-in link worked, and it has now been used up. Emailed links are not a way in here any more — sign in through your organization's identity provider instead.",
                'passkey' => "Your passkey worked. It is just not a way in here any more — sign in through your organization's identity provider instead.",
                'social' => 'That sign-in worked, but it is not the identity provider your organization has chosen. Sign in through theirs instead.',
                'invitation' => "Your invitation is accepted and you are a member now. Sign in through your organization's identity provider to get started.",
                'password_reset' => "Your new password is saved, but a password is not a way in here any more. Sign in through your organization's identity provider instead.",
            ],
        ],
        'use_different_email' => 'Use a different email',
        'continue' => 'Continue',
        'sso' => [
            'continue' => 'Continue with single sign-on',
            'or_password' => 'or use your password',
            'instead' => 'Continue with single sign-on instead',
        ],
        'forgot_password' => 'Forgot password?',
        'admin_link' => 'I\'m an administrator',
        'or' => 'or',
        'continue_with' => 'Continue with :provider',
        // The badge on the sign-in method this device used last, and what it means said in full
        // for a screen reader.
        'last_used' => 'Last used',
        'last_used_hint' => 'The way you signed in last time on this device.',
        'magic_link' => 'Email me a magic link',
        'passkey' => 'Sign in with a passkey',
        'passkey_unsupported' => 'This browser cannot use passkeys. Open this page in a browser that can, or on the device that holds your passkey.',
        // The short names on the sign-in page's method tiles; the sentences above stay their accessible names.
        'method' => [
            'magic_link' => 'Magic link',
            'passkey' => 'Passkey',
        ],
        'passkey_failed' => 'Passkey sign-in failed.',
        'new_organization' => 'New organization?',
        'create_one' => 'Create one',
        'no_account' => 'No account yet?',
        'create_account' => 'Create an account',
        'invalid_credentials' => 'The email address or password is incorrect.',
        // Answered by the passkey sign-in endpoint and shown under its button.
        'passkey_errors' => [
            'challenge_expired' => 'Sign-in challenge expired. Try again.',
            'not_registered' => 'That passkey is not registered.',
            'cloned' => 'This passkey may have been cloned and was rejected.',
            'unverified' => 'That passkey could not be verified.',
            'failed' => 'Something went wrong signing in.',
        ],
        // Answered by a passkey or magic-link door the environment has switched off.
        'method_off' => [
            'passkeys' => 'Passkeys are turned off here. Sign in another way.',
            'magic_link' => 'Emailed sign-in links are turned off here. Sign in another way.',
        ],
    ],

    'signup' => [
        'title' => 'Get started',
        'heading' => [
            'creates_idp' => 'Create your organization',
            'for_app' => 'Create your account',
            'default' => 'Create your organization',
        ],
        'lead' => [
            'creates_idp' => 'An organization for your company, and your own hosted identity provider — SSO, users and sign-in you fully control, live in a minute.',
            // `:name` is the app waiting for the sign-up, or the customer's own brand.
            'join' => 'Sign up for :name. You will be the owner of your team, and can invite people once you are in.',
            'default' => 'Set up Cbox ID for your team in under a minute.',
        ],
        'organization_label' => [
            'creates_idp' => 'Organization name',
            'for_app' => 'Team or company name',
            'default' => 'Organization name',
        ],
        'organization_placeholder' => 'Acme Inc.',
        'name_label' => 'Your name',
        'name_placeholder' => 'Dana Reeves',
        'email_label' => 'Work email',
        'breach_note' => 'Checked against known breaches.',
        'submit' => [
            'creates_idp' => 'Create organization',
            'for_app' => 'Create account and continue',
            'default' => 'Create organization',
        ],
        'have_account' => 'Already have an account?',
        'complete_verification' => 'Please complete the verification below, then submit again.',
        'sso_required' => 'Your organization requires signing in through SSO.',
        'account_exists' => 'An account with this email already exists.',
        // Shown at the sign-in door to somebody who reached a closed sign-up.
        'closed' => [
            'tenant' => 'You need an invitation to join. Ask the person who runs your team for one.',
            'invite_only' => 'Signups are invite-only. Ask an administrator for an invitation.',
            'closed' => 'Signups are currently closed.',
        ],
    ],

    'forgot_password' => [
        'title' => 'Reset password',
        'heading' => 'Reset your password',
        'lead' => "Enter your email and we'll send a reset link.",
        'sent_to' => 'If an account exists for :email, a reset link is on its way.',
        'submit' => 'Send reset link',
        'remembered' => 'Remembered it?',
        'throttled' => 'Too many attempts. Please wait a few minutes and try again.',
    ],

    'reset_password' => [
        'title' => 'Choose a new password',
        'lead' => 'Pick a strong password of at least :count characters.',
        'confirm_placeholder' => 'Re-enter your new password',
        'submit' => 'Reset password',
        'invalid_link' => 'This reset link is invalid or has expired. Request a new one.',
        'done' => 'Your password has been reset — sign in with your new password.',
    ],

    'change_password' => [
        'first_title' => 'Choose a password',
        'first_lead' => 'You joined with the link in your invitation. Choose a password so you can sign in again later.',
        'first_submit' => 'Save password',
        'title' => 'Choose a new password',
        'lead' => 'The password you signed in with was issued by an administrator. Choose one only you know before continuing.',
        'submit' => 'Update password',
        'mismatch' => 'The passwords do not match.',
    ],

    'mfa' => [
        'title' => 'Two-factor verification',
        'code' => [
            'lead' => 'Enter the 6-digit code from your authenticator app.',
            'label' => 'Authentication code',
            'switch' => 'Use a recovery code instead',
            'sms_switch' => 'Text me a code instead',
        ],
        'recovery' => [
            'lead' => 'Enter one of the recovery codes you saved when enabling two-factor.',
            'label' => 'Recovery code',
            'submit' => 'Verify recovery code',
            'switch' => 'Use your authenticator app instead',
            'invalid' => 'That recovery code is invalid or already used.',
            'back' => 'Use another method',
        ],
        'sms' => [
            'lead' => 'We\'ll text a code to the phone number on your account.',
            'send' => 'Text me a code',
            'sent' => 'We sent a code to :number. It expires in a few minutes.',
            'resend' => 'Send a new code',
            'label' => 'Code from the text message',
            'switch' => 'Use your authenticator app instead',
            'wait' => 'A code was sent recently. Wait a moment before asking for another.',
            'failed' => 'We couldn\'t send the text message. Try again in a moment, or use a recovery code.',
            'unavailable' => 'Text-message codes aren\'t available for this account.',
        ],
    ],

    'otp_step_up' => [
        'title' => 'Additional verification',
        'lead' => 'This sign-in looked unusual, so we emailed a one-time code to :email. Enter it to continue.',
        'signup_title' => 'Confirm your email address',
        'signup_lead' => 'To finish creating your account, enter the one-time code we emailed to :email.',
        'code_label' => 'Verification code',
        'resend' => "Didn't get it? Resend code",
        'resent' => 'We sent a new code to :email.',
        'too_many_codes' => 'Too many codes requested. Please wait a moment and try again.',
    ],

    'accounts' => [
        'title' => 'Switch account',
        'lead' => 'Everyone signed in on this device. Pick one, or sign in as someone else.',
        'active' => 'Active',
        'add' => 'Sign in as someone else',
    ],

    'signed_out' => [
        'title' => 'Signed out',
        'heading' => 'You\'re signed out',
        'lead' => 'You have been signed out on this device, including every console you opened from this sign-in. Sign in again to continue.',
        'deleted_title' => 'Account deleted',
        'deleted_heading' => 'Your account is deleted',
        'deleted_lead' => 'You\'re signed out, and every service you used it with has been told your account is gone.',
    ],

    'console_sign_in' => [
        'failed_heading' => 'We could not sign you in',
        'failed_lead' => 'Something went wrong on the way back from sign-in. Nothing was changed. Try again.',
        'not_set_up_lead' => 'Sign-in for this console is not set up yet. Ask whoever runs this installation.',
        'second_factor_lead' => 'Your account needs a second sign-in step, and this sign-in did not include one. Try again and complete it.',
        'step_up_heading' => 'We could not confirm it was you',
        'step_up_lead' => 'The action was not carried out. Go back to the console and try again.',
        'try_again' => 'Try again',
        'back_to_console' => 'Back to the console',
        'reference' => 'Reference: :reason',
        'done_heading' => 'Confirmed',
        'done_lead' => 'You can close this window and carry on where you were.',
        'not_confirmed_lead' => 'We could not confirm it was you. Close this window and try again.',
    ],

    'accept_invite' => [
        'title' => 'Accept invitation',
        'heading' => 'Accept your invitation',
        'lead_from' => ':inviter invited you to help run :organization as :role. You will sign in as :email.',
        'lead' => 'Set a password to help run :organization as :role. You will sign in as :email.',
        'organization_fallback' => 'the organization',
        'password_label' => 'Choose a password',
        'breach_note' => 'Checked against known breaches.',
        'submit' => 'Accept & sign in',
        'no_longer_valid' => 'This invitation is no longer valid. Try signing in.',
        'invalid' => 'That invitation is invalid or has expired.',
        'not_completed' => 'That invitation could not be completed.',
    ],

    'confirm_email' => [
        'title' => 'Confirm your email',
        'heading' => 'Confirm your email address',
        'lead' => 'You opened the confirmation link we sent. Confirm to finish verifying this address.',
        'action' => 'Confirm email address',
        'lead_for_app' => 'Confirm this address and you will continue to :app.',
        'action_for_app' => 'Confirm and continue to :app',
        'invalid' => 'That verification link is invalid or has expired.',
        'verified_sign_in' => 'Email verified — sign in to open your environment.',
        'verified' => 'Your email is verified — you can sign in.',
    ],

    'confirm_sign_in' => [
        'title' => 'Sign in',
        'heading' => 'Finish signing in',
        'lead' => 'You opened a sign-in link. Continue to sign in on this device.',
        'action' => 'Sign in',
        'note' => 'The link works once. If you did not ask to sign in, close this page — nothing happens until you press the button.',
        'invalid' => 'That sign-in link is invalid or has expired.',
    ],

    'first_run' => [
        'title' => 'Set up Cbox ID',
        'lead' => 'This deployment is empty. Claim it once, from the machine that runs it.',
        'unmigrated' => [
            'title' => "This deployment's database has no schema yet.",
            'body' => 'Run :migrate on the server (or :install, which migrates and installs in one step), then reload this page.',
        ],
        'misconfigured' => [
            'title' => 'This deployment is configured as multi-tenant but has no account host.',
            'body' => 'Set :console_host (where the console lives), or set :single_host for a single-host install — then reload this page. You can also run :install, which asks for both and writes them for you.',
        ],
        'token_notice' => [
            'title' => 'Where is the setup token?',
            'body' => 'Run :command on the server — on any instance of this deployment — and paste what it prints. Each run prints a fresh token, valid for an hour. It is never shown on this page.',
        ],
        'cli_hint' => 'Prefer the command line? :install does the same thing, and is the only path that can also choose and record the deployment shape.',
        'token_label' => 'Setup token',
        'token_placeholder' => 'Paste the token from the server',
        'name_label' => 'Your name',
        'name_placeholder' => 'Root Operator',
        'email_label' => 'Your email',
        'environment_label' => 'Name your first environment',
        'environment_hint' => 'An environment is the hard isolation boundary — its own users, keys and issuer.',
        // Both the field's placeholder and the name it starts out holding.
        'environment_default' => 'Production',
        'organization_label' => 'Organization name',
        'organization_hint' => 'This deployment is configured as multi-tenant, so the install also creates the first organization — the one that owns environments and billing.',
        'organization_placeholder' => 'Your company',
        'submit' => 'Install this deployment',
        'token_mismatch' => 'That setup token does not match this deployment’s, or it has expired. Print a fresh one with php artisan cbox-id:setup-token.',
    ],

    // Signed in, in no organization: accept an invitation or continue with a personal one.
    'no_organization' => [
        'title' => 'No organization',
        'heading' => 'You are not a member of any organization',
        'lead' => 'Accept an invitation, or continue with an organization of your own.',
        'signed_in_as' => 'Signed in as :account',
        'invitations' => 'Invitations for you',
        'invited_by' => 'Invited by :name',
        'accept' => 'Accept',
        'confirm_first' => 'Confirm your email address to see the invitations sent to it. We sent you a link when you signed up.',
        'personal' => 'Continue with a personal organization',
        'personal_hint' => 'An organization of your own, named after you. You can rename it and invite others later.',
        'sign_out' => 'Sign out',
        'invitation_invalid' => 'That invitation is no longer valid.',
    ],

    'join_organization' => [
        'title' => 'Join :organization',
        'heading' => 'Join :organization?',
        'lead' => 'You have been invited to join this organization. Accept to become a member and sign in.',
        'lead_app' => 'You have been invited to join this organization. Accept to become a member, and we will take you to :app.',
        'action' => 'Accept invitation',
        'note' => 'Not expecting this? Close this page — nothing happens unless you accept.',
        'facts' => [
            'organization' => 'Organization',
            'invited_by' => 'Invited by',
            'built_in_role' => 'Built-in role',
            'custom_roles' => 'Custom roles',
            'app_roles' => 'Roles in :app',
            'email' => 'Your email',
            'app' => 'App',
        ],
        'invalid' => 'That invitation is invalid or has expired.',
    ],

    // Why a social or single sign-on sign-in did not sign anybody in — shown on the page the
    // person lands on, on every host. `:provider` is the name of the button they pressed.
    'federation' => [
        'this_provider' => 'the identity provider',
        'expired' => 'That sign-in took too long or was already used. Please sign in again.',
        'rejected' => 'We could not verify that sign-in with :provider. Please try again, or contact your administrator.',
        'inactive' => 'Sign-in with :provider is not available here any more. Sign in another way, or ask your administrator to turn it back on.',
        'cancelled' => 'Sign-in with :provider was cancelled or did not finish. Please try again.',
        'unavailable' => ':provider cannot be reached right now. Please try again in a moment, or sign in another way.',
        'incomplete' => 'That sign-in response from :provider was incomplete. Start again from your identity provider.',
        'unverified' => ':provider has not confirmed that :email is yours, so we cannot link it to the account that uses that address. Sign in another way, then connect :provider under Account › Sign-in methods.',
        'already_linked' => 'That :provider account is already linked to a different account here.',
        'account_disabled' => 'This account has been deactivated. Contact your administrator.',
        'link_expired' => 'That request to link :provider has expired or was already used. Sign in with :provider again to start over.',
        'link_attempts_exhausted' => 'Too many wrong answers, so nothing was linked. Sign in with :provider again to start over.',
        'refused' => 'We could not process this sign-in. Please try again later.',
        'connect_session_changed' => 'You were signed out, or signed in as someone else, while connecting :provider, so nothing was linked. Sign in and try again.',
    ],

    // The link step: a provider vouched for an address that already has an account here.
    'link_account' => [
        'title' => 'Link your :provider account',
        'heading' => 'Link your :provider account to :email?',
        'lead' => 'You already have an account with this email address. Confirm it is yours and we will link :provider to it — then you can sign in with either.',
        'challenged' => 'This sign-in looks unusual, so we need a code instead of your password.',
        'totp_label' => 'Code from your authenticator app',
        'recovery_label' => 'Recovery code',
        'use_recovery' => 'Use a recovery code instead',
        'use_totp' => 'Use your authenticator app instead',
        'sms_label' => 'Code from the text message',
        'send_sms' => 'Text me a code',
        'use_sms' => 'Use a text message instead',
        'password_label' => 'Your password',
        'email_label' => 'Code from your email',
        'send_email' => 'Email me a code instead',
        'resend_email' => 'Send a new code',
        'use_password' => 'Use your password instead',
        'email_sent' => 'We sent a 6-digit code to :email.',
        'sms_sent' => 'We texted a code to :number.',
        'sms_failed' => 'We could not send a text message right now. Try again in a moment.',
        'submit' => 'Link and sign in',
        'cancel' => 'Don\'t link',
        'not_you' => 'Didn\'t just sign in with :provider? Choose Don\'t link — nothing changes on your account.',
        'wrong_password' => 'That password is not right.',
        'linked' => ':provider is now linked to your account. You can sign in with it from now on.',
        'cancelled' => 'Nothing was linked. Your account is exactly as it was.',
    ],

    'open_portal_setup' => [
        'title' => 'Admin setup',
        'heading' => 'Set up sign-in for your organization',
        'lead' => 'You were sent a setup link for your organization — single sign-on, directory sync, domains, log streams or a certificate renewal. Continue to open the setup screen.',
        'action' => 'Open setup',
        'note' => 'The link works once, and the setup session it opens expires. Open it when you are ready to finish.',
    ],

    'connected_services' => [
        'title' => 'Connected services',
        'heading' => 'Connected services',
        'lead' => 'Accounts at other services that you connected, so apps here can work with them on your behalf. You can disconnect one at any time.',
        'empty' => 'There are no services to connect yet.',
        'connected_as' => 'Connected as :account',
        'connected_label' => 'Connected',
        'not_connected' => 'Not connected',
        'needs_reauth' => 'Reconnect needed',
        'needs_reauth_hint' => ':provider no longer accepts this connection. Connect again to keep using it.',
        'access' => 'Access: :scopes',
        'connect' => 'Connect',
        'reconnect' => 'Reconnect',
        'disconnect' => 'Disconnect',
        'disconnect_title' => 'Disconnect :provider?',
        'disconnect_body' => 'Apps here will no longer be able to use your :provider account. Where :provider supports it, the access is withdrawn there too.',
        'cancel' => 'Cancel',
        'back' => 'Back to your account',
        'connected' => ':provider connected.',
        'cancelled' => 'You did not connect :provider.',
        'failed' => ':provider could not be connected. Please try again.',
        'disconnected' => ':provider disconnected.',
    ],

    'connect_service' => [
        'title' => 'Connect :provider',
        'heading' => 'Connect your :provider account',
        'lead' => 'You will be sent to :provider to sign in and approve access. Your :provider password is never shared with us.',
        'lead_app' => ':app wants to use your :provider account on your behalf. You will be sent to :provider to sign in and approve access.',
        'asks_for' => ':provider will ask you to allow:',
        'no_scopes' => ':provider will show you exactly what is shared before you approve.',
        'continue' => 'Continue to :provider',
        'cancel' => 'Cancel',
        'later' => 'You can disconnect at any time under Connected services in your account.',
    ],
];
