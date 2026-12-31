import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { View, Text, Pressable } from 'react-native';
import {
  ChevronDown,
  ChevronUp,
  Users,
  GraduationCap,
  Layers,
  BookOpen,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { MetricsGrid } from './MetricsGrid';
import { CoordinadorDashboardSkeleton } from './SystemSkeletons';
import {
  DirectorCareerItem,
  DirectorDashboardPayload,
  DirectorSemesterBreakdown,
  getDirectorDashboard,
} from '@/services/director';

interface DirectorDashboardProps {
  refreshTrigger?: number;
}

interface ActiveTeachingTeacher {
  key: string;
  name: string;
  careers: string[];
  sectionsCount: number;
}

function getSemStudents(sem: DirectorSemesterBreakdown): number {
  return Number(sem.students ?? sem.estudiantes ?? 0);
}

function getSemTeachers(sem: DirectorSemesterBreakdown): number {
  return Number(sem.teachers ?? sem.profesores ?? 0);
}

function getSemSections(sem: DirectorSemesterBreakdown): number {
  return Number(sem.sections ?? sem.secciones ?? 0);
}

function isPeriodActive(data: DirectorDashboardPayload | null): boolean {
  const period = data?.periodo as any;
  if (!period) return false;
  if (typeof period.is_active === 'boolean') return period.is_active;
  const id = Number(period.id ?? 0);
  if (!Number.isFinite(id) || id <= 0) return false;
  const status = String(period.status ?? period.estado ?? '').toLowerCase();
  if (!status) return Boolean(period.nombre);
  return status === 'active' || status === 'activo' || status === 'open' || status === 'abierto';
}

export function DirectorDashboard({ refreshTrigger = 0 }: DirectorDashboardProps) {
  const [data, setData] = useState<DirectorDashboardPayload | null>(null);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [selectedCareerId, setSelectedCareerId] = useState<number | null>(null);

  const loadDashboard = useCallback(async () => {
    setIsLoading(true);
    try {
      const response = await getDirectorDashboard();
      setData(response);
      setErrorMsg(null);
    } catch (err: any) {
      setErrorMsg(err?.message || 'No se pudieron cargar los datos de dirección.');
    } finally {
      setIsLoading(false);
    }
  }, []);

  useEffect(() => {
    loadDashboard();
  }, [loadDashboard, refreshTrigger]);

  const periodActive = isPeriodActive(data);
  const periodoNombre = periodActive ? (data?.periodo?.nombre || '') : '';

  // Catálogo general de carreras (no depende de período activo)
  const carreras: DirectorCareerItem[] = useMemo(() => {
    const rawCatalog = Array.isArray((data as any)?.catalogo_carreras)
      ? (data as any).catalogo_carreras
      : [];
    const rawCareers = Array.isArray(data?.carreras) ? data.carreras : [];

    if (rawCatalog.length === 0) return rawCareers;

    const byId = new Map<number, any>();
    for (const c of rawCareers) {
      byId.set(Number(c.id), c);
    }

    return rawCatalog.map((cat: any) => {
      const match = byId.get(Number(cat.id));
      return {
        ...cat,
        ...(match ?? {}),
        id: Number(cat.id),
        codigo: match?.codigo ?? cat.codigo ?? '',
        nombre: match?.nombre ?? cat.nombre ?? '',
        coordinador: match?.coordinador ?? cat.coordinador ?? 'Sin coordinador asignado',
        coordinador_id: match?.coordinador_id ?? cat.coordinador_id ?? null,
        alumnos: Number(match?.alumnos ?? cat.alumnos ?? 0),
        docentes: Number(match?.docentes ?? cat.docentes ?? 0),
        secciones: Number(match?.secciones ?? cat.secciones ?? 0),
        porcentaje_base: Number(match?.porcentaje_base ?? cat.porcentaje_base ?? 0),
        semestres: Array.isArray(match?.semestres) ? match.semestres : [],
      };
    });
  }, [data]);

  // Profesores que estén dando clases en el período activo, sin repetir si dan más de una clase
  const activeTeachingTeachers: ActiveTeachingTeacher[] = useMemo(() => {
    if (!periodActive) return [];
    const map = new Map<string, ActiveTeachingTeacher>();

    for (const career of carreras) {
      const rawList = Array.isArray((career as any)?.docentes_activos)
        ? (career as any).docentes_activos
        : Array.isArray((career as any)?.teachers)
          ? (career as any).teachers
          : [];

      for (const teacher of rawList) {
        const name = String(
          teacher?.nombre ?? teacher?.full_name ?? teacher?.name ?? '',
        ).trim();
        if (!name) continue;
        const idPart = teacher?.id ?? teacher?.cedula ?? name.toLowerCase();
        const key = String(idPart);
        const sections = Number(teacher?.secciones ?? teacher?.sections_count ?? 1) || 1;

        const existing = map.get(key);
        if (existing) {
          if (!existing.careers.includes(career.nombre)) {
            existing.careers.push(career.nombre);
          }
          existing.sectionsCount += sections;
        } else {
          map.set(key, {
            key,
            name,
            careers: [career.nombre],
            sectionsCount: sections,
          });
        }
      }
    }

    return Array.from(map.values());
  }, [carreras, periodActive]);

  if (isLoading && !data) {
    return <CoordinadorDashboardSkeleton />;
  }

  const totalEstudiantesRegistrados = Number(
    data?.metricas?.estudiantes_registrados ?? data?.metricas?.matricula_total ?? 0,
  );

  const totalProfesoresActivos = periodActive && activeTeachingTeachers.length > 0
    ? activeTeachingTeachers.length
    : Number(data?.metricas?.profesores_activos ?? 0);

  const totalCarreras = Number(
    data?.metricas?.carreras_activas ?? carreras.length ?? 0,
  );

  const totalCoordinadoresActivos = Array.isArray(data?.coordinadores)
    ? data.coordinadores.filter((c: any) => c?.is_active !== false).length
    : Number(data?.metricas?.coordinadores_activos ?? 0);

  return (
    <View className="gap-5">
      {errorMsg ? (
        <View className="bg-red-50 rounded-[18px] p-4 border border-red-200">
          <Text className="text-xs font-bold text-red-700">{errorMsg}</Text>
        </View>
      ) : null}

      <MetricsGrid
        items={[
          {
            value: `${totalEstudiantesRegistrados}`,
            label: 'Estudiantes registrados',
            valueColor: UnefaColors.navy,
          },
          {
            value: `${totalProfesoresActivos}`,
            label: 'Profesores activos',
            valueColor: UnefaColors.blue,
          },
          {
            value: `${totalCarreras}`,
            label: 'Carreras registradas',
            valueColor: '#0d9488',
          },
          {
            value: `${totalCoordinadoresActivos}`,
            label: 'Coordinadores activos',
            valueColor: UnefaColors.goldDark,
          },
        ]}
      />

      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row justify-between items-start mb-3.5">
          <View className="flex-1 pr-2">
            <Text
              className="text-[10px] font-black tracking-widest uppercase mb-0.5"
              style={{ color: UnefaColors.blue }}>
              DIRECCIÓN GENERAL
            </Text>
            <Text className="text-base font-black text-slate-900">
              Supervisión por carrera
            </Text>
            <Text className="text-[11px] text-slate-400 mt-0.5">
              Vista general del núcleo (independiente del período)
            </Text>
          </View>
          {periodoNombre ? (
            <View className="px-2 py-1 rounded-lg bg-slate-100">
              <Text className="text-[11px] font-black text-slate-700">{periodoNombre}</Text>
            </View>
          ) : null}
        </View>

        {carreras.length === 0 ? (
          <Text className="text-center text-xs text-slate-500 py-4">
            No hay carreras registradas en el núcleo.
          </Text>
        ) : (
          <View className="gap-2.5">
            {carreras.map((career) => {
              const isExpanded = selectedCareerId === career.id;
              const pct = Math.min(100, Math.max(0, Number(career.porcentaje_base ?? 0)));
              const semesters = (Array.isArray(career.semestres) ? career.semestres : []).filter(
                (s: any) => getSemSections(s) > 0 || getSemStudents(s) > 0,
              );
              const totalCareerSections = semesters.reduce(
                (acc, s) => acc + getSemSections(s),
                0,
              );

              return (
                <View
                  key={career.id}
                  className="bg-slate-50 rounded-2xl p-3.5 border border-slate-200">
                  <Pressable
                    onPress={() =>
                      setSelectedCareerId((prev) => (prev === career.id ? null : career.id))
                    }
                    className="active:opacity-80">
                    <View className="flex-row justify-between items-center mb-1">
                      <View className="flex-row items-center gap-2 flex-1 pr-2">
                        {career.codigo ? (
                          <View className="bg-slate-200 px-1.5 py-0.5 rounded-md">
                            <Text className="text-[10px] font-black text-slate-700 font-mono">
                              {career.codigo}
                            </Text>
                          </View>
                        ) : null}
                        <Text className="text-[13px] font-black text-slate-900 flex-1">
                          {career.nombre}
                        </Text>
                      </View>
                      {isExpanded ? (
                        <ChevronUp size={16} color={UnefaColors.navy} />
                      ) : (
                        <ChevronDown size={16} color="#64748b" />
                      )}
                    </View>

                    <Text className="text-[11px] text-slate-500 mb-2">
                      Coordinador: {career.coordinador} · Secciones: {career.secciones}
                    </Text>

                    <View className="flex-row items-center justify-between mb-2">
                      <Text className="text-[11px] font-bold" style={{ color: UnefaColors.navy }}>
                        {`${career.alumnos} estudiantes · ${career.docentes} profesores`}
                      </Text>
                      <Text className="text-[10px] font-bold text-slate-400">
                        {isExpanded ? 'Ocultar detalle' : 'Ver detalle'}
                      </Text>
                    </View>

                    <View className="h-2 bg-slate-200 rounded-full overflow-hidden">
                      <View
                        className="h-full rounded-full"
                        style={{ width: `${pct}%`, backgroundColor: UnefaColors.navy }}
                      />
                    </View>
                  </Pressable>

                  {isExpanded ? (
                    <View className="mt-3 pt-3 border-t border-slate-200 gap-2.5">
                      <View className="flex-row gap-2">
                        <View className="flex-1 bg-white rounded-xl p-2.5 border border-slate-200 items-center">
                          <Users size={14} color={UnefaColors.navy} />
                          <Text className="text-sm font-black text-slate-900 mt-1">
                            {career.alumnos}
                          </Text>
                          <Text className="text-[10px] font-semibold text-slate-500">
                            Total estudiantes
                          </Text>
                        </View>
                        <View className="flex-1 bg-white rounded-xl p-2.5 border border-slate-200 items-center">
                          <GraduationCap size={14} color={UnefaColors.blue} />
                          <Text className="text-sm font-black text-slate-900 mt-1">
                            {career.docentes}
                          </Text>
                          <Text className="text-[10px] font-semibold text-slate-500">
                            Profesores
                          </Text>
                        </View>
                        <View className="flex-1 bg-white rounded-xl p-2.5 border border-slate-200 items-center">
                          <Layers size={14} color="#0d9488" />
                          <Text className="text-sm font-black text-slate-900 mt-1">
                            {totalCareerSections || career.secciones}
                          </Text>
                          <Text className="text-[10px] font-semibold text-slate-500">
                            Secciones
                          </Text>
                        </View>
                      </View>

                      <Text className="text-[11px] font-black uppercase tracking-wider text-slate-600 mt-0.5">
                        Detalle por semestre
                      </Text>

                      {semesters.length === 0 ? (
                        <Text className="text-xs text-slate-400 text-center py-2">
                          No hay desglose por semestre registrado para esta carrera.
                        </Text>
                      ) : (
                        semesters.map((sem, idx) => {
                          const semLabel =
                            typeof sem.semester === 'number'
                              ? `${sem.semester}° Semestre`
                              : String(sem.semester);

                          return (
                            <View
                              key={`${career.id}-sem-${idx}`}
                              className="bg-white rounded-xl p-3 border border-slate-200">
                              <Text className="text-xs font-black text-slate-900 mb-1.5">
                                {semLabel}
                              </Text>
                              <View className="flex-row justify-between">
                                <Text className="text-[11px] font-semibold text-slate-600">
                                  Estudiantes:{' '}
                                  <Text className="font-black text-slate-900">
                                    {getSemStudents(sem)}
                                  </Text>
                                </Text>
                                <Text className="text-[11px] font-semibold text-slate-600">
                                  Profesores:{' '}
                                  <Text className="font-black text-slate-900">
                                    {getSemTeachers(sem)}
                                  </Text>
                                </Text>
                                <Text className="text-[11px] font-semibold text-slate-600">
                                  Secciones:{' '}
                                  <Text className="font-black text-slate-900">
                                    {getSemSections(sem)}
                                  </Text>
                                </Text>
                              </View>
                            </View>
                          );
                        })
                      )}
                    </View>
                  ) : null}
                </View>
              );
            })}
          </View>
        )}
      </View>

      {/* Profesores dictando clases en el período activo (sin duplicados) */}
      {periodActive && activeTeachingTeachers.length > 0 ? (
        <View className="bg-white rounded-[18px] p-4 border border-slate-200 gap-2.5">
          <View className="flex-row items-center gap-2">
            <BookOpen size={18} color={UnefaColors.navy} />
            <View>
              <Text className="text-[10px] font-black tracking-widest uppercase text-slate-400">
                DOCENCIA ACTIVA
              </Text>
              <Text className="text-base font-black text-slate-900">
                Profesores dictando clases ({activeTeachingTeachers.length})
              </Text>
            </View>
          </View>

          <View className="gap-1.5">
            {activeTeachingTeachers.map((teacher) => (
              <View
                key={teacher.key}
                className="flex-row items-center justify-between rounded-xl bg-slate-50 border border-slate-200 px-3 py-2">
                <View className="flex-1 pr-2">
                  <Text className="text-xs font-black text-slate-900">{teacher.name}</Text>
                  <Text className="text-[11px] font-semibold text-slate-500">
                    {teacher.careers.join(' · ')}
                  </Text>
                </View>
                <View className="px-2 py-1 rounded-md bg-slate-200">
                  <Text className="text-[10px] font-black text-slate-700">
                    {teacher.sectionsCount} {teacher.sectionsCount === 1 ? 'clase' : 'clases'}
                  </Text>
                </View>
              </View>
            ))}
          </View>
        </View>
      ) : null}
    </View>
  );
}