import * as SecureStore from 'expo-secure-store';
import { apiRequest } from './api';

const ATTENDANCE_LOCKS_KEY = 'unefa_attendance_locks_v1';
const LOCK_DURATION_MS = 24 * 60 * 60 * 1000;

export interface AttendanceHistoryEntry {
  id?: number | null;
  session_id: number;
  student_id?: number | null;
  attendance_date?: string | null;
  day_of_week?: string | null;
  registered_by_id?: number | null;
  week_number?: number | null;
  session_date: string;
  session_status?: string | null;
  attendance_status: 'Present' | 'Late' | 'Absent' | 'Excused' | string;
  registration_method?: 'QR' | 'Manual' | string | null;
  observation?: string | null;
  recorded_at?: string | null;
}

export interface TeacherCourseStudent {
  id: number;
  qr_token: string;
  name: string;
  cedula: string;
  status: 'asistente' | 'inasistente';
  attendance_status?: string;
  registration_method?: string | null;
  observation?: string | null;
  recorded_at?: string | null;
  present_count?: number;
  late_count?: number;
  excused_count?: number;
  absent_count?: number;
  total_sessions?: number;
  history?: AttendanceHistoryEntry[];
}

export interface TeacherCourse {
  id: number;
  section: string;
  name: string;
  subject_code: string;
  room: string;
  schedule: string;
  sessions_count: number;
  open_session_id?: number | null;
  students_count: number;
  total_present: number;
  total_late: number;
  total_excused: number;
  total_absent: number;
  attendance_rate: number;
  students: TeacherCourseStudent[];
}

export interface TeacherCoursesResponse {
  courses: TeacherCourse[];
  total_sessions: number;
}

export interface AttendanceSummary {
  global_percentage: number;
  attended_hours: number;
  total_hours: number;
  solvent_subjects: number;
  critical_absences: number;
}

export interface StudentEnrollmentAttendance {
  section_id: number;
  subject_code: string;
  subject_name: string;
  teacher_name: string;
  classroom?: string | null;
  attended_sessions: number;
  total_sessions: number;
  attendance_percentage: number;
}

export interface StudentAttendancesResponse {
  summary: AttendanceSummary;
  enrollments: StudentEnrollmentAttendance[];
}

export interface MarkAttendancePayload {
  sectionId: number;
  studentId?: number;
  qrCode?: string;
  attendanceStatus: 'Present' | 'Late' | 'Absent' | 'Excused';
  registrationMethod: 'QR' | 'Manual';
  observation?: string;
  sessionId?: number | null;
  sessionDate?: string;
  weekNumber?: number;
}

export interface MarkAttendanceResponse {
  ok: boolean;
  session_id?: number;
  student_id?: number;
  status: string;
  recorded_at?: string;
  message: string;
}

export interface ScanProfessorQrPayload {
  qrCode: string;
  sectionId?: number | null;
  status?: 'Present' | 'Absent' | 'Late' | 'Excused';
  observation?: string;
  registrationMethod?: 'QR' | 'Manual';
}

export interface ScanProfessorQrResponse {
  ok?: boolean;
  session_id?: number | null;
  message: string;
  status: string;
  teacher?: {
    id: number;
    first_name?: string | null;
    last_name?: string | null;
    id_number?: string | null;
  };
  attendance?: {
    id?: number;
    career_id?: number | null;
    period_id?: number | null;
    section_id: number | null;
    session_id: number | null;
    teacher_id: number;
    attendance_date?: string | null;
    day_of_week?: string | null;
    attendance_status: string;
    registration_method: string;
    observation?: string | null;
    recorded_at: string;
    section_name?: string | null;
    classroom?: string | null;
    subject_code?: string | null;
    subject_name?: string | null;
    period_name?: string | null;
  };
}

export interface CoordinatorTeacherAttendanceRecord {
  id: number;
  career_id?: number | null;
  period_id?: number | null;
  section_id?: number | null;
  session_id?: number | null;
  teacher_id: number;
  attendance_date?: string | null;
  day_of_week?: string | null;
  attendance_status: string;
  registration_method?: string | null;
  observation?: string | null;
  recorded_at?: string | null;
  first_name?: string | null;
  last_name?: string | null;
  id_number?: string | null;
  section_name?: string | null;
  classroom?: string | null;
  subject_code?: string | null;
  subject_name?: string | null;
  period_name?: string | null;
}

// ── NUEVO: tipos para cerrar sesión de clase ───────────────────
export interface CloseClassSessionResponse {
  ok: boolean;
  session_id: number;
  section_id: number;
  session_date: string;
  status: 'Closed' | string;
  message?: string;
}
// ────────────────────────────────────────────────────────────────

function isPositiveFiniteId(value?: number | null): value is number {
  return typeof value === 'number' && Number.isFinite(value) && value > 0;
}

export async function getTeacherCoursesWithMeta(): Promise<TeacherCoursesResponse> {
  return apiRequest<TeacherCoursesResponse>('/api/v1/teacher/courses', {
    method: 'GET',
  });
}

export async function getTeacherCourses(): Promise<TeacherCourse[]> {
  const data = await getTeacherCoursesWithMeta();
  return Array.isArray(data?.courses) ? data.courses : [];
}

export async function getStudentAttendances(): Promise<StudentAttendancesResponse> {
  try {
    const data = await apiRequest<StudentAttendancesResponse>(
      '/api/v1/student/attendances',
      { method: 'GET' },
    );
    return {
      summary: data?.summary ?? {
        global_percentage: 0,
        attended_hours: 0,
        total_hours: 0,
        solvent_subjects: 0,
        critical_absences: 0,
      },
      enrollments: Array.isArray(data?.enrollments) ? data.enrollments : [],
    };
  } catch (error) {
    if (typeof __DEV__ !== 'undefined' && __DEV__) {
      console.warn('[attendance] getStudentAttendances fallo:', error);
    }
    return {
      summary: {
        global_percentage: 0,
        attended_hours: 0,
        total_hours: 0,
        solvent_subjects: 0,
        critical_absences: 0,
      },
      enrollments: [],
    };
  }
}

export async function markAttendance(
  payload: MarkAttendancePayload,
): Promise<MarkAttendanceResponse> {
  return apiRequest<MarkAttendanceResponse>('/api/v1/teacher/attendance', {
    method: 'POST',
    body: JSON.stringify({
      section_id: payload.sectionId,
      student_id: payload.studentId ?? null,
      qr_code: payload.qrCode ?? null,
      attendance_status: payload.attendanceStatus,
      registration_method: payload.registrationMethod,
      observation: payload.observation ?? null,
      session_id: payload.sessionId ?? null,
      session_date: payload.sessionDate ?? null,
      week_number: payload.weekNumber ?? null,
    }),
  });
}

export async function markStudentAttendanceManual(params: {
  sectionId: number;
  studentId: number;
  attendanceStatus: 'Present' | 'Late' | 'Absent' | 'Excused';
  observation?: string;
  sessionId?: number | null;
  sessionDate?: string;
  weekNumber?: number;
}): Promise<MarkAttendanceResponse> {
  return markAttendance({
    sectionId: params.sectionId,
    studentId: params.studentId,
    attendanceStatus: params.attendanceStatus,
    registrationMethod: 'Manual',
    observation: params.observation,
    sessionId: params.sessionId ?? null,
    sessionDate: params.sessionDate,
    weekNumber: params.weekNumber,
  });
}

export async function markStudentAttendanceQr(params: {
  sectionId: number;
  qrCode: string;
  observation?: string;
  sessionId?: number | null;
  sessionDate?: string;
  weekNumber?: number;
}): Promise<MarkAttendanceResponse> {
  return markAttendance({
    sectionId: params.sectionId,
    qrCode: params.qrCode,
    attendanceStatus: 'Present',
    registrationMethod: 'QR',
    observation: params.observation,
    sessionId: params.sessionId ?? null,
    sessionDate: params.sessionDate,
    weekNumber: params.weekNumber,
  });
}

export async function scanProfessorQrAttendance(
  payload: ScanProfessorQrPayload,
): Promise<ScanProfessorQrResponse> {
  return apiRequest<ScanProfessorQrResponse>('/api/v1/coordinator/scan-professor-qr', {
    method: 'POST',
    body: JSON.stringify({
      qr_code: payload.qrCode,
      section_id: isPositiveFiniteId(payload.sectionId) ? payload.sectionId : null,
      status: payload.status ?? 'Present',
      observation: payload.observation ?? null,
      registration_method: payload.registrationMethod ?? 'QR',
    }),
  });
}

export async function getCoordinatorTeacherAttendances(filters?: {
  teacherId?: number;
  periodId?: number;
  date?: string;
  careerId?: number;
}): Promise<CoordinatorTeacherAttendanceRecord[]> {
  const params = new URLSearchParams();
  if (isPositiveFiniteId(filters?.teacherId)) {
    params.set('teacher_id', String(filters.teacherId));
  }
  if (isPositiveFiniteId(filters?.periodId)) {
    params.set('period_id', String(filters.periodId));
  }
  if (filters?.date) {
    params.set('date', filters.date);
  }
  if (isPositiveFiniteId(filters?.careerId)) {
    params.set('career_id', String(filters.careerId));
  }

  const query = params.toString();
  const path = query
    ? `/api/v1/coordinator/teacher-attendances?${query}`
    : '/api/v1/coordinator/teacher-attendances';

  const res = await apiRequest<
    | { ok?: boolean; data?: CoordinatorTeacherAttendanceRecord[] }
    | CoordinatorTeacherAttendanceRecord[]
  >(path, { method: 'GET' });

  if (Array.isArray(res)) return res;
  return Array.isArray(res?.data) ? res.data : [];
}

function lockKey(sectionId: number, studentId: number): string {
  return `${sectionId}:${studentId}`;
}

export async function getAttendanceLocks(): Promise<Record<string, number>> {
  try {
    const raw = await SecureStore.getItemAsync(ATTENDANCE_LOCKS_KEY);
    if (!raw) return {};
    const parsed = JSON.parse(raw);
    if (!parsed || typeof parsed !== 'object') return {};

    const now = Date.now();
    const cleaned: Record<string, number> = {};
    let hadExpired = false;

    for (const [k, exp] of Object.entries(parsed)) {
      if (typeof exp === 'number' && Number.isFinite(exp) && exp > now) {
        cleaned[k] = exp;
      } else {
        hadExpired = true;
      }
    }

    if (hadExpired) {
      try {
        await SecureStore.setItemAsync(ATTENDANCE_LOCKS_KEY, JSON.stringify(cleaned));
      } catch {
        // Ignorar fallo de escritura en SecureStore
      }
    }

    return cleaned;
  } catch {
    return {};
  }
}

export async function setStudent24hLock(
  sectionId: number,
  studentId: number,
  recordedAtIso?: string,
): Promise<number> {
  const baseMs = recordedAtIso ? Date.parse(recordedAtIso) : Date.now();
  const safeBase = Number.isFinite(baseMs) ? baseMs : Date.now();
  const expiry = safeBase + LOCK_DURATION_MS;

  const current = await getAttendanceLocks();
  current[lockKey(sectionId, studentId)] = expiry;

  try {
    await SecureStore.setItemAsync(ATTENDANCE_LOCKS_KEY, JSON.stringify(current));
  } catch {
    // Si falla la escritura, el lock no se persiste pero se retorna el expiry
    // para que el llamador pueda manejarlo en memoria si lo desea.
  }

  return expiry;
}

export async function clearStudentLock(
  sectionId: number,
  studentId: number,
): Promise<void> {
  const current = await getAttendanceLocks();
  delete current[lockKey(sectionId, studentId)];
  try {
    await SecureStore.setItemAsync(ATTENDANCE_LOCKS_KEY, JSON.stringify(current));
  } catch {
    // Ignorar fallo de escritura en SecureStore
  }
}

export function getStudentLockExpiry(
  sectionId: number,
  student: TeacherCourseStudent,
  locks: Record<string, number>,
  nowMs: number = Date.now(),
): number | null {
  const candidates: number[] = [];

  if (student.recorded_at) {
    const dbMs = Date.parse(student.recorded_at);
    if (Number.isFinite(dbMs)) {
      candidates.push(dbMs + LOCK_DURATION_MS);
    }
  }

  const localExp = locks[lockKey(sectionId, student.id)];
  if (typeof localExp === 'number' && Number.isFinite(localExp)) {
    candidates.push(localExp);
  }

  const maxExp = candidates.length > 0 ? Math.max(...candidates) : 0;
  return maxExp > nowMs ? maxExp : null;
}

export function formatRemainingLock(
  expiryMs: number,
  nowMs: number = Date.now(),
): string {
  const diffMs = Math.max(0, expiryMs - nowMs);
  const totalMinutes = Math.floor(diffMs / 60000);
  const hours = Math.floor(totalMinutes / 60);
  const minutes = totalMinutes % 60;
  if (hours > 0) {
    return `${hours}h ${minutes}m`;
  }
  return `${minutes}m`;
}

export interface CreateSessionPayload {
  sectionId: number;
  sessionDate: string;
  weekNumber?: number;
}

export interface CreateSessionResponse {
  ok: boolean;
  session_id: number;
  session_date: string;
  week_number?: number | null;
  message: string;
}

export async function createClassSession(
  payload: CreateSessionPayload,
): Promise<CreateSessionResponse> {
  return apiRequest<CreateSessionResponse>('/api/v1/teacher/sessions', {
    method: 'POST',
    body: JSON.stringify({
      section_id: payload.sectionId,
      session_date: payload.sessionDate,
      week_number: payload.weekNumber ?? null,
    }),
  });
}

// ── NUEVO: cerrar sesión de clase ──────────────────────────────
export async function closeClassSession(
  sessionId: number,
  observation?: string,
): Promise<CloseClassSessionResponse> {
  return apiRequest<CloseClassSessionResponse>(
    `/api/v1/teacher/sessions/${sessionId}/close`,
    {
      method: 'POST',
      body: JSON.stringify(
        observation && observation.trim() !== ''
          ? { observation: observation.trim() }
          : {},
      ),
    },
  );
}
// ────────────────────────────────────────────────────────────────