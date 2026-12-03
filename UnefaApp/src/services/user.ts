// src/services/user.ts
import { apiRequest } from './api';
import { getToken } from './tokenStorage';

export type StudentEnrollmentItem = {
  subject_code?: string;
  subject_name?: string;
  attendance_percentage?: number;
  teacher_name?: string;
  classroom?: string;
  day_of_week?: string;
  start_time?: string;
  end_time?: string;
  subject?: {
    subject_code?: string;
    subject_name?: string;
  };
  section?: {
    classroom?: string;
    day_of_week?: string;
    start_time?: string;
    end_time?: string;
    teacher_name?: string;
  };
};

export type RealUser = {
  id: number;
  username: string;
  email: string;
  status: string;
  enrollments?: StudentEnrollmentItem[];
  gpa?: number;
  attendance_rate?: number;
  profile: {
    first_name: string;
    middle_name?: string;
    last_name: string;
    second_last_name?: string;
    id_number: string;
    id_type: string;
    career_id: number;
    current_semester: number;
    has_dragged_subjects: boolean;
    phone?: string;
    address?: string;
    job_title?: string;
    profile_picture?: string;
    career?: {
      id: number;
      career_name: string;
      career_code: string;
    };
  };
  roles: Array<{
    id: number;
    role_name: string;
    pivot: {
      is_active: number;
      credential_number?: string;
    };
  }>;
};

export async function getMe(): Promise<RealUser | null> {
  const token = await getToken();
  if (!token) return null;

  const response = await apiRequest<{ user: RealUser }>('/api/v1/me', {
    method: 'GET',
    token,
  });

  return response.user;
}