// src/components/dashboard/types.ts
import { UnefaColors } from '@/constants/theme';
import { RealUser } from '@/services/user';

export type EntityRole = 'estudiante' | 'profesor' | 'coordinador' | 'director';

export interface RoleConfig {
  id: EntityRole;
  title: string;
  badge: string;
  badgeColor: string;
  badgeBg: string;
  name: string;
  cedula: string;
  department: string;
  subtitle: string;
  matricula: string;
  accentColor: string;
}

export const ROLES_DATA: Record<EntityRole, RoleConfig> = {
  estudiante: {
    id: 'estudiante',
    title: 'Estudiante',
    badge: 'ESTUDIANTE',
    badgeColor: UnefaColors.blue,
    badgeBg: 'rgba(4, 15, 217, 0.08)',
    name: '',
    cedula: '',
    department: '',
    subtitle: '',
    matricula: '',
    accentColor: UnefaColors.blue,
  },
  profesor: {
    id: 'profesor',
    title: 'Profesor',
    badge: 'DOCENTE',
    badgeColor: '#0d9488',
    badgeBg: 'rgba(13, 148, 136, 0.1)',
    name: '',
    cedula: '',
    department: '',
    subtitle: '',
    matricula: '',
    accentColor: '#0d9488',
  },
  coordinador: {
    id: 'coordinador',
    title: 'Coordinador',
    badge: 'COORDINACIÓN',
    badgeColor: '#b45309',
    badgeBg: 'rgba(180, 83, 9, 0.1)',
    name: '',
    cedula: '',
    department: '',
    subtitle: '',
    matricula: '',
    accentColor: '#b45309',
  },
  director: {
    id: 'director',
    title: 'Director',
    badge: 'DIRECCIÓN',
    badgeColor: UnefaColors.navy,
    badgeBg: 'rgba(6, 21, 42, 0.12)',
    name: '',
    cedula: '',
    department: '',
    subtitle: '',
    matricula: '',
    accentColor: UnefaColors.navy,
  },
};

export function buildRealRoleConfig(role: EntityRole, user: RealUser | null): RoleConfig {
  const base = ROLES_DATA[role];
  if (!user || !user.profile) {
    return base;
  }

  const profile = user.profile;
  const fullName =
    [
      profile.first_name,
      profile.middle_name,
      profile.last_name,
      profile.second_last_name,
    ]
      .filter(Boolean)
      .join(' ') || user.username;

  const cedula = profile.id_number
    ? `${profile.id_type || 'V'}-${profile.id_number}`
    : '';

  const careerName = profile.career?.career_name || '';
  const semester = profile.current_semester
    ? ` · ${profile.current_semester}º Semestre`
    : '';
  const department =
    role === 'estudiante'
      ? `${careerName}${semester}`.trim()
      : profile.job_title || careerName;

  const activeRoleObj = Array.isArray(user.roles)
    ? user.roles.find((r) => r.pivot?.is_active === 1) ?? user.roles[0]
    : undefined;

  return {
    ...base,
    name: fullName,
    cedula,
    department,
    subtitle: user.email || '',
    matricula: activeRoleObj?.pivot?.credential_number || user.username || '',
  };
}