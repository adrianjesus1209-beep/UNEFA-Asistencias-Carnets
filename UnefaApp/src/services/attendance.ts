import { apiRequest } from './api';
import { getToken } from './tokenStorage';

export interface AttendanceSummary {
  global_percentage?: number | null;
  attended_hours?: number | null;
  total_hours?: number | null;
  solvent_subjects?: number | null;
  critical_absences?: number | null;
}

export interface StudentEnrollmentAttendance {
  section_id: number;
  subject_code: string;
  subject_name: string;
  teacher_name: string;
  classroom?: string | null;
  attendance_percentage?: number | string | null;
  attended_sessions?: number | null;
  total_sessions?: number | null;
  attended_hours?: number | null;
  total_hours?: number | null;
}

export interface StudentAttendanceResponse {
  summary?: AttendanceSummary;
  enrollments?: StudentEnrollmentAttendance[];
  data?: StudentEnrollmentAttendance[];
}

export async function getStudentAttendances(): Promise<{
  summary: AttendanceSummary | null;
  enrollments: StudentEnrollmentAttendance[];
}> {
  const token = await getToken();
  if (!token) {
    return { summary: null, enrollments: [] };
  }

  const response = await apiRequest<StudentAttendanceResponse>(
    '/api/v1/student/attendances',
    {
      method: 'GET',
      token,
    },
  );

  const list = response.enrollments ?? response.data ?? [];
  return {
    summary: response.summary ?? null,
    enrollments: list,
  };
}