import { apiRequest } from './api';
import { getToken } from './tokenStorage';

export interface DirectorSemesterBreakdown {
  semester: number | string;
  students?: number;
  teachers?: number;
  sections?: number;
  estudiantes?: number;
  profesores?: number;
  secciones?: number;
}

export interface DirectorCareerItem {
  id: number;
  codigo: string;
  nombre: string;
  coordinador_id: number | null;
  coordinador: string;
  coordinador_activo?: boolean;
  is_active_period?: boolean;
  alumnos: number;
  docentes: number;
  secciones: number;
  porcentaje_base: number;
  semestres?: DirectorSemesterBreakdown[];
}

export interface DirectorCoordinatorOption {
  id: number;
  nombre: string;
  is_active?: boolean;
  career_id?: number | null;
  carreras?: string[];
}

export interface DirectorTeacherOption {
  id: number;
  nombre: string;
  cedula?: string;
  email?: string;
  roles?: string[];
  is_coordinator?: boolean;
  carreras?: string[];
}

export interface DirectorDashboardPayload {
  periodo?: {
    id: number | null;
    nombre: string;
    is_active?: boolean;
    status?: string;
    estado?: string;
    secciones_activas?: number;
    tiene_actividad?: boolean;
  } | null;
  metricas?: {
    estudiantes_registrados?: number | string;
    profesores_activos?: number | string;
    carreras_activas?: number | string;
    coordinadores_activos?: number | string;
    matricula_total?: number | string;
    personal_activo?: number | string;
    asistencia_general?: number | string;
    lecturas_qr?: number | string;
  };
  carreras?: DirectorCareerItem[];
  catalogo_carreras?: DirectorCareerItem[];
  coordinadores?: DirectorCoordinatorOption[];
  profesores?: DirectorTeacherOption[];
}

export interface RegisterCoordinatorPayload {
  id_type?: 'V' | 'E' | 'P';
  id_number: string;
  first_name: string;
  middle_name?: string;
  last_name: string;
  second_last_name?: string;
  email: string;
  password: string;
  career_id?: number | null;
}

export interface AssignCoordinatorPayload {
  career_id: number;
  coordinator_id: number | null;
}

export interface AssignTeacherCoordinatorPayload {
  teacher_id: number;
  career_id: number;
}

export interface RegisterCareerPayload {
  career_code: string;
  career_name: string;
  coordinator_id?: number | null;
}

export async function getDirectorDashboard(): Promise<DirectorDashboardPayload | null> {
  const token = await getToken();
  if (!token) return null;

  return apiRequest<DirectorDashboardPayload>('/api/v1/director/dashboard', {
    method: 'GET',
    token,
  });
}

export async function registerCoordinator(
  payload: RegisterCoordinatorPayload,
): Promise<{ ok: boolean; message?: string; coordinator_id?: number }> {
  const token = await getToken();
  if (!token) throw new Error('Sesión no válida. Inicia sesión nuevamente.');

  return apiRequest('/api/v1/director/coordinators', {
    method: 'POST',
    token,
    body: payload,
  });
}

export async function deactivateCoordinator(
  coordinatorId: number,
): Promise<{ ok: boolean; message?: string }> {
  const token = await getToken();
  if (!token) throw new Error('Sesión no válida. Inicia sesión nuevamente.');

  return apiRequest(`/api/v1/director/coordinators/${Number(coordinatorId)}/deactivate`, {
    method: 'POST',
    token,
    body: { is_active: false, status: 'Inactive' },
  });
}

export async function activateCoordinator(
  coordinatorId: number,
): Promise<{ ok: boolean; message?: string }> {
  const token = await getToken();
  if (!token) throw new Error('Sesión no válida. Inicia sesión nuevamente.');

  return apiRequest(`/api/v1/director/coordinators/${Number(coordinatorId)}/activate`, {
    method: 'POST',
    token,
    body: { is_active: true, status: 'Approved' },
  });
}

export async function assignCareerCoordinator(
  payload: AssignCoordinatorPayload,
): Promise<{ ok: boolean; message?: string }> {
  const token = await getToken();
  if (!token) throw new Error('Sesión no válida. Inicia sesión nuevamente.');

  return apiRequest('/api/v1/director/careers/assign-coordinator', {
    method: 'POST',
    token,
    body: payload,
  });
}

export async function assignTeacherAsCoordinator(
  payload: AssignTeacherCoordinatorPayload,
): Promise<{ ok: boolean; message?: string }> {
  const token = await getToken();
  if (!token) throw new Error('Sesión no válida. Inicia sesión nuevamente.');

  return apiRequest('/api/v1/director/teachers/assign-coordinator', {
    method: 'POST',
    token,
    body: payload,
  });
}

export async function registerCareer(
  payload: RegisterCareerPayload,
): Promise<{ ok: boolean; message?: string; career?: DirectorCareerItem }> {
  const token = await getToken();
  if (!token) throw new Error('Sesión no válida. Inicia sesión nuevamente.');

  return apiRequest('/api/v1/director/careers', {
    method: 'POST',
    token,
    body: payload,
  });
}