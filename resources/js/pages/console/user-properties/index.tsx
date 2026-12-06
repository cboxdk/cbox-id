import { useTranslator } from '@/i18n';
import { Link, useForm } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import type { HelpContent, PageProps } from '@/types';
import { Badge, Button, EmptyState, Field, Icon, Input, PageHeader, Panel } from '@/ui';

interface NamespaceRow {
    name: string;
    /** The reader apps, by name (or id, when the app is gone). */
    readers: string[];
    writers: number;
    webhooks: number;
    href: string;
}

type Props = PageProps<{
    help: HelpContent;
    namespaces: NamespaceRow[];
    storeHref: string;
}>;

export default function UserPropertyNamespaces({ help, namespaces, storeHref }: Props) {
    const { t } = useTranslator();
    const form = useForm({ name: '' });

    return (
        <>
            <PageHeader help={help} description={t('console.user_properties_index_description')} />

            <div
                className="mt-6 rounded-xl border overflow-hidden"
                style={{ borderColor: 'var(--border)' }}
            >
                {namespaces.length === 0 ? (
                    <EmptyState
                        icon="layers"
                        equivalent="user_property_namespaces.configure"
                        help={help}
                        title={t('console.user_properties_none_title')}
                        description={t('console.user_properties_none_description')}
                    />
                ) : (
                    namespaces.map((namespace, index) => (
                        <Link
                            key={namespace.name}
                            href={namespace.href}
                            className="flex items-center gap-3 p-4 transition-colors hover:bg-[var(--surface-2)]"
                            style={
                                index < namespaces.length - 1
                                    ? { borderBottom: '1px solid var(--border)' }
                                    : undefined
                            }
                        >
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-medium mono break-all">
                                    {namespace.name}
                                </p>
                                <p
                                    className="mt-1 text-xs break-words"
                                    style={{ color: 'var(--muted-foreground)' }}
                                >
                                    {namespace.readers.length === 0
                                        ? t('console.user_properties_no_readers')
                                        : namespace.readers.join(', ')}
                                </p>
                            </div>
                            <div className="flex shrink-0 flex-wrap justify-end gap-1.5">
                                <Badge>
                                    {t('console.user_properties_readers')}{' '}
                                    {namespace.readers.length}
                                </Badge>
                                <Badge>
                                    {t('console.user_properties_writers')} {namespace.writers}
                                </Badge>
                                <Badge>
                                    {t('console.user_properties_webhooks')} {namespace.webhooks}
                                </Badge>
                            </div>
                            <Icon
                                name="chevron"
                                className="w-4 h-4 shrink-0"
                                style={{ color: 'var(--faint)', transform: 'rotate(-90deg)' }}
                            />
                        </Link>
                    ))
                )}
            </div>

            <form
                className="mt-6"
                style={{ maxWidth: '40rem' }}
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(storeHref);
                }}
            >
                <Panel title={t('console.user_properties_create')}>
                    <Field
                        label={t('console.name_dcd1d522')}
                        hint={t('console.user_properties_name_hint')}
                        error={form.errors.name}
                    >
                        <Input
                            name="name"
                            className="mono"
                            placeholder="app_switcher"
                            maxLength={64}
                            pattern="[a-z][a-z0-9_\-]{0,63}"
                            required
                            value={form.data.name}
                            onChange={(event) => form.setData('name', event.target.value)}
                        />
                    </Field>
                    <div className="mt-4">
                        <Button type="submit" variant="primary" loading={form.processing}>
                            {t('console.user_properties_create')}
                        </Button>
                    </div>
                </Panel>
            </form>
        </>
    );
}

UserPropertyNamespaces.layout = (page: React.ReactNode) => <ConsoleLayout>{page}</ConsoleLayout>;
