/** Registro de asistencias del estudiante: métricas, justificativo digital y avance por cátedra. */
import React, { useCallback, useEffect, useRef, useState } from 'react';
import { View, Text, Pressable, StyleSheet, Animated } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { MotiView } from 'moti';
import {
  ListChecks,
  CheckCircle2,
  XCircle,
  X,
  Clock,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import {
  getStudentAttendances,
  type AttendanceSummary,
  type StudentEnrollmentAttendance,
} from '@/services/attendance';
import type { RoleConfig } from './types';
import { MetricsGrid } from './MetricsGrid';
import { MotiSkeleton } from './MotiSkeleton';

export interface EstudianteAsistenciaViewProps {
  config?: RoleConfig;
  enrollments?: StudentEnrollmentAttendance[];
  onPressSubject?: (sectionId: number, subjectName: string) => void;
}

type ToastTone = 'error' | 'success';

interface ToastBannerState {
  visible: boolean;
  tone: ToastTone;
  title: string;
  message: string;
}

function timingTransition(duration: number, delay = 0): any {
  return {
    type: 'timing',
    duration,
    delay,
  };
}

function MetricCardWithSkeleton({ index = 0 }: { index?: number }) {
  return (
    <MotiView
      from={{ opacity: 0.45, translateY: 8 }}
      animate={{ opacity: 1, translateY: 0 }}
      transition={timingTransition(320, index * 70)}
      className="flex-1 min-w-[45%] bg-white rounded-2xl p-3.5 border border-slate-200 items-center gap-2">
      <MotiSkeleton width={68} height={24} radius={8} />
      <MotiSkeleton width={104} height={12} radius={6} />
    </MotiView>
  );
}

function SubjectAttendanceCardSkeleton({ index = 0 }: { index?: number }) {
  return (
    <MotiView
      from={{ opacity: 0.45, translateY: 8 }}
      animate={{ opacity: 1, translateY: 0 }}
      transition={timingTransition(350, index * 80)}
      className="bg-slate-50 rounded-2xl p-3.5 mb-2.5 border border-slate-200 gap-2">
      <View className="flex-row justify-between items-center">
        <MotiSkeleton width={64} height={18} radius={6} />
        <MotiSkeleton width={48} height={20} radius={10} />
      </View>
      <MotiSkeleton width={190} height={15} radius={6} />
      <MotiSkeleton width={135} height={12} radius={6} />
      <View className="flex-row justify-between items-center pt-2 border-t border-slate-200">
        <MotiSkeleton width={86} height={12} radius={6} />
        <MotiSkeleton width={72} height={12} radius={6} />
      </View>
    </MotiView>
  );
}

export function EstudianteAsistenciaView({
  enrollments: initialEnrollments,
  onPressSubject,
}: EstudianteAsistenciaViewProps) {
  const insets = useSafeAreaInsets();
  const [loading, setLoading] = useState<boolean>(true);
  const [summary, setSummary] = useState<AttendanceSummary | null>(null);
  const [enrollments, setEnrollments] = useState<StudentEnrollmentAttendance[]>(
    initialEnrollments ?? [],
  );

  // ─────────────────────────────────────────────────────────────
  // ✅ FIX LOOP INFINITO:
  //    initialEnrollments se guarda en un ref para que no dispare
  //    el useEffect/useCallback en cada render del padre.
  // ─────────────────────────────────────────────────────────────
  const initialEnrollmentsRef = useRef<StudentEnrollmentAttendance[]>(
    initialEnrollments ?? [],
  );

  useEffect(() => {
    if (Array.isArray(initialEnrollments)) {
      initialEnrollmentsRef.current = initialEnrollments;
    }
  }, [initialEnrollments]);

  const [toast, setToast] = useState<ToastBannerState>({
    visible: false,
    tone: 'error',
    title: '',
    message: '',
  });
  const toastAnim = useRef(new Animated.Value(0)).current;
  const toastTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const clearToastTimer = () => {
    if (toastTimerRef.current) {
      clearTimeout(toastTimerRef.current);
      toastTimerRef.current = null;
    }
  };

  const dismissToast = () => {
    clearToastTimer();
    Animated.timing(toastAnim, {
      toValue: 0,
      duration: 180,
      useNativeDriver: true,
    }).start(({ finished }) => {
      if (finished) {
        setToast((prev) => ({ ...prev, visible: false }));
      }
    });
  };

  const showToast = (
    tone: ToastTone,
    title: string,
    message: string,
    durationMs = 3400,
  ) => {
    clearToastTimer();
    setToast({ visible: true, tone, title, message });
    toastAnim.setValue(0);
    Animated.timing(toastAnim, {
      toValue: 1,
      duration: 220,
      useNativeDriver: true,
    }).start();

    toastTimerRef.current = setTimeout(() => {
      dismissToast();
    }, durationMs);
  };

  useEffect(() => {
    return () => {
      clearToastTimer();
    };
  }, []);

  // ✅ useCallback SIN dependencias → se crea una sola vez
  const loadAttendances = useCallback(async () => {
    setLoading(true);
    try {
      const data = await getStudentAttendances();
      setSummary(data.summary);

      if (Array.isArray(data.enrollments) && data.enrollments.length > 0) {
        setEnrollments(data.enrollments);
      } else if (
        Array.isArray(initialEnrollmentsRef.current) &&
        initialEnrollmentsRef.current.length > 0
      ) {
        setEnrollments(initialEnrollmentsRef.current);
      }
    } catch (err: any) {
      const msg =
        err?.message ?? 'No se pudo cargar el registro de asistencias.';
      showToast('error', 'Error al cargar asistencias', msg);
    } finally {
      setLoading(false);
    }
  }, []);

  // ✅ useEffect con [] → corre una sola vez al montar
  useEffect(() => {
    loadAttendances();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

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

  const isErrorToast = toast.tone === 'error';

  const renderToastBanner = () => {
    if (!toast.visible) return null;

    return (
      <Animated.View
        pointerEvents="box-none"
        style={{
          position: 'absolute',
          top: insets.top + 10,
          left: 16,
          right: 16,
          zIndex: 99999,
          elevation: 99999,
          opacity: toastAnim,
          transform: [
            {
              translateY: toastAnim.interpolate({
                inputRange: [0, 1],
                outputRange: [-18, 0],
              }),
            },
          ],
        }}>
        <View
          className={`mx-auto w-full max-w-[480px] rounded-2xl border p-3.5 shadow-xl ${
            isErrorToast
              ? 'border-red-700 bg-red-600'
              : 'border-emerald-700 bg-emerald-600'
          }`}>
          <View className="flex-row items-center gap-3">
            {isErrorToast ? (
              <XCircle size={20} color="#ffffff" />
            ) : (
              <CheckCircle2 size={20} color="#ffffff" />
            )}
            <View className="flex-1 gap-0.5">
              <Text className="text-xs font-black text-white">
                {toast.title}
              </Text>
              <Text className="text-[11px] leading-[16px] text-white/95">
                {toast.message}
              </Text>
            </View>
            <Pressable
              onPress={dismissToast}
              className="h-7 w-7 items-center justify-center rounded-full bg-white/15">
              <X size={14} color="#ffffff" />
            </Pressable>
          </View>
        </View>
      </Animated.View>
    );
  };

  return (
    <View className="gap-5">
      <MotiView
        from={{ opacity: 0.4, translateY: 8 }}
        animate={{ opacity: 1, translateY: 0 }}
        transition={timingTransition(300)}
        className="bg-white rounded-[18px] p-4 border border-slate-200">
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
      </MotiView>

      {loading ? (
        <View className="flex-row flex-wrap gap-2.5">
          <MetricCardWithSkeleton index={0} />
          <MetricCardWithSkeleton index={1} />
          <MetricCardWithSkeleton index={2} />
          <MetricCardWithSkeleton index={3} />
        </View>
      ) : (
        <MotiView
          from={{ opacity: 0, translateY: 10 }}
          animate={{ opacity: 1, translateY: 0 }}
          transition={timingTransition(320, 60)}>
          <MetricsGrid
            items={[
              { value: globalPct, label: 'Asistencia global', valueColor: UnefaColors.green },
              { value: `${attendedHours}/${totalHours}`, label: 'Horas asistidas', valueColor: UnefaColors.blue },
              { value: solventCount, label: 'Cátedras solventes', valueColor: '#0d9488' },
              { value: criticalAbsences, label: 'Inasistencias críticas', valueColor: UnefaColors.green },
            ]}
          />
        </MotiView>
      )}

      <MotiView
        from={{ opacity: 0.4, translateY: 8 }}
        animate={{ opacity: 1, translateY: 0 }}
        transition={timingTransition(340, 160)}
        className="bg-white rounded-[18px] p-4 border border-slate-200">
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
          <View>
            <SubjectAttendanceCardSkeleton index={0} />
            <SubjectAttendanceCardSkeleton index={1} />
            <SubjectAttendanceCardSkeleton index={2} />
          </View>
        ) : enrollments.length === 0 ? (
          <View className="bg-slate-50 rounded-2xl p-4 border border-slate-200">
            <Text className="text-xs font-bold text-slate-700">
              No hay asignaturas con registros de asistencia disponibles.
            </Text>
          </View>
        ) : (
          enrollments.map((item, idx) => {
            const pctNum = Number(item.attendance_percentage ?? 0);
            const pctText = Number.isFinite(pctNum) ? `${pctNum.toFixed(1)}%` : '0.0%';

            return (
              <MotiView
                key={String(item.section_id)}
                from={{ opacity: 0, translateY: 10 }}
                animate={{ opacity: 1, translateY: 0 }}
                transition={timingTransition(280, idx * 70)}>
                <Pressable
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
              </MotiView>
            );
          })
        )}
      </MotiView>

      {renderToastBanner()}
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