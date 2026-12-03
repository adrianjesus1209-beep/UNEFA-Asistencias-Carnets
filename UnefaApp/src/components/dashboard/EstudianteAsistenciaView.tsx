/** Registro de asistencias del estudiante: métricas, justificativo digital y avance por cátedra. */
import React, { useCallback, useEffect, useState } from 'react';
import { View, Text, Pressable, ActivityIndicator, StyleSheet } from 'react-native';
import {
  ListChecks,
  CheckCircle2,
  Clock,
  FileCheck2,
  AlertTriangle,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import {
  getStudentAttendances,
  type AttendanceSummary,
  type StudentEnrollmentAttendance,
} from '@/services/attendance';
import type { RoleConfig } from './types';
import { MetricsGrid } from './MetricsGrid';

export interface EstudianteAsistenciaViewProps {
  config?: RoleConfig;
  enrollments?: StudentEnrollmentAttendance[];
  onPressSubject?: (sectionId: number, subjectName: string) => void;
}

export function EstudianteAsistenciaView({
  enrollments: initialEnrollments,
  onPressSubject,
}: EstudianteAsistenciaViewProps) {
  const [loading, setLoading] = useState<boolean>(true);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [summary, setSummary] = useState<AttendanceSummary | null>(null);
  const [enrollments, setEnrollments] = useState<StudentEnrollmentAttendance[]>(
    initialEnrollments ?? [],
  );
  const [justificationSent, setJustificationSent] = useState<boolean>(false);

  const loadAttendances = useCallback(async () => {
    setLoading(true);
    setErrorMsg(null);
    try {
      const data = await getStudentAttendances();
      setSummary(data.summary);
      if (Array.isArray(data.enrollments) && data.enrollments.length > 0) {
        setEnrollments(data.enrollments);
      } else if (Array.isArray(initialEnrollments)) {
        setEnrollments(initialEnrollments);
      }
    } catch (err: any) {
      setErrorMsg(err?.message ?? 'No se pudo cargar el registro de asistencias.');
    } finally {
      setLoading(false);
    }
  }, [initialEnrollments]);

  useEffect(() => {
    loadAttendances();
  }, [loadAttendances]);

  const globalPct =
    typeof summary?.global_percentage === 'number'
      ? `${summary.global_percentage.toFixed(1)}%`
      : '0.0%';

  const attendedHours = Number(summary?.attended_hours ?? 0);
  const totalHours = Number(summary?.total_hours ?? 0);
  const solventCount =
    typeof summary?.solvent_subjects === 'number'
      ? String(summary.solvent_subjects)
      : String(enrollments.length);
  const criticalAbsences =
    typeof summary?.critical_absences === 'number'
      ? String(summary.critical_absences)
      : '0';

  return (
    <View className="gap-5">
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row items-center gap-2 mb-1">
          <ListChecks size={18} color={UnefaColors.blue} />
          <Text
            className="text-[10px] font-black tracking-widest uppercase"
            style={{ color: UnefaColors.blue }}>
            CONTROL DE ASISTENCIAS
          </Text>
        </View>
        <Text className="text-lg font-black text-slate-900 mb-1">
          Registro Oficial de Asistencias
        </Text>
        <Text className="text-xs text-slate-500 leading-relaxed">
          Seguimiento consolidado de asistencia por cátedra y estado de solvencia reglamentaria.
        </Text>
      </View>

      <MetricsGrid
        items={[
          { value: globalPct, label: 'Asistencia global', valueColor: UnefaColors.green },
          { value: `${attendedHours}/${totalHours}`, label: 'Horas asistidas', valueColor: UnefaColors.blue },
          { value: solventCount, label: 'Cátedras solventes', valueColor: '#0d9488' },
          { value: criticalAbsences, label: 'Inasistencias críticas', valueColor: UnefaColors.green },
        ]}
      />

      {justificationSent ? (
        <View className="flex-row items-center gap-3 bg-emerald-50 border border-emerald-300 rounded-2xl p-4">
          <CheckCircle2 size={20} color="#059669" />
          <View className="flex-1">
            <Text className="text-xs font-black text-emerald-900">
              Solicitud de Justificación Enviada
            </Text>
            <Text className="text-[11px] text-emerald-700">
              Su justificativo fue registrado para revisión por la Coordinación Académica.
            </Text>
          </View>
        </View>
      ) : (
        <View className="bg-white rounded-[18px] p-4 border border-slate-200">
          <View className="flex-row items-center justify-between mb-2">
            <View className="flex-row items-center gap-2">
              <FileCheck2 size={16} color={UnefaColors.blue} />
              <Text className="text-xs font-black text-slate-900">
                Justificación de Inasistencia
              </Text>
            </View>
            <View className="px-2 py-0.5 rounded bg-blue-50">
              <Text className="text-[10px] font-bold text-unefa-blue">Digital</Text>
            </View>
          </View>
          <Text className="text-xs text-slate-500 mb-3 leading-4">
            Si tuviste una falta justificada por motivos de salud o laborales, puedes consignar tu
            comprobante digital.
          </Text>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Consignar justificativo de inasistencia"
            onPress={() => setJustificationSent(true)}
            className="py-2.5 px-4 rounded-xl items-center bg-slate-100 border border-slate-300 active:bg-slate-200">
            <Text className="text-xs font-black text-slate-800">
              Consignar Justificativo Médico / Laboral
            </Text>
          </Pressable>
        </View>
      )}

      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row justify-between items-start mb-3.5">
          <View>
            <Text className="text-base font-black text-slate-900">
              Asignaturas Inscritas
            </Text>
            <Text className="text-xs text-slate-400">
              Porcentaje acumulado por materia
            </Text>
          </View>
          <View className="flex-row items-center gap-1 bg-green-100 px-2 py-1 rounded-lg">
            <CheckCircle2 size={12} color={UnefaColors.green} />
            <Text className="text-[11px] font-black text-green-700">Reglamento 75%</Text>
          </View>
        </View>

        {loading ? (
          <View className="py-6 items-center justify-center">
            <ActivityIndicator size="small" color={UnefaColors.navy} />
            <Text className="text-xs font-semibold text-slate-500 mt-2">
              Cargando asignaturas...
            </Text>
          </View>
        ) : errorMsg ? (
          <View className="bg-red-50 border border-red-200 rounded-2xl p-3.5">
            <Text className="text-xs font-bold text-red-700">{errorMsg}</Text>
          </View>
        ) : enrollments.length === 0 ? (
          <View className="bg-slate-50 rounded-2xl p-4 border border-slate-200">
            <Text className="text-xs font-bold text-slate-700">
              No hay asignaturas con registros de asistencia disponibles.
            </Text>
          </View>
        ) : (
          enrollments.map((item) => {
            const pctNum = Number(item.attendance_percentage ?? 0);
            const pctText = Number.isFinite(pctNum) ? `${pctNum.toFixed(1)}%` : '0.0%';

            return (
              <Pressable
                key={String(item.section_id)}
                disabled={!onPressSubject}
                onPress={() => onPressSubject?.(Number(item.section_id), item.subject_name)}
                className="bg-slate-50 rounded-2xl p-3.5 mb-2.5 border border-slate-200 active:opacity-80">
                <View className="flex-row justify-between items-center mb-1.5">
                  <View className="bg-slate-200 px-1.5 py-0.5 rounded-md">
                    <Text className="text-[10px] font-black text-slate-700 font-mono">
                      {item.subject_code}
                    </Text>
                  </View>
                  <View
                    className="px-2 py-0.5 rounded-xl"
                    style={{ backgroundColor: 'rgba(4, 15, 217, 0.1)' }}>
                    <Text className="text-[11px] font-black" style={{ color: UnefaColors.blue }}>
                      {pctText}
                    </Text>
                  </View>
                </View>

                <Text className="text-sm font-black text-slate-900 mb-0.5">{item.subject_name}</Text>
                <Text className="text-xs text-slate-500 mb-2">{item.teacher_name}</Text>

                <View className="flex-row justify-between items-center pt-2" style={styles.footerBorder}>
                  <View className="flex-row items-center gap-1">
                    <Clock size={12} color="#64748b" />
                    <Text className="text-[11px] font-semibold text-slate-400">
                      {item.classroom ? `Aula ${item.classroom}` : 'Sección activa'}
                    </Text>
                  </View>
                  <Text className="text-[11px] font-bold" style={{ color: UnefaColors.blue }}>
                    {item.attended_sessions ?? 0}/{item.total_sessions ?? 0} sesiones
                  </Text>
                </View>
              </Pressable>
            );
          })
        )}

        <View className="flex-row items-center gap-2 mt-2 pt-2 border-t border-slate-100 justify-center">
          <AlertTriangle size={14} color="#d97706" />
          <Text className="text-[11px] font-semibold text-slate-500">
            Límite mínimo aprobatorio reglamentario: 75% de asistencia
          </Text>
        </View>
      </View>
    </View>
  );
}

export default EstudianteAsistenciaView;

const styles = StyleSheet.create({
  footerBorder: {
    borderTopWidth: StyleSheet.hairlineWidth,
    borderTopColor: '#e2e8f0',
  },
});