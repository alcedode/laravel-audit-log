export interface FieldChange {
    old: unknown;
    new: unknown;
}

export interface AuditEventDto {
    id: number;
    tenant_id: string | null;
    event: string;
    entity: string;
    entity_type: string;
    entity_id: number | string;
    actor_type: string | null;
    actor_id: string | null;
    changes: Record<string, FieldChange>;
    context: Record<string, unknown>;
    ip_address: string | null;
    user_agent: string | null;
    created_at: string;
}

export interface AuditListResponse {
    tenant_id: string | null;
    total: number;
    data: AuditEventDto[];
}
