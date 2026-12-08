import { Link } from '@inertiajs/react';
import { Inbox, type LucideIcon } from 'lucide-react';
import type { ButtonHTMLAttributes, InputHTMLAttributes, ReactNode, SelectHTMLAttributes } from 'react';

/* ------------------------------------------------------------------ */
/* formatting                                                          */
/* ------------------------------------------------------------------ */

/** Amounts are stored as integer cents; show them as KES. */
export const kes = (cents: number | null | undefined) =>
    new Intl.NumberFormat('en-KE', {
        style: 'currency',
        currency: 'KES',
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format((cents ?? 0) / 100);

export const dateTime = (iso: string | null | undefined) =>
    iso ? new Date(iso).toLocaleString('en-KE', { dateStyle: 'medium', timeStyle: 'short' }) : '—';

export const shortDate = (iso: string | null | undefined) =>
    iso ? new Date(iso).toLocaleDateString('en-KE', { day: 'numeric', month: 'short' }) : '—';

/* ------------------------------------------------------------------ */
/* colour system                                                       */
/* ------------------------------------------------------------------ */

export type Tone = 'slate' | 'amber' | 'emerald' | 'rose' | 'sky' | 'violet';

export const toneStyles: Record<Tone, { chip: string; text: string; bar: string; soft: string }> = {
    slate: {
        chip: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
        text: 'text-slate-900 dark:text-white',
        bar: 'bg-slate-300 dark:bg-slate-700',
        soft: 'border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900',
    },
    amber: {
        chip: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',
        text: 'text-amber-600 dark:text-amber-400',
        bar: 'bg-amber-500',
        soft: 'border-amber-200 bg-amber-50 dark:border-amber-500/30 dark:bg-amber-500/10',
    },
    emerald: {
        chip: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400',
        text: 'text-emerald-600 dark:text-emerald-400',
        bar: 'bg-emerald-500',
        soft: 'border-emerald-200 bg-emerald-50 dark:border-emerald-500/30 dark:bg-emerald-500/10',
    },
    rose: {
        chip: 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-400',
        text: 'text-rose-600 dark:text-rose-400',
        bar: 'bg-rose-500',
        soft: 'border-rose-200 bg-rose-50 dark:border-rose-500/30 dark:bg-rose-500/10',
    },
    sky: {
        chip: 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-400',
        text: 'text-sky-600 dark:text-sky-400',
        bar: 'bg-sky-500',
        soft: 'border-sky-200 bg-sky-50 dark:border-sky-500/30 dark:bg-sky-500/10',
    },
    violet: {
        chip: 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400',
        text: 'text-violet-600 dark:text-violet-400',
        bar: 'bg-violet-500',
        soft: 'border-violet-200 bg-violet-50 dark:border-violet-500/30 dark:bg-violet-500/10',
    },
};

const statusStyles: Record<string, { pill: string; dot: string }> = {
    created: { pill: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300', dot: 'bg-slate-400' },
    loaded: { pill: 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300', dot: 'bg-amber-500' },
    in_transit: { pill: 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300', dot: 'bg-sky-500' },
    delivered: { pill: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300', dot: 'bg-emerald-500' },
    closed: { pill: 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300', dot: 'bg-slate-500' },
    cancelled: { pill: 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300', dot: 'bg-rose-500' },
    matched: { pill: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300', dot: 'bg-emerald-500' },
    unmatched: { pill: 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300', dot: 'bg-amber-500' },
    pending: { pill: 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300', dot: 'bg-sky-500' },
    failed: { pill: 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300', dot: 'bg-rose-500' },
    open: { pill: 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300', dot: 'bg-sky-500' },
    accepted: { pill: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300', dot: 'bg-emerald-500' },
    declined: { pill: 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300', dot: 'bg-rose-500' },
    expired: { pill: 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300', dot: 'bg-slate-500' },
};

export function Badge({ value, label }: { value: string; label?: string }) {
    const s = statusStyles[value] ?? statusStyles.created;
    return (
        <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold capitalize ${s.pill}`}>
            <span className={`h-1.5 w-1.5 rounded-full ${s.dot}`} />
            {label ?? value.replace('_', ' ')}
        </span>
    );
}

const avatarPalette = ['bg-amber-500', 'bg-sky-500', 'bg-emerald-500', 'bg-violet-500', 'bg-rose-500', 'bg-teal-500'];

export function Avatar({ name, className = '' }: { name: string; className?: string }) {
    const initials = name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((p) => p[0])
        .join('')
        .toUpperCase();
    const colour = avatarPalette[name.split('').reduce((a, c) => a + c.charCodeAt(0), 0) % avatarPalette.length];

    return (
        <span className={`inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white ${colour} ${className}`}>
            {initials || '?'}
        </span>
    );
}

export function ProgressBar({ value, max }: { value: number; max: number }) {
    const pct = max > 0 ? Math.min(100, Math.max(0, Math.round((value / max) * 100))) : 0;
    return (
        <div className="h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
            <div className={`h-full rounded-full transition-all ${pct >= 100 ? 'bg-emerald-500' : 'bg-amber-500'}`} style={{ width: `${pct}%` }} />
        </div>
    );
}

/* ------------------------------------------------------------------ */
/* layout pieces                                                       */
/* ------------------------------------------------------------------ */

export function Card({
    title,
    icon: Icon,
    actions,
    children,
    className = '',
    tone,
}: {
    title?: string;
    icon?: LucideIcon;
    actions?: ReactNode;
    children: ReactNode;
    className?: string;
    tone?: Tone;
}) {
    const surface = tone ? toneStyles[tone].soft : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900';
    return (
        <section className={`rounded-2xl border p-5 shadow-sm ${surface} ${className}`}>
            {(title || actions) && (
                <div className="mb-4 flex items-center justify-between gap-3">
                    <div className="flex items-center gap-2.5">
                        {Icon && (
                            <span className={`flex h-8 w-8 items-center justify-center rounded-lg ${tone ? toneStyles[tone].chip : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'}`}>
                                <Icon className="h-4 w-4" />
                            </span>
                        )}
                        {title && <h2 className="text-sm font-semibold text-slate-800 dark:text-slate-100">{title}</h2>}
                    </div>
                    {actions}
                </div>
            )}
            {children}
        </section>
    );
}

export function StatCard({
    label,
    value,
    hint,
    icon: Icon,
    tone = 'slate',
}: {
    label: string;
    value: string;
    hint?: string;
    icon: LucideIcon;
    tone?: Tone;
}) {
    const t = toneStyles[tone];
    return (
        <div className="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{label}</p>
                    <p className={`mt-1 truncate text-2xl font-bold ${t.text}`}>{value}</p>
                    {hint && <p className="mt-0.5 text-xs text-slate-500">{hint}</p>}
                </div>
                <span className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${t.chip}`}>
                    <Icon className="h-5 w-5" />
                </span>
            </div>
            <div className={`absolute inset-x-0 bottom-0 h-1 ${t.bar}`} />
        </div>
    );
}

export function EmptyState({ title, hint, icon: Icon = Inbox }: { title: string; hint?: string; icon?: LucideIcon }) {
    return (
        <div className="flex flex-col items-center gap-2 px-4 py-10 text-center">
            <span className="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800">
                <Icon className="h-6 w-6" />
            </span>
            <p className="text-sm font-semibold text-slate-700 dark:text-slate-200">{title}</p>
            {hint && <p className="max-w-sm text-xs text-slate-500">{hint}</p>}
        </div>
    );
}

/* ------------------------------------------------------------------ */
/* form controls                                                       */
/* ------------------------------------------------------------------ */

const inputClass =
    'w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/30 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100';

export function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
    return (
        <label className="block space-y-1.5">
            <span className="text-xs font-semibold uppercase tracking-wide text-slate-500">{label}</span>
            {children}
            {error && <span className="block text-xs font-medium text-rose-600">{error}</span>}
        </label>
    );
}

export function Input(props: InputHTMLAttributes<HTMLInputElement>) {
    return <input {...props} className={`${inputClass} ${props.className ?? ''}`} />;
}

export function Select(props: SelectHTMLAttributes<HTMLSelectElement>) {
    return <select {...props} className={`${inputClass} ${props.className ?? ''}`} />;
}

export function Button({
    variant = 'primary',
    className = '',
    ...rest
}: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: 'primary' | 'dark' | 'ghost' | 'danger' }) {
    const styles = {
        primary: 'bg-amber-500 text-slate-900 shadow-sm hover:bg-amber-400',
        dark: 'bg-slate-900 text-white shadow-sm hover:bg-slate-700 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200',
        ghost: 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-transparent dark:text-slate-200 dark:hover:bg-slate-800',
        danger: 'border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 dark:border-rose-500/40 dark:bg-transparent dark:text-rose-400 dark:hover:bg-rose-500/10',
    }[variant];

    return (
        <button
            {...rest}
            className={`inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-50 ${styles} ${className}`}
        />
    );
}

/* ------------------------------------------------------------------ */
/* tables                                                              */
/* ------------------------------------------------------------------ */

export function Table({ head, children, empty }: { head: string[]; children: ReactNode; empty?: ReactNode }) {
    return (
        <div className="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
            <table className="w-full text-left text-sm">
                <thead className="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 dark:bg-slate-800/50">
                    <tr>
                        {head.map((h) => (
                            <th key={h} className="px-4 py-3 font-semibold">
                                {h}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">{children}</tbody>
            </table>
            {empty}
        </div>
    );
}

export const Td = ({ children, className = '' }: { children?: ReactNode; className?: string }) => (
    <td className={`px-4 py-3 align-middle ${className}`}>{children}</td>
);

export function Pagination({ links }: { links: { url: string | null; label: string; active: boolean }[] }) {
    if (links.length <= 3) return null;
    return (
        <div className="mt-4 flex flex-wrap gap-1.5">
            {links.map((l, i) =>
                l.url ? (
                    <Link
                        key={i}
                        href={l.url}
                        preserveScroll
                        className={`rounded-lg px-3 py-1.5 text-sm font-medium ${l.active ? 'bg-amber-500 text-slate-900' : 'border border-slate-300 text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800'}`}
                        dangerouslySetInnerHTML={{ __html: l.label }}
                    />
                ) : (
                    <span key={i} className="px-3 py-1.5 text-sm text-slate-400" dangerouslySetInnerHTML={{ __html: l.label }} />
                ),
            )}
        </div>
    );
}
