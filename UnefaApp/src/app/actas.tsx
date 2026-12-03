import React, { useCallback, useEffect, useState } from 'react';
import {
  View,
  Text,
  Pressable,
  ScrollView,
  StyleSheet,
  ActivityIndicator,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useLocalSearchParams, useRouter } from 'expo-router';
import {
  ClipboardList,
  CheckCircle2,
  XCircle,
  ScanQrCode,
  Clock,
  ShieldCheck,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { apiRequest } from '@/services/api';
import { getToken } from '@/services/tokenStorage';
import { useAlert } from '@/context/AlertContext';
import { Header } from '@/components/Header';
import { MetricsGrid } from '@/components/dashboard/MetricsGrid';
import { QrModal } from '@/components/QrModal';

type DbAttendanceStatus = 'Present' | 'Late' | 'Excused' | 'Absent';

interface SessionHistoryItem {
  session_id: number;
  week_number: number | null;
  session_date: string;
  session_status: string;
  attendance_status: DbAttendanceStatus;
  registration_method: 'QR' | 'Manual' | null;
  observation: string | null;
  recorded_at: string | null;
}

interface ActaStudent {
  id: number;
  qr_token?: string;
  name: string;
  cedula: string;
  status: 'asistente' | 'inasistente';
  attendance_status: DbAttendanceStatus;
  registration_method: 'QR' | 'Manual' | null;
  observation: string | null;
  present_count: number;
  late_count: number;
  excused_count: number;
  absent_count: number;
  total_sessions: number;
  history: SessionHistoryItem[];
}

interface ActaCourse {
  id: number;
  section: string;
  name: string;
  subject_code?: string;
  room: string;
  schedule: string;
  sessions_count?: number;
  open_session_id?: number | null;
  students_count?: number;
  total_present?: number;
  total_late?: number;
  total_excused?: number;
  total_absent?: number;
  attendance_rate?: number;
  students: ActaStudent[];
}

const STATUS_LABELS: Record<DbAttendanceStatus, string> = {
  Present: 'Asistente',
  Late: 'Retardo',
  Excused: 'Justificado',
  Absent: 'Inasistente',
};

function StatusChip({ status }: { status: DbAttendanceStatus }) {
  const config: Record<
    DbAttendanceStatus,
    { label: string; bg: string; color: string; icon: React.ReactNode }
  > = {
    Present: {
      label: STATUS_LABELS.Present,
      bg: UnefaColors.greenSoft,
      color: UnefaColors.green,
      icon: <CheckCircle2 size={12} color={UnefaColors.green} />,
    },
    Late: {
      label: STATUS_LABELS.Late,
      bg: 'rgba(217, 119, 6, 0.12)',
      color: '#d97706',
      icon: <Clock size={12} color="#d97706" />,
    },
    Excused: {
      label: STATUS_LABELS.Excused,
      bg: 'rgba(37, 99, 235, 0.12)',
      color: '#2563eb',
      icon: <ShieldCheck size={12} color="#2563eb" />,
    },
    Absent: {
      label: STATUS_LABELS.Absent,
      bg: 'rgba(217, 41, 41, 0.1)',
      color: UnefaColors.red,
      icon: <XCircle size={12} color={UnefaColors.red} />,
    },
  };

  const current = config[status] ?? config.Absent;

  return (
    <View
      className="px-2.5 py-1 rounded-full flex-row items-center gap-1"
      style={{ backgroundColor: current.bg }}>
      {current.icon}
      <Text
        className="text-[10px] font-black uppercase tracking-wide"
        style={{ color: current.color }}>
        {current.label}
      </Text>
    </View>
  );
}

export default function ActasScreen() {
  const router = useRouter();
  const params = useLocalSearchParams<{ course?: string }>();
  const { showSuccess, showError, showConfirm } = useAlert();

  const [courses, setCourses] = useState<ActaCourse[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [qrOpen, setQrOpen] = useState(false);
  const [expandedStudentId, setExpandedStudentId] = useState<number | null>(null);
  const [savingKey, setSavingKey] = useState<string | null>(null);

  const loadCourses = useCallback(async (silent = false) => {
    if (!silent) {
      setLoading(true);
    }
    setErrorMsg(null);
    try {
      const token = await getToken();
      if (!token) {
        setCourses([]);
        setLoading(false);
        return;
      }

      const data = await apiRequest<{ courses?: ActaCourse[] }>('/api/v1/teacher/courses', {
        method: 'GET',
        token,
      });

      const list = Array.isArray(data?.courses) ? data.courses : [];
      setCourses(list);
    } catch (err: any) {
      setCourses([]);
      setErrorMsg(err?.message ?? 'No se pudieron cargar las actas de asistencia.');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadCourses(false);
  }, [loadCourses]);

  const selectedCourse =
    courses.find((c) => String(c.id) === String(params.course)) ?? courses[0] ?? null;

  const students = selectedCourse?.students ?? [];
  const totalStudents = selectedCourse?.students_count ?? students.length;
  const totalPresentCourse =
    selectedCourse?.total_present ??
    students.reduce((sum, s) => sum + (s.present_count ?? 0), 0);
  const totalAbsentCourse =
    selectedCourse?.total_absent ??
    students.reduce((sum, s) => sum + (s.absent_count ?? 0), 0);

  const selectCourse = (id: string) => {
    setExpandedStudentId(null);
    router.setParams({ course: id });
  };

  const executeAttendanceSave = useCallback(
    async (
      payload: { studentId?: number; qrCode?: string },
      attendanceStatus: DbAttendanceStatus,
      method: 'QR' | 'Manual',
    ) => {
      if (!selectedCourse) return;
      const key = `${payload.studentId ?? payload.qrCode}-${attendanceStatus}-${method}`;
      setSavingKey(key);
      try {
        const token = await getToken();
        if (!token) {
          showError('Sesión requerida', 'Inicia sesión nuevamente para registrar asistencia.');
          return;
        }

        const res = await apiRequest<{ ok?: boolean; status?: DbAttendanceStatus; message?: string }>(
          '/api/v1/teacher/attendance',
          {
            method: 'POST',
            token,
            body: {
              section_id: Number(selectedCourse.id),
              session_id: selectedCourse.open_session_id ? Number(selectedCourse.open_session_id) : null,
              student_id: payload.studentId ? Number(payload.studentId) : null,
              qr_code: payload.qrCode ?? null,
              attendance_status: attendanceStatus,
              registration_method: method,
            },
          },
        );

        await loadCourses(true);
        const savedStatus = res?.status ?? attendanceStatus;
        showSuccess(
          'Guardado en base de datos',
          res?.message ?? `Estado ${STATUS_LABELS[savedStatus]} registrado (${method}).`,
        );
      } catch (err: any) {
        showError('Error al registrar', err?.message ?? 'No se pudo guardar la asistencia.');
      } finally {
        setSavingKey(null);
      }
    },
    [selectedCourse, loadCourses, showError, showSuccess],
  );

  const requestManualAttendanceConfirm = (
    student: ActaStudent,
    attendanceStatus: DbAttendanceStatus,
  ) => {
    const statusLabel = STATUS_LABELS[attendanceStatus];
    showConfirm({
      tone: attendanceStatus === 'Absent' ? 'danger' : 'confirm',
      title: 'Confirmar registro manual',
      message: `¿Registrar a ${student.name} (${student.cedula}) como ${statusLabel} en ${selectedCourse?.section ?? 'la materia'}?`,
      confirmLabel: 'Confirmar y guardar',
      cancelLabel: 'Cancelar',
      onConfirm: async () => {
        await executeAttendanceSave({ studentId: student.id }, attendanceStatus, 'Manual');
      },
    });
  };

  const handleQrScanned = async (rawValue: string) => {
    setQrOpen(false);
    await executeAttendanceSave({ qrCode: rawValue }, 'Present', 'QR');
  };

  return (
    <SafeAreaView className="flex-1 bg-white">
      <Header subtitle="Actas de asistencia" showBack={true} />

      <ScrollView
        className="flex-1"
        contentContainerStyle={{ paddingBottom: 96 }}
        showsVerticalScrollIndicator={false}>
        <View className="w-full px-4 pt-4" style={{ maxWidth: 480 }}>
          <View className="flex-row items-center gap-3 mb-4">
            <View
              className="w-11 h-11 rounded-2xl items-center justify-center"
              style={{ backgroundColor: 'rgba(13, 148, 136, 0.1)' }}>
              <ClipboardList size={22} color="#0d9488" />
            </View>
            <View className="flex-1">
              <Text
                className="text-[10px] font-black tracking-widest uppercase mb-0.5"
                style={{ color: UnefaColors.blue }}>
                CONTROL DE ASISTENCIA
              </Text>
              <Text className="text-base font-black text-slate-900">Actas por Materia</Text>
            </View>
          </View>

          {loading ? (
            <View className="py-12 items-center justify-center">
              <ActivityIndicator size="large" color={UnefaColors.navy} />
              <Text className="mt-2 text-xs font-semibold text-slate-500">
                Consultando actas en el sistema...
              </Text>
            </View>
          ) : errorMsg ? (
            <View className="bg-red-50 border border-red-200 rounded-2xl p-4">
              <Text className="text-xs font-bold text-red-700">{errorMsg}</Text>
            </View>
          ) : courses.length === 0 || !selectedCourse ? (
            <View className="bg-slate-50 border border-slate-200 rounded-2xl p-5">
              <Text className="text-sm font-black text-slate-800 mb-1">
                Sin asignaturas o actas registradas
              </Text>
              <Text className="text-xs text-slate-500">
                No hay secciones o registros de asistencia disponibles en la base de datos.
              </Text>
            </View>
          ) : (
            <>
              <Text className="text-[11px] font-black uppercase tracking-wide text-slate-400 mb-2">
                Materia / Sección
              </Text>
              <ScrollView
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={{ gap: 8, paddingRight: 16 }}
                className="mb-4">
                {courses.map((c) => {
                  const isActive = String(c.id) === String(selectedCourse.id);
                  return (
                    <Pressable
                      key={c.id}
                      onPress={() => selectCourse(String(c.id))}
                      accessibilityRole="button"
                      accessibilityState={{ selected: isActive }}
                      className={`px-3.5 py-2 rounded-xl border ${
                        isActive ? 'border-transparent' : 'border-slate-200 bg-white'
                      }`}
                      style={isActive ? { backgroundColor: '#0d9488' } : undefined}>
                      <Text
                        className={`text-[12px] font-black ${
                          isActive ? 'text-white' : 'text-slate-600'
                        }`}>
                        {c.section}
                      </Text>
                    </Pressable>
                  );
                })}
              </ScrollView>

              <View className="bg-white rounded-[18px] p-4 border border-slate-200 mb-4">
                <View className="flex-row justify-between items-start mb-2">
                  <View className="flex-1 pr-3">
                    <Text
                      className="text-[11px] font-black uppercase mb-0.5"
                      style={{ color: '#0d9488' }}>
                      {selectedCourse.section}
                      {selectedCourse.subject_code ? ` · ${selectedCourse.subject_code}` : ''}
                    </Text>
                    <Text className="text-[15px] font-black text-slate-900">
                      {selectedCourse.name}
                    </Text>
                  </View>
                  <View
                    className="px-2 py-1 rounded-xl"
                    style={{ backgroundColor: 'rgba(13, 148, 136, 0.1)' }}>
                    <Text className="text-[11px] font-black" style={{ color: '#0d9488' }}>
                      {selectedCourse.room || 'Sin aula'}
                    </Text>
                  </View>
                </View>
                <Text className="text-[11px] font-semibold text-slate-500">
                  {selectedCourse.schedule || 'Horario no asignado'} ·{' '}
                  {selectedCourse.sessions_count ?? 0} sesiones
                </Text>
              </View>

              <MetricsGrid
                items={[
                  { value: String(totalStudents), label: 'Inscritos materia' },
                  {
                    value: String(totalPresentCourse),
                    label: 'Total asistencias',
                    valueColor: UnefaColors.green,
                  },
                  {
                    value: String(totalAbsentCourse),
                    label: 'Total inasistencias',
                    valueColor: UnefaColors.red,
                  },
                ]}
              />

              <View className="bg-white rounded-[18px] border border-slate-200 mt-4 overflow-hidden">
                <View className="flex-row items-center justify-between px-3.5 py-3 bg-slate-50 border-b border-slate-200">
                  <Text
                    className="text-[10px] font-black uppercase tracking-wide"
                    style={{ color: UnefaColors.blue }}>
                    Estudiantes de la materia ({students.length})
                  </Text>
                  <Text className="text-[10px] font-black uppercase tracking-wide text-slate-400">
                    Registro manual
                  </Text>
                </View>

                {students.length === 0 ? (
                  <View className="p-4">
                    <Text className="text-xs text-slate-500 text-center">
                      No hay estudiantes inscritos en esta materia.
                    </Text>
                  </View>
                ) : (
                  students.map((student, idx) => {
                    const isExpanded = expandedStudentId === student.id;
                    const busyPresent = savingKey === `${student.id}-Present-Manual`;
                    const busyAbsent = savingKey === `${student.id}-Absent-Manual`;

                    return (
                      <View
                        key={student.id}
                        className={idx % 2 === 1 ? 'bg-slate-50' : 'bg-white'}
                        style={{
                          borderBottomWidth: idx === students.length - 1 ? 0 : 1,
                          borderBottomColor: '#e2e8f0',
                        }}>
                        <View className="px-3.5 py-3 gap-2.5">
                          <Pressable
                            onPress={() =>
                              setExpandedStudentId(isExpanded ? null : student.id)
                            }
                            className="flex-row items-center justify-between gap-2">
                            <View className="flex-1">
                              <Text
                                className="text-[13px] font-black text-slate-900"
                                numberOfLines={2}>
                                {idx + 1}. {student.name}
                              </Text>
                              <Text className="text-[11px] font-semibold text-slate-400">
                                {student.cedula}
                                {student.registration_method
                                  ? ` · Último: ${student.registration_method}`
                                  : ''}
                              </Text>
                              <Text className="text-[10px] font-bold text-slate-500 mt-0.5">
                                Asist: {student.present_count} · Ret: {student.late_count} ·
                                Just: {student.excused_count} · Fal: {student.absent_count}
                              </Text>
                            </View>
                            <StatusChip status={student.attendance_status} />
                          </Pressable>

                          <View className="flex-row gap-2">
                            <Pressable
                              disabled={Boolean(savingKey)}
                              onPress={() =>
                                requestManualAttendanceConfirm(student, 'Present')
                              }
                              className="flex-1 py-2 rounded-xl bg-emerald-600 items-center active:opacity-85">
                              <Text className="text-[11px] font-black text-white">
                                {busyPresent ? 'Guardando...' : 'Asistente'}
                              </Text>
                            </Pressable>
                            <Pressable
                              disabled={Boolean(savingKey)}
                              onPress={() =>
                                requestManualAttendanceConfirm(student, 'Absent')
                              }
                              className="flex-1 py-2 rounded-xl bg-red-600 items-center active:opacity-85">
                              <Text className="text-[11px] font-black text-white">
                                {busyAbsent ? 'Guardando...' : 'Inasistente'}
                              </Text>
                            </Pressable>
                          </View>
                        </View>

                        {isExpanded ? (
                          <View className="px-3.5 pb-3.5 pt-1 gap-2 bg-slate-50/90">
                            <Text className="text-[10px] font-black uppercase text-slate-500">
                              Otros estados manuales
                            </Text>
                            <View className="flex-row gap-2">
                              <Pressable
                                disabled={Boolean(savingKey)}
                                onPress={() =>
                                  requestManualAttendanceConfirm(student, 'Late')
                                }
                                className="flex-1 py-1.5 rounded-lg bg-amber-50 border border-amber-200 items-center">
                                <Text className="text-[11px] font-bold text-amber-800">
                                  Retardo
                                </Text>
                              </Pressable>
                              <Pressable
                                disabled={Boolean(savingKey)}
                                onPress={() =>
                                  requestManualAttendanceConfirm(student, 'Excused')
                                }
                                className="flex-1 py-1.5 rounded-lg bg-blue-50 border border-blue-200 items-center">
                                <Text className="text-[11px] font-bold text-blue-800">
                                  Justificado
                                </Text>
                              </Pressable>
                            </View>

                            <Text className="text-[10px] font-black uppercase text-slate-500 mt-1">
                              Historial por sesión
                            </Text>
                            {student.history.length === 0 ? (
                              <Text className="text-[11px] text-slate-400">
                                Sin sesiones registradas aún.
                              </Text>
                            ) : (
                              student.history.map((h) => (
                                <View
                                  key={h.session_id}
                                  className="flex-row items-center justify-between bg-white px-2.5 py-2 rounded-xl border border-slate-200">
                                  <View className="flex-1 pr-2">
                                    <Text className="text-[11px] font-bold text-slate-800">
                                      {h.week_number ? `Sem ${h.week_number} · ` : ''}
                                      {h.session_date}
                                    </Text>
                                    <Text className="text-[10px] text-slate-500">
                                      {h.registration_method
                                        ? `Vía ${h.registration_method}`
                                        : 'Sin registro'}
                                    </Text>
                                  </View>
                                  <StatusChip status={h.attendance_status} />
                                </View>
                              ))
                            )}
                          </View>
                        ) : null}
                      </View>
                    );
                  })
                )}
              </View>
            </>
          )}
        </View>
      </ScrollView>

      <Pressable
        accessibilityRole="button"
        accessibilityLabel="Escanear QR de carnet"
        onPress={() => setQrOpen(true)}
        className="absolute right-5 bottom-6 z-50 w-[60px] h-[60px] rounded-full items-center justify-center"
        style={[styles.fab, { backgroundColor: UnefaColors.gold }]}
        hitSlop={8}>
        <ScanQrCode size={26} color={UnefaColors.navy} strokeWidth={2.2} />
      </Pressable>

      <QrModal
        visible={qrOpen}
        onClose={() => setQrOpen(false)}
        onScanned={handleQrScanned}
      />
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  fab: {
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.25,
    shadowRadius: 8,
    elevation: 8,
  },
});
