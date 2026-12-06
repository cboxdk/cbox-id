import { useTranslator } from '@/i18n';
import { Link, useForm } from '@inertiajs/react';
import { Button, Field, Panel, Textarea } from '@/ui';

export interface PropertyDocument {
    namespace: string;
    version: number;
    /** The stored document, pretty-printed by the server so `{}` stays an object. */
    document: string;
    href: string;
}

/**
 * The person's document in each user-property namespace, each editable as JSON. Saving
 * sends the version the page read, so a change an app made since is refused instead of
 * overwritten; the server sets only the keys that changed and removes the ones deleted.
 */
export function UserProperties({
    documents,
    namespacesHref,
    active,
}: {
    documents: PropertyDocument[];
    namespacesHref: string;
    active: boolean;
}) {
    const { t } = useTranslator();

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <p
                    className="text-sm"
                    style={{ color: 'var(--muted-foreground)', maxWidth: '44rem' }}
                >
                    {t('console.user_properties_tab_description')}
                </p>
                <Button asChild size="sm">
                    <Link href={namespacesHref}>
                        {t('console.user_properties_manage_namespaces')}
                    </Link>
                </Button>
            </div>

            {!active && (
                <p className="text-sm" style={{ color: 'var(--muted-foreground)' }}>
                    {t('console.user_properties_user_inactive')}
                </p>
            )}

            {documents.map((document) => (
                // Keyed by version: a save comes back with the next one, and the editor
                // starts again from what is now stored.
                <PropertyEditor
                    key={`${document.namespace}:${document.version}`}
                    document={document}
                    disabled={!active}
                />
            ))}
        </div>
    );
}

function PropertyEditor({ document, disabled }: { document: PropertyDocument; disabled: boolean }) {
    const { t } = useTranslator();
    const form = useForm({
        document: document.document,
        version: document.version,
    });
    const lines = form.data.document.split('\n').length;

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                form.patch(document.href, { preserveScroll: true });
            }}
        >
            <Panel
                title={<span className="mono">{document.namespace}</span>}
                description={t('console.user_properties_version', {
                    version: String(document.version),
                })}
            >
                <Field
                    label={t('console.user_properties_document_label')}
                    error={form.errors.document ?? form.errors.version}
                >
                    <Textarea
                        name="document"
                        className="mono text-xs"
                        rows={Math.min(Math.max(lines, 3), 24)}
                        spellCheck={false}
                        disabled={disabled}
                        value={form.data.document}
                        onChange={(event) => form.setData('document', event.target.value)}
                    />
                </Field>
                <div className="mt-3 flex gap-2">
                    <Button
                        type="submit"
                        variant="primary"
                        size="sm"
                        loading={form.processing}
                        disabled={disabled || !form.isDirty}
                    >
                        {t('console.save_1509f561')}
                    </Button>
                    {form.isDirty && (
                        <Button size="sm" disabled={form.processing} onClick={() => form.reset()}>
                            {t('console.cancel_19766ed6')}
                        </Button>
                    )}
                </div>
            </Panel>
        </form>
    );
}
