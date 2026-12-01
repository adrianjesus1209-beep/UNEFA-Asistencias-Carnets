/** Métricas de supervisión del coordinador y generación de la serie por sección de estudiantes, docentes y actas. */
import { COURSES, getCourseStats } from '@/constants/attendance';

/** Indicadores disponibles en el panel de supervisión del coordinador. */
export type SupervisionMetricId = 'estudiantes' | 'docentes' | 'actas';

export interface SupervisionMetric {
  id: SupervisionMetricId;
  label: string;
  color: string;
}

export const SUPERVISION_METRICS: SupervisionMetric[] = [
  { id: 'estudiantes', label: 'Asistencia estudiantil', color: '#040fd9' },
  { id: 'docentes', label: 'Asistencia docentes', color: '#b45309' },
  { id: 'actas', label: 'Actas de cortes', color: '#0d9488' },
];

export interface SupervisionSectionValue {
  /** Código de la sección, p. ej. "SIS-701". */
  section: string;
  /** Porcentaje 0-100 de la métrica en esa sección. */
  value: number;
  /** Detalle textual, p. ej. "30 de 32 asistentes". */
  detail: string;
}

/** Asistencia de docentes por sección (22 docentes adscritos, 20 en aula). */
const DOCENTE_ATTENDANCE: Record<string, { present: number; total: number }> = {
  'sis-701': { present: 8, total: 9 },
  'sis-702': { present: 7, total: 8 },
  'pry-501': { present: 5, total: 5 },
};

/** Actas de evaluación de cortes consignadas por sección (18 de 24). */
const ACTAS_CORTES: Record<string, { consignadas: number; total: number }> = {
  'sis-701': { consignadas: 7, total: 8 },
  'sis-702': { consignadas: 6, total: 8 },
  'pry-501': { consignadas: 5, total: 8 },
};

/** Serie por sección para la métrica elegida; la asistencia estudiantil se deriva de attendance.ts. */
export function getSupervisionSeries(metric: SupervisionMetricId): SupervisionSectionValue[] {
  return COURSES.map((course) => {
    const section = course.section.replace('Sección ', '');

    if (metric === 'estudiantes') {
      const stats = getCourseStats(course);
      return {
        section,
        value: parseFloat(stats.percent),
        detail: `${stats.present} de ${stats.total} asistentes`,
      };
    }

    if (metric === 'docentes') {
      const record = DOCENTE_ATTENDANCE[course.id];
      return {
        section,
        value: Number(((record.present / record.total) * 100).toFixed(1)),
        detail: `${record.present} de ${record.total} docentes en aula`,
      };
    }

    const record = ACTAS_CORTES[course.id];
    return {
      section,
      value: Number(((record.consignadas / record.total) * 100).toFixed(1)),
      detail: `${record.consignadas} de ${record.total} actas consignadas`,
    };
  });
}
