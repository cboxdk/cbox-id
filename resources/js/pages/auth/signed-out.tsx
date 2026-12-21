import { useTranslator } from '@/i18n';
import AuthLayout from '@/layouts/AuthLayout';
import type { PageProps } from '@/types';
import { Button } from '@/ui';

type Props = PageProps<{
    signInUrl: string;
    /** The person just deleted their account: say that, not merely "signed out". */
    accountDeleted: boolean;
    backToApp: { url: string; label: string } | null;
}>;

/**
 * WHERE EVERY SIGN-OUT LANDS — a page, not a door.
 *
 * Sending people to a sign-in door after signing out let an environment console's gate
 * hand them straight back in. This page does nothing by itself; Sign in is a plain link,
 * not an Inertia visit, because on an environment's host it leaves for the account host.
 *
 * Signed out from an app the environment knows, it also offers the way back to that app.
 */
export default function SignedOut({ signInUrl, accountDeleted, backToApp }: Props) {
    const { t } = useTranslator();

    return (
        <div className="w-full max-w-sm mx-auto">
            <h1 className="auth-title" data-test={accountDeleted ? 'account-deleted' : undefined}>
                {t(accountDeleted ? 'auth.signed_out.deleted_heading' : 'auth.signed_out.heading')}
            </h1>
            <p className="mt-2 text-sm" style={{ color: 'var(--muted-foreground)' }}>
                {t(accountDeleted ? 'auth.signed_out.deleted_lead' : 'auth.signed_out.lead')}
            </p>

            <Button asChild variant="primary" size="lg" className="mt-7 w-full">
                <a href={signInUrl}>{t('auth.common.sign_in')}</a>
            </Button>

            {/* Signed out from an app: its own home, on another origin, so a plain link. */}
            {backToApp !== null && (
                <Button asChild variant="secondary" size="lg" className="mt-3 w-full">
                    <a href={backToApp.url} data-test="signed-out-back-to-app">
                        {backToApp.label}
                    </a>
                </Button>
            )}
        </div>
    );
}

SignedOut.layout = (page: React.ReactNode) => <AuthLayout>{page}</AuthLayout>;
