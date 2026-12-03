import { apiRequest } from './api';
import { getToken } from './tokenStorage';

export interface AuditLogItem {
  id: number;
  user_id: number | null;
  actor: string;
  cedula: string | null;
  action: string;
  action_label: string;
  detail: string;
  ip_address: string;
  created_at: string;
}

export interface AuditActionOption {
  value: string;
  label: string;
}

export interface AuditPaginationMeta {
  total: number;
  page: number;
  per_page: number;
  last_page: number;
}

export interface AuditLogsResponse {
  logs: AuditLogItem[];
  actions: AuditActionOption[];
  pagination: AuditPaginationMeta;
}

export async function getAuditLogs(params?: {
  action?: string;
  search?: string;
  page?: number;
  per_page?: number;
}): Promise<AuditLogsResponse> {
  const token = await getToken();
  if (!token) {
    throw new Error('Sesión no válida. Inicia sesión nuevamente.');
  }

  const query = new URLSearchParams();
  if (params?.action && params.action !== 'ALL') {
    query.set('action', params.action);
  }
  if (params?.search && params.search.trim() !== '') {
    query.set('search', params.search.trim());
  }
  if (params?.page) {
    query.set('page', String(params.page));
  }
  if (params?.per_page) {
    query.set('per_page', String(params.per_page));
  }

  const qs = query.toString();
  const path = qs ? `/api/v1/director/audit-logs?${qs}` : '/api/v1/director/audit-logs';

  return apiRequest<AuditLogsResponse>(path, {
    method: 'GET',
    token,
  });
}