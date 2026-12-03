/** Pantalla de actas: agrega fecha de clase en BD, habilita Asistente/Inasistente, historial BD y bloqueo 24h. */
import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useLocalSearchParams, useRouter } from 'expo-router';
import {
  CalendarPlus,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  ClipboardList,
  Clock,
  History,
  ScanQrCode,
  UserCheck,
  UserX,
  XCircle,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { Header } from '@/components/Header';
import { MetricsGrid } from '@/components/dashboard/MetricsGrid';
import { QrModal } from '@/components/QrModal';
import { useAlert } from '@/context/AlertContext';
import {
  createClassSession,
  formatRemainingLock,
  getAttendanceLocks,
  getStudentLockExpiry,
  getTeacherCourses,
  markStudentAttendanceManual,
  setStudent24hLock,
  TeacherCourse,
  TeacherCourseStudent,
} from '@/services/attendance';

function StatusChip({ status }: { status: TeacherCourseStudent['status'] }) {
  const isPresent = status === 'asistente';
  return (
    <View
      className="px-2.5 py-1 rounded-full flex-row items-center gap-1"
      style={{
        backgroundColor: isPresent
          ? UnefaColors.greenSoft
          : 'rgba(217, 41, 41, 0.1)',
      }}>
      {isPresent ? (
        <CheckCircle2 size={12} color={UnefaColors.green} />
      ) : (
        <XCircle size={12} color={UnefaColors.red} />
      )}
      <Text
        className="text-[10px] font-black uppercase tracking-wide"
        style={{ color: isPresent ? UnefaColors.green : UnefaColors.red }}>
        {isPresent ? 'Asistente' : 'Inasistente'}
      </Text>
    </View>
  );
}

function translateStatus(raw?: string | null): string {
  switch (raw) {
    case 'Present':
      return 'Asistente';
    case 'Late':
      return 'Retardo';
    case 'Excused':
      return 'Justificado';
    case 'Absent':
    default:
      return 'Inasistente';
  }
}

function formatRecordedAt(raw?: string | null): string {
  if (!raw) return 'Sin fecha de registro';
  const parsed = new Date(raw);
  if (Number.isNaN(parsed.getTime())) {
    return raw;
  }
  const yyyy = parsed.getFullYear();
  const mm = String(parsed.getMonth() + 1).padStart(2, '0');
  const dd = String(parsed.getDate()).padStart(2, '0');
  const hh = String(parsed.getHours()).padStart(2, '0');
  const min = String(parsed.getMinutes()).padStart(2, '0');
  return `${yyyy}-${mm}-${dd} ${hh}:${min}`;
}

export default function ActasScreen() {
  const router = useRouter();
  const { showError, showSuccess } = useAlert();
  const params = useLocalSearchParams<{ course?: string }>();

  const [courses, setCourses] = useState<TeacherCourse[]>([]);
  const [locks, setLocks] = useState<Record<string, number>>({});
  const [expandedStudentId, setExpandedStudentId] = useState<number | null>(null);

  const [sessionDate, setSessionDate] = useState<string>(() =>
    new Date().toISOString().slice(0, 10),
  );
  const [weekNumber, setWeekNumber] = useState<string>('1');
  const [activeSessionId, setActiveSessionId] = useState<number | null>(null);
  const [sessionReadyDate, setSessionReadyDate] = useState<string | null>(null);
  const [creatingSession, setCreatingSession] = useState<boolean>(false);

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [savingStudentId, setSavingStudentId] = useState<number | null>(null);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [qrOpen, setQrOpen] = useState(false);
  const [nowTick, setNowTick] = useState<number>(() => Date.now());

  useEffect(() => {
    const timer = setInterval(() => setNowTick(Date.now()), 60000);
    return () => clearInterval(timer);
  }, []);

  const loadCourses = useCallback(async (isPullRefresh = false) => {
    if (isPullRefresh) {
      setRefreshing(true);
    } else {
      setLoading(true);
    }
    setErrorMsg(null);

    try {
      const [list, savedLocks] = await Promise.all([
        getTeacherCourses(),
        getAttendanceLocks(),
      ]);
      setCourses(list);
      setLocks(savedLocks);
      setNowTick(Date.now());
    } catch (err: any) {
      setErrorMsg(
        err?.message || 'No se pudieron cargar las actas desde la base de datos.',
      );
      setCourses([]);
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, []);

  useEffect(() => {
    loadCourses(false);
  }, [loadCourses]);

  const activeCourse =
    courses.find((c) => String(c.id) === String(params.course)) ??
    courses[0] ??
    null;

  const totalStudents = activeCourse?.students.length ?? 0;
  const totalPresent = activeCourse?.total_present ?? 0;
  const totalAbsent = activeCourse?.total_absent ?? 0;

  const isSessionAdded =
    activeSessionId !== null &&
    sessionReadyDate !== null &&
    sessionReadyDate === sessionDate.trim();

  const selectCourse = (id: number) => {
    setExpandedStudentId(null);
    setActiveSessionId(null);
    setSessionReadyDate(null);
    router.setParams({ course: String(id) });
  };

  const handleAddClassDate = async () => {
    if (!activeCourse || creatingSession) return;

    const cleanDate = sessionDate.trim();
    if (!/^\d{4}-\d{2}-\d{2}$/.test(cleanDate)) {
      showError('Fecha inválida', 'Usa el formato YYYY-MM-DD (ejemplo: 2026-12-03).');
      return;
    }

    const parsedWeek = Number.parseInt(weekNumber, 10);

    setCreatingSession(true);
    try {
      const created = await createClassSession({
        sectionId: activeCourse.id,
        sessionDate: cleanDate,
        weekNumber:
          Number.isFinite(parsedWeek) && parsedWeek > 0 ? parsedWeek : undefined,
      });

      setActiveSessionId(created.session_id);
      setSessionReadyDate(created.session_date || cleanDate);
      await loadCourses(false);

      showSuccess(
        'Fecha de clase agregada',
        `Sesión registrada (${created.session_date || cleanDate}). Ahora puedes marcar Asistente o Inasistente.`,
      );
    } catch (err: any) {
      showError(
        'Error al agregar fecha',
        err?.message || 'No se pudo insertar la fecha de clase en la base de datos.',
      );
    } finally {
      setCreatingSession(false);
    }
  };

  const toggleStudentHistory = (studentId: number) => {
    setExpandedStudentId((prev) => (prev === studentId ? null : studentId));
  };

  const handleInstantManualAttendance = async (
    student: TeacherCourseStudent,
    nextStatus: 'Present' | 'Absent',
  ) => {
    if (!activeCourse || savingStudentId !== null) return;

    if (!isSessionAdded || !activeSessionId) {
      showError(
        'Agrega la fecha primero',
        'Primero ingresa la fecha de clase y pulsa "Agregar" para guardarla en la base de datos.',
      );
      return;
    }

    const lockExpiry = getStudentLockExpiry(activeCourse.id, student, locks, Date.now());
    if (lockExpiry) {
      return;
    }

    const parsedWeek = Number.parseInt(weekNumber, 10);

    setSavingStudentId(student.id);
    try {
      const res = await markStudentAttendanceManual({
        sectionId: activeCourse.id,
        studentId: student.id,
        attendanceStatus: nextStatus,
        sessionId: activeSessionId,
        sessionDate: sessionDate.trim(),
        weekNumber:
          Number.isFinite(parsedWeek) && parsedWeek > 0 ? parsedWeek : undefined,
      });

      const expiry = await setStudent24hLock(
        activeCourse.id,
        student.id,
        res?.recorded_at ?? new Date().toISOString(),
      );
      setLocks((prev) => ({
        ...prev,
        [`${activeCourse.id}:${student.id}`]: expiry,
      }));

      await loadCourses(false);
      setExpandedStudentId(student.id);

      showSuccess(
        'Asistencia registrada',
        res?.message ||
          `${student.name} marcado como ${
            nextStatus === 'Present' ? 'Asistente' : 'Inasistente'
          }.`,
      );
    } catch (err: any) {
      showError(
        'Error al registrar',
        err?.message || 'No se pudo guardar la asistencia en la base de datos.',
      );
    } finally {
      setSavingStudentId(null);
    }
  };

  return (
    <SafeAreaView className="flex-1 bg-white">
      <Header subtitle="Actas de asistencia" showBack={true} />

      <ScrollView
        className="flex-1"
        contentContainerStyle={{ paddingBottom: 96 }}
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadCourses(true)}
            colors={[UnefaColors.navy]}
          />
        }>
        <View className="w-full px-4 pt-4 self-center" style={{ maxWidth: 480 }}>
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
                {activeCourse?.subject_code || 'SECCIÓN ACTIVA'}
              </Text>
              <Text className="text-base font-black text-slate-900">
                Actas de Asistencia
              </Text>
            </View>
          </View>

          {loading ? (
            <View className="py-12 items-center justify-center gap-2">
              <ActivityIndicator size="large" color={UnefaColors.navy} />
              <Text className="text-xs font-bold text-slate-500">
                Cargando secciones e historial...
              </Text>
            </View>
          ) : errorMsg ? (
            <View className="bg-red-50 border border-red-200 rounded-[18px] p-4 gap-3">
              <Text className="text-xs font-black text-red-700">{errorMsg}</Text>
              <Pressable
                onPress={() => loadCourses(false)}
                className="self-start px-4 py-2 rounded-xl bg-red-600">
                <Text className="text-xs font-black text-white">Reintentar</Text>
              </Pressable>
            </View>
          ) : !activeCourse ? (
            <View className="bg-slate-50 border border-slate-200 rounded-[18px] p-5 items-center">
              <Text className="text-xs font-bold text-slate-600 text-center">
                No hay secciones activas asignadas para el período actual.
              </Text>
            </View>
          ) : (
            <>
              <ScrollView
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={{ gap: 8, paddingRight: 16 }}
                className="mb-4">
                {courses.map((c) => {
                  const isActive = c.id === activeCourse.id;
                  return (
                    <Pressable
                      key={c.id}
                      onPress={() => selectCourse(c.id)}
                      accessibilityRole="button"
                      accessibilityState={{ selected: isActive }}
                      className={`px-3.5 py-2 rounded-xl border ${
                        isActive
                          ? 'border-transparent'
                          : 'border-slate-200 bg-white'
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
                      {activeCourse.section}
                    </Text>
                    <Text className="text-[15px] font-black text-slate-900">
                      {activeCourse.name}
                    </Text>
                  </View>
                  <View
                    className="px-2 py-1 rounded-xl"
                    style={{ backgroundColor: 'rgba(13, 148, 136, 0.1)' }}>
                    <Text
                      className="text-[11px] font-black"
                      style={{ color: '#0d9488' }}>
                      {activeCourse.room}
                    </Text>
                  </View>
                </View>
                <Text className="text-[11px] font-semibold text-slate-500">
                  {activeCourse.schedule}
                </Text>
              </View>

              <MetricsGrid
                items={[
                  { value: String(totalStudents), label: 'Estudiantes' },
                  {
                    value: String(totalPresent),
                    label: 'Asistencias',
                    valueColor: UnefaColors.green,
                  },
                  {
                    value: String(totalAbsent),
                    label: 'Inasistencias',
                    valueColor: UnefaColors.red,
                  },
                ]}
              />

              {/* Fecha y semana configurables por el docente + botón Agregar en BD */}
              <View className="bg-white rounded-[18px] p-3.5 border border-slate-200 mt-4 gap-2">
                <Text className="text-[11px] font-black text-slate-800">
                  Fecha y semana de la sesión (YYYY-MM-DD / Sem)
                </Text>
                <View className="flex-row gap-2">
                  <TextInput
                    value={sessionDate}
                    onChangeText={(val) => {
                      setSessionDate(val);
                      if (sessionReadyDate && val.trim() !== sessionReadyDate) {
                        setActiveSessionId(null);
                        setSessionReadyDate(null);
                      }
                    }}
                    placeholder="2026-12-03"
                    placeholderTextColor="#94a3b8"
                    className="flex-1 px-3 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-900"
                  />
                  <TextInput
                    value={weekNumber}
                    onChangeText={setWeekNumber}
                    placeholder="Sem"
                    placeholderTextColor="#94a3b8"
                    keyboardType="number-pad"
                    className="w-16 px-2.5 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-900 text-center"
                  />
                  <Pressable
                    disabled={creatingSession}
                    onPress={handleAddClassDate}
                    accessibilityRole="button"
                    accessibilityLabel="Agregar fecha de clase"
                    className="flex-row items-center gap-1 px-3 py-2 rounded-xl active:opacity-85"
                    style={{ backgroundColor: '#0d9488' }}>
                    {creatingSession ? (
                      <ActivityIndicator size="small" color="#ffffff" />
                    ) : (
                      <>
                        <CalendarPlus size={14} color="#ffffff" />
                        <Text className="text-[11px] font-black text-white">
                          Agregar
                        </Text>
                      </>
                    )}
                  </Pressable>
                </View>
              </View>

              <View className="bg-white rounded-[18px] border border-slate-200 mt-4 overflow-hidden">
                {activeCourse.students.length === 0 ? (
                  <View className="p-5 items-center">
                    <Text className="text-xs font-semibold text-slate-500">
                      No hay estudiantes inscritos en esta sección.
                    </Text>
                  </View>
                ) : (
                  activeCourse.students.map((student, idx) => {
                    const isSaving = savingStudentId === student.id;
                    const isExpanded = expandedStudentId === student.id;
                    const lockExpiry = getStudentLockExpiry(
                      activeCourse.id,
                      student,
                      locks,
                      nowTick,
                    );
                    const isLocked24h = Boolean(lockExpiry);
                    const actionsDisabled =
                      isSaving || isLocked24h || !isSessionAdded;

                    return (
                      <View
                        key={student.id}
                        className="px-3.5 py-3.5 bg-white gap-2.5"
                        style={{
                          borderBottomWidth:
                            idx === activeCourse.students.length - 1 ? 0 : 1,
                          borderBottomColor: '#e2e8f0',
                        }}>
                        <Pressable
                          onPress={() => toggleStudentHistory(student.id)}
                          accessibilityRole="button"
                          accessibilityLabel={`Ver historial de ${student.name}`}
                          className="flex-row items-center gap-2">
                          <Text className="w-5 text-[12px] font-bold text-slate-400">
                            {idx + 1}
                          </Text>
                          <View className="flex-1 pr-2">
                            <View className="flex-row items-center gap-1">
                              <Text
                                className="text-[13px] font-black text-slate-900 flex-shrink"
                                numberOfLines={2}>
                                {student.name}
                              </Text>
                              {isExpanded ? (
                                <ChevronUp size={15} color={UnefaColors.navy} />
                              ) : (
                                <ChevronDown size={15} color={UnefaColors.navy} />
                              )}
                            </View>
                            <Text className="text-[11px] font-semibold text-slate-500">
                              {student.cedula}
                            </Text>
                          </View>
                          <StatusChip status={student.status} />
                        </Pressable>

                        <View className="pl-7 gap-2">
                          {isLocked24h && lockExpiry ? (
                            <View className="self-start flex-row items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200">
                              <Clock size={12} color="#b45309" />
                              <Text className="text-[10px] font-black text-amber-800">
                                Bloqueado 24h ({formatRemainingLock(lockExpiry, nowTick)})
                              </Text>
                            </View>
                          ) : null}

                          <View className="flex-row flex-wrap items-center gap-2">
                            <Pressable
                              disabled={actionsDisabled}
                              onPress={() =>
                                handleInstantManualAttendance(student, 'Present')
                              }
                              accessibilityRole="button"
                              accessibilityLabel={`Marcar asistente a ${student.name}`}
                              className={`flex-row items-center gap-1.5 px-3 py-1.5 rounded-lg border ${
                                actionsDisabled
                                  ? 'bg-slate-100 border-slate-200 opacity-50'
                                  : 'bg-white border-emerald-600 active:opacity-80'
                              }`}>
                              <UserCheck
                                size={13}
                                color={actionsDisabled ? '#64748b' : '#059669'}
                              />
                              <Text
                                className={`text-[11px] font-black ${
                                  actionsDisabled ? 'text-slate-500' : 'text-emerald-700'
                                }`}>
                                {isSaving ? 'Enviando...' : 'Asistente'}
                              </Text>
                            </Pressable>

                            <Pressable
                              disabled={actionsDisabled}
                              onPress={() =>
                                handleInstantManualAttendance(student, 'Absent')
                              }
                              accessibilityRole="button"
                              accessibilityLabel={`Marcar inasistente a ${student.name}`}
                              className={`flex-row items-center gap-1.5 px-3 py-1.5 rounded-lg border ${
                                actionsDisabled
                                  ? 'bg-slate-100 border-slate-200 opacity-50'
                                  : 'bg-white border-red-600 active:opacity-80'
                              }`}>
                              <UserX
                                size={13}
                                color={actionsDisabled ? '#64748b' : '#dc2626'}
                              />
                              <Text
                                className={`text-[11px] font-black ${
                                  actionsDisabled ? 'text-slate-500' : 'text-red-700'
                                }`}>
                                {isSaving ? 'Enviando...' : 'Inasistente'}
                              </Text>
                            </Pressable>
                          </View>
                        </View>

                        {isExpanded ? (
                          <View className="ml-7 mt-1 rounded-2xl border border-slate-200 bg-slate-50/80 p-3 gap-2">
                            <View className="flex-row items-center justify-between pb-1 border-b border-slate-200/80">
                              <View className="flex-row items-center gap-1.5">
                                <History size={13} color={UnefaColors.navy} />
                                <Text className="text-[11px] font-black text-slate-900">
                                  Historial de asistencia
                                </Text>
                              </View>
                              <View className="px-2 py-0.5 rounded-full bg-white border border-slate-200">
                                <Text className="text-[10px] font-black text-slate-600">
                                  {student.history?.length ?? 0}{' '}
                                  {student.history?.length === 1 ? 'registro' : 'registros'}
                                </Text>
                              </View>
                            </View>

                            {!student.history || student.history.length === 0 ? (
                              <Text className="text-[11px] text-slate-500 py-1">
                                Sin registros en la base de datos para esta sección.
                              </Text>
                            ) : (
                              student.history.map((h) => {
                                const isPositive =
                                  h.attendance_status === 'Present' ||
                                  h.attendance_status === 'Late' ||
                                  h.attendance_status === 'Excused';
                                const hasRecord = Boolean(
                                  h.registration_method || h.recorded_at,
                                );
                                const metodo = h.registration_method || 'Sin registro';
                                const semana = h.week_number ? `Sem ${h.week_number}` : '';
                                const fechaClase = h.session_date || '';
                                const fechaRegistro = h.recorded_at
                                  ? `Reg: ${formatRecordedAt(h.recorded_at)}`
                                  : 'Sin registro en BD';

                                return (
                                  <View
                                    key={h.session_id}
                                    className="rounded-xl border border-slate-200 bg-white px-3 py-2 gap-1.5">
                                    <View className="flex-row items-center justify-between gap-2">
                                      <View className="flex-row flex-wrap items-center gap-1.5 flex-1">
                                        {fechaClase ? (
                                          <Text className="text-[11px] font-black text-slate-900">
                                            {fechaClase}
                                          </Text>
                                        ) : null}
                                        {semana ? (
                                          <View className="px-1.5 py-0.5 rounded-md bg-slate-100">
                                            <Text className="text-[10px] font-extrabold text-slate-700">
                                              {semana}
                                            </Text>
                                          </View>
                                        ) : null}
                                        <View
                                          className={`px-1.5 py-0.5 rounded-md ${
                                            metodo === 'QR'
                                              ? 'bg-blue-50'
                                              : hasRecord
                                                ? 'bg-teal-50'
                                                : 'bg-slate-100'
                                          }`}>
                                          <Text
                                            className="text-[10px] font-extrabold"
                                            style={{
                                              color:
                                                metodo === 'QR'
                                                  ? UnefaColors.blue
                                                  : hasRecord
                                                    ? '#0f766e'
                                                    : '#64748b',
                                            }}>
                                            {metodo}
                                          </Text>
                                        </View>
                                      </View>

                                      <View
                                        className="px-2 py-0.5 rounded-full"
                                        style={{
                                          backgroundColor: isPositive
                                            ? UnefaColors.greenSoft
                                            : 'rgba(217, 41, 41, 0.1)',
                                        }}>
                                        <Text
                                          className="text-[10px] font-black"
                                          style={{
                                            color: isPositive
                                              ? UnefaColors.green
                                              : UnefaColors.red,
                                          }}>
                                          {translateStatus(h.attendance_status)}
                                        </Text>
                                      </View>
                                    </View>

                                    <Text className="text-[10px] font-semibold text-slate-500">
                                      {fechaRegistro}
                                    </Text>
                                  </View>
                                );
                              })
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
        accessibilityLabel="Escanear QR de asistencia"
        onPress={() => setQrOpen(true)}
        className="absolute right-5 bottom-6 z-50 w-[60px] h-[60px] rounded-full items-center justify-center"
        style={[styles.fab, { backgroundColor: UnefaColors.gold }]}
        hitSlop={8}>
        <ScanQrCode size={26} color={UnefaColors.navy} strokeWidth={2.2} />
      </Pressable>

      <QrModal
        visible={qrOpen}
        onClose={() => setQrOpen(false)}
        onScanned={() => {
          setQrOpen(false);
          loadCourses(false);
        }}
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