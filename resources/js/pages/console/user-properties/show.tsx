import { useTranslator } from '@/i18n';
import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import type { HelpContent, PageProps } from '@/types';
import { Breadcrumb, Button, Checkbox, Field, Icon, Input, PageHeader, Panel, Select } from '@/ui';

interface App {
    /** The OAuth client id, as grants store it. */
    id: string;
    name: string;
}

interface Endpoint {
    id: string;
    url: string;
    events: string[];
}

interface WebhookGrant {
    endpoint: string;
    client: string;
}

type Props = PageProps<{
    help: HelpContent;
    namespace: {
        name: string;
        readers: string[];
        writers: string[];
        webhooks: WebhookGrant[];
        reserved: boolean;
    };
    apps: App[];
    endpoints: Endpoint[];
    indexHref: string;
    updateHref: string;
}>;

/**
 * One namespace's grants. Saving replaces all of them, as the API does, so the form always
 * sends the whole set. A writer is always a reader: ticking Write ticks Read, and unticking
 * Read unticks Write — the server refuses anything else.
 */
export default function UserPropertyNamespace({
    help,
    namespace,
    apps,
    endpoints,
    indexHref,
    updateHref,
}: Props) {
    const { t, rich } = useTranslator();
    const [term, setTerm] = useState('');
    const form = useForm({
        readers: namespace.readers,
        writers: namespace.writers,
        // Each row keeps a key of its own for React; the server reads only the pair.
        webhooks: namespace.webhooks.map((row) => ({ ...row, key: crypto.randomUUID() })),
    });
    const { readers, writers, webhooks } = form.data;

    // A grant can name an app this environment no longer has; it stays listed, by id, so
    // saving does not drop it without anyone seeing it go.
    const known = new Set(apps.map((app) => app.id));
    const listed: App[] = [
        ...apps,
        ...[...namespace.readers, ...namespace.writers]
            .filter((id, index, all) => !known.has(id) && all.indexOf(id) === index)
            .map((id) => ({ id, name: t('console.user_properties_unknown_app') })),
    ];
    const needle = term.trim().toLowerCase();
    const shown = listed.filter(
        (app) =>
            needle === '' ||
            app.name.toLowerCase().includes(needle) ||
            app.id.toLowerCase().includes(needle),
    );
    const nameOf = (id: string) => listed.find((app) => app.id === id)?.name ?? id;

    const setRead = (id: string, on: boolean) => {
        form.setData((data) => ({
            ...data,
            readers: on ? [...data.readers, id] : data.readers.filter((r) => r !== id),
            writers: on ? data.writers : data.writers.filter((w) => w !== id),
            // An endpoint reads as a reader app; one whose app stops reading goes with it.
            webhooks: on ? data.webhooks : data.webhooks.filter((w) => w.client !== id),
        }));
    };

    const setWrite = (id: string, on: boolean) => {
        form.setData((data) => ({
            ...data,
            readers: on && !data.readers.includes(id) ? [...data.readers, id] : data.readers,
            writers: on ? [...data.writers, id] : data.writers.filter((w) => w !== id),
        }));
    };

    const setWebhook = (index: number, change: Partial<WebhookGrant>) => {
        form.setData(
            'webhooks',
            webhooks.map((row, i) => (i === index ? { ...row, ...change } : row)),
        );
    };

    return (
        <>
            <Breadcrumb href={indexHref} label={t('console.user_properties_9a52f445')} />

            <div className="mt-2">
                <PageHeader
                    help={help}
                    description={t('console.user_properties_show_description')}
                />
            </div>

            {namespace.reserved && (
                <p className="mt-4 text-sm" style={{ color: 'var(--muted-foreground)' }}>
                    {t('console.user_properties_reserved')}
                </p>
            )}

            <form
                className="mt-6 space-y-6"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.put(updateHref, { preserveScroll: true });
                }}
            >
                <Panel
                    title={t('console.user_properties_apps')}
                    description={t('console.user_properties_apps_description')}
                    flush
                >
                    <div className="p-4" style={{ borderBottom: '1px solid var(--border)' }}>
                        <Input
                            type="search"
                            style={{ maxWidth: '24rem' }}
                            placeholder={t('console.user_properties_search_apps')}
                            aria-label={t('console.user_properties_search_apps')}
                            value={term}
                            onChange={(event) => setTerm(event.target.value)}
                        />
                        {/* SC 4.1.3: the list narrows as somebody types; the count says so. */}
                        <output className="sr-only">
                            {rich('console.search_results_found', { count: shown.length })}
                        </output>
                        {(form.errors.readers ?? form.errors.writers) !== undefined && (
                            <p className="field-error mt-2" role="alert">
                                {form.errors.readers ?? form.errors.writers}
                            </p>
                        )}
                    </div>

                    {listed.length === 0 ? (
                        <p className="p-4 text-sm" style={{ color: 'var(--muted-foreground)' }}>
                            {t('console.user_properties_no_apps')}
                        </p>
                    ) : (
                        <ul>
                            {shown.map((app, index) => (
                                <li
                                    key={app.id}
                                    className="flex flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3"
                                    style={
                                        index < shown.length - 1
                                            ? { borderBottom: '1px solid var(--border)' }
                                            : undefined
                                    }
                                >
                                    <div className="min-w-0 flex-1" style={{ minWidth: '12rem' }}>
                                        <p className="text-sm font-medium break-words">
                                            {app.name}
                                        </p>
                                        <p
                                            className="mt-0.5 text-xs mono break-all"
                                            style={{ color: 'var(--faint)' }}
                                        >
                                            {app.id}
                                        </p>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-6">
                                        <Checkbox
                                            checked={readers.includes(app.id)}
                                            onCheckedChange={(on) => setRead(app.id, on)}
                                            label={
                                                <>
                                                    {t('console.user_properties_read')}
                                                    <span className="sr-only"> {app.name}</span>
                                                </>
                                            }
                                        />
                                        <Checkbox
                                            checked={writers.includes(app.id)}
                                            onCheckedChange={(on) => setWrite(app.id, on)}
                                            label={
                                                <>
                                                    {t('console.user_properties_write')}
                                                    <span className="sr-only"> {app.name}</span>
                                                </>
                                            }
                                        />
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>

                <Panel
                    title={t('console.user_properties_webhooks')}
                    description={t('console.user_properties_webhooks_description')}
                >
                    <div className="space-y-4">
                        {webhooks.length === 0 && (
                            <p className="text-sm" style={{ color: 'var(--muted-foreground)' }}>
                                {endpoints.length === 0
                                    ? t('console.user_properties_no_endpoints')
                                    : t('console.user_properties_no_webhooks')}
                            </p>
                        )}

                        {webhooks.map((row, index) => (
                            <div key={row.key} className="flex flex-wrap items-end gap-3">
                                <div className="min-w-0 flex-[2_1_16rem]">
                                    <Field label={t('console.user_properties_endpoint')}>
                                        <Select
                                            value={row.endpoint === '' ? undefined : row.endpoint}
                                            onValueChange={(endpoint) =>
                                                setWebhook(index, { endpoint })
                                            }
                                            placeholder={t(
                                                'console.user_properties_choose_endpoint',
                                            )}
                                            options={[
                                                ...endpoints.map((endpoint) => ({
                                                    value: endpoint.id,
                                                    label: endpoint.url,
                                                    hint:
                                                        endpoint.events.length > 0
                                                            ? endpoint.events.join(', ')
                                                            : undefined,
                                                })),
                                                ...(row.endpoint !== '' &&
                                                !endpoints.some((e) => e.id === row.endpoint)
                                                    ? [{ value: row.endpoint, label: row.endpoint }]
                                                    : []),
                                            ]}
                                        />
                                    </Field>
                                </div>
                                <div className="min-w-0 flex-[1_1_12rem]">
                                    <Field label={t('console.user_properties_as_app')}>
                                        <Select
                                            value={row.client === '' ? undefined : row.client}
                                            onValueChange={(client) =>
                                                setWebhook(index, { client })
                                            }
                                            placeholder={t('console.user_properties_choose_reader')}
                                            options={readers.map((id) => ({
                                                value: id,
                                                label: nameOf(id),
                                            }))}
                                        />
                                    </Field>
                                </div>
                                <Button
                                    variant="ghost"
                                    aria-label={t('console.user_properties_remove_webhook')}
                                    onClick={() =>
                                        form.setData(
                                            'webhooks',
                                            webhooks.filter((_, i) => i !== index),
                                        )
                                    }
                                >
                                    <Icon name="trash" className="w-4 h-4" />
                                </Button>
                            </div>
                        ))}

                        {form.errors.webhooks !== undefined && (
                            <p className="field-error" role="alert">
                                {form.errors.webhooks}
                            </p>
                        )}

                        {endpoints.length > 0 && (
                            <Button
                                size="sm"
                                disabled={readers.length === 0}
                                onClick={() =>
                                    form.setData('webhooks', [
                                        ...webhooks,
                                        {
                                            endpoint: '',
                                            client: readers[0] ?? '',
                                            key: crypto.randomUUID(),
                                        },
                                    ])
                                }
                            >
                                <Icon name="plus" className="w-4 h-4" />
                                {t('console.user_properties_add_webhook')}
                            </Button>
                        )}
                    </div>
                </Panel>

                <div className="flex items-center gap-2">
                    <Button
                        type="submit"
                        variant="primary"
                        loading={form.processing}
                        disabled={!form.isDirty}
                    >
                        {t('console.user_properties_save_grants')}
                    </Button>
                    <Button asChild>
                        <Link href={indexHref}>{t('console.cancel_19766ed6')}</Link>
                    </Button>
                </div>
            </form>
        </>
    );
}

UserPropertyNamespace.layout = (page: React.ReactNode) => <ConsoleLayout>{page}</ConsoleLayout>;
