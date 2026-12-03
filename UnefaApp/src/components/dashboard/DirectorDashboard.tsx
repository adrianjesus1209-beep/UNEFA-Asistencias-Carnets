<<<<<<< HEAD
import React, { useCallback, useEffect, useState } from 'react';
import { View, Text, ActivityIndicator, Pressable } from 'react-native';
import { ChevronDown, ChevronUp, Users, GraduationCap, Layers } from 'lucide-react-native';
=======
/** Panel directivo: métricas del núcleo, asistencia por facultad con barras y acciones estratégicas. */
import React from 'react';
import { View, Text } from 'react-native';
import { Building2, QrCode, Users, ShieldCheck } from 'lucide-react-native';
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
import { UnefaColors } from '@/constants/theme';
import { MetricsGrid } from './MetricsGrid';
import {
  DirectorCareerItem,
  DirectorDashboardPayload,
  DirectorSemesterBreakdown,
  getDirectorDashboard,
} from '@/services/director';

<<<<<<< HEAD
function getSemStudents(sem: DirectorSemesterBreakdown): number {
  return Number(sem.students ?? sem.estudiantes ?? 0);
}
=======
const FACULTIES = [
  { fac: 'Facultad de Ingeniería', rate: '96.2%', pct: 96 },
  { fac: 'Facultad de Ciencias Sociales', rate: '93.5%', pct: 93 },
  { fac: 'Técnico Superior Universitario', rate: '95.0%', pct: 95 },
];
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069

function getSemTeachers(sem: DirectorSemesterBreakdown): number {
  return Number(sem.teachers ?? sem.profesores ?? 0);
}

<<<<<<< HEAD
function getSemSections(sem: DirectorSemesterBreakdown): number {
  return Number(sem.sections ?? sem.secciones ?? 0);
}
=======
const DIRECTOR_ACTIONS = [
  { title: 'Reporte al Vicerrectorado Académico', desc: 'Consolidado de auditoría semestral y rendimiento de núcleos' },
  { title: 'Auditoría Integral del Portal', desc: 'Supervisión de actas de grado y récord académico nacional' },
  { title: 'Plan Soberanía y Defensa 2026', desc: 'Seguimiento de convenios tecnológicos con la FANB' },
  { title: 'Aprobación de cupos de ingreso 2026-II', desc: 'Planificación de cupos para nuevos estudiantes' },
];
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069

export function DirectorDashboard() {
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
  }, [loadDashboard]);

  if (isLoading && !data) {
    return (
      <View className="bg-white rounded-[18px] p-6 border border-slate-200 items-center justify-center">
        <ActivityIndicator size="large" color={UnefaColors.navy} />
        <Text className="mt-2.5 text-xs font-bold text-slate-500">
          Cargando datos de dirección...
        </Text>
      </View>
    );
  }

  const carreras: DirectorCareerItem[] = Array.isArray(data?.carreras) ? data.carreras : [];

  const totalEstudiantesRegistrados =
    data?.metricas?.estudiantes_registrados ?? data?.metricas?.matricula_total ?? 0;

  const totalProfesoresActivos = data?.metricas?.profesores_activos ?? 0;

  const periodoNombre = data?.periodo?.nombre || '';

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
            value: `${carreras.length}`,
            label: 'Carreras registradas',
            valueColor: '#0d9488',
          },
          {
            value: `${data?.coordinadores?.length ?? 0}`,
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
              Toca una carrera para ver el detalle real por semestre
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
            No hay carreras registradas.
          </Text>
        ) : (
          <View className="gap-2.5">
            {carreras.map((career) => {
              const isExpanded = selectedCareerId === career.id;
              const pct = Math.min(100, Math.max(0, Number(career.porcentaje_base ?? 0)));
              const semesters = Array.isArray(career.semestres) ? career.semestres : [];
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
                            {totalCareerSections}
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
                          No hay registros por semestre para esta carrera en el período actual.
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
    </View>
  );
}