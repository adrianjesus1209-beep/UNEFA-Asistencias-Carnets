<<<<<<< HEAD
// src/components/dashboard/types.ts
=======
/** Tipo EntityRole, interfaz RoleConfig y datos de perfil, insignias y colores de los cuatro roles. */
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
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
<<<<<<< HEAD
    name: '',
    cedula: '',
    department: '',
    subtitle: '',
    matricula: '',
=======
    name: 'Carlos Manuel Mendoza Rojas',
    cedula: 'V-28.123.456',
    department: 'Ingeniería de Sistemas · 7mo Semestre',
    subtitle: 'Matrícula 2026-I · Modalidad Diurna',
    matricula: 'UNEFA-2022-04921',
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
    accentColor: UnefaColors.blue,
  },
  profesor: {
    id: 'profesor',
    title: 'Profesor',
    badge: 'DOCENTE',
    badgeColor: '#0d9488',
    badgeBg: 'rgba(13, 148, 136, 0.1)',
<<<<<<< HEAD
    name: '',
    cedula: '',
    department: '',
    subtitle: '',
    matricula: '',
=======
    name: 'Prof. Ing. Elena Rivas Méndez',
    cedula: 'V-14.567.890',
    department: 'Dpto. de Informática y Telecomunicaciones',
    subtitle: 'Tiempo Completo (T.V.)',
    matricula: 'DOC-UNEFA-8812',
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
    accentColor: '#0d9488',
  },
  coordinador: {
    id: 'coordinador',
    title: 'Coordinador',
<<<<<<< HEAD
    badge: 'COORDINACIÓN',
    badgeColor: '#b45309',
    badgeBg: 'rgba(180, 83, 9, 0.1)',
    name: '',
    cedula: '',
    department: '',
    subtitle: '',
    matricula: '',
=======
    badge: 'COORDINADOR DE CARRERA',
    badgeColor: '#b45309',
    badgeBg: 'rgba(180, 83, 9, 0.1)',
    name: 'Dr. Marcos Peña Colmenares',
    cedula: 'V-11.234.567',
    department: 'Coordinación de Ing. Sistemas ',
    subtitle: 'Decanato Académico · GUACARA',
    matricula: 'COORD-SIS-2026',
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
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
  const fullName = [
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
  const semester = profile.current_semester ? ` · ${profile.current_semester}º Semestre` : '';
  const department = role === 'estudiante'
    ? `${careerName}${semester}`.trim()
    : (profile.job_title || careerName);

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