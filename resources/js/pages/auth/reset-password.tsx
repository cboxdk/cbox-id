import { Link, useForm } from '@inertiajs/react';
import { useTranslator } from '@/i18n';
import AuthLayout, { AuthCardFoot } from '@/layouts/AuthLayout';
import type { PageProps } from '@/types';
import { Button, PasswordField, PasswordManagerIdentity } from '@/ui';
import { login } from '@routes';
import { update } from '@routes/password';

type Props = PageProps<{
    token: string;
    /**
     * The app the reset was asked for from, as the mailed link names it (a client id), or
     * null. Posted back with the form; the server looks it up, this page shows nothing of it.
     */
    forApp: string | null;
}>;

/**
 * SETTING A NEW PASSWORD FROM A RESET LINK.
 *
 * The page never resolves the token to a person, and does not display who it is for.
 * That is not an omission — a page that greets you by name is an account-existence
 * oracle for anybody holding a guessed token.
 */
export default function ResetPassword({ token, forApp }: Props) {
    const { t } = useTranslator();
    const form = useForm({
        token,
        app: forApp,
        password: '',
        password_confirmation: '',
    });

    return (
        <>
            <h1 className="auth-title">{t('auth.reset_password.title')}</h1>
            <p className="mt-2 text-sm" style={{ color: 'var(--muted-foreground)' }}>
                {t('auth.reset_password.lead', { count: 12 })}
            </p>

            <form
                className="mt-7 space-y-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(update.url());
                }}
            >
                <PasswordManagerIdentity />

                <PasswordField
                    label={t('auth.common.new_password')}
                    name="password"
                    autoComplete="new-password"
                    placeholder={t('auth.password_field.policy', { count: 12 })}
                    policy
                    policyLabel={t('auth.password_field.policy', { count: 12 })}
                    showLabel={t('auth.password_field.show')}
                    hideLabel={t('auth.password_field.hide')}
                    error={form.errors.password}
                    value={form.data.password}
                    onChange={(event) => {
                        form.setData('password', event.target.value);
                        form.clearErrors('password');
                    }}
                />

                <PasswordField
                    label={t('auth.common.confirm_new_password')}
                    name="password_confirmation"
                    autoComplete="new-password"
                    placeholder={t('auth.reset_password.confirm_placeholder')}
                    showLabel={t('auth.password_field.show')}
                    hideLabel={t('auth.password_field.hide')}
                    error={form.errors.password_confirmation}
                    value={form.data.password_confirmation}
                    onChange={(event) => {
                        form.setData('password_confirmation', event.target.value);
                        form.clearErrors('password_confirmation');
                    }}
                />

                <Button
                    type="submit"
                    variant="primary"
                    size="lg"
                    className="w-full"
                    loading={form.processing}
                >
                    {t('auth.reset_password.submit')}
                </Button>
            </form>

            <AuthCardFoot>
                <p>
                    <Link href={login.url()} className="auth-link">
                        {t('auth.common.back_to_sign_in')}
                    </Link>
                </p>
            </AuthCardFoot>
        </>
    );
}

ResetPassword.layout = (page: React.ReactNode) => <AuthLayout>{page}</AuthLayout>;
