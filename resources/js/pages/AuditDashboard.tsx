import React, { useEffect, useState } from 'react';
import type { AuditEventDto, AuditListResponse } from '@/types/audit';

interface AuditDashboardProps {
    apiBase?: string;
    initialEvents?: AuditEventDto[];
}

export default function AuditDashboard({
    apiBase = '/audit-log/api',
    initialEvents = [],
}: AuditDashboardProps): React.JSX.Element {
    const [events, setEvents] = useState<AuditEventDto[]>(initialEvents);
    const [eventFilter, setEventFilter] = useState<string>('');
    const [selected, setSelected] = useState<AuditEventDto | null>(initialEvents[0] ?? null);
    const [loading, setLoading] = useState<boolean>(false);
    const [error, setError] = useState<string | null>(null);

    const fetchEvents = async (filter: string): Promise<void> => {
        setLoading(true);
        setError(null);
        try {
            const params = new URLSearchParams();
            if (filter !== '') {
                params.set('event', filter);
            }
            const res = await fetch(`${apiBase}/events${params.toString() ? `?${params.toString()}` : ''}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) {
                setError('Failed to load tenant-scoped audit trail.');
                return;
            }
            const payload = (await res.json()) as AuditListResponse;
            setEvents(payload.data);
            setSelected(payload.data[0] ?? null);
        } catch {
            setError('Unable to reach the Audit Log backend API.');
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        if (initialEvents.length === 0) {
            void fetchEvents(eventFilter);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100">
            <header className="border-b border-slate-800 bg-slate-900/70 px-6 py-4">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4">
                    <div>
                        <span className="rounded-full bg-indigo-500/15 px-2.5 py-0.5 text-xs font-medium text-indigo-300">
                            alcedode/laravel-audit-log
                        </span>
                        <h1 className="mt-1 text-xl font-semibold text-white">Audit Trail &amp; Diff Inspector</h1>
                    </div>
                    <div className="flex items-center gap-2">
                        <a
                            href={`${apiBase}/export?format=json`}
                            className="rounded-lg border border-slate-700 px-3 py-1.5 text-xs font-medium text-slate-200 hover:bg-slate-800"
                        >
                            Export JSON
                        </a>
                        <a
                            href={`${apiBase}/export?format=csv`}
                            className="rounded-lg bg-indigo-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-400"
                        >
                            Export CSV
                        </a>
                    </div>
                </div>
            </header>

            <main className="mx-auto max-w-6xl space-y-6 px-6 py-8">
                <div className="flex flex-wrap items-center gap-3">
                    <select
                        aria-label="Filter by event"
                        value={eventFilter}
                        onChange={(e) => {
                            const next = e.target.value;
                            setEventFilter(next);
                            void fetchEvents(next);
                        }}
                        className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white"
                    >
                        <option value="">All events</option>
                        <option value="created">created</option>
                        <option value="updated">updated</option>
                        <option value="soft_deleted">soft_deleted</option>
                        <option value="deleted">deleted</option>
                        <option value="restored">restored</option>
                    </select>
                    <button
                        type="button"
                        onClick={() => void fetchEvents(eventFilter)}
                        className="rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200 hover:bg-slate-800"
                    >
                        Refresh
                    </button>
                </div>

                {error !== null && (
                    <div role="alert" className="rounded-lg border border-rose-500/40 bg-rose-950/40 p-3 text-sm text-rose-200">
                        {error}
                    </div>
                )}

                <div className="grid gap-6 lg:grid-cols-3">
                    <section className="rounded-xl border border-slate-800 bg-slate-900/60 p-4 lg:col-span-1">
                        <h2 className="text-xs font-semibold uppercase tracking-wider text-slate-400">
                            Activity Timeline ({events.length})
                        </h2>
                        {loading ? (
                            <p className="mt-4 text-sm text-slate-400">Loading audit events...</p>
                        ) : events.length === 0 ? (
                            <p className="mt-4 text-sm text-slate-500">No audit events recorded for this tenant.</p>
                        ) : (
                            <ul className="mt-3 space-y-2">
                                {events.map((item) => (
                                    <li key={item.id}>
                                        <button
                                            type="button"
                                            onClick={() => setSelected(item)}
                                            className={`w-full rounded-lg border p-3 text-left text-xs transition ${
                                                selected?.id === item.id
                                                    ? 'border-indigo-500 bg-indigo-950/40'
                                                    : 'border-slate-800 bg-slate-950/50 hover:border-slate-700'
                                            }`}
                                        >
                                            <div className="flex items-center justify-between">
                                                <span className="font-semibold text-white">
                                                    {item.entity} #{item.entity_id}
                                                </span>
                                                <span className="rounded bg-slate-800 px-1.5 py-0.5 text-[10px] uppercase text-indigo-300">
                                                    {item.event}
                                                </span>
                                            </div>
                                            <div className="mt-1 text-slate-400">{item.created_at}</div>
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="rounded-xl border border-slate-800 bg-slate-900/60 p-6 lg:col-span-2">
                        <h2 className="text-sm font-semibold text-white">Before / After Diff Inspector</h2>
                        {selected === null ? (
                            <p className="mt-4 text-sm text-slate-500">Select an audit event to inspect field changes.</p>
                        ) : (
                            <div data-testid="audit-diff" className="mt-4 space-y-4">
                                <div className="grid gap-2 text-xs text-slate-400 sm:grid-cols-3">
                                    <div>Entity: <strong className="text-white">{selected.entity} #{selected.entity_id}</strong></div>
                                    <div>Tenant: <strong className="text-white">{selected.tenant_id ?? 'default'}</strong></div>
                                    <div>IP: <strong className="text-white">{selected.ip_address ?? 'n/a'}</strong></div>
                                </div>
                                <table className="w-full border-collapse text-left text-xs">
                                    <thead>
                                        <tr className="border-b border-slate-800 text-slate-400">
                                            <th className="py-2">Field</th>
                                            <th className="py-2">Previous</th>
                                            <th className="py-2">New</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-800">
                                        {Object.entries(selected.changes).map(([field, change]) => (
                                            <tr key={field}>
                                                <td className="py-2 font-mono text-indigo-300">{field}</td>
                                                <td className="py-2 font-mono text-rose-300">{JSON.stringify(change.old)}</td>
                                                <td className="py-2 font-mono text-emerald-300">{JSON.stringify(change.new)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>
                </div>
            </main>
        </div>
    );
}
