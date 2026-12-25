import React from 'react';
import { render, screen, waitFor } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import AuditDashboard from '@/pages/AuditDashboard';

describe('AuditDashboard', () => {
    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('loads tenant-isolated audit events and displays old/new diff', async () => {
        vi.spyOn(globalThis, 'fetch').mockResolvedValueOnce(
            new Response(
                JSON.stringify({
                    tenant_id: 'org-alpha',
                    total: 1,
                    data: [
                        {
                            id: 1,
                            tenant_id: 'org-alpha',
                            event: 'updated',
                            entity: 'User',
                            entity_type: 'App\\Models\\User',
                            entity_id: 15,
                            actor_type: null,
                            actor_id: '1',
                            changes: { name: { old: 'Nome Antigo', new: 'Novo Nome' } },
                            context: {},
                            ip_address: '127.0.0.1',
                            user_agent: 'Vitest',
                            created_at: '2026-12-25T10:00:00+00:00',
                        },
                    ],
                }),
                { status: 200, headers: { 'Content-Type': 'application/json' } },
            ),
        );

        render(<AuditDashboard />);

        await waitFor(() => {
            expect(screen.getByTestId('audit-diff')).toHaveTextContent('Nome Antigo');
            expect(screen.getByTestId('audit-diff')).toHaveTextContent('Novo Nome');
        });
    });
});
