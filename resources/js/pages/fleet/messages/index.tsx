import FleetLayout from '@/fleet/fleet-layout';
import type { ChatMessage, Person } from '@/fleet/types';
import { Button, Card, EmptyState, Field, Input, Select, dateTime } from '@/fleet/ui';
import { useForm } from '@inertiajs/react';
import { Camera, MessageSquare, Send, Smartphone } from 'lucide-react';
import type { FormEvent } from 'react';

export default function Messages({ messages, drivers, isMock }: { messages: ChatMessage[]; drivers: Person[]; isMock: boolean }) {
    const form = useForm<{ channel: string; from: string; text: string; photo: File | null }>({
        channel: 'whatsapp',
        from: drivers[0]?.phone ?? '',
        text: '',
        photo: null,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/messages/simulate', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => form.reset('text', 'photo'),
        });
    };

    return (
        <FleetLayout title="Messages" subtitle="WhatsApp and SMS conversations with your drivers" icon={MessageSquare}>
            <div className="grid gap-6 lg:grid-cols-3">
                <Card title="Conversation log" icon={MessageSquare} className="lg:col-span-2">
                    {messages.length === 0 ? (
                        <EmptyState title="No messages yet" hint="Messages drivers send, and the replies sent back, appear here." icon={MessageSquare} />
                    ) : (
                        <ul className="space-y-3">
                            {messages.map((m) => (
                                <li key={m.id} className={`flex ${m.direction === 'out' ? 'justify-end' : 'justify-start'}`}>
                                    <div
                                        className={`max-w-[85%] rounded-2xl px-4 py-2.5 text-sm shadow-sm ${
                                            m.direction === 'out'
                                                ? 'rounded-br-sm bg-amber-100 text-slate-900 dark:bg-amber-500/20 dark:text-slate-100'
                                                : 'rounded-bl-sm bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-slate-100'
                                        }`}
                                    >
                                        <p className="whitespace-pre-line">{m.body}</p>
                                        <p className="mt-1 text-[11px] text-slate-500">
                                            {m.direction === 'out' ? 'To' : 'From'} {m.phone} · {m.channel} · {dateTime(m.created_at)}
                                            {m.status === 'failed' ? ' · FAILED' : ''}
                                        </p>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>

                {isMock ? (
                    <Card title="Test mode: act as a driver" icon={Smartphone} className="h-fit border-dashed">
                        <form onSubmit={submit} className="space-y-3">
                            <Field label="Channel">
                                <Select value={form.data.channel} onChange={(e) => form.setData('channel', e.target.value)}>
                                    <option value="whatsapp">WhatsApp</option>
                                    <option value="sms">SMS</option>
                                </Select>
                            </Field>
                            <Field label="From (driver)" error={form.errors.from}>
                                <Select value={form.data.from} onChange={(e) => form.setData('from', e.target.value)}>
                                    {drivers.map((d) => (
                                        <option key={d.id} value={d.phone ?? ''}>
                                            {d.name} · {d.phone}
                                        </option>
                                    ))}
                                    <option value="254799999999">Unknown number</option>
                                </Select>
                            </Field>
                            <Field label="Message (try LOADED, TRANSIT, DELIVERED, HELP)" error={form.errors.text}>
                                <Input value={form.data.text} onChange={(e) => form.setData('text', e.target.value)} placeholder="LOADED" />
                            </Field>
                            <Field label="Photo of delivery note (optional)" error={form.errors.photo}>
                                <label className="flex cursor-pointer items-center gap-2 rounded-xl border border-dashed border-slate-300 px-3.5 py-2.5 text-sm text-slate-500 dark:border-slate-700">
                                    <Camera className="h-4 w-4" />
                                    <span className="truncate">{form.data.photo ? form.data.photo.name : 'Choose an image…'}</span>
                                    <input type="file" accept="image/*" className="hidden" onChange={(e) => form.setData('photo', e.target.files?.[0] ?? null)} />
                                </label>
                            </Field>
                            <Button type="submit" disabled={form.processing} className="w-full">
                                <Send className="h-4 w-4" /> Send as driver
                            </Button>
                        </form>
                    </Card>
                ) : (
                    <Card title="Live messaging" icon={Smartphone} className="h-fit">
                        <p className="text-sm text-slate-600 dark:text-slate-300">Real WhatsApp / SMS is on. Drivers message your WhatsApp number and the bot replies here.</p>
                    </Card>
                )}
            </div>
        </FleetLayout>
    );
}

Messages.layout = {
    breadcrumbs: [
        { title: 'Fleet', href: '/trips' },
        { title: 'Messages', href: '/messages' },
    ],
};
