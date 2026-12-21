import { initialsOf } from '@cboxdk/cbox-ui';
import { Link, useForm } from '@inertiajs/react';
import { SettingRow } from '@/chrome/AccountRows';
import { useTranslator } from '@/i18n';
import AccountLayout from '@/layouts/AccountLayout';
import type { PageProps } from '@/types';
import { Button, Checkbox, Icon, PageHeader, Panel, Pill, type PillTone } from '@/ui';

/** What deleting the account does to one organization the person belongs to. */
type Outcome = 'close' | 'leave' | 'close_shared' | 'managed';

type Props = PageProps<{
    email: string | null;
    /** What the person signs in with: "Cbox ID", or a customer's own name on theirs. */
    product: string;
    organizations: { id: string; name: string; outcome: Outcome }[];
    /** An organization owns products and has to be closed in its own console first. */
    blocked: boolean;
    destroyUrl: string;
    securityUrl: string;
}>;

const TONE: Record<Outcome, PillTone> = {
    close: 'destructive',
    leave: 'neutral',
    close_shared: 'destructive',
    managed: 'warning',
};

const PILL = {
    close: 'console.account_delete_pill_close',
    leave: 'console.account_delete_pill_leave',
    close_shared: 'console.account_delete_pill_close_shared',
    managed: 'console.account_delete_pill_managed',
} as const satisfies Record<Outcome, string>;

const OUTCOME = {
    close: 'console.account_delete_outcome_close',
    leave: 'console.account_delete_outcome_leave',
    close_shared: 'console.account_delete_outcome_close_shared',
    managed: 'console.account_delete_outcome_managed',
} as const satisfies Record<Outcome, string>;

/**
 * DELETE MY ACCOUNT — the page apps open for in-app account deletion.
 *
 * Everything that happens is said before the button: access ends everywhere, the data
 * goes, and what becomes of each organization, including the ones that close for everybody
 * in them. When an organization owns products it is closed from its own console first: the
 * page says so on its row and the button is not offered; the server asks again when the
 * delete arrives.
 *
 * The button is behind the ticked box here and a fresh sign-in on the route, which the
 * page meets as the in-place "Confirm it's you" dialog.
 */
export default function DeleteAccount({
    email,
    product,
    organizations,
    blocked,
    destroyUrl,
    securityUrl,
}: Props) {
    const { t: tc } = useTranslator();
    const form = useForm({ confirmed: false });
    const errors = form.errors as Record<string, string | undefined>;

    return (
        <div className="space-y-6" data-test="account-delete">
            <PageHeader description={tc('console.account_delete_description', { product })} />

            <Panel title={tc('console.account_delete_what_happens')}>
                <ul className="space-y-3 text-sm">
                    <li className="flex gap-3">
                        <Icon name="logout" className="w-4 h-4 mt-0.5 shrink-0" />
                        <span>{tc('console.account_delete_everywhere', { product })}</span>
                    </li>
                    <li className="flex gap-3">
                        <Icon name="trash" className="w-4 h-4 mt-0.5 shrink-0" />
                        <span>{tc('console.account_delete_data')}</span>
                    </li>
                    <li className="flex gap-3">
                        <Icon name="warning" className="w-4 h-4 mt-0.5 shrink-0" />
                        <span>{tc('console.account_delete_permanent', { product })}</span>
                    </li>
                </ul>
            </Panel>

            {organizations.length > 0 && (
                <Panel
                    title={tc('console.account_delete_organizations')}
                    description={tc('console.account_delete_organizations_description')}
                    data-test="account-delete-organizations"
                    flush
                >
                    <ul className="acct-list">
                        {organizations.map((organization) => (
                            <SettingRow
                                key={organization.id}
                                mark={
                                    <span className="acct-org-chip">
                                        {initialsOf(organization.name)}
                                    </span>
                                }
                                title={organization.name}
                                badge={
                                    <Pill tone={TONE[organization.outcome]} dot={false}>
                                        {tc(PILL[organization.outcome])}
                                    </Pill>
                                }
                                meta={tc(OUTCOME[organization.outcome], { product })}
                            />
                        ))}
                    </ul>
                </Panel>
            )}

            <Panel title={tc('console.account_delete_title')}>
                {blocked ? (
                    <p className="acct-notice" data-test="account-delete-blocked">
                        <Icon name="info" className="w-4 h-4 shrink-0" />
                        <span>{tc('console.account_delete_blocked')}</span>
                    </p>
                ) : (
                    <form
                        className="space-y-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.delete(destroyUrl, { preserveScroll: true });
                        }}
                    >
                        <Checkbox
                            name="confirmed"
                            checked={form.data.confirmed}
                            onCheckedChange={(checked) => form.setData('confirmed', checked)}
                            label={tc('console.account_delete_confirm', { product })}
                            hint={email !== null ? email : undefined}
                        />
                        {(errors.confirmed ?? errors.account) !== undefined && (
                            <p className="field-error" role="alert">
                                {errors.confirmed ?? errors.account}
                            </p>
                        )}
                        <p className="acct-hint">{tc('console.account_delete_reauth')}</p>
                        <div className="flex flex-wrap gap-3">
                            <Button
                                type="submit"
                                variant="danger"
                                disabled={!form.data.confirmed}
                                loading={form.processing}
                            >
                                {tc('console.account_delete_button')}
                            </Button>
                            <Button asChild variant="secondary">
                                <Link href={securityUrl}>{tc('console.account_delete_keep')}</Link>
                            </Button>
                        </div>
                    </form>
                )}
            </Panel>
        </div>
    );
}

DeleteAccount.layout = (page: React.ReactNode) => <AccountLayout>{page}</AccountLayout>;
