import { router, useForm } from '@inertiajs/react';
import { Plus, Trash2, type LucideIcon } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import FleetLayout from './fleet-layout';
import { Button, Card, EmptyState, Field, Input, Table, Td } from './ui';

export interface DirField {
    name: string;
    label: string;
    type?: string;
    required?: boolean;
    placeholder?: string;
}

export interface DirColumn<T> {
    head: string;
    cell: (row: T) => ReactNode;
}

/** Shared list + "add new" page used by trucks, drivers and clients. */
export default function Directory<T extends { id: number }>({
    title,
    subtitle,
    icon,
    baseUrl,
    items,
    fields,
    columns,
    emptyText,
}: {
    title: string;
    subtitle: string;
    icon: LucideIcon;
    baseUrl: string;
    items: T[];
    fields: DirField[];
    columns: DirColumn<T>[];
    emptyText: string;
}) {
    const form = useForm<Record<string, string>>(Object.fromEntries(fields.map((f) => [f.name, ''])));

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(baseUrl, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    const remove = (row: T) => {
        if (confirm('Delete this record?')) router.delete(`${baseUrl}/${row.id}`, { preserveScroll: true });
    };

    return (
        <FleetLayout title={title} subtitle={subtitle} icon={icon}>
            <Card title={`Add to ${title.toLowerCase()}`} icon={Plus}>
                <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {fields.map((f) => (
                        <Field key={f.name} label={f.label} error={form.errors[f.name]}>
                            <Input
                                type={f.type ?? 'text'}
                                required={f.required}
                                placeholder={f.placeholder}
                                value={form.data[f.name]}
                                onChange={(e) => form.setData(f.name, e.target.value)}
                            />
                        </Field>
                    ))}
                    <div className="flex items-end">
                        <Button type="submit" disabled={form.processing} className="w-full">
                            <Plus className="h-4 w-4" /> Add
                        </Button>
                    </div>
                </form>
            </Card>

            <Card title={`${items.length} ${title.toLowerCase()}`} icon={icon}>
                <Table
                    head={[...columns.map((c) => c.head), '']}
                    empty={items.length === 0 ? <EmptyState title={emptyText} hint="Use the form above to add the first one." icon={icon} /> : undefined}
                >
                    {items.map((row) => (
                        <tr key={row.id} className="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            {columns.map((c) => (
                                <Td key={c.head}>{c.cell(row)}</Td>
                            ))}
                            <Td className="text-right">
                                <Button variant="danger" onClick={() => remove(row)} className="px-3 py-1.5">
                                    <Trash2 className="h-4 w-4" />
                                </Button>
                            </Td>
                        </tr>
                    ))}
                </Table>
            </Card>
        </FleetLayout>
    );
}
