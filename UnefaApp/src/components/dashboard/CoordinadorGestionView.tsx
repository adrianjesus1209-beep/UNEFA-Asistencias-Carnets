/** Gestión académica: período escolar por carrera (nuevo y terminado), selector de carrera al registrar horario, materias (semestres 1-8), sesiones con horas/días UNEFA, escáner QR, asistencia manual e historial. */
import React, {
  type ComponentRef,
  useCallback,
  useEffect,
  useMemo,
  useRef,
  useState,
} from 'react';
import {
  View,
  Text,
  TextInput,
  Pressable,
  ScrollView,
  ActivityIndicator,
  Modal,
  NativeSyntheticEvent,
  NativeScrollEvent,
} from 'react-native';
import { LinearGradient } from 'expo-linear-gradient';
import { CameraView, useCameraPermissions } from 'expo-camera';
import * as SecureStore from 'expo-secure-store';
import { captureRef } from 'react-native-view-shot';
import * as Sharing from 'expo-sharing';
import {
  UserPlus,
  QrCode,
  BookOpen,
  Layers,
  GraduationCap,
  RefreshCw,
  Eye,
  EyeOff,
  ChevronRight,
  ArrowLeft,
  Clock,
  Users,
  Search,
  Plus,
  RotateCcw,
  Trash2,
  X,
  UserCheck,
  UserX,
  UserMinus,
  Save,
  Pencil,
  ListChecks,
  History,
  Lock,
  CalendarPlus,
  CalendarX,
  Download,
  Image as ImageIcon,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { getToken } from '@/services/tokenStorage';
import { API_URL } from '@/services/api';
import {
  scanProfessorQrAttendance,
  getCoordinatorTeacherAttendances,
  type CoordinatorTeacherAttendanceRecord,
} from '@/services/attendance';
import { useAlert } from '@/context/AlertContext';
import { MotiSkeleton } from './MotiSkeleton';

const AMBER = '#b45309';
const GREEN = '#059669';
const RED_OCCUPIED = '#dc2626';
const MAX_SUBJECT_SEMESTER = 8;
const INTERNSHIP_SEMESTER = 9;
const SEMESTERS_1_TO_8 = [1, 2, 3, 4, 5, 6, 7, 8];
const TWENTY_FOUR_HOURS_MS = 24 * 60 * 60 * 1000;
const CLOSE_GRACE_MS = 4000;
const TEACHER_LOCKS_KEY = 'unefa_coordinator_teacher_locks_v1';

type DayKey =
  | 'Monday'
  | 'Tuesday'
  | 'Wednesday'
  | 'Thursday'
  | 'Friday'
  | 'Saturday';
type AttendanceChoice = 'Present' | 'Absent';
type AttendanceSource = 'QR' | 'Manual';

interface CareerPeriodItem {
  career_id: number;
  career_name: string;
  career_code?: string;
  period_id: number | null;
  period_name: string | null;
  period_status: 'Active' | 'Finished' | 'None';
  is_finished: boolean;
}

interface AttendanceHistoryEntry {
  id: string;
  teacherKey: string;
  teacherName: string;
  cedula: string;
  status: AttendanceChoice;
  source: AttendanceSource;
  dateStr: string;
  timeStr: string;
  timestamp: number;
}

const DAYS_OF_WEEK: { key: DayKey; short: string; label: string }[] = [
  { key: 'Monday', short: 'LUN', label: 'Lunes' },
  { key: 'Tuesday', short: 'MAR', label: 'Martes' },
  { key: 'Wednesday', short: 'MIE', label: 'Miercoles' },
  { key: 'Thursday', short: 'JUE', label: 'Jueves' },
  { key: 'Friday', short: 'VIE', label: 'Viernes' },
  { key: 'Saturday', short: 'SAB', label: 'Sabado' },
];

interface TimeBlockSlot {
  id: number;
  label: string;
  startTime: string;
  endTime: string;
}

interface AvailabilitySlotItem {
  start_time: string;
  end_time: string;
  label: string;
  status: 'available' | 'occupied';
  color: 'green' | 'occupied';
  available: boolean;
  teacher_busy?: boolean;
  occupied_details?: {
    section_name?: string;
    subject_name?: string;
    teacher_name?: string;
    classroom?: string;
    career_id?: number;
    occupied_by?: string[];
  }[];
}

interface TeacherBusySlotInfo {
  section_id?: number;
  section_name: string;
  subject_name: string;
  teacher_name?: string;
  classroom?: string;
  day_of_week: string;
  start_time: string;
  end_time: string;
  label: string;
}

interface TimetableCellEntry {
  text: string;
  teacher: string;
  classroom: string;
  sectionCode: string;
}

const UNEFA_TIME_BLOCKS: TimeBlockSlot[] = [
  { id: 1, label: '07:00-07:45', startTime: '07:00:00', endTime: '07:45:00' },
  { id: 2, label: '07:45-08:30', startTime: '07:45:00', endTime: '08:30:00' },
  { id: 3, label: '08:30-09:15', startTime: '08:30:00', endTime: '09:15:00' },
  { id: 4, label: '09:15-10:00', startTime: '09:15:00', endTime: '10:00:00' },
  { id: 5, label: '10:00-10:45', startTime: '10:00:00', endTime: '10:45:00' },
  { id: 6, label: '10:45-11:30', startTime: '10:45:00', endTime: '11:30:00' },
  { id: 7, label: '11:30-12:15', startTime: '11:30:00', endTime: '12:15:00' },
  { id: 8, label: '12:15-13:00', startTime: '12:15:00', endTime: '13:00:00' },
  { id: 9, label: '13:00-13:45', startTime: '13:00:00', endTime: '13:45:00' },
  { id: 10, label: '13:45-14:30', startTime: '13:45:00', endTime: '14:30:00' },
  { id: 11, label: '14:30-15:15', startTime: '14:30:00', endTime: '15:15:00' },
  { id: 12, label: '15:15-16:00', startTime: '15:15:00', endTime: '16:00:00' },
  { id: 13, label: '16:00-16:45', startTime: '16:00:00', endTime: '16:45:00' },
  { id: 14, label: '16:45-17:30', startTime: '16:45:00', endTime: '17:30:00' },
];

type OperationId =
  | 'periodo-escolar'
  | 'por-semestre'
  | 'registrar-materia'
  | 'registrar-seccion'
  | 'cambiar-profesor'
  | 'lista-profesores'
  | 'agregar-profesor'
  | 'escanear-qr';

const OPERATIONS: {
  id: OperationId;
  label: string;
  icon: (active: boolean) => React.ReactNode;
}[] = [
  {
    id: 'periodo-escolar',
    label: 'Periodo',
    icon: (active) => (
      <CalendarPlus size={17} color={active ? '#ffffff' : AMBER} strokeWidth={2.4} />
    ),
  },
  {
    id: 'por-semestre',
    label: 'Semestres',
    icon: (active) => (
      <GraduationCap size={17} color={active ? '#ffffff' : AMBER} strokeWidth={2.4} />
    ),
  },
  {
    id: 'registrar-materia',
    label: 'Materias',
    icon: (active) => (
      <BookOpen size={17} color={active ? '#ffffff' : AMBER} strokeWidth={2.4} />
    ),
  },
  {
    id: 'registrar-seccion',
    label: 'Sesiones',
    icon: (active) => (
      <Layers size={17} color={active ? '#ffffff' : AMBER} strokeWidth={2.4} />
    ),
  },
  {
    id: 'cambiar-profesor',
    label: 'Cambiar prof.',
    icon: (active) => (
      <RefreshCw size={17} color={active ? '#ffffff' : AMBER} strokeWidth={2.4} />
    ),
  },
  {
    id: 'lista-profesores',
    label: 'Profesores',
    icon: (active) => (
      <Users size={17} color={active ? '#ffffff' : AMBER} strokeWidth={2.4} />
    ),
  },
  {
    id: 'agregar-profesor',
    label: 'Nuevo prof.',
    icon: (active) => (
      <UserPlus size={17} color={active ? '#ffffff' : AMBER} strokeWidth={2.4} />
    ),
  },
  {
    id: 'escanear-qr',
    label: 'Escanear QR',
    icon: (active) => (
      <QrCode size={17} color={active ? '#ffffff' : AMBER} strokeWidth={2.4} />
    ),
  },
];

function getTeacherLockKey(id?: number | string | null, cedula?: string | null): string {
  const cleanCedula = String(cedula ?? '').replace(/\D+/g, '').trim();
  if (cleanCedula) return `ci:${cleanCedula}`;
  return `id:${String(id ?? '')}`;
}

function formatRemaining24h(lockedUntilMs: number, nowMs: number): string {
  const diff = Math.max(0, lockedUntilMs - nowMs);
  const totalMinutes = Math.floor(diff / 60000);
  const hours = Math.floor(totalMinutes / 60);
  const mins = totalMinutes % 60;
  if (hours <= 0) return `${mins}m`;
  return `${hours}h ${mins}m`;
}

function formatDateAndTime(ts: number): { dateStr: string; timeStr: string } {
  const d = new Date(ts);
  const pad = (n: number) => String(n).padStart(2, '0');
  const dateStr = `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()}`;
  const timeStr = `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
  return { dateStr, timeStr };
}

function formatHistoryDateLabel(dateStr?: string | null): string {
  if (!dateStr) return 'Sin fecha';
  const iso = String(dateStr).slice(0, 10);
  const parts = iso.split('-');
  if (parts.length !== 3) return iso;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

function formatHistoryTime(recordedAt?: string | null): string {
  if (!recordedAt) return '--:--';
  const d = new Date(recordedAt);
  if (Number.isNaN(d.getTime())) return '--:--';
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

function getTeacherFullName(rec: CoordinatorTeacherAttendanceRecord): string {
  const name = [rec.first_name, rec.last_name].filter(Boolean).join(' ').trim();
  return name || `Docente`;
}

function isAttendancePresent(status?: string | null): boolean {
  const s = String(status ?? '').toLowerCase();
  return s === 'present' || s === 'asistente' || s === 'late';
}

function normalizeHm(t: string): string {
  return String(t || '').slice(0, 5);
}

function dayShort(day: string): string {
  return DAYS_OF_WEEK.find((d) => d.key === day)?.short ?? day.slice(0, 3).toUpperCase();
}

function dayLabelEs(day: string): string {
  return DAYS_OF_WEEK.find((d) => d.key === day)?.label ?? day;
}

function rangesOverlap(startA: string, endA: string, startB: string, endB: string): boolean {
  return startA < endB && startB < endA;
}

interface HorizontalOverflowRailProps {
  children: React.ReactNode;
  badgeText?: string;
  fadeFromColor?: string;
  contentGap?: number;
}

function HorizontalOverflowRail({
  children,
  badgeText,
  fadeFromColor = '#ffffff',
  contentGap = 8,
}: HorizontalOverflowRailProps) {
  const scrollRef = useRef<ComponentRef<typeof ScrollView>>(null);
  const [canScrollRight, setCanScrollRight] = useState(false);
  const [scrollOffsetX, setScrollOffsetX] = useState(0);
  const [viewportW, setViewportW] = useState(0);
  const [contentW, setContentW] = useState(0);

  const updateScrollability = useCallback(
    (offsetX: number, viewW: number, totalW: number) => {
      if (viewW <= 0 || totalW <= 0) return;
      const hasOverflow = totalW - viewW > 8;
      const nearEnd = offsetX + viewW >= totalW - 10;
      setCanScrollRight(hasOverflow && !nearEnd);
    },
    [],
  );

  const handleScroll = (e: NativeSyntheticEvent<NativeScrollEvent>) => {
    const x = e.nativeEvent.contentOffset.x;
    const vw = e.nativeEvent.layoutMeasurement.width;
    const cw = e.nativeEvent.contentSize.width;
    setScrollOffsetX(x);
    setViewportW(vw);
    setContentW(cw);
    updateScrollability(x, vw, cw);
  };

  const handleNudgeRight = () => {
    const nextX = Math.min(Math.max(0, contentW - viewportW), scrollOffsetX + 180);
    scrollRef.current?.scrollTo({ x: nextX, animated: true });
  };

  return (
    <View className="gap-1.5">
      <View className="flex-row items-center justify-between min-h-[18px]">
        <Text className="text-[10px] font-semibold text-slate-400">
          {canScrollRight ? 'Desliza para ver mas' : ''}
        </Text>
        {badgeText ? (
          <View className="rounded-md bg-slate-100 border border-slate-200 px-2 py-0.5">
            <Text className="text-[10px] font-extrabold text-slate-600">{badgeText}</Text>
          </View>
        ) : null}
      </View>

      <View className="relative justify-center">
        <ScrollView
          ref={scrollRef}
          horizontal
          showsHorizontalScrollIndicator={false}
          onScroll={handleScroll}
          scrollEventThrottle={16}
          onLayout={(e) => {
            const vw = e.nativeEvent.layout.width;
            setViewportW(vw);
            updateScrollability(scrollOffsetX, vw, contentW);
          }}
          onContentSizeChange={(cw) => {
            setContentW(cw);
            updateScrollability(scrollOffsetX, viewportW, cw);
          }}
          contentContainerStyle={{ gap: contentGap, paddingRight: canScrollRight ? 36 : 6 }}>
          {children}
        </ScrollView>

        {canScrollRight ? (
          <View
            pointerEvents="box-none"
            className="absolute right-0 top-0 bottom-0 flex-row items-center">
            <LinearGradient
              pointerEvents="none"
              colors={['rgba(255,255,255,0)', fadeFromColor]}
              start={{ x: 0, y: 0 }}
              end={{ x: 1, y: 0 }}
              style={{ width: 28, height: '100%' }}
            />
            <Pressable
              onPress={handleNudgeRight}
              accessibilityRole="button"
              accessibilityLabel="Ver mas opciones"
              className="h-7 w-7 items-center justify-center rounded-full bg-white border border-slate-200 shadow-sm">
              <ChevronRight size={15} color={UnefaColors.navy} strokeWidth={2.5} />
            </Pressable>
          </View>
        ) : null}
      </View>
    </View>
  );
}

interface ScheduleSlotItem {
  day_of_week: string;
  start_time: string;
  end_time: string;
  classroom?: string;
}

interface SectionItem {
  id: string;
  name: string;
  subjectId: string;
  subjectName: string;
  semester: number;
  teacherId: number | null;
  teacherName: string;
  dayOfWeek: string;
  startTime: string;
  endTime: string;
  classroom: string;
  scheduleSlots: ScheduleSlotItem[];
  closedSessions: number;
}

interface SubjectOption {
  id: string;
  name: string;
  code?: string;
  semester: number;
  sections: SectionItem[];
}

interface SemesterGroup {
  semester: number;
  label: string;
  isInternship?: boolean;
  subjectsCount: number;
  sectionsCount: number;
  subjects: SubjectOption[];
}

interface TeacherOption {
  id: number;
  fullName: string;
  cedula: string;
  email?: string;
  isActive: boolean;
}

interface RegisteredProfessor {
  id: string;
  fullName: string;
  cedula: string;
  subject: string;
  section: string;
  email: string;
  attendanceStatus?: string;
}

interface AssignCandidate {
  id: number;
  fullName: string;
  cedula: string;
  email: string;
  role: 'Coordinador' | 'Director' | 'Estudiante' | 'Profesor';
  careerIds?: number[];
}

type AssignTabKey =
  | 'coordinadores'
  | 'directores'
  | 'estudiantes'
  | 'nuevo';

interface FormErrors {
  fullName?: string;
  cedula?: string;
  email?: string;
  password?: string;
}

interface PendingSectionSubject {
  subjectId: string;
  subjectName: string;
  teacherId: number | null;
  teacherName: string;
  classroom: string;
  slots: { day_of_week: DayKey; start_time: string; end_time: string }[];
  existingSectionId?: string;
  isSaved?: boolean;
}

interface QrModalProps {
  visible: boolean;
  onClose: () => void;
  onScanned?: (value: string) => void | Promise<void>;
  teachers: TeacherOption[];
  lockedUntilByTeacher: Record<string, number>;
  onConfirmManualAttendance: (
    records: { teacher: TeacherOption; status: AttendanceChoice }[],
  ) => Promise<void> | void;
}

function QrModal({
  visible,
  onClose,
  onScanned,
  teachers,
  lockedUntilByTeacher,
  onConfirmManualAttendance,
}: QrModalProps) {
  const [permission, requestPermission] = useCameraPermissions();
  const [locked, setLocked] = useState(false);
  const [manualOpen, setManualOpen] = useState(false);
  const [manualStatuses, setManualStatuses] = useState<Record<number, AttendanceChoice>>({});
  const [isSavingManual, setIsSavingManual] = useState(false);
  const [nowMs, setNowMs] = useState<number>(() => Date.now());

  const safeTeachers = Array.isArray(teachers) ? teachers : [];

  const buildDefaultStatuses = useCallback((): Record<number, AttendanceChoice> => {
    const initial: Record<number, AttendanceChoice> = {};
    for (const t of safeTeachers) {
      initial[t.id] = 'Absent';
    }
    return initial;
  }, [safeTeachers]);

  useEffect(() => {
    if (visible) {
      setNowMs(Date.now());
      setLocked(false);
      setManualOpen(false);
      setManualStatuses(buildDefaultStatuses());
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [visible]);

  useEffect(() => {
    if (!visible) return;
    const timer = setInterval(() => setNowMs(Date.now()), 30000);
    return () => clearInterval(timer);
  }, [visible]);

  const isTeacherLocked24h = useCallback(
    (prof: TeacherOption) => {
      const key = getTeacherLockKey(prof.id, prof.cedula);
      const until = lockedUntilByTeacher?.[key] ?? 0;
      return until > nowMs ? until : 0;
    },
    [lockedUntilByTeacher, nowMs],
  );

  const handleToggleManualPanel = () => {
    setNowMs(Date.now());
    setManualStatuses((prev) => {
      const next: Record<number, AttendanceChoice> = { ...prev };
      for (const t of safeTeachers) {
        if (!next[t.id]) next[t.id] = 'Absent';
      }
      return next;
    });
    setManualOpen((prev) => !prev);
  };

  const setTeacherStatus = (prof: TeacherOption, status: AttendanceChoice) => {
    if (isTeacherLocked24h(prof) > 0) return;
    setManualStatuses((prev) => ({
      ...prev,
      [prof.id]: status,
    }));
  };

  const handleBarcodeScanned = async ({ data }: { data: string }) => {
    if (locked || manualOpen || !data) return;
    setLocked(true);
    await onScanned?.(data.trim());
  };

  const unlockedTeachers = useMemo(
    () => safeTeachers.filter((t) => isTeacherLocked24h(t) === 0),
    [safeTeachers, isTeacherLocked24h],
  );

  const handleSaveManual = async () => {
    if (isSavingManual || unlockedTeachers.length === 0) return;
    const payload = unlockedTeachers.map((t) => ({
      teacher: t,
      status: manualStatuses[t.id] ?? 'Absent',
    }));
    try {
      setIsSavingManual(true);
      await onConfirmManualAttendance(payload);
    } finally {
      setIsSavingManual(false);
    }
  };

  const presentCount = useMemo(
    () =>
      unlockedTeachers.filter((t) => (manualStatuses[t.id] ?? 'Absent') === 'Present').length,
    [unlockedTeachers, manualStatuses],
  );

  return (
    <Modal
      visible={visible}
      transparent
      statusBarTranslucent
      animationType="fade"
      onRequestClose={onClose}>
      <View
        className="flex-1 items-center justify-center px-4 py-6"
        style={{ backgroundColor: 'rgba(6, 21, 42, 0.75)' }}>
        <View
          className="w-full max-w-[400px] max-h-[88%] overflow-hidden rounded-[24px] bg-white"
          style={{ borderWidth: 2, borderColor: UnefaColors.navy, elevation: 18 }}>
          <View
            className="flex-row items-center justify-between px-4 py-3.5"
            style={{ backgroundColor: UnefaColors.navy }}>
            <View className="flex-row items-center gap-2">
              <QrCode size={20} color={UnefaColors.gold} strokeWidth={2.4} />
              <Text className="text-sm font-black text-white">
                {manualOpen ? 'Asistencia Manual' : 'Escanear QR'}
              </Text>
            </View>
            <Pressable
              onPress={onClose}
              accessibilityRole="button"
              accessibilityLabel="Cerrar modal QR"
              className="w-8 h-8 rounded-full items-center justify-center"
              style={{ backgroundColor: 'rgba(255,255,255,0.16)' }}>
              <X size={16} color="#ffffff" strokeWidth={2.4} />
            </Pressable>
          </View>

          <ScrollView contentContainerStyle={{ padding: 16, gap: 12 }}>
            {!manualOpen ? (
              !permission ? (
                <View className="py-10 items-center justify-center px-4">
                  <ActivityIndicator size="small" color={UnefaColors.navy} />
                  <Text className="mt-2 text-xs text-slate-500">Verificando camara...</Text>
                </View>
              ) : !permission.granted ? (
                <View className="py-4 items-center gap-3">
                  <Text className="text-sm font-extrabold text-slate-900 text-center">
                    Permiso de camara necesario
                  </Text>
                  <Text className="text-xs text-slate-600 text-center leading-5">
                    Activa la camara para leer el QR o pasa asistencia en modo Manual.
                  </Text>
                  <Pressable
                    onPress={requestPermission}
                    className="mt-1 w-full py-3 rounded-xl items-center"
                    style={{ backgroundColor: UnefaColors.gold }}>
                    <Text className="text-xs font-black text-slate-950">Activar camara</Text>
                  </Pressable>
                </View>
              ) : (
                <View className="gap-2.5">
                  <View className="h-[250px] w-full overflow-hidden rounded-2xl bg-slate-950 relative">
                    <CameraView
                      style={{ flex: 1 }}
                      facing="back"
                      barcodeScannerSettings={{ barcodeTypes: ['qr'] }}
                      onBarcodeScanned={locked ? undefined : handleBarcodeScanned}
                    />
                    <View className="pointer-events-none absolute inset-0 items-center justify-center">
                      <View className="w-44 h-44 rounded-2xl border-2 border-amber-400" />
                    </View>
                  </View>
                  <Text className="text-xs text-slate-500 text-center font-medium">
                    {locked
                      ? 'Registrando asistencia...'
                      : 'Apunta la camara al QR o toca Manual.'}
                  </Text>
                </View>
              )
            ) : (
              <View className="gap-3">
                <View className="flex-row items-center justify-between gap-2 rounded-xl bg-amber-50 border border-amber-200 px-3 py-2">
                  <Text className="text-[11px] font-black text-amber-950">
                    Por defecto: Inasistente ({presentCount} asistente
                    {presentCount === 1 ? '' : 's'})
                  </Text>
                  <Pressable
                    onPress={() => {
                      const resetMap: Record<number, AttendanceChoice> = {};
                      for (const t of unlockedTeachers) {
                        resetMap[t.id] = 'Absent';
                      }
                      setManualStatuses((prev) => ({ ...prev, ...resetMap }));
                    }}
                    className="rounded-lg bg-white border border-amber-300 px-2 py-1">
                    <Text className="text-[10px] font-black text-amber-900">
                      Por defecto Inasistente
                    </Text>
                  </Pressable>
                </View>

                {safeTeachers.length === 0 ? (
                  <Text className="text-xs text-slate-500 py-4 text-center">
                    No hay profesores disponibles.
                  </Text>
                ) : (
                  <View className="gap-2">
                    {safeTeachers.map((prof) => {
                      const lockedUntil = isTeacherLocked24h(prof);
                      const isLocked = lockedUntil > 0;
                      const currentStatus: AttendanceChoice = manualStatuses[prof.id] ?? 'Absent';
                      const isPresent = currentStatus === 'Present';

                      return (
                        <View
                          key={prof.id}
                          className={`rounded-2xl border p-3 gap-2 ${
                            isLocked
                              ? 'border-slate-200 bg-slate-100 opacity-75'
                              : 'border-slate-200 bg-slate-50'
                          }`}>
                          <View className="flex-row items-center justify-between gap-2">
                            <View className="flex-1">
                              <Text
                                numberOfLines={1}
                                className="text-[13px] font-black text-slate-900">
                                {prof.fullName}
                              </Text>
                              <Text className="text-[10px] font-bold text-slate-500">
                                C.I. {prof.cedula}
                              </Text>
                            </View>
                            {isLocked ? (
                              <View className="flex-row items-center gap-1 px-2 py-0.5 rounded-md bg-amber-100">
                                <Lock size={10} color={AMBER} strokeWidth={2.5} />
                                <Text className="text-[10px] font-black text-amber-900">
                                  24h ({formatRemaining24h(lockedUntil, nowMs)})
                                </Text>
                              </View>
                            ) : (
                              <View
                                className={`px-2 py-0.5 rounded-md ${
                                  isPresent ? 'bg-emerald-100' : 'bg-red-100'
                                }`}>
                                <Text
                                  className={`text-[10px] font-black ${
                                    isPresent ? 'text-emerald-700' : 'text-red-700'
                                  }`}>
                                  {isPresent ? 'Asistente' : 'Inasistente'}
                                </Text>
                              </View>
                            )}
                          </View>

                          <View className="flex-row gap-2">
                            <Pressable
                              disabled={isLocked}
                              onPress={() => setTeacherStatus(prof, 'Present')}
                              className={`flex-1 py-2 rounded-xl border items-center ${
                                isLocked
                                  ? 'border-slate-200 bg-slate-200'
                                  : isPresent
                                    ? 'border-emerald-600 bg-emerald-600'
                                    : 'border-slate-200 bg-white'
                              }`}>
                              <Text
                                className={`text-[11px] font-black ${
                                  isLocked
                                    ? 'text-slate-500'
                                    : isPresent
                                      ? 'text-white'
                                      : 'text-slate-700'
                                }`}>
                                Asistente
                              </Text>
                            </Pressable>

                            <Pressable
                              disabled={isLocked}
                              onPress={() => setTeacherStatus(prof, 'Absent')}
                              className={`flex-1 py-2 rounded-xl border items-center ${
                                isLocked
                                  ? 'border-slate-200 bg-slate-200'
                                  : !isPresent
                                    ? 'border-red-600 bg-red-600'
                                    : 'border-slate-200 bg-white'
                              }`}>
                              <Text
                                className={`text-[11px] font-black ${
                                  isLocked
                                    ? 'text-slate-500'
                                    : !isPresent
                                      ? 'text-white'
                                      : 'text-slate-700'
                                }`}>
                                Inasistente
                              </Text>
                            </Pressable>
                          </View>
                        </View>
                      );
                    })}
                  </View>
                )}

                <Pressable
                  disabled={isSavingManual || unlockedTeachers.length === 0}
                  onPress={handleSaveManual}
                  className="h-11 w-full rounded-xl items-center justify-center flex-row gap-2"
                  style={{
                    backgroundColor: UnefaColors.gold,
                    opacity: isSavingManual || unlockedTeachers.length === 0 ? 0.55 : 1,
                  }}>
                  {isSavingManual ? (
                    <ActivityIndicator size="small" color={UnefaColors.navy} />
                  ) : (
                    <>
                      <Save size={16} color={UnefaColors.navy} strokeWidth={2.5} />
                      <Text className="text-xs font-black text-slate-950">
                        Colocar asistencia ({unlockedTeachers.length})
                      </Text>
                    </>
                  )}
                </Pressable>
              </View>
            )}
          </ScrollView>

          <View className="px-4 py-3 border-t border-slate-100 bg-slate-50 flex-row items-center justify-between gap-2">
            <Pressable
              onPress={handleToggleManualPanel}
              className="flex-1 h-10 rounded-xl border border-slate-300 bg-white flex-row items-center justify-center gap-2">
              {manualOpen ? (
                <>
                  <QrCode size={15} color={UnefaColors.navy} strokeWidth={2.4} />
                  <Text className="text-xs font-black text-slate-900">Volver a QR</Text>
                </>
              ) : (
                <>
                  <ListChecks size={15} color={UnefaColors.navy} strokeWidth={2.4} />
                  <Text className="text-xs font-black text-slate-900">Manual</Text>
                </>
              )}
            </Pressable>
          </View>
        </View>
      </View>
    </Modal>
  );
}

export interface CoordinadorGestionViewProps {
  token?: string | null;
  coursesUrl?: string;
  createTeacherUrl?: string;
  teachersUrl?: string;
  onActionSuccess?: () => void;
}

const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function getNormalizedApiBase(): string {
  return API_URL.replace(/\/+$/, '');
}

function buildUrl(explicitUrl: string | undefined, defaultPath: string): string {
  const base = getNormalizedApiBase();
  if (explicitUrl && explicitUrl.trim()) {
    const raw = explicitUrl.trim();
    const fixedRaw = raw
      .replace(/\/api\/v1\/coordinador\/course\b/i, '/api/v1/coordinator/courses')
      .replace(/\/api\/v1\/coordinador\/courses\b/i, '/api/v1/coordinator/courses');
    if (/^https?:\/\//i.test(fixedRaw)) return fixedRaw;
    return `${base}${fixedRaw.startsWith('/') ? fixedRaw : `/${fixedRaw}`}`;
  }
  return `${base}${defaultPath}`;
}

function formatSlotsSummary(sec: SectionItem): string {
  if (Array.isArray(sec.scheduleSlots) && sec.scheduleSlots.length > 0) {
    return sec.scheduleSlots
      .map(
        (s) =>
          `${dayShort(s.day_of_week)} ${normalizeHm(s.start_time)}-${normalizeHm(s.end_time)}`,
      )
      .join(' / ');
  }
  if (!sec.dayOfWeek || !sec.startTime || !sec.endTime) return 'Sin horario';
  return `${dayShort(sec.dayOfWeek)} ${normalizeHm(sec.startTime)}-${normalizeHm(sec.endTime)}`;
}

function parseSections(rawList: any[]): SectionItem[] {
  if (!Array.isArray(rawList)) return [];
  return rawList
    .map((item: any, index: number) => {
      const id = String(item?.id ?? index);
      const name = String(item?.name ?? item?.section_name ?? item?.code ?? '').trim();
      if (!name) return null;
      const slots: ScheduleSlotItem[] = Array.isArray(item?.schedule_slots)
        ? item.schedule_slots
        : [];
      return {
        id,
        name,
        subjectId: String(item?.subject_id ?? ''),
        subjectName: String(item?.subject_name ?? 'Sin materia'),
        semester: Number(item?.semester ?? 1) || 1,
        teacherId:
          item?.teacher_id !== undefined && item?.teacher_id !== null
            ? Number(item.teacher_id)
            : null,
        teacherName: String(item?.teacher_name ?? 'Sin profesor asignado'),
        dayOfWeek: String(item?.day_of_week ?? slots[0]?.day_of_week ?? ''),
        startTime: String(item?.start_time ?? slots[0]?.start_time ?? ''),
        endTime: String(item?.end_time ?? slots[0]?.end_time ?? ''),
        classroom: String(item?.classroom ?? 'Aula 01'),
        scheduleSlots: slots,
        closedSessions: Number(item?.closed_sessions ?? 0) || 0,
      };
    })
    .filter((s: SectionItem | null): s is SectionItem => s !== null);
}

function parseSubjects(payload: any): SubjectOption[] {
  const rawList = Array.isArray(payload?.subjects)
    ? payload.subjects
    : Array.isArray(payload?.data)
      ? payload.data
      : Array.isArray(payload)
        ? payload
        : [];

  return rawList
    .map((item: any, index: number) => {
      const id = String(item?.id ?? item?.subject_id ?? index);
      const name = String(item?.name ?? item?.subject_name ?? item?.title ?? '').trim();
      if (!name) return null;
      return {
        id,
        name,
        code: item?.code ? String(item.code).trim() : undefined,
        semester: Number(item?.semester ?? 1) || 1,
        sections: Array.isArray(item?.sections) ? parseSections(item.sections) : [],
      };
    })
    .filter((c: SubjectOption | null): c is SubjectOption => c !== null);
}

function parseTeachersList(payload: any): TeacherOption[] {
  const rawList = Array.isArray(payload?.teachers) ? payload.teachers : [];
  return rawList
    .map((t: any) => {
      const id = Number(t?.id);
      const fullName = String(t?.full_name ?? t?.name ?? '').trim();
      if (!id || !fullName) return null;
      const isActive =
        t?.is_active !== undefined
          ? Boolean(t.is_active)
          : String(t?.status ?? 'Active').toLowerCase() !== 'inactive';
      const rawCedula = String(t?.cedula ?? t?.id_number ?? '').trim();
      return {
        id,
        fullName,
        cedula: rawCedula || 'Sin cedula',
        email: t?.email ? String(t.email) : undefined,
        isActive,
      };
    })
    .filter((t: TeacherOption | null): t is TeacherOption => t !== null);
}

function parseOtherCareerTeachers(payload: any): TeacherOption[] {
  const rawList = Array.isArray(payload?.other_career_teachers)
    ? payload.other_career_teachers
    : [];
  return rawList
    .map((t: any) => {
      const id = Number(t?.id);
      const fullName = String(t?.full_name ?? t?.name ?? '').trim();
      if (!id || !fullName) return null;
      const isActive =
        t?.is_active !== undefined
          ? Boolean(t.is_active)
          : String(t?.status ?? 'Active').toLowerCase() !== 'inactive';
      const rawCedula = String(t?.cedula ?? t?.id_number ?? '').trim();
      return {
        id,
        fullName,
        cedula: rawCedula || 'Sin cedula',
        email: t?.email ? String(t.email) : undefined,
        isActive,
      };
    })
    .filter((t: TeacherOption | null): t is TeacherOption => t !== null);
}

function parseSemesters(payload: any, fallbackSubjects: SubjectOption[]): SemesterGroup[] {
  if (Array.isArray(payload?.semesters) && payload.semesters.length > 0) {
    return payload.semesters.map((sem: any) => ({
      semester: Number(sem?.semester ?? 1) || 1,
      label: String(sem?.label ?? `Semestre ${sem?.semester ?? 1}`),
      isInternship: Boolean(sem?.is_internship) || Number(sem?.semester) === INTERNSHIP_SEMESTER,
      subjectsCount: Number(sem?.subjects_count ?? sem?.subjects?.length ?? 0),
      sectionsCount: Number(sem?.sections_count ?? 0),
      subjects: parseSubjects({ subjects: sem?.subjects ?? [] }),
    }));
  }

  const map = new Map<number, SemesterGroup>();
  for (let s = 1; s <= MAX_SUBJECT_SEMESTER; s++) {
    map.set(s, {
      semester: s,
      label: `Semestre ${s}`,
      isInternship: false,
      subjectsCount: 0,
      sectionsCount: 0,
      subjects: [],
    });
  }
  for (const subj of fallbackSubjects) {
    const sem = subj.semester || 1;
    if (!map.has(sem)) continue;
    const group = map.get(sem)!;
    group.subjectsCount += 1;
    group.sectionsCount += subj.sections.length;
    group.subjects.push(subj);
  }
  const result = Array.from(map.values()).sort((a, b) => a.semester - b.semester);
  result.push({
    semester: INTERNSHIP_SEMESTER,
    label: 'Semestre 9 - Pasantias',
    isInternship: true,
    subjectsCount: 0,
    sectionsCount: 0,
    subjects: [],
  });
  return result;
}

function parseProfessors(payload: any): RegisteredProfessor[] {
  const rawList = Array.isArray(payload)
    ? payload
    : Array.isArray(payload?.data)
      ? payload.data
      : Array.isArray(payload?.teachers)
        ? payload.teachers
        : Array.isArray(payload?.professors)
          ? payload.professors
          : [];

  return rawList
    .map((item: any, index: number) => {
      const fullName = String(
        item?.full_name ?? item?.fullName ?? item?.name ?? '',
      ).trim();
      if (!fullName) return null;
      return {
        id: String(item?.id ?? `${index}-${fullName}`),
        fullName,
        cedula: String(item?.cedula ?? item?.id_number ?? '').trim(),
        subject: String(
          item?.subject ?? item?.course_name ?? item?.materia ?? '',
        ).trim(),
        section: String(item?.section ?? item?.seccion ?? '').trim(),
        email: String(item?.email ?? '').trim(),
        attendanceStatus: item?.attendance_status ? String(item.attendance_status) : undefined,
      };
    })
    .filter((p: RegisteredProfessor | null): p is RegisteredProfessor => p !== null);
}

export function CoordinadorGestionView({
  token: propToken,
  coursesUrl,
  createTeacherUrl,
  teachersUrl,
  onActionSuccess,
}: CoordinadorGestionViewProps) {
  const { showSuccess, showError, showWarning, showConfirm } = useAlert();

  const [operation, setOperation] = useState<OperationId>('periodo-escolar');
  const [, setOperationHistory] = useState<OperationId[]>(['periodo-escolar']);

  const [careerPeriods, setCareerPeriods] = useState<CareerPeriodItem[]>([]);
  const [selectedCareerId, setSelectedCareerId] = useState<number | null>(null);
  const [newPeriodName, setNewPeriodName] = useState<string>('');
  const [isSavingPeriod, setIsSavingPeriod] = useState<boolean>(false);
  const [periodCycleKey, setPeriodCycleKey] = useState<number>(0);
  const newPeriodInputRef = useRef<ComponentRef<typeof TextInput>>(null);
  const closedAtByCareerRef = useRef<Record<string, number>>({});

  const [subjects, setSubjects] = useState<SubjectOption[]>([]);
  const [sectionsList, setSectionsList] = useState<SectionItem[]>([]);
  const [semesters, setSemesters] = useState<SemesterGroup[]>([]);
  const [teachersCatalog, setTeachersCatalog] = useState<TeacherOption[]>([]);
  const [otherCareerTeachers, setOtherCareerTeachers] = useState<TeacherOption[]>([]);
  const [selectedSemester, setSelectedSemester] = useState<number>(1);
  const [careerTitle, setCareerTitle] = useState<string>('');
  const [periodTitle, setPeriodTitle] = useState<string>('');
  const [isPeriodFinished, setIsPeriodFinished] = useState<boolean>(false);

  const [isLoadingCourses, setIsLoadingCourses] = useState<boolean>(true);
  const [coursesError, setCoursesError] = useState<string | null>(null);

  const safeCareers = Array.isArray(careerPeriods) ? careerPeriods : [];
  const safeSubjects = Array.isArray(subjects) ? subjects : [];
  const safeSections = Array.isArray(sectionsList) ? sectionsList : [];
  const safeSemesters = Array.isArray(semesters) ? semesters : [];
  const safeTeachersCatalog = Array.isArray(teachersCatalog) ? teachersCatalog : [];
  const safeOtherCareerTeachers = Array.isArray(otherCareerTeachers) ? otherCareerTeachers : [];

  const navigateToOperation = useCallback((nextOp: OperationId) => {
    setOperation((prev) => {
      if (prev === nextOp) return prev;
      setOperationHistory((hist) => [...hist, nextOp]);
      return nextOp;
    });
  }, []);

  const handleGoBack = useCallback(() => {
    setOperationHistory((hist) => {
      if (hist.length <= 1) {
        setOperation('periodo-escolar');
        return ['periodo-escolar'];
      }
      const nextHist = hist.slice(0, -1);
      const prevOp = nextHist[nextHist.length - 1] ?? 'periodo-escolar';
      setOperation(prevOp);
      return nextHist;
    });
  }, []);

  // Registrar materia
  const [newSubjectName, setNewSubjectName] = useState('');
  const [newSubjectCode, setNewSubjectCode] = useState('');
  const [newSubjectSemester, setNewSubjectSemester] = useState<number>(1);
  const [isCreatingSubject, setIsCreatingSubject] = useState(false);

  // Flujo de Sesiones
  const [sessionSemester, setSessionSemester] = useState<number>(1);
  const [newSectionSubjectId, setNewSectionSubjectId] = useState('');
  const [sessionMode, setSessionMode] = useState<'existing' | 'new'>('existing');
  const [selectedExistingSectionId, setSelectedExistingSectionId] = useState<string>('');
  const [newSectionName, setNewSectionName] = useState('');
  const [newSectionTeacherId, setNewSectionTeacherId] = useState<number | null>(null);
  const [newSectionClassroom, setNewSectionClassroom] = useState('Aula 01');
  const [isEditingClassroom, setIsEditingClassroom] = useState(false);
  const [isUpdatingClassroom, setIsUpdatingClassroom] = useState(false);
  const [activeAvailabilityDay, setActiveAvailabilityDay] = useState<DayKey>('Monday');
  const [selectedDays, setSelectedDays] = useState<DayKey[]>(['Monday']);
  const [blocksByDay, setBlocksByDay] = useState<Partial<Record<DayKey, number[]>>>({});
  const [backendSlots, setBackendSlots] = useState<AvailabilitySlotItem[] | null>(null);
  const [teacherBusySlots, setTeacherBusySlots] = useState<TeacherBusySlotInfo[]>([]);
  const [isLoadingAvailability, setIsLoadingAvailability] = useState(false);
  const [isCreatingSection, setIsCreatingSection] = useState(false);
  const [isDeletingSection, setIsDeletingSection] = useState(false);

  const [timetableSectionFilter, setTimetableSectionFilter] = useState<string>('');

  // Materias pendientes en la sesión actual (carrito)
  const [pendingSessionSubjects, setPendingSessionSubjects] = useState<PendingSectionSubject[]>([]);
  const [editingPendingIndex, setEditingPendingIndex] = useState<number | null>(null);

  // Selector de profesor con búsqueda y grupos (carrera / otras carreras)
  const [teacherPickerOpen, setTeacherPickerOpen] = useState(false);
  const [teacherPickerQuery, setTeacherPickerQuery] = useState('');
  const [teacherPickerGroup, setTeacherPickerGroup] = useState<'career' | 'other'>('career');

  // Cambiar o quitar profesor
  const [changeSectionId, setChangeSectionId] = useState('');
  const [changeTeacherId, setChangeTeacherId] = useState<number | null>(null);
  const [isChangingTeacher, setIsChangingTeacher] = useState(false);

  // Buscar por cédula y activar / desactivar profesor
  const [teacherSearchCedula, setTeacherSearchCedula] = useState('');
  const [togglingTeacherId, setTogglingTeacherId] = useState<number | null>(null);

  // Registrar nuevo profesor + Asignar profesor desde sistema
  const [fullName, setFullName] = useState('');
  const [cedula, setCedula] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);

  const [assignModalVisible, setAssignModalVisible] = useState(false);
  const [assignTab, setAssignTab] = useState<AssignTabKey>('coordinadores');
  const [assignSearch, setAssignSearch] = useState('');
  const [isLoadingCandidates, setIsLoadingCandidates] = useState(false);
  const [isAssigningCandidateId, setIsAssigningCandidateId] = useState<number | null>(null);
  const [systemCoordinators, setSystemCoordinators] = useState<AssignCandidate[]>([]);
  const [systemDirectors, setSystemDirectors] = useState<AssignCandidate[]>([]);
  const [careerStudents, setCareerStudents] = useState<AssignCandidate[]>([]);

  // Escanear QR + Asistencia Manual + Bloqueo 24h + Historial
  const [qrModalVisible, setQrModalVisible] = useState(false);
  const [isScanningQr, setIsScanningQr] = useState(false);
  const [lockedUntilByTeacher, setLockedUntilByTeacher] = useState<Record<string, number>>({});
  const [attendanceHistory, setAttendanceHistory] = useState<AttendanceHistoryEntry[]>([]);

  // Historial de asistencias de profesores (desde teacher_attendance)
  const [teacherAttendanceHistory, setTeacherAttendanceHistory] = useState<
    CoordinatorTeacherAttendanceRecord[]
  >([]);
  const [isLoadingTeacherHistory, setIsLoadingTeacherHistory] = useState(false);
  const [teacherHistoryError, setTeacherHistoryError] = useState<string | null>(null);
  const [teacherHistoryDateFilter, setTeacherHistoryDateFilter] = useState<string>('');
  const [teacherHistoryCedulaQuery, setTeacherHistoryCedulaQuery] = useState<string>('');

  // Vista previa de sesión + captura como imagen
  const sessionPreviewRef = useRef<React.ComponentRef<typeof View>>(null);
  const [sessionPreviewVisible, setSessionPreviewVisible] = useState(false);
  const [isCapturingSession, setIsCapturingSession] = useState(false);

  const [isSubmitting, setIsSubmitting] = useState(false);
  const [errors, setErrors] = useState<FormErrors>({});
  const [registeredProfessors, setRegisteredProfessors] = useState<RegisteredProfessor[]>([]);

  // ============================================================
  // Persistencia de locks de 24h (sobrevive al cierre de la app)
  // ============================================================
  const loadTeacherLocksFromStorage = useCallback(async () => {
    try {
      const raw = await SecureStore.getItemAsync(TEACHER_LOCKS_KEY);
      if (!raw) return;
      const parsed = JSON.parse(raw);
      if (!parsed || typeof parsed !== 'object') return;
      const now = Date.now();
      const cleaned: Record<string, number> = {};
      for (const [k, exp] of Object.entries(parsed)) {
        if (typeof exp === 'number' && Number.isFinite(exp) && exp > now) {
          cleaned[k] = exp;
        }
      }
      setLockedUntilByTeacher((prev) => ({ ...prev, ...cleaned }));
      if (Object.keys(cleaned).length !== Object.keys(parsed).length) {
        await SecureStore.setItemAsync(TEACHER_LOCKS_KEY, JSON.stringify(cleaned)).catch(
          () => {},
        );
      }
    } catch {
      // Ignorar errores de lectura
    }
  }, []);

  const persistTeacherLocks = useCallback(async (locks: Record<string, number>) => {
    try {
      await SecureStore.setItemAsync(TEACHER_LOCKS_KEY, JSON.stringify(locks));
    } catch {
      // Ignorar errores de escritura
    }
  }, []);

  useEffect(() => {
    void loadTeacherLocksFromStorage();
  }, [loadTeacherLocksFromStorage]);

  const activeCareerInfo = useMemo(
    () => safeCareers.find((c) => c.career_id === selectedCareerId) ?? null,
    [safeCareers, selectedCareerId],
  );

  const effectiveIsPeriodFinished = activeCareerInfo
    ? activeCareerInfo.is_finished
    : isPeriodFinished;

  const hasActivePeriod = useMemo(() => {
    if (effectiveIsPeriodFinished) return false;
    if (activeCareerInfo) {
      return activeCareerInfo.period_status === 'Active';
    }
    return Boolean(periodTitle.trim());
  }, [effectiveIsPeriodFinished, activeCareerInfo, periodTitle]);

  const activeTeachers = useMemo(
    () => safeTeachersCatalog.filter((t) => t.isActive),
    [safeTeachersCatalog],
  );

  const subjectsForSessionSemester = useMemo(
    () => safeSubjects.filter((s) => s.semester === sessionSemester),
    [safeSubjects, sessionSemester],
  );

  const uniqueSectionsInSemester = useMemo(() => {
    const seen = new Map<string, SectionItem[]>();
    for (const sec of safeSections) {
      if (sec.semester !== sessionSemester) continue;
      const key = sec.name.trim().toUpperCase();
      if (!key) continue;
      const arr = seen.get(key) ?? [];
      arr.push(sec);
      seen.set(key, arr);
    }
    return Array.from(seen.entries()).map(([code, items]) => ({
      code,
      items,
    }));
  }, [safeSections, sessionSemester]);

  useEffect(() => {
    if (uniqueSectionsInSemester.length === 0) {
      setTimetableSectionFilter('');
      return;
    }
    const stillExists = uniqueSectionsInSemester.some(
      (u) => u.code === timetableSectionFilter,
    );
    if (!stillExists) {
      setTimetableSectionFilter(uniqueSectionsInSemester[0].code);
    }
  }, [uniqueSectionsInSemester, timetableSectionFilter]);

  const resetSessionFlow = useCallback(() => {
    setSessionMode('existing');
    setSelectedExistingSectionId('');
    setNewSectionName('');
    setNewSectionTeacherId(null);
    setBlocksByDay({});
    setSelectedDays([activeAvailabilityDay]);
    setNewSectionClassroom('Aula 01');
    setIsEditingClassroom(false);
    setPendingSessionSubjects([]);
    setEditingPendingIndex(null);
  }, [activeAvailabilityDay]);

  const loadCareerPeriods = useCallback(
    async (activeToken: string): Promise<number | null> => {
      try {
        const res = await fetch(`${getNormalizedApiBase()}/api/v1/coordinator/academic-periods`, {
          headers: {
            Authorization: `Bearer ${activeToken}`,
            Accept: 'application/json',
            'Cache-Control': 'no-cache',
          },
        });
        const json = await res.json().catch(() => null);
        if (res.ok && Array.isArray(json?.careers)) {
          const now = Date.now();
          const list: CareerPeriodItem[] = json.careers.map((cp: CareerPeriodItem) => {
            const closedAt = closedAtByCareerRef.current[String(cp.career_id)] ?? 0;
            if (closedAt > 0 && now - closedAt < CLOSE_GRACE_MS) {
              return {
                ...cp,
                period_status: 'Finished',
                is_finished: true,
              };
            }
            return cp;
          });
          setCareerPeriods(list);
          if (list.length > 0) {
            const exists = list.some((c) => c.career_id === selectedCareerId);
            const targetId = exists && selectedCareerId ? selectedCareerId : list[0].career_id;
            setSelectedCareerId(targetId);
            return targetId;
          }
        }
      } catch {
        // Fallback si aun no esta migrada la tabla
      }
      return selectedCareerId;
    },
    [selectedCareerId],
  );

  const loadCatalogAndTeachers = useCallback(
    async (overrideCareerId?: number | null) => {
      try {
        setIsLoadingCourses(true);
        setCoursesError(null);

        const activeToken = propToken ?? (await getToken());
        if (!activeToken) {
          setCoursesError('Sesion requerida para cargar la informacion academica.');
          return;
        }

        const resolvedCareerId =
          overrideCareerId !== undefined
            ? overrideCareerId
            : await loadCareerPeriods(activeToken);

        const headers: HeadersInit = {
          Authorization: `Bearer ${activeToken}`,
          Accept: 'application/json',
          'Cache-Control': 'no-cache',
        };

        const baseCoursesUrl = buildUrl(coursesUrl, '/api/v1/coordinator/courses');
        const sep = baseCoursesUrl.includes('?') ? '&' : '?';
        const coursesEndpoint = resolvedCareerId
          ? `${baseCoursesUrl}${sep}career_id=${resolvedCareerId}&_t=${Date.now()}`
          : `${baseCoursesUrl}${sep}_t=${Date.now()}`;

        const coursesRes = await fetch(coursesEndpoint, { headers });
        const coursesJson = await coursesRes.json().catch(() => null);

        if (!coursesRes.ok) {
          setCoursesError(
            coursesJson?.message ||
              `No se pudo cargar la informacion academica (${coursesRes.status}).`,
          );
          return;
        }

        const loadedSubjects = parseSubjects(coursesJson);
        const loadedSections = Array.isArray(coursesJson?.sections)
          ? parseSections(coursesJson.sections)
          : loadedSubjects.flatMap((s) => s.sections);
        const loadedSemesters = parseSemesters(coursesJson, loadedSubjects);
        const loadedTeachers = parseTeachersList(coursesJson);
        const loadedOtherTeachers = parseOtherCareerTeachers(coursesJson);

        setSubjects(loadedSubjects);
        setSectionsList(loadedSections);
        setSemesters(loadedSemesters);
        setTeachersCatalog(loadedTeachers);
        setOtherCareerTeachers(loadedOtherTeachers);

        if (coursesJson?.career?.name) setCareerTitle(String(coursesJson.career.name));

        const targetKey = String(resolvedCareerId ?? 'default');
        const closedAt = closedAtByCareerRef.current[targetKey] ?? 0;
        const withinCloseGrace = closedAt > 0 && Date.now() - closedAt < CLOSE_GRACE_MS;

        if (withinCloseGrace) {
          setPeriodTitle('');
          setIsPeriodFinished(true);
        } else {
          setPeriodTitle(coursesJson?.period?.name ? String(coursesJson.period.name) : '');
          setIsPeriodFinished(Boolean(coursesJson?.is_period_finished));
        }

        if (!resolvedCareerId && coursesJson?.career?.id) {
          setSelectedCareerId(Number(coursesJson.career.id));
        }

        const inCurrentSessionSem = loadedSubjects.filter((c) => c.semester === sessionSemester);
        setNewSectionSubjectId((prev) => {
          if (inCurrentSessionSem.some((c) => c.id === prev)) return prev;
          return inCurrentSessionSem[0]?.id ?? '';
        });

        if (loadedSections.length > 0) {
          setSelectedExistingSectionId((prev) => {
            if (prev && loadedSections.some((s) => s.id === prev)) return prev;
            return '';
          });

          setChangeSectionId((prev) => {
            const exists = loadedSections.find((s) => s.id === prev);
            const chosen = exists ?? loadedSections[0];
            setChangeTeacherId(chosen.teacherId);
            return chosen.id;
          });
        } else {
          setSelectedExistingSectionId('');
          setChangeSectionId('');
          setChangeTeacherId(null);
        }

        setTimetableSectionFilter((prev) => {
          if (!prev) return prev;
          const stillExists = loadedSections.some(
            (s) => s.name.trim().toUpperCase() === prev.toUpperCase(),
          );
          return stillExists ? prev : '';
        });

        if (teachersUrl) {
          const teachersRes = await fetch(teachersUrl, { headers });
          const teachersJson = await teachersRes.json().catch(() => null);
          if (teachersRes.ok) {
            setRegisteredProfessors(parseProfessors(teachersJson));
          }
        }
      } catch (err: any) {
        setCoursesError(err?.message || 'Error de conexion al cargar materias y secciones.');
      } finally {
        setIsLoadingCourses(false);
      }
    },
    [propToken, coursesUrl, teachersUrl, sessionSemester, loadCareerPeriods],
  );

  useEffect(() => {
    loadCatalogAndTeachers();
  }, [loadCatalogAndTeachers]);

  const normalizeCandidates = useCallback(
    (
      rawList: any[],
      fallbackRole: AssignCandidate['role'],
      targetCareerId?: number | null,
      options?: { filterByCareer?: boolean; excludeAssignedInCareer?: boolean },
    ): AssignCandidate[] => {
      if (!Array.isArray(rawList)) return [];
      const seen = new Set<string>();
      const parsed: AssignCandidate[] = [];

      for (const item of rawList) {
        const id = Number(item?.id ?? item?.user_id ?? item?.student_id ?? 0);
        const fullNameVal = String(
          item?.full_name ?? item?.fullName ?? item?.name ?? '',
        ).trim();
        if (!fullNameVal) continue;

        const cedulaVal = String(item?.cedula ?? item?.id_number ?? 'Sin cedula').trim();
        const emailVal = String(item?.email ?? '').trim();
        const rawCareerIds = Array.isArray(item?.career_ids)
          ? item.career_ids.map((n: any) => Number(n)).filter(Boolean)
          : [];
        const singleCareerId = Number(item?.career_id ?? item?.career?.id ?? 0) || null;
        const careerIds =
          rawCareerIds.length > 0
            ? rawCareerIds
            : singleCareerId
              ? [singleCareerId]
              : [];

        const assignedCareerIds = Array.isArray(item?.assigned_career_ids)
          ? item.assigned_career_ids.map((n: any) => Number(n)).filter(Boolean)
          : careerIds;

        if (options?.filterByCareer && targetCareerId) {
          const belongs =
            careerIds.includes(targetCareerId) ||
            Boolean(item?.belongs_to_career) ||
            Boolean(item?.same_career);
          if (!belongs) continue;
        }

        if (options?.excludeAssignedInCareer && targetCareerId) {
          const alreadyInCareer =
            assignedCareerIds.includes(targetCareerId) ||
            Boolean(item?.is_assigned_in_career) ||
            Boolean(item?.assigned_in_career);
          if (alreadyInCareer) continue;
        }

        const rawRole = String(item?.role ?? item?.role_name ?? fallbackRole).toLowerCase();
        let role: AssignCandidate['role'] = fallbackRole;
        if (rawRole.includes('coord')) role = 'Coordinador';
        else if (rawRole.includes('dir')) role = 'Director';
        else if (rawRole.includes('est') || rawRole.includes('stud')) role = 'Estudiante';
        else if (rawRole.includes('prof') || rawRole.includes('teach') || rawRole.includes('doc')) {
          role = 'Profesor';
        }

        const key = `${role}:${id || cedulaVal || emailVal || fullNameVal}`;
        if (seen.has(key)) continue;
        seen.add(key);

        parsed.push({
          id: id || parsed.length + 1,
          fullName: fullNameVal,
          cedula: cedulaVal,
          email: emailVal,
          role,
          careerIds,
        });
      }

      return parsed;
    },
    [],
  );

  const loadAssignCandidates = useCallback(async () => {
    try {
      setIsLoadingCandidates(true);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) return;

      const base = getNormalizedApiBase();
      const careerQuery = selectedCareerId ? `?career_id=${selectedCareerId}` : '';
      const headers: HeadersInit = {
        Authorization: `Bearer ${activeToken}`,
        Accept: 'application/json',
        'Cache-Control': 'no-cache',
      };

      const res = await fetch(
        `${base}/api/v1/coordinator/teacher-candidates${careerQuery}`,
        { headers },
      ).catch(() => null);
      const json = res ? await res.json().catch(() => null) : null;

      if (res?.ok && json) {
        const coordsRaw = json?.coordinators ?? json?.data?.coordinators ?? [];
        const dirsRaw = Array.isArray(json?.directors)
          ? json.directors
          : json?.director
            ? [json.director]
            : json?.data?.directors ?? [];
        const studsRaw = json?.students ?? json?.data?.students ?? [];

        setSystemCoordinators(normalizeCandidates(coordsRaw, 'Coordinador'));
        setSystemDirectors(normalizeCandidates(dirsRaw, 'Director'));
        setCareerStudents(
          normalizeCandidates(studsRaw, 'Estudiante', selectedCareerId, {
            filterByCareer: true,
          }),
        );
        return;
      }

      const fallbackRes = await fetch(
        `${base}/api/v1/coordinator/courses${careerQuery}`,
        { headers },
      ).catch(() => null);
      const fallbackJson = fallbackRes
        ? await fallbackRes.json().catch(() => null)
        : null;

      setSystemCoordinators(
        normalizeCandidates(fallbackJson?.coordinators ?? [], 'Coordinador'),
      );
      setSystemDirectors(
        normalizeCandidates(
          Array.isArray(fallbackJson?.directors)
            ? fallbackJson.directors
            : fallbackJson?.director
              ? [fallbackJson.director]
              : [],
          'Director',
        ),
      );
      setCareerStudents(
        normalizeCandidates(fallbackJson?.students ?? [], 'Estudiante', selectedCareerId, {
          filterByCareer: true,
        }),
      );
    } finally {
      setIsLoadingCandidates(false);
    }
  }, [propToken, selectedCareerId, normalizeCandidates]);

  const handleOpenAssignModal = async () => {
    setAssignSearch('');
    setAssignTab('coordinadores');
    setAssignModalVisible(true);
    await loadAssignCandidates();
  };

  const executeAssignCandidate = async (candidate: AssignCandidate) => {
    if (isAssigningCandidateId !== null) return;
    try {
      setIsAssigningCandidateId(candidate.id);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        showError('Error', 'Sesion requerida para asignar profesor.');
        return;
      }

      const base = getNormalizedApiBase();
      const headers: HeadersInit = {
        Authorization: `Bearer ${activeToken}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      };

      const payload: Record<string, any> = {
        user_id: candidate.id,
        full_name: candidate.fullName,
        cedula: candidate.cedula,
        email: candidate.email,
        source_role: candidate.role,
      };
      if (selectedCareerId) payload.career_id = selectedCareerId;

      let res = await fetch(`${base}/api/v1/coordinator/teachers/assign`, {
        method: 'POST',
        headers,
        body: JSON.stringify(payload),
      });

      if (res.status === 404 || res.status === 405) {
        res = await fetch(`${base}/api/v1/coordinator/teachers`, {
          method: 'POST',
          headers,
          body: JSON.stringify(payload),
        });
      }

      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        showError('Error', json?.message || `Error ${res.status} al asignar profesor.`);
        return;
      }

      const savedProf: RegisteredProfessor = {
        id: String(json?.teacher?.id ?? json?.data?.id ?? candidate.id),
        fullName: candidate.fullName,
        cedula: candidate.cedula,
        subject: `Profesor (${candidate.role})`,
        section: '-',
        email: candidate.email,
      };

      setRegisteredProfessors((prev) => [savedProf, ...prev]);
      setAssignModalVisible(false);
      showSuccess(
        'Profesor asignado',
        json?.message || `${candidate.fullName} (${candidate.role}) asignado como profesor.`,
      );
      await loadCatalogAndTeachers(selectedCareerId);
      onActionSuccess?.();
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo asignar el profesor.');
    } finally {
      setIsAssigningCandidateId(null);
    }
  };

  const handleAssignCandidate = (candidate: AssignCandidate) => {
    showConfirm({
      tone: 'confirm',
      title: 'Confirmar asignacion de profesor',
      message: `Se asignara a ${candidate.fullName} (${candidate.role} - C.I. ${candidate.cedula}) como profesor en ${careerTitle || 'esta carrera'}.`,
      confirmLabel: 'Asignar profesor',
      onConfirm: () => executeAssignCandidate(candidate),
    });
  };

  const filteredAssignCandidates = useMemo(() => {
    const list =
      assignTab === 'coordinadores'
        ? systemCoordinators
        : assignTab === 'directores'
          ? systemDirectors
          : assignTab === 'estudiantes'
            ? careerStudents
            : [];

    const qText = assignSearch.trim().toLowerCase();
    const qDigits = assignSearch.replace(/\D+/g, '').trim();
    if (!qText && !qDigits) return list;

    return list.filter((item) => {
      const ciDigits = item.cedula.replace(/\D+/g, '');
      return (
        item.fullName.toLowerCase().includes(qText) ||
        item.cedula.toLowerCase().includes(qText) ||
        item.email.toLowerCase().includes(qText) ||
        (qDigits.length > 0 && ciDigits.includes(qDigits))
      );
    });
  }, [
    assignTab,
    systemCoordinators,
    systemDirectors,
    careerStudents,
    assignSearch,
  ]);

  const filteredCareerTeachers = useMemo(() => {
    const q = teacherPickerQuery.trim().toLowerCase();
    const qDigits = teacherPickerQuery.replace(/\D+/g, '').trim();
    if (!q && !qDigits) return activeTeachers;
    return activeTeachers.filter((t) => {
      const ci = (t.cedula || '').replace(/\D+/g, '');
      return (
        t.fullName.toLowerCase().includes(q) ||
        (t.cedula || '').toLowerCase().includes(q) ||
        (qDigits.length > 0 && ci.includes(qDigits))
      );
    });
  }, [activeTeachers, teacherPickerQuery]);

  const filteredOtherCareerTeachers = useMemo(() => {
    const q = teacherPickerQuery.trim().toLowerCase();
    const qDigits = teacherPickerQuery.replace(/\D+/g, '').trim();
    const base = safeOtherCareerTeachers.filter((t) => t.isActive);
    if (!q && !qDigits) return base;
    return base.filter((t) => {
      const ci = (t.cedula || '').replace(/\D+/g, '');
      return (
        t.fullName.toLowerCase().includes(q) ||
        (t.cedula || '').toLowerCase().includes(q) ||
        (qDigits.length > 0 && ci.includes(qDigits))
      );
    });
  }, [safeOtherCareerTeachers, teacherPickerQuery]);

  const handleSelectCoordinatorCareer = async (careerId: number) => {
    setSelectedCareerId(careerId);
    resetSessionFlow();
    await loadCatalogAndTeachers(careerId);
  };

  const executeCreateAcademicPeriod = async () => {
    if (hasActivePeriod) {
      showError('Periodo activo', 'Ya existe un periodo escolar activo en esta carrera.');
      return;
    }

    const cleanName = newPeriodName.trim();
    if (!cleanName) {
      showWarning('Campos obligatorios', 'Ingresa el nombre del periodo escolar.');
      return;
    }

    if (safeCareers.length > 1 && !selectedCareerId) {
      showWarning('Carrera requerida', 'Selecciona la carrera.');
      return;
    }

    try {
      setIsSavingPeriod(true);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        showError('Error', 'Sesion requerida para registrar el periodo escolar.');
        return;
      }

      const payload: Record<string, any> = {
        name: cleanName,
        period_name: cleanName,
      };
      if (selectedCareerId) payload.career_id = selectedCareerId;

      const res = await fetch(`${getNormalizedApiBase()}/api/v1/coordinator/academic-periods`, {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${activeToken}`,
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify(payload),
      });

      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        showError(
          'Error al registrar',
          json?.message ||
            json?.errors?.name?.[0] ||
            `Error ${res.status} al activar el nuevo periodo escolar.`,
        );
        return;
      }

      delete closedAtByCareerRef.current[String(selectedCareerId ?? 'default')];
      setNewPeriodName('');
      setPeriodTitle(cleanName);
      setIsPeriodFinished(false);
      setPeriodCycleKey((k) => k + 1);
      if (selectedCareerId) {
        setCareerPeriods((prev) =>
          (Array.isArray(prev) ? prev : []).map((cp) =>
            cp.career_id === selectedCareerId
              ? {
                  ...cp,
                  period_name: cleanName,
                  period_status: 'Active',
                  is_finished: false,
                }
              : cp,
          ),
        );
      }
      showSuccess('Periodo activado', json?.message || `Nuevo periodo escolar "${cleanName}" activado.`);
      await loadCatalogAndTeachers(selectedCareerId);
      onActionSuccess?.();
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo guardar el periodo escolar.');
    } finally {
      setIsSavingPeriod(false);
    }
  };

  const handleRequestCreateAcademicPeriod = () => {
    if (hasActivePeriod) {
      showError('Periodo activo', 'No puedes registrar un nuevo periodo mientras haya uno activo.');
      return;
    }
    const cleanName = newPeriodName.trim();
    if (!cleanName) {
      showWarning('Campos obligatorios', 'Ingresa el nombre del periodo escolar.');
      return;
    }
    const targetName = activeCareerInfo?.career_name || careerTitle || 'su carrera';
    showConfirm({
      tone: 'confirm',
      title: 'Confirmar nuevo periodo escolar',
      message: `Se activara el periodo "${cleanName}" para ${targetName}.`,
      confirmLabel: 'Activar periodo',
      onConfirm: executeCreateAcademicPeriod,
    });
  };

  const executeFinishAcademicPeriod = async () => {
    if (!hasActivePeriod) {
      showError('Sin periodo activo', 'No hay un periodo escolar activo para marcar como terminado.');
      return;
    }
    try {
      setIsSavingPeriod(true);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        showError('Error', 'Sesion requerida para cerrar el periodo escolar.');
        return;
      }

      const payload: Record<string, any> = {};
      if (selectedCareerId) payload.career_id = selectedCareerId;

      const res = await fetch(`${getNormalizedApiBase()}/api/v1/coordinator/academic-periods/close`, {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${activeToken}`,
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify(payload),
      });

      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        showError('Error al cerrar', json?.message || `Error ${res.status} al marcar el periodo como terminado.`);
        return;
      }

      const closeKey = String(selectedCareerId ?? 'default');
      closedAtByCareerRef.current[closeKey] = Date.now();

      setIsPeriodFinished(true);
      setPeriodTitle('');
      setNewPeriodName('');
      setPeriodCycleKey((k) => k + 1);

      setSubjects([]);
      setSectionsList([]);
      setBackendSlots(null);
      setTeacherBusySlots([]);
      setBlocksByDay({});
      setSelectedExistingSectionId('');
      setChangeSectionId('');
      setChangeTeacherId(null);
      setAttendanceHistory([]);
      setPendingSessionSubjects([]);
      setEditingPendingIndex(null);

      if (selectedCareerId) {
        setCareerPeriods((prev) =>
          (Array.isArray(prev) ? prev : []).map((cp) =>
            cp.career_id === selectedCareerId
              ? { ...cp, period_status: 'Finished', is_finished: true }
              : cp,
          ),
        );
      }

      showSuccess(
        'Periodo terminado',
        json?.message ||
          'Periodo escolar terminado. Todas las secciones y registros conectados pasaron a inactivo.',
      );
      onActionSuccess?.();
      void loadCatalogAndTeachers(selectedCareerId);

      requestAnimationFrame(() => {
        newPeriodInputRef.current?.focus();
      });
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo cerrar el periodo escolar.');
    } finally {
      setIsSavingPeriod(false);
    }
  };

  const handleRequestFinishAcademicPeriod = () => {
    if (!hasActivePeriod) {
      showError('Sin periodo activo', 'No hay un periodo escolar activo para terminar.');
      return;
    }
    const targetName = activeCareerInfo?.career_name || careerTitle || 'esta carrera';
    showConfirm({
      tone: 'danger',
      title: 'Marcar periodo escolar terminado',
      message: `Al terminar el periodo de ${targetName}, todas las secciones, sesiones e inscripciones conectadas pasaran a inactivo y se bloquearan nuevas asistencias.`,
      confirmLabel: 'Terminar periodo',
      onConfirm: executeFinishAcademicPeriod,
    });
  };

  useEffect(() => {
    if (subjectsForSessionSemester.length === 0) {
      setNewSectionSubjectId('');
      return;
    }
    const stillValid = subjectsForSessionSemester.some((s) => s.id === newSectionSubjectId);
    if (!stillValid) {
      setNewSectionSubjectId(subjectsForSessionSemester[0].id);
    }
  }, [subjectsForSessionSemester, newSectionSubjectId]);

  const subjectsInChosenSemester = useMemo(
    () => safeSubjects.filter((s) => s.semester === newSubjectSemester),
    [safeSubjects, newSubjectSemester],
  );

  const handleSelectSessionSemester = (sem: number) => {
    if (sem === sessionSemester) return;

    if (pendingSessionSubjects.length > 0) {
      showConfirm({
        tone: 'warning',
        title: 'Cambiar de semestre',
        message: `Tienes ${pendingSessionSubjects.length} materia(s) pendiente(s) en la sesion ${effectiveSectionCode || ''}. Si cambias de semestre se perderan.`,
        confirmLabel: 'Cambiar y descartar',
        onConfirm: () => {
          setSessionSemester(sem);
          const matching = safeSubjects.filter((s) => s.semester === sem);
          setNewSectionSubjectId(matching[0]?.id ?? '');
          setSelectedExistingSectionId('');
          setNewSectionName('');
          setNewSectionTeacherId(null);
          setBlocksByDay({});
          setIsEditingClassroom(false);
          setPendingSessionSubjects([]);
          setEditingPendingIndex(null);
        },
      });
      return;
    }

    setSessionSemester(sem);
    const matching = safeSubjects.filter((s) => s.semester === sem);
    setNewSectionSubjectId(matching[0]?.id ?? '');
    setSelectedExistingSectionId('');
    setNewSectionName('');
    setNewSectionTeacherId(null);
    setBlocksByDay({});
    setIsEditingClassroom(false);
    setEditingPendingIndex(null);
  };

  const enrolledSectionsForSubject = useMemo(() => {
    const bySectionName = new Map<string, SectionItem[]>();
    for (const sec of safeSections) {
      if (sec.semester !== sessionSemester) continue;
      const key = sec.name.trim().toUpperCase();
      if (!key) continue;
      const arr = bySectionName.get(key) ?? [];
      arr.push(sec);
      bySectionName.set(key, arr);
    }
    return Array.from(bySectionName.values()).map((items) => items[0]).filter(Boolean) as SectionItem[];
  }, [sessionSemester, safeSections]);

  const selectedExistingSection = useMemo(
    () =>
      sessionMode === 'existing'
        ? enrolledSectionsForSubject.find((s) => s.id === selectedExistingSectionId) ?? null
        : null,
    [sessionMode, enrolledSectionsForSubject, selectedExistingSectionId],
  );

  const effectiveSectionCode = useMemo(() => {
    if (sessionMode === 'existing') {
      return selectedExistingSection ? selectedExistingSection.name : '';
    }
    return newSectionName.trim().toUpperCase();
  }, [sessionMode, selectedExistingSection, newSectionName]);

  useEffect(() => {
    if (effectiveSectionCode) {
      setTimetableSectionFilter(effectiveSectionCode.toUpperCase());
    }
  }, [effectiveSectionCode]);

  const activeSessionScheduleInfo = useMemo(() => {
    if (selectedExistingSection) {
      return {
        code: selectedExistingSection.name,
      };
    }
    if (effectiveSectionCode) {
      const matchingByCode = safeSections.filter(
        (s) =>
          s.semester === sessionSemester &&
          s.name.trim().toUpperCase() === effectiveSectionCode,
      );
      if (matchingByCode.length > 0) {
        return {
          code: effectiveSectionCode,
        };
      }
    }
    return null;
  }, [selectedExistingSection, effectiveSectionCode, safeSections, sessionSemester]);

  const canEditSchedule = useMemo(() => {
    if (safeCareers.length > 1 && !selectedCareerId) return false;
    if (!newSectionSubjectId) return false;
    if (sessionMode === 'new') return newSectionName.trim().length > 0;
    return Boolean(selectedExistingSectionId);
  }, [
    safeCareers.length,
    selectedCareerId,
    newSectionSubjectId,
    sessionMode,
    newSectionName,
    selectedExistingSectionId,
  ]);

  const computedTeacherBusySlots = useMemo<TeacherBusySlotInfo[]>(() => {
    if (!newSectionTeacherId) return [];
    if (backendSlots && teacherBusySlots.length > 0) return teacherBusySlots;
    const items: TeacherBusySlotInfo[] = [];

    for (const sec of safeSections) {
      if (sec.teacherId !== newSectionTeacherId) continue;
      if (sessionMode === 'existing' && sec.id === selectedExistingSectionId) continue;
      const slots =
        Array.isArray(sec.scheduleSlots) && sec.scheduleSlots.length > 0
          ? sec.scheduleSlots
          : sec.dayOfWeek && sec.startTime && sec.endTime
            ? [{ day_of_week: sec.dayOfWeek, start_time: sec.startTime, end_time: sec.endTime }]
            : [];
      for (const sl of slots) {
        items.push({
          section_id: Number(sec.id) || undefined,
          section_name: sec.name,
          subject_name: sec.subjectName,
          teacher_name: sec.teacherName,
          classroom: sec.classroom,
          day_of_week: sl.day_of_week,
          start_time: sl.start_time,
          end_time: sl.end_time,
          label: `${dayLabelEs(sl.day_of_week)} ${normalizeHm(sl.start_time)}-${normalizeHm(sl.end_time)}`,
        });
      }
    }

    for (const p of pendingSessionSubjects) {
      if (p.teacherId !== newSectionTeacherId) continue;
      for (const sl of p.slots) {
        items.push({
          section_id: undefined,
          section_name: `${p.subjectName} (pendiente)`,
          subject_name: p.subjectName,
          teacher_name: p.teacherName,
          classroom: p.classroom,
          day_of_week: sl.day_of_week,
          start_time: sl.start_time,
          end_time: sl.end_time,
          label: `${dayLabelEs(sl.day_of_week)} ${normalizeHm(sl.start_time)}-${normalizeHm(sl.end_time)}`,
        });
      }
    }

    return items;
  }, [
    newSectionTeacherId,
    backendSlots,
    teacherBusySlots,
    safeSections,
    sessionMode,
    selectedExistingSectionId,
    pendingSessionSubjects,
  ]);

  useEffect(() => {
    let cancelled = false;

    const timer = setTimeout(async () => {
      if (operation !== 'registrar-seccion' || !canEditSchedule) {
        setBackendSlots(null);
        setTeacherBusySlots([]);
        return;
      }

      try {
        setIsLoadingAvailability(true);
        const activeToken = propToken ?? (await getToken());
        if (!activeToken || cancelled) return;

        const params = new URLSearchParams({
          semester: String(sessionSemester),
          subject_id: newSectionSubjectId,
          day_of_week: activeAvailabilityDay,
          slot_minutes: '45',
        });
        if (selectedCareerId) params.set('career_id', String(selectedCareerId));
        if (sessionMode === 'existing' && selectedExistingSectionId) {
          params.set('section_id', selectedExistingSectionId);
        } else if (effectiveSectionCode) {
          params.set('section_name', effectiveSectionCode);
        }
        if (newSectionTeacherId) params.set('teacher_id', String(newSectionTeacherId));
        if (newSectionClassroom.trim()) params.set('classroom', newSectionClassroom.trim());

        const url = `${getNormalizedApiBase()}/api/v1/coordinator/schedule-availability?${params.toString()}`;
        const res = await fetch(url, {
          headers: {
            Authorization: `Bearer ${activeToken}`,
            Accept: 'application/json',
          },
        });
        const json = await res.json().catch(() => null);
        if (!cancelled && res.ok && Array.isArray(json?.slots)) {
          setBackendSlots(json.slots);
          setTeacherBusySlots(
            Array.isArray(json?.teacher_busy_slots) ? json.teacher_busy_slots : [],
          );
        } else if (!cancelled) {
          setBackendSlots(null);
          setTeacherBusySlots([]);
        }
      } catch {
        if (!cancelled) {
          setBackendSlots(null);
          setTeacherBusySlots([]);
        }
      } finally {
        if (!cancelled) setIsLoadingAvailability(false);
      }
    }, 400);

    return () => {
      cancelled = true;
      clearTimeout(timer);
    };
  }, [
    operation,
    canEditSchedule,
    selectedCareerId,
    sessionSemester,
    newSectionSubjectId,
    sessionMode,
    selectedExistingSectionId,
    effectiveSectionCode,
    newSectionTeacherId,
    newSectionClassroom,
    activeAvailabilityDay,
    propToken,
  ]);

  const activeDayBlockIds = useMemo(
    () => blocksByDay[activeAvailabilityDay] ?? [],
    [blocksByDay, activeAvailabilityDay],
  );

  const dayBlockStates = useMemo(() => {
    return UNEFA_TIME_BLOCKS.map((blk) => {
      const matchedBackend = backendSlots?.find(
        (s) =>
          normalizeHm(s.start_time) === normalizeHm(blk.startTime) &&
          normalizeHm(s.end_time) === normalizeHm(blk.endTime),
      );

      if (matchedBackend) {
        const isOccupied = matchedBackend.status === 'occupied' || !matchedBackend.available;
        const firstDetail = matchedBackend.occupied_details?.[0];
        const isClassroomBusy = Array.isArray(firstDetail?.occupied_by)
          && firstDetail.occupied_by.includes('aula');
        const shortNote = isOccupied
          ? isClassroomBusy
            ? `Aula - ${firstDetail?.section_name || firstDetail?.subject_name || 'Ocupada'}`
            : firstDetail?.section_name || firstDetail?.subject_name || 'Ocupado'
          : 'Disponible';
        return {
          ...blk,
          isOccupied,
          teacherBusy: Boolean(matchedBackend.teacher_busy),
          shortNote,
        };
      }

      let isOccupied = false;
      let teacherBusy = false;
      let shortNote = 'Disponible';
      const normClass = newSectionClassroom.trim().toLowerCase();

      for (const sec of safeSections) {
        if (sessionMode === 'existing' && sec.id === selectedExistingSectionId) continue;
        const slots =
          Array.isArray(sec.scheduleSlots) && sec.scheduleSlots.length > 0
            ? sec.scheduleSlots
            : sec.dayOfWeek && sec.startTime && sec.endTime
              ? [{ day_of_week: sec.dayOfWeek, start_time: sec.startTime, end_time: sec.endTime }]
              : [];

        const hitsDayAndTime = slots.some(
          (sl) =>
            sl.day_of_week === activeAvailabilityDay &&
            blk.startTime < sl.end_time &&
            sl.start_time < blk.endTime,
        );
        if (!hitsDayAndTime) continue;

        if (newSectionTeacherId && sec.teacherId === newSectionTeacherId) {
          isOccupied = true;
          teacherBusy = true;
          shortNote = `Prof - ${sec.name}`;
        } else if (effectiveSectionCode && sec.name.toUpperCase() === effectiveSectionCode) {
          isOccupied = true;
          shortNote = `Sesion - ${sec.name}`;
        } else if (normClass && sec.classroom.trim().toLowerCase() === normClass) {
          isOccupied = true;
          shortNote = `Aula - ${sec.name}`;
        }
      }

      for (const p of pendingSessionSubjects) {
        const hitsDayAndTime = p.slots.some(
          (sl) =>
            sl.day_of_week === activeAvailabilityDay &&
            blk.startTime < sl.end_time &&
            sl.start_time < blk.endTime,
        );
        if (!hitsDayAndTime) continue;

        if (newSectionTeacherId && p.teacherId === newSectionTeacherId) {
          isOccupied = true;
          teacherBusy = true;
          shortNote = `Pendiente - ${p.subjectName}`;
        } else if (effectiveSectionCode) {
          isOccupied = true;
          shortNote = `Pendiente - ${p.subjectName}`;
        } else if (normClass && p.classroom.trim().toLowerCase() === normClass) {
          isOccupied = true;
          shortNote = `Aula - ${p.subjectName}`;
        }
      }

      return { ...blk, isOccupied, teacherBusy, shortNote };
    });
  }, [
    backendSlots,
    activeAvailabilityDay,
    newSectionTeacherId,
    newSectionClassroom,
    safeSections,
    sessionMode,
    selectedExistingSectionId,
    effectiveSectionCode,
    pendingSessionSubjects,
  ]);

  const selectedChips = useMemo(() => {
    const chips: { key: string; day: DayKey; id: number; text: string }[] = [];
    for (const dayObj of DAYS_OF_WEEK) {
      const ids = blocksByDay[dayObj.key] ?? [];
      if (!ids.length) continue;
      const blocks = UNEFA_TIME_BLOCKS.filter((b) => ids.includes(b.id));
      for (const b of blocks) {
        chips.push({
          key: `${dayObj.key}-${b.id}`,
          day: dayObj.key,
          id: b.id,
          text: `${dayObj.label} - ${b.label}`,
        });
      }
    }
    return chips;
  }, [blocksByDay]);

  const totalSelectedBlocksCount = useMemo(
    () =>
      Object.values(blocksByDay).reduce(
        (acc, arr) => acc + (Array.isArray(arr) ? arr.length : 0),
        0,
      ),
    [blocksByDay],
  );

  const sessionTimetableGrid = useMemo(() => {
    const semSections = safeSections.filter((s) => {
      if (s.semester !== sessionSemester) return false;
      if (timetableSectionFilter) {
        return s.name.trim().toUpperCase() === timetableSectionFilter.toUpperCase();
      }
      return true;
    });

    return UNEFA_TIME_BLOCKS.map((blk) => {
      const cells: Record<DayKey, TimetableCellEntry[]> = {
        Monday: [],
        Tuesday: [],
        Wednesday: [],
        Thursday: [],
        Friday: [],
        Saturday: [],
      };

      for (const dayObj of DAYS_OF_WEEK) {
        for (const sec of semSections) {
          const slots =
            Array.isArray(sec.scheduleSlots) && sec.scheduleSlots.length > 0
              ? sec.scheduleSlots
              : sec.dayOfWeek && sec.startTime && sec.endTime
                ? [
                    {
                      day_of_week: sec.dayOfWeek,
                      start_time: sec.startTime,
                      end_time: sec.endTime,
                      classroom: sec.classroom,
                    },
                  ]
                : [];
          const hit = slots.some(
            (sl) =>
              sl.day_of_week === dayObj.key &&
              blk.startTime < sl.end_time &&
              sl.start_time < blk.endTime,
          );
          if (hit) {
            cells[dayObj.key].push({
              text: sec.subjectName,
              teacher: sec.teacherName,
              classroom: sec.classroom,
              sectionCode: sec.name,
            });
          }
        }
      }

      return { block: blk, cells };
    });
  }, [safeSections, sessionSemester, timetableSectionFilter]);

  const filteredTeachersByCedula = useMemo(() => {
    const queryDigits = teacherSearchCedula.replace(/\D+/g, '').trim();
    const queryText = teacherSearchCedula.trim().toLowerCase();
    if (!queryDigits && !queryText) return safeTeachersCatalog;

    return safeTeachersCatalog.filter((t) => {
      const cedulaDigits = (t.cedula || '').replace(/\D+/g, '');
      const matchesCedulaDigits = queryDigits.length > 0 && cedulaDigits.includes(queryDigits);
      const matchesCedulaText =
        queryText.length > 0 && (t.cedula || '').toLowerCase().includes(queryText);
      const matchesName = queryText.length > 0 && t.fullName.toLowerCase().includes(queryText);
      return matchesCedulaDigits || matchesCedulaText || matchesName;
    });
  }, [safeTeachersCatalog, teacherSearchCedula]);

  const activeSemesterGroup = useMemo(
    () => safeSemesters.find((g) => g.semester === selectedSemester) ?? safeSemesters[0] ?? null,
    [safeSemesters, selectedSemester],
  );

  const currentOpIndex = useMemo(
    () => Math.max(1, OPERATIONS.findIndex((o) => o.id === operation) + 1),
    [operation],
  );

  const handleToggleAvailabilityDay = (day: DayKey) => {
    setActiveAvailabilityDay(day);
    setSelectedDays((prev) => (prev.includes(day) ? prev : [...prev, day]));
  };

  const toggleBlock = (blockId: number, isOccupied: boolean) => {
    if (isOccupied) {
      showError('Bloque ocupado', 'Ese bloque esta ocupado en rojo. Toca un bloque en verde.');
      return;
    }
    const targetDay = activeAvailabilityDay;
    setBlocksByDay((prev) => {
      const current = prev[targetDay] ?? [];
      const exists = current.includes(blockId);
      const nextDayBlocks = exists
        ? current.filter((b) => b !== blockId)
        : [...current, blockId].sort((a, b) => a - b);

      const nextMap: Partial<Record<DayKey, number[]>> = { ...prev };
      if (nextDayBlocks.length > 0) {
        nextMap[targetDay] = nextDayBlocks;
      } else {
        delete nextMap[targetDay];
      }
      return nextMap;
    });
  };

  const removeDaySchedule = (day: DayKey) => {
    setBlocksByDay((prev) => {
      const nextMap: Partial<Record<DayKey, number[]>> = { ...prev };
      delete nextMap[day];
      return nextMap;
    });
  };

  const executeUpdateClassroom = async (cleanClassroom: string) => {
    if (!selectedExistingSection || isUpdatingClassroom) return;
    try {
      setIsUpdatingClassroom(true);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        showError('Error', 'Sesion requerida para guardar el aula.');
        return;
      }

      const headers: HeadersInit = {
        Authorization: `Bearer ${activeToken}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      };
      const bodyPayload: Record<string, any> = { classroom: cleanClassroom };
      if (selectedCareerId) bodyPayload.career_id = selectedCareerId;

      let res = await fetch(
        `${getNormalizedApiBase()}/api/v1/coordinator/sections/${selectedExistingSection.id}/classroom`,
        { method: 'PUT', headers, body: JSON.stringify(bodyPayload) },
      );
      if (res.status === 404 || res.status === 405) {
        res = await fetch(
          `${getNormalizedApiBase()}/api/v1/coordinator/sections/${selectedExistingSection.id}`,
          { method: 'PATCH', headers, body: JSON.stringify(bodyPayload) },
        );
      }

      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        showError('Error', json?.message || `Error ${res.status} al guardar el aula.`);
        return;
      }

      showSuccess('Aula guardada', json?.message || `Aula actualizada a "${cleanClassroom}".`);
      setIsEditingClassroom(false);
      await loadCatalogAndTeachers(selectedCareerId);
      onActionSuccess?.();
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo guardar el aula.');
    } finally {
      setIsUpdatingClassroom(false);
    }
  };

  const handleRequestUpdateClassroom = () => {
    const cleanClassroom = newSectionClassroom.trim();
    if (!cleanClassroom) {
      showWarning('Campo obligatorio', 'Ingresa el aula o laboratorio.');
      return;
    }
    if (selectedExistingSection) {
      showConfirm({
        tone: 'confirm',
        title: 'Confirmar cambio de aula',
        message: `Se guardara "${cleanClassroom}" para la sesion ${selectedExistingSection.name}.`,
        confirmLabel: 'Guardar aula',
        onConfirm: () => executeUpdateClassroom(cleanClassroom),
      });
    } else {
      setIsEditingClassroom(false);
      showSuccess('Aula lista', `Aula lista para guardar: "${cleanClassroom}".`);
    }
  };

  const executeDeleteSection = async (targetSection: SectionItem) => {
    if (isDeletingSection) return;
    try {
      setIsDeletingSection(true);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        showError('Error', 'Sesion requerida para eliminar la sesion.');
        return;
      }
      const headers: HeadersInit = {
        Authorization: `Bearer ${activeToken}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      };
      const careerQuery = selectedCareerId ? `?career_id=${selectedCareerId}` : '';

      let res = await fetch(
        `${getNormalizedApiBase()}/api/v1/coordinator/sections/${targetSection.id}${careerQuery}`,
        { method: 'DELETE', headers },
      );
      if (res.status === 405) {
        res = await fetch(
          `${getNormalizedApiBase()}/api/v1/coordinator/sections/${targetSection.id}/delete${careerQuery}`,
          { method: 'POST', headers },
        );
      }

      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        showError('Error', json?.message || `Error ${res.status} al eliminar la sesion.`);
        return;
      }

      showSuccess('Sesion eliminada', json?.message || `Sesion ${targetSection.name} eliminada.`);
      resetSessionFlow();
      await loadCatalogAndTeachers(selectedCareerId);
      onActionSuccess?.();
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo eliminar la sesion.');
    } finally {
      setIsDeletingSection(false);
    }
  };

  const handleRequestDeleteSection = () => {
    if (!selectedExistingSection) {
      showWarning('Campo obligatorio', 'Selecciona una sesion.');
      return;
    }
    showConfirm({
      tone: 'danger',
      title: 'Confirmar eliminacion de sesion',
      message: `Se eliminara la sesion ${selectedExistingSection.name} de ${selectedExistingSection.subjectName}.`,
      confirmLabel: 'Eliminar sesion',
      onConfirm: () => executeDeleteSection(selectedExistingSection),
    });
  };

  const buildProposedScheduleSlots = () => {
    const slots: { day_of_week: DayKey; start_time: string; end_time: string }[] = [];

    for (const dayObj of DAYS_OF_WEEK) {
      const ids = blocksByDay[dayObj.key] ?? [];
      if (!ids.length) continue;
      const chosenBlocks = UNEFA_TIME_BLOCKS.filter((b) => ids.includes(b.id));

      const groupedRanges: { startTime: string; endTime: string }[] = [];
      for (const blk of chosenBlocks) {
        const last = groupedRanges[groupedRanges.length - 1];
        if (last && last.endTime === blk.startTime) {
          last.endTime = blk.endTime;
        } else {
          groupedRanges.push({ startTime: blk.startTime, endTime: blk.endTime });
        }
      }

      for (const rng of groupedRanges) {
        slots.push({
          day_of_week: dayObj.key,
          start_time: rng.startTime,
          end_time: rng.endTime,
        });
      }
    }

    return slots;
  };

  const localScheduleConflicts = useMemo(() => {
    if (totalSelectedBlocksCount === 0) return [];
    const normSec = effectiveSectionCode;
    const normClass = newSectionClassroom.trim().toLowerCase();
    const msgs: string[] = [];

    for (const sec of safeSections) {
      if (sessionMode === 'existing' && sec.id === selectedExistingSectionId) continue;
      const secSlots =
        Array.isArray(sec.scheduleSlots) && sec.scheduleSlots.length > 0
          ? sec.scheduleSlots
          : sec.dayOfWeek && sec.startTime && sec.endTime
            ? [{ day_of_week: sec.dayOfWeek, start_time: sec.startTime, end_time: sec.endTime }]
            : [];

      for (const dayObj of DAYS_OF_WEEK) {
        const ids = blocksByDay[dayObj.key] ?? [];
        if (!ids.length) continue;
        const chosenBlocks = UNEFA_TIME_BLOCKS.filter((b) => ids.includes(b.id));

        for (const blk of chosenBlocks) {
          const hit = secSlots.some(
            (s) =>
              s.day_of_week === dayObj.key &&
              blk.startTime < s.end_time &&
              s.start_time < blk.endTime,
          );
          if (!hit) continue;

          if (newSectionTeacherId && sec.teacherId === newSectionTeacherId) {
            msgs.push(
              `${sec.teacherName} ya tiene ocupada ${blk.label} el ${dayObj.label} en ${sec.subjectName} (${sec.name}).`,
            );
          }
          if (normSec && sec.name.toUpperCase() === normSec) {
            msgs.push(
              `La sesion ${sec.name} ya tiene ocupada ${blk.label} el ${dayObj.label} en ${sec.subjectName}.`,
            );
          }
          if (normClass && sec.classroom.trim().toLowerCase() === normClass) {
            msgs.push(
              `El aula ${sec.classroom} ya esta ocupada el ${dayObj.label} en ${blk.label} por ${sec.subjectName} (${sec.name}).`,
            );
          }
        }
      }
    }

    for (const p of pendingSessionSubjects) {
      for (const dayObj of DAYS_OF_WEEK) {
        const ids = blocksByDay[dayObj.key] ?? [];
        if (!ids.length) continue;
        const chosenBlocks = UNEFA_TIME_BLOCKS.filter((b) => ids.includes(b.id));

        for (const blk of chosenBlocks) {
          const hit = p.slots.some(
            (s) =>
              s.day_of_week === dayObj.key &&
              blk.startTime < s.end_time &&
              s.start_time < blk.endTime,
          );
          if (!hit) continue;

          if (newSectionTeacherId && p.teacherId === newSectionTeacherId) {
            msgs.push(
              `${p.teacherName} ya tiene ocupada ${blk.label} el ${dayObj.label} en ${p.subjectName} (pendiente en esta sesion).`,
            );
          }
          if (normSec) {
            msgs.push(
              `La sesion ${normSec} ya tiene ocupada ${blk.label} el ${dayObj.label} en ${p.subjectName} (pendiente).`,
            );
          }
          if (normClass && p.classroom.trim().toLowerCase() === normClass) {
            msgs.push(
              `El aula ${p.classroom} ya esta ocupada el ${dayObj.label} en ${blk.label} por ${p.subjectName} (pendiente).`,
            );
          }
        }
      }
    }

    return Array.from(new Set(msgs));
  }, [
    newSectionTeacherId,
    effectiveSectionCode,
    newSectionClassroom,
    blocksByDay,
    totalSelectedBlocksCount,
    safeSections,
    sessionMode,
    selectedExistingSectionId,
    pendingSessionSubjects,
  ]);

  const executeCreateSubject = async () => {
    if (isCreatingSubject) return;
    const cleanName = newSubjectName.trim();
    const cleanCode = newSubjectCode.trim();
    try {
      setIsCreatingSubject(true);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        showError('Error', 'Sesion requerida para registrar materias.');
        return;
      }

      const payload: Record<string, any> = {
        name: cleanName,
        code: cleanCode,
        semester: newSubjectSemester,
      };
      if (selectedCareerId) payload.career_id = selectedCareerId;

      const res = await fetch(`${getNormalizedApiBase()}/api/v1/coordinator/subjects`, {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${activeToken}`,
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify(payload),
      });

      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        showError(
          'Error',
          json?.message ||
            json?.errors?.name?.[0] ||
            json?.errors?.code?.[0] ||
            `Error ${res.status} al registrar la materia.`,
        );
        return;
      }

      showSuccess('Materia registrada', json?.message || `"${cleanName}" registrada.`);
      setNewSubjectName('');
      setNewSubjectCode('');
      setSelectedSemester(newSubjectSemester);
      await loadCatalogAndTeachers(selectedCareerId);
      onActionSuccess?.();
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo registrar la materia.');
    } finally {
      setIsCreatingSubject(false);
    }
  };

  const handleCreateSubject = () => {
    const cleanName = newSubjectName.trim();
    const cleanCode = newSubjectCode.trim();
    if (!cleanName || !cleanCode) {
      showWarning('Campos obligatorios', 'Ingresa el nombre y el codigo de la materia.');
      return;
    }
    if (safeCareers.length > 1 && !selectedCareerId) {
      showWarning('Carrera requerida', 'Selecciona la carrera.');
      return;
    }
    if (newSubjectSemester < 1 || newSubjectSemester > MAX_SUBJECT_SEMESTER) {
      showWarning('Semestre invalido', 'Solo se registran materias del 1.o al 8.o semestre.');
      return;
    }

    showConfirm({
      tone: 'confirm',
      title: 'Confirmar registro de materia',
      message: `Se registrara "${cleanCode} - ${cleanName}" en Semestre ${newSubjectSemester}.`,
      confirmLabel: 'Confirmar y guardar',
      onConfirm: executeCreateSubject,
    });
  };

  const handleEditPendingSubject = (index: number) => {
    const p = pendingSessionSubjects[index];
    if (!p) return;

    setNewSectionSubjectId(p.subjectId);
    setNewSectionTeacherId(p.teacherId);
    setNewSectionClassroom(p.classroom);

    const nextMap: Partial<Record<DayKey, number[]>> = {};
    for (const sl of p.slots) {
      const dayKey = sl.day_of_week as DayKey;
      if (!DAYS_OF_WEEK.some((d) => d.key === dayKey)) continue;
      const matchingIds = UNEFA_TIME_BLOCKS.filter(
        (b) => b.startTime < sl.end_time && sl.start_time < b.endTime,
      ).map((b) => b.id);
      const current = nextMap[dayKey] ?? [];
      nextMap[dayKey] = Array.from(new Set([...current, ...matchingIds])).sort((a, b) => a - b);
    }
    setBlocksByDay(nextMap);
    if (p.slots.length > 0) {
      setActiveAvailabilityDay(p.slots[0].day_of_week as DayKey);
    }

    setEditingPendingIndex(index);
    setPendingSessionSubjects((prev) => prev.filter((_, i) => i !== index));

    showSuccess(
      'Editando materia',
      `Modifica el horario/profesor/aula de ${p.subjectName} y toca "Guardar cambios de materia".`,
    );
  };

  const handleRemovePendingSubject = (index: number) => {
    const p = pendingSessionSubjects[index];
    if (!p) return;

    showConfirm({
      tone: 'danger',
      title: 'Quitar materia de la sesion',
      message: `Se quitara "${p.subjectName}" de la sesion ${effectiveSectionCode || ''}.`,
      confirmLabel: 'Quitar',
      onConfirm: () => {
        setPendingSessionSubjects((prev) => prev.filter((_, i) => i !== index));
        if (editingPendingIndex === index) {
          setEditingPendingIndex(null);
        }
        showSuccess('Materia quitada', `"${p.subjectName}" quitada de la sesion.`);
      },
    });
  };

  const executeDeleteSavedSectionSubject = async (
    sectionId: string,
    subjectName: string,
  ) => {
    if (isDeletingSection) return;
    try {
      setIsDeletingSection(true);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        showError('Error', 'Sesion requerida para eliminar la materia.');
        return;
      }
      const headers: HeadersInit = {
        Authorization: `Bearer ${activeToken}`,
        'Content-Type': 'application/json',
        Accept: 'application/json',
      };
      const careerQuery = selectedCareerId ? `?career_id=${selectedCareerId}` : '';

      let res = await fetch(
        `${getNormalizedApiBase()}/api/v1/coordinator/sections/${sectionId}${careerQuery}`,
        { method: 'DELETE', headers },
      );
      if (res.status === 405) {
        res = await fetch(
          `${getNormalizedApiBase()}/api/v1/coordinator/sections/${sectionId}/delete${careerQuery}`,
          { method: 'POST', headers },
        );
      }

      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        showError('Error', json?.message || `Error ${res.status} al eliminar la materia.`);
        return;
      }

      showSuccess('Materia eliminada', json?.message || `"${subjectName}" eliminada de la sesion.`);
      await loadCatalogAndTeachers(selectedCareerId);
      onActionSuccess?.();
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo eliminar la materia.');
    } finally {
      setIsDeletingSection(false);
    }
  };

  const handleRemoveSavedSectionSubject = (sectionId: string, subjectName: string) => {
    showConfirm({
      tone: 'danger',
      title: 'Eliminar materia de la sesion',
      message: `Se eliminara "${subjectName}" de la sesion ${effectiveSectionCode || ''}. Esto borra la materia de la BD.`,
      confirmLabel: 'Eliminar materia',
      onConfirm: () => executeDeleteSavedSectionSubject(sectionId, subjectName),
    });
  };

  const handleAddSubjectToSession = () => {
    const chosenSubject = subjectsForSessionSemester.find((s) => s.id === newSectionSubjectId);
    if (!chosenSubject) {
      showWarning('Campo obligatorio', 'Selecciona una materia.');
      return;
    }
    if (!effectiveSectionCode) {
      showWarning('Campo obligatorio', 'Escribe el nombre de la sesion.');
      return;
    }
    const slots = buildProposedScheduleSlots();
    if (slots.length === 0) {
      showWarning('Campo obligatorio', 'Selecciona al menos un dia y un bloque horario.');
      return;
    }
    if (localScheduleConflicts.length > 0) {
      showError('Choque de horario', localScheduleConflicts[0]);
      return;
    }

    const already = pendingSessionSubjects.some(
      (p) => p.subjectId === chosenSubject.id && p.slots.length > 0,
    );
    if (already) {
      showWarning('Materia repetida', 'Esta materia ya esta en la sesion. Quitala antes de volver a agregarla.');
      return;
    }

    const teacherName = newSectionTeacherId
      ? activeTeachers.find((t) => t.id === newSectionTeacherId)?.fullName ||
        safeOtherCareerTeachers.find((t) => t.id === newSectionTeacherId)?.fullName ||
        `Docente`
      : 'Sin profesor';

    setPendingSessionSubjects((prev) => [
      ...prev,
      {
        subjectId: chosenSubject.id,
        subjectName: chosenSubject.name,
        teacherId: newSectionTeacherId,
        teacherName,
        classroom: newSectionClassroom.trim() || 'Aula 01',
        slots,
      },
    ]);

    setBlocksByDay({});
    setNewSectionTeacherId(null);
    setNewSectionClassroom('Aula 01');

    if (editingPendingIndex !== null) {
      setEditingPendingIndex(null);
      showSuccess('Materia actualizada', `${chosenSubject.name} actualizada en la sesion ${effectiveSectionCode}.`);
    } else {
      showSuccess('Materia agregada', `${chosenSubject.name} agregada a la sesion ${effectiveSectionCode}.`);
    }
  };

  const executeCreateSectionWithSubjects = async () => {
  if (isCreatingSection) return;

  const chosenSectionCode = effectiveSectionCode;
  if (!chosenSectionCode) {
    showWarning('Campo obligatorio', 'Escribe el nombre de la sesion.');
    return;
  }

  // Recolectar materias
  let subjectsToSave = pendingSessionSubjects;
  if (subjectsToSave.length === 0) {
    const chosenSubject = subjectsForSessionSemester.find((s) => s.id === newSectionSubjectId);
    if (!chosenSubject) {
      showWarning('Campo obligatorio', 'Selecciona al menos una materia.');
      return;
    }
    const slots = buildProposedScheduleSlots();
    if (slots.length === 0) {
      showWarning('Campo obligatorio', 'Selecciona al menos un dia y un bloque horario.');
      return;
    }
    subjectsToSave = [
      {
        subjectId: chosenSubject.id,
        subjectName: chosenSubject.name,
        teacherId: newSectionTeacherId,
        teacherName: newSectionTeacherId ? 'Docente' : 'Sin profesor',
        classroom: newSectionClassroom.trim() || 'Aula 01',
        slots,
      },
    ];
  }

  try {
    setIsCreatingSection(true);
    const activeToken = propToken ?? (await getToken());
    if (!activeToken) {
      showError('Error', 'Sesion requerida para guardar la sesion.');
      return;
    }

    // UNA SOLA PETICIÓN con TODAS las materias
    const payload: Record<string, any> = {
      semester: sessionSemester,
      section_name: chosenSectionCode,
      classroom: newSectionClassroom.trim() || 'Aula 01',
      subjects: subjectsToSave.map((subj) => ({
        subject_id: Number(subj.subjectId),
        teacher_id: subj.teacherId ?? null,
        schedule_slots: subj.slots,
      })),
    };
    if (selectedCareerId) payload.career_id = selectedCareerId;

    const res = await fetch(
      `${getNormalizedApiBase()}/api/v1/coordinator/sections/batch`,
      {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${activeToken}`,
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify(payload),
      },
    );

    const json = await res.json().catch(() => null);
    if (!res.ok || json?.ok === false) {
      const errMsg = json?.message || `Error ${res.status} al guardar la sesión.`;
      showError('Error al guardar', errMsg);
      return;
    }

    showSuccess(
      'Sesión guardada',
      json?.message || `Sesión ${chosenSectionCode} guardada con ${subjectsToSave.length} materia(s).`,
    );

    // Limpiar estado
    setPendingSessionSubjects([]);
    setEditingPendingIndex(null);
    resetSessionFlow();

    // Recargar datos
    await loadCatalogAndTeachers(selectedCareerId);
    onActionSuccess?.();
  } catch (err: any) {
    showError('Error de conexión', err?.message || 'No se pudo guardar la sesión.');
  } finally {
    setIsCreatingSection(false);
  }
};

  const executeChangeOrRemoveSectionTeacher = async (
    removeTeacher: boolean,
    targetTeacherId: number | null,
  ) => {
    if (isChangingTeacher) return;
    try {
      setIsChangingTeacher(true);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        showError('Error', 'Sesion requerida para actualizar el profesor.');
        return;
      }

      const bodyPayload: Record<string, any> = { teacher_id: targetTeacherId };
      if (selectedCareerId) bodyPayload.career_id = selectedCareerId;

      const res = await fetch(
        `${getNormalizedApiBase()}/api/v1/coordinator/sections/${changeSectionId}/teacher`,
        {
          method: 'POST',
          headers: {
            Authorization: `Bearer ${activeToken}`,
            'Content-Type': 'application/json',
            Accept: 'application/json',
          },
          body: JSON.stringify(bodyPayload),
        },
      );

      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        showError('Error', json?.message || `Error ${res.status} al actualizar el profesor.`);
        return;
      }

      if (removeTeacher) {
        setChangeTeacherId(null);
        showSuccess('Profesor retirado', json?.message || 'Se quito el profesor de la materia.');
      } else {
        const newProfName =
          safeTeachersCatalog.find((t) => t.id === targetTeacherId)?.fullName ||
          safeOtherCareerTeachers.find((t) => t.id === targetTeacherId)?.fullName ||
          `Docente`;
        showSuccess('Profesor actualizado', json?.message || `Asignado a ${newProfName}.`);
      }

      await loadCatalogAndTeachers(selectedCareerId);
      onActionSuccess?.();
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo actualizar el profesor.');
    } finally {
      setIsChangingTeacher(false);
    }
  };

  const handleChangeOrRemoveSectionTeacher = (removeTeacher = false) => {
    if (!changeSectionId) {
      showWarning('Campo obligatorio', 'Selecciona la materia y sesion.');
      return;
    }
    const targetTeacherId = removeTeacher ? null : changeTeacherId;
    if (!removeTeacher && !targetTeacherId) {
      showWarning('Campo obligatorio', 'Selecciona un profesor.');
      return;
    }

    const secObj = safeSections.find((s) => s.id === changeSectionId);
    const profName =
      safeTeachersCatalog.find((t) => t.id === targetTeacherId)?.fullName ||
      safeOtherCareerTeachers.find((t) => t.id === targetTeacherId)?.fullName ||
      `Docente`;

    showConfirm({
      tone: removeTeacher ? 'danger' : 'confirm',
      title: removeTeacher ? 'Confirmar retiro de profesor' : 'Confirmar cambio de profesor',
      message: removeTeacher
        ? `Se quitara el profesor asignado a ${secObj ? `${secObj.subjectName} (${secObj.name})` : 'esta sesion'}.`
        : `Se asignara a ${profName} en ${secObj ? `${secObj.subjectName} (${secObj.name})` : 'esta sesion'}.`,
      confirmLabel: removeTeacher ? 'Quitar profesor' : 'Confirmar cambio',
      onConfirm: () => executeChangeOrRemoveSectionTeacher(removeTeacher, targetTeacherId),
    });
  };

  const executeToggleTeacherActive = async (teacher: TeacherOption, nextActive: boolean) => {
    if (togglingTeacherId !== null) return;
    try {
      setTogglingTeacherId(teacher.id);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        showError('Error', 'Sesion requerida para cambiar el estado.');
        return;
      }

      const bodyPayload: Record<string, any> = { is_active: nextActive };
      if (selectedCareerId) bodyPayload.career_id = selectedCareerId;

      const res = await fetch(
        `${getNormalizedApiBase()}/api/v1/coordinator/teachers/${teacher.id}/status`,
        {
          method: 'POST',
          headers: {
            Authorization: `Bearer ${activeToken}`,
            'Content-Type': 'application/json',
            Accept: 'application/json',
          },
          body: JSON.stringify(bodyPayload),
        },
      );

      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        showError('Error', json?.message || `Error ${res.status} al cambiar estado.`);
        return;
      }

      showSuccess(
        'Estado actualizado',
        json?.message || `${teacher.fullName} marcado como ${nextActive ? 'Activo' : 'Inactivo'}.`,
      );
      await loadCatalogAndTeachers(selectedCareerId);
      onActionSuccess?.();
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo actualizar el estado.');
    } finally {
      setTogglingTeacherId(null);
    }
  };

  const handleToggleTeacherActive = (teacher: TeacherOption) => {
    const nextActive = !teacher.isActive;
    showConfirm({
      tone: nextActive ? 'confirm' : 'warning',
      title: nextActive ? 'Confirmar activacion' : 'Confirmar desactivacion',
      message: `Deseas marcar a ${teacher.fullName} (C.I. ${teacher.cedula}) como ${nextActive ? 'Activo' : 'Inactivo'}?`,
      confirmLabel: nextActive ? 'Activar' : 'Desactivar',
      onConfirm: () => executeToggleTeacherActive(teacher, nextActive),
    });
  };

  const validateTeacher = (): FormErrors => {
    const nextErrors: FormErrors = {};
    if (fullName.trim() === '') nextErrors.fullName = 'Campo obligatorio: nombre completo.';
    if (cedula.trim() === '') nextErrors.cedula = 'Campo obligatorio: cedula.';
    if (email.trim() === '') {
      nextErrors.email = 'Campo obligatorio: correo.';
    } else if (!EMAIL_REGEX.test(email.trim())) {
      nextErrors.email = 'El formato del correo no es valido.';
    }
    if (password.length < 8) {
      nextErrors.password = 'Campo obligatorio: minimo 8 caracteres.';
    }
    return nextErrors;
  };

  const executeSaveTeacher = async () => {
    if (isSubmitting) return;
    try {
      setIsSubmitting(true);
      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        showError('Error', 'Sesion requerida para registrar un profesor.');
        return;
      }

      const endpoint = buildUrl(createTeacherUrl, '/api/v1/coordinator/teachers');
      const bodyPayload: Record<string, any> = {
        full_name: fullName.trim(),
        cedula: cedula.trim(),
        email: email.trim(),
        password,
      };
      if (selectedCareerId) bodyPayload.career_id = selectedCareerId;

      const res = await fetch(endpoint, {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${activeToken}`,
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify(bodyPayload),
      });

      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        const backendErrors: FormErrors = {};
        if (json?.errors?.full_name?.[0]) backendErrors.fullName = json.errors.full_name[0];
        if (json?.errors?.cedula?.[0]) backendErrors.cedula = json.errors.cedula[0];
        if (json?.errors?.email?.[0]) backendErrors.email = json.errors.email[0];
        if (json?.errors?.password?.[0]) backendErrors.password = json.errors.password[0];

        if (Object.keys(backendErrors).length > 0) {
          setErrors(backendErrors);
          showWarning('Datos invalidos', 'Revisa los campos marcados.');
        } else {
          showError('Error', json?.message || `Error ${res.status} al registrar el profesor.`);
        }
        return;
      }

      const createdRecord = json?.data ?? json?.teacher ?? json;
      const savedProf: RegisteredProfessor = {
        id: String(createdRecord?.id ?? `${Date.now()}`),
        fullName: String(createdRecord?.full_name ?? fullName.trim()),
        cedula: String(createdRecord?.cedula ?? cedula.trim()),
        subject: 'Profesor registrado',
        section: '-',
        email: String(createdRecord?.email ?? email.trim()),
      };

      setRegisteredProfessors((prev) => [savedProf, ...prev]);
      showSuccess('Profesor registrado', json?.message || `Registrado: ${savedProf.fullName}`);

      setFullName('');
      setCedula('');
      setEmail('');
      setPassword('');
      setShowPassword(false);
      await loadCatalogAndTeachers(selectedCareerId);
      onActionSuccess?.();
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo registrar el profesor.');
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleSaveTeacher = () => {
    const nextErrors = validateTeacher();
    setErrors(nextErrors);
    if (Object.keys(nextErrors).length > 0) {
      showWarning('Campos obligatorios', 'Completa y valida todos los campos.');
      return;
    }
    showConfirm({
      tone: 'confirm',
      title: 'Confirmar registro de profesor',
      message: `Se creara la cuenta de ${fullName.trim()} (C.I. ${cedula.trim()}).`,
      confirmLabel: 'Confirmar y registrar',
      onConfirm: executeSaveTeacher,
    });
  };

  const appendAttendanceAndLock24h = useCallback(
    (
      entries: {
        teacherId?: number | string | null;
        teacherName: string;
        cedula: string;
        status: AttendanceChoice;
        source: AttendanceSource;
        nowTs?: number;
      }[],
    ) => {
      const baseTs = entries[0]?.nowTs ?? Date.now();
      const lockExpiry = baseTs + TWENTY_FOUR_HOURS_MS;
      const newHistoryItems: AttendanceHistoryEntry[] = [];
      const newLocks: Record<string, number> = {};

      entries.forEach((item, idx) => {
        const ts = baseTs + idx;
        const { dateStr, timeStr } = formatDateAndTime(ts);
        const lockKey = getTeacherLockKey(item.teacherId, item.cedula);
        newLocks[lockKey] = lockExpiry;

        newHistoryItems.push({
          id: `att-${ts}-${idx}-${lockKey}`,
          teacherKey: lockKey,
          teacherName: item.teacherName,
          cedula: item.cedula || 'Sin cedula',
          status: item.status,
          source: item.source,
          dateStr,
          timeStr,
          timestamp: ts,
        });
      });

      setLockedUntilByTeacher((prev) => {
        const merged = { ...prev, ...newLocks };
        void persistTeacherLocks(merged);
        return merged;
      });
      setAttendanceHistory((prev) => [...newHistoryItems, ...prev]);
    },
    [persistTeacherLocks],
  );

  const loadTeacherAttendanceHistory = useCallback(
    async (opts?: { date?: string; teacherId?: number }) => {
      try {
        setIsLoadingTeacherHistory(true);
        setTeacherHistoryError(null);

        const records = await getCoordinatorTeacherAttendances({
          careerId: selectedCareerId ?? undefined,
          date: opts?.date || undefined,
          teacherId: opts?.teacherId,
        });

        setTeacherAttendanceHistory(Array.isArray(records) ? records : []);
      } catch (err: any) {
        setTeacherHistoryError(
          err?.message || 'No se pudo cargar el historial de asistencias.',
        );
        setTeacherAttendanceHistory([]);
      } finally {
        setIsLoadingTeacherHistory(false);
      }
    },
    [selectedCareerId],
  );

  useEffect(() => {
    if (operation === 'escanear-qr') {
      void loadTeacherAttendanceHistory({
        date: teacherHistoryDateFilter || undefined,
      });
    }
  }, [operation, selectedCareerId, teacherHistoryDateFilter, loadTeacherAttendanceHistory]);

  const handleModalQrScanned = async (scannedValue: string) => {
    if (isScanningQr) return;

    if (effectiveIsPeriodFinished) {
      setQrModalVisible(false);
      showError('Periodo terminado', 'No se permite registrar asistencia con el periodo terminado.');
      return;
    }

    try {
      setIsScanningQr(true);
      const json = await scanProfessorQrAttendance({
        qrCode: scannedValue,
        sectionId: selectedCareerId ?? null,
        status: 'Present',
        registrationMethod: 'QR',
      });

      if (!json?.ok && json?.ok !== undefined) {
        showError('QR invalido', json?.message || 'No se pudo registrar la asistencia.');
        setQrModalVisible(false);
        return;
      }

      const teacher = json?.teacher;
      const fullName = [teacher?.first_name, teacher?.last_name]
        .filter(Boolean)
        .join(' ')
        .trim() || 'Profesor';
      const cedulaVal = String(teacher?.id_number ?? '').trim();

      appendAttendanceAndLock24h([
        {
          teacherId: teacher?.id ?? null,
          teacherName: fullName,
          cedula: cedulaVal,
          status: 'Present',
          source: 'QR',
        },
      ]);

      showSuccess('Asistencia registrada', json?.message || `${fullName} marcado como Asistente.`);
      setQrModalVisible(false);
      void loadTeacherAttendanceHistory({ date: teacherHistoryDateFilter || undefined });
      onActionSuccess?.();
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo registrar la asistencia por QR.');
      setQrModalVisible(false);
    } finally {
      setIsScanningQr(false);
    }
  };

  const handleConfirmManualAttendance = async (
    records: { teacher: TeacherOption; status: AttendanceChoice }[],
  ) => {
    if (!records.length) return;

    if (effectiveIsPeriodFinished) {
      showError('Periodo terminado', 'No se permite registrar asistencia con el periodo terminado.');
      return;
    }

    try {
      const results = await Promise.allSettled(
        records.map((r) =>
          scanProfessorQrAttendance({
            qrCode: String(r.teacher.cedula || r.teacher.id),
            sectionId: selectedCareerId ?? null,
            status: r.status,
            observation: 'Asistencia manual desde coordinacion',
            registrationMethod: 'Manual',
          }),
        ),
      );

      const succeeded: {
        teacherId: number;
        teacherName: string;
        cedula: string;
        status: AttendanceChoice;
      }[] = [];
      let failedCount = 0;
      let lastError: string | null = null;

      results.forEach((res, idx) => {
        const rec = records[idx];
        if (res.status === 'fulfilled' && res.value?.ok !== false) {
          succeeded.push({
            teacherId: rec.teacher.id,
            teacherName: rec.teacher.fullName,
            cedula: rec.teacher.cedula,
            status: rec.status,
          });
        } else {
          failedCount++;
          if (res.status === 'rejected') {
            lastError =
              (res.reason && (res.reason.message || String(res.reason))) || lastError;
          } else if (res.status === 'fulfilled' && res.value?.message) {
            lastError = res.value.message;
          }
        }
      });

      if (succeeded.length > 0) {
        appendAttendanceAndLock24h(
          succeeded.map((s) => ({
            teacherId: s.teacherId,
            teacherName: s.teacherName,
            cedula: s.cedula,
            status: s.status,
            source: 'Manual',
          })),
        );
      }

      if (failedCount === 0) {
        showSuccess(
          'Asistencia guardada',
          `${succeeded.length} profesor(es) actualizado(s) y bloqueado(s) por 24h.`,
        );
        setQrModalVisible(false);
        void loadTeacherAttendanceHistory({ date: teacherHistoryDateFilter || undefined });
      } else if (succeeded.length > 0) {
        showWarning(
          'Guardado parcial',
          `${succeeded.length} guardado(s), ${failedCount} fallido(s).`,
        );
        void loadTeacherAttendanceHistory({ date: teacherHistoryDateFilter || undefined });
      } else {
        showError(
          'Error',
          lastError || 'No se pudo registrar la asistencia manual.',
        );
      }

      onActionSuccess?.();
    } catch (err: any) {
      showError('Error de conexion', err?.message || 'No se pudo registrar la asistencia manual.');
    }
  };

  const handleOpenQrModal = () => {
    if (effectiveIsPeriodFinished) {
      showError('Periodo terminado', 'No se permite registrar asistencia con el periodo terminado.');
      return;
    }
    setQrModalVisible(true);
  };

  const filteredTeacherHistory = useMemo(() => {
    const qDigits = teacherHistoryCedulaQuery.replace(/\D+/g, '').trim();
    const qText = teacherHistoryCedulaQuery.trim().toLowerCase();

    if (!qDigits && !qText) return teacherAttendanceHistory;

    return teacherAttendanceHistory.filter((rec) => {
      const ciDigits = String(rec.id_number ?? '').replace(/\D+/g, '');
      const fullName = getTeacherFullName(rec).toLowerCase();
      return (
        (qDigits.length > 0 && ciDigits.includes(qDigits)) ||
        (qText.length > 0 && fullName.includes(qText))
      );
    });
  }, [teacherAttendanceHistory, teacherHistoryCedulaQuery]);

  const teacherHistoryGroupedByDay = useMemo(() => {
    const map = new Map<string, CoordinatorTeacherAttendanceRecord[]>();
    for (const rec of filteredTeacherHistory) {
      const dayKey = String(rec.attendance_date ?? rec.recorded_at ?? '').slice(0, 10) || 'sin-fecha';
      const arr = map.get(dayKey) ?? [];
      arr.push(rec);
      map.set(dayKey, arr);
    }
    return Array.from(map.entries())
      .sort(([a], [b]) => (a < b ? 1 : a > b ? -1 : 0))
      .map(([dayKey, records]) => ({
        dayKey,
        records: records.sort((a, b) => {
          const ta = new Date(a.recorded_at ?? 0).getTime();
          const tb = new Date(b.recorded_at ?? 0).getTime();
          return tb - ta;
        }),
      }));
  }, [filteredTeacherHistory]);

  // ============================================================
  // Horario semanal (matriz LUN-SAB × bloques UNEFA)
  // ============================================================
  // Agrupa TODAS las secciones (materias) con el mismo section_name
  // para mostrar la sesión completa en el horario semanal.
  const selectedPreviewSessionGroup = useMemo(() => {
    if (!selectedExistingSectionId) return null;

    const anchor = safeSections.find((s) => s.id === selectedExistingSectionId);
    if (!anchor) return null;

    const code = anchor.name.trim().toUpperCase();
    if (!code) return { anchor, sections: [anchor] };

    const sections = safeSections.filter(
      (s) => s.name.trim().toUpperCase() === code,
    );

    return {
      anchor,
      sections: sections.length > 0 ? sections : [anchor],
    };
  }, [safeSections, selectedExistingSectionId]);

  const selectedPreviewSession = selectedPreviewSessionGroup?.anchor ?? null;

  type MatrixCell = {
    subjectName: string;
    sectionName: string;
    teacherName: string;
    classroom: string;
    isSelected: boolean;
  };

  const buildWeeklyMatrix = useCallback(
    (sectionsForMatrix: SectionItem[], highlightSectionId?: string | null) => {
      const rows = UNEFA_TIME_BLOCKS.map((blk) => {
        const cells: Record<DayKey, MatrixCell[]> = {
          Monday: [],
          Tuesday: [],
          Wednesday: [],
          Thursday: [],
          Friday: [],
          Saturday: [],
        };
        for (const dayObj of DAYS_OF_WEEK) {
          for (const sec of sectionsForMatrix) {
            const slots =
              Array.isArray(sec.scheduleSlots) && sec.scheduleSlots.length > 0
                ? sec.scheduleSlots
                : sec.dayOfWeek && sec.startTime && sec.endTime
                  ? [
                      {
                        day_of_week: sec.dayOfWeek,
                        start_time: sec.startTime,
                        end_time: sec.endTime,
                        classroom: sec.classroom,
                      },
                    ]
                  : [];
            const hit = slots.some(
              (sl) =>
                sl.day_of_week === dayObj.key &&
                rangesOverlap(blk.startTime, blk.endTime, sl.start_time, sl.end_time),
            );
            if (hit) {
              cells[dayObj.key].push({
                subjectName: sec.subjectName,
                sectionName: sec.name,
                teacherName: sec.teacherName,
                classroom: sec.classroom,
                isSelected: highlightSectionId ? sec.id === highlightSectionId : false,
              });
            }
          }
        }
        return { block: blk, cells };
      });
      return rows;
    },
    [],
  );

  const sessionPreviewMatrix = useMemo(() => {
    if (!selectedPreviewSessionGroup) return [];
    return buildWeeklyMatrix(
      selectedPreviewSessionGroup.sections,
      selectedPreviewSessionGroup.anchor.id,
    );
  }, [selectedPreviewSessionGroup, buildWeeklyMatrix]);

  const handleOpenSessionPreview = () => {
    if (!selectedPreviewSessionGroup) {
      showWarning('Sin sesión', 'Selecciona una sesión para ver su horario.');
      return;
    }
    setSessionPreviewVisible(true);
  };

  const handleCaptureSessionImage = async () => {
    if (isCapturingSession) return;
    if (!sessionPreviewRef.current) {
      showError('Error', 'No se pudo capturar la vista.');
      return;
    }
    try {
      setIsCapturingSession(true);
      const uri = await captureRef(sessionPreviewRef, {
        format: 'png',
        quality: 1,
        result: 'tmpfile',
      });

      const canShare = await Sharing.isAvailableAsync();
      if (canShare) {
        await Sharing.shareAsync(uri, {
          mimeType: 'image/png',
          dialogTitle: `Horario ${selectedPreviewSessionGroup?.anchor.name ?? 'sesion'}`,
        });
        showSuccess('Imagen generada', 'Comparte o guarda la imagen del horario.');
      } else {
        showSuccess('Imagen generada', `Archivo guardado en: ${uri}`);
      }
    } catch (err: any) {
      showError('Error', err?.message || 'No se pudo capturar la vista como imagen.');
    } finally {
      setIsCapturingSession(false);
    }
  };

  // ============================================================
  // RENDER
  // ============================================================
  return (
    <View className="flex-1 bg-slate-50">
      {/* Header con navegación de operaciones */}
      <View className="bg-white border-b border-slate-200 px-3 pt-3 pb-2 gap-2">
        <View className="flex-row items-center justify-between">
          <View className="flex-row items-center gap-2">
            {operation !== 'periodo-escolar' ? (
              <Pressable
                onPress={handleGoBack}
                accessibilityRole="button"
                accessibilityLabel="Volver"
                className="w-8 h-8 rounded-full items-center justify-center bg-slate-100">
                <ArrowLeft size={16} color={UnefaColors.navy} strokeWidth={2.5} />
              </Pressable>
            ) : null}
            <Text className="text-base font-black text-slate-900">
              Gestion Academica
            </Text>
          </View>
          <View className="rounded-md bg-slate-100 border border-slate-200 px-2 py-0.5">
            <Text className="text-[10px] font-extrabold text-slate-600">
              {currentOpIndex}/{OPERATIONS.length}
            </Text>
          </View>
        </View>

        {careerTitle || periodTitle ? (
          <View className="flex-row items-center gap-2 flex-wrap">
            {careerTitle ? (
              <View className="rounded-md bg-blue-50 border border-blue-200 px-2 py-0.5">
                <Text className="text-[10px] font-black text-blue-800">{careerTitle}</Text>
              </View>
            ) : null}
            {periodTitle ? (
              <View className="rounded-md bg-emerald-50 border border-emerald-200 px-2 py-0.5">
                <Text className="text-[10px] font-black text-emerald-800">
                  {periodTitle}
                </Text>
              </View>
            ) : effectiveIsPeriodFinished ? (
              <View className="rounded-md bg-red-50 border border-red-200 px-2 py-0.5">
                <Text className="text-[10px] font-black text-red-800">
                  Periodo terminado
                </Text>
              </View>
            ) : null}
          </View>
        ) : null}

        <HorizontalOverflowRail badgeText={`${OPERATIONS.length} opciones`}>
          {OPERATIONS.map((op) => {
            const active = operation === op.id;
            return (
              <Pressable
                key={op.id}
                onPress={() => navigateToOperation(op.id)}
                className={`flex-row items-center gap-1.5 rounded-xl px-3 py-2 border ${
                  active
                    ? 'bg-amber-700 border-amber-700'
                    : 'bg-white border-slate-200'
                }`}>
                {op.icon(active)}
                <Text
                  className={`text-[11px] font-black ${
                    active ? 'text-white' : 'text-slate-700'
                  }`}>
                  {op.label}
                </Text>
              </Pressable>
            );
          })}
        </HorizontalOverflowRail>
      </View>

      <ScrollView
        className="flex-1"
        contentContainerStyle={{ padding: 12, gap: 12, paddingBottom: 32 }}>
        {isLoadingCourses ? (
          <View className="gap-3">
            <MotiSkeleton height={80} />
            <MotiSkeleton height={120} />
            <MotiSkeleton height={120} />
          </View>
        ) : coursesError ? (
          <View className="rounded-2xl border border-red-200 bg-red-50 p-4 gap-2">
            <Text className="text-sm font-black text-red-800">Error de carga</Text>
            <Text className="text-xs text-red-700">{coursesError}</Text>
            <Pressable
              onPress={() => loadCatalogAndTeachers(selectedCareerId)}
              className="mt-2 h-10 rounded-xl bg-red-600 items-center justify-center flex-row gap-2">
              <RefreshCw size={15} color="#ffffff" strokeWidth={2.5} />
              <Text className="text-xs font-black text-white">Reintentar</Text>
            </Pressable>
          </View>
        ) : (
          <>
            {/* Selector de carrera (si hay más de una) */}
            {safeCareers.length > 1 ? (
              <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                <Text className="text-[11px] font-black text-slate-700">
                  Carrera
                </Text>
                <HorizontalOverflowRail>
                  {safeCareers.map((cp) => {
                    const active = selectedCareerId === cp.career_id;
                    return (
                      <Pressable
                        key={cp.career_id}
                        onPress={() => handleSelectCoordinatorCareer(cp.career_id)}
                        className={`rounded-xl px-3 py-2 border ${
                          active
                            ? 'bg-slate-900 border-slate-900'
                            : 'bg-white border-slate-200'
                        }`}>
                        <Text
                          className={`text-[11px] font-black ${
                            active ? 'text-white' : 'text-slate-700'
                          }`}>
                          {cp.career_name}
                        </Text>
                      </Pressable>
                    );
                  })}
                </HorizontalOverflowRail>
              </View>
            ) : null}

            {/* Renderizado por operación */}
            {operation === 'periodo-escolar' ? (
              <View className="rounded-2xl border border-slate-200 bg-white p-4 gap-3">
                <Text className="text-sm font-black text-slate-900">
                  Periodo escolar
                </Text>
                {hasActivePeriod ? (
                  <View className="rounded-xl bg-emerald-50 border border-emerald-200 p-3 gap-2">
                    <Text className="text-xs font-black text-emerald-800">
                      Periodo activo: {periodTitle || activeCareerInfo?.period_name || 'Actual'}
                    </Text>
                    <Pressable
                      onPress={handleRequestFinishAcademicPeriod}
                      disabled={isSavingPeriod}
                      className="h-10 rounded-xl bg-red-600 items-center justify-center flex-row gap-2"
                      style={{ opacity: isSavingPeriod ? 0.6 : 1 }}>
                      {isSavingPeriod ? (
                        <ActivityIndicator size="small" color="#ffffff" />
                      ) : (
                        <>
                          <CalendarX size={15} color="#ffffff" strokeWidth={2.5} />
                          <Text className="text-xs font-black text-white">
                            Terminar periodo
                          </Text>
                        </>
                      )}
                    </Pressable>
                  </View>
                ) : (
                  <View className="gap-2">
                    <Text className="text-[11px] font-bold text-slate-600">
                      No hay periodo activo. Ingresa el nombre del nuevo periodo:
                    </Text>
                    <TextInput
                      ref={newPeriodInputRef}
                      value={newPeriodName}
                      onChangeText={setNewPeriodName}
                      placeholder="Ej: 2025-1"
                      className="h-11 rounded-xl border border-slate-300 px-3 text-sm text-slate-900 bg-white"
                      editable={!isSavingPeriod}
                    />
                    <Pressable
                      onPress={handleRequestCreateAcademicPeriod}
                      disabled={isSavingPeriod}
                      className="h-11 rounded-xl items-center justify-center flex-row gap-2"
                      style={{
                        backgroundColor: UnefaColors.gold,
                        opacity: isSavingPeriod ? 0.6 : 1,
                      }}>
                      {isSavingPeriod ? (
                        <ActivityIndicator size="small" color={UnefaColors.navy} />
                      ) : (
                        <>
                          <CalendarPlus size={16} color={UnefaColors.navy} strokeWidth={2.5} />
                          <Text className="text-xs font-black text-slate-950">
                            Activar nuevo periodo
                          </Text>
                        </>
                      )}
                    </Pressable>
                  </View>
                )}
              </View>
            ) : null}

            {operation === 'por-semestre' ? (
              <View className="gap-3">
                <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                  <Text className="text-sm font-black text-slate-900">
                    Semestres
                  </Text>
                  <HorizontalOverflowRail>
                    {safeSemesters.map((g) => {
                      const active = selectedSemester === g.semester;
                      return (
                        <Pressable
                          key={g.semester}
                          onPress={() => setSelectedSemester(g.semester)}
                          className={`rounded-xl px-3 py-2 border ${
                            active
                              ? 'bg-slate-900 border-slate-900'
                              : 'bg-white border-slate-200'
                          }`}>
                          <Text
                            className={`text-[11px] font-black ${
                              active ? 'text-white' : 'text-slate-700'
                            }`}>
                            {g.label}
                          </Text>
                        </Pressable>
                      );
                    })}
                  </HorizontalOverflowRail>
                </View>

                {activeSemesterGroup ? (
                  <View className="gap-2">
                    {activeSemesterGroup.subjects.length === 0 ? (
                      <View className="rounded-2xl border border-slate-200 bg-white p-6 items-center">
                        <Text className="text-xs text-slate-500 text-center">
                          No hay materias registradas en este semestre.
                        </Text>
                      </View>
                    ) : (
                      activeSemesterGroup.subjects.map((subj) => (
                        <View
                          key={subj.id}
                          className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                          <View className="flex-row items-center justify-between">
                            <Text className="text-sm font-black text-slate-900">
                              {subj.name}
                            </Text>
                            {subj.code ? (
                              <View className="rounded-md bg-slate-100 border border-slate-200 px-2 py-0.5">
                                <Text className="text-[10px] font-extrabold text-slate-600">
                                  {subj.code}
                                </Text>
                              </View>
                            ) : null}
                          </View>
                          <Text className="text-[10px] font-bold text-slate-500">
                            {subj.sections.length} sesion(es)
                          </Text>
                          {subj.sections.length > 0 ? (
                            <View className="gap-1.5">
                              {subj.sections.map((sec) => (
                                <View
                                  key={sec.id}
                                  className="rounded-xl bg-slate-50 border border-slate-200 p-2 gap-1">
                                  <Text className="text-[11px] font-black text-slate-900">
                                    {sec.name} · {formatSlotsSummary(sec)}
                                  </Text>
                                  <Text className="text-[10px] font-bold text-slate-500">
                                    {sec.teacherName} · {sec.classroom}
                                  </Text>
                                </View>
                              ))}
                            </View>
                          ) : null}
                        </View>
                      ))
                    )}
                  </View>
                ) : null}
              </View>
            ) : null}

            {operation === 'registrar-materia' ? (
              <View className="rounded-2xl border border-slate-200 bg-white p-4 gap-3">
                <Text className="text-sm font-black text-slate-900">
                  Registrar materia
                </Text>
                <TextInput
                  value={newSubjectName}
                  onChangeText={setNewSubjectName}
                  placeholder="Nombre de la materia"
                  className="h-11 rounded-xl border border-slate-300 px-3 text-sm text-slate-900 bg-white"
                  editable={!isCreatingSubject}
                />
                <TextInput
                  value={newSubjectCode}
                  onChangeText={setNewSubjectCode}
                  placeholder="Codigo (ej: MAT-101)"
                  className="h-11 rounded-xl border border-slate-300 px-3 text-sm text-slate-900 bg-white"
                  editable={!isCreatingSubject}
                />
                <View className="gap-1.5">
                  <Text className="text-[11px] font-black text-slate-700">
                    Semestre (1-8)
                  </Text>
                  <HorizontalOverflowRail>
                    {SEMESTERS_1_TO_8.map((s) => {
                      const active = newSubjectSemester === s;
                      return (
                        <Pressable
                          key={s}
                          onPress={() => setNewSubjectSemester(s)}
                          className={`rounded-xl px-3 py-2 border ${
                            active
                              ? 'bg-slate-900 border-slate-900'
                              : 'bg-white border-slate-200'
                          }`}>
                          <Text
                            className={`text-[11px] font-black ${
                              active ? 'text-white' : 'text-slate-700'
                            }`}>
                            {s}
                          </Text>
                        </Pressable>
                      );
                    })}
                  </HorizontalOverflowRail>
                </View>
                <Pressable
                  onPress={handleCreateSubject}
                  disabled={isCreatingSubject}
                  className="h-11 rounded-xl items-center justify-center flex-row gap-2"
                  style={{
                    backgroundColor: UnefaColors.gold,
                    opacity: isCreatingSubject ? 0.6 : 1,
                  }}>
                  {isCreatingSubject ? (
                    <ActivityIndicator size="small" color={UnefaColors.navy} />
                  ) : (
                    <>
                      <Plus size={16} color={UnefaColors.navy} strokeWidth={2.5} />
                      <Text className="text-xs font-black text-slate-950">
                        Registrar materia
                      </Text>
                    </>
                  )}
                </Pressable>
              </View>
            ) : null}

            {operation === 'registrar-seccion' ? (
              <View className="gap-3">
                <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                  <Text className="text-sm font-black text-slate-900">
                    Sesiones por semestre
                  </Text>
                  <HorizontalOverflowRail>
                    {SEMESTERS_1_TO_8.map((s) => {
                      const active = sessionSemester === s;
                      return (
                        <Pressable
                          key={s}
                          onPress={() => handleSelectSessionSemester(s)}
                          className={`rounded-xl px-3 py-2 border ${
                            active
                              ? 'bg-slate-900 border-slate-900'
                              : 'bg-white border-slate-200'
                          }`}>
                          <Text
                            className={`text-[11px] font-black ${
                              active ? 'text-white' : 'text-slate-700'
                            }`}>
                            Sem {s}
                          </Text>
                        </Pressable>
                      );
                    })}
                  </HorizontalOverflowRail>
                </View>

                <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                  <Text className="text-[11px] font-black text-slate-700">
                    Modo
                  </Text>
                  <View className="flex-row gap-2">
                    <Pressable
                      onPress={() => setSessionMode('existing')}
                      className={`flex-1 h-10 rounded-xl border items-center justify-center ${
                        sessionMode === 'existing'
                          ? 'bg-slate-900 border-slate-900'
                          : 'bg-white border-slate-200'
                      }`}>
                      <Text
                        className={`text-[11px] font-black ${
                          sessionMode === 'existing' ? 'text-white' : 'text-slate-700'
                        }`}>
                        Sesion existente
                      </Text>
                    </Pressable>
                    <Pressable
                      onPress={() => setSessionMode('new')}
                      className={`flex-1 h-10 rounded-xl border items-center justify-center ${
                        sessionMode === 'new'
                          ? 'bg-slate-900 border-slate-900'
                          : 'bg-white border-slate-200'
                      }`}>
                      <Text
                        className={`text-[11px] font-black ${
                          sessionMode === 'new' ? 'text-white' : 'text-slate-700'
                        }`}>
                        Nueva sesion
                      </Text>
                    </Pressable>
                  </View>

                  {sessionMode === 'existing' ? (
                    <HorizontalOverflowRail>
                      {enrolledSectionsForSubject.length === 0 ? (
                        <Text className="text-[11px] text-slate-500">
                          No hay sesiones en este semestre.
                        </Text>
                      ) : (
                        enrolledSectionsForSubject.map((sec) => {
                          const active = selectedExistingSectionId === sec.id;
                          return (
                            <Pressable
                              key={sec.id}
                              onPress={() => setSelectedExistingSectionId(sec.id)}
                              className={`rounded-xl px-3 py-2 border ${
                                active
                                  ? 'bg-slate-900 border-slate-900'
                                  : 'bg-white border-slate-200'
                              }`}>
                              <Text
                                className={`text-[11px] font-black ${
                                  active ? 'text-white' : 'text-slate-700'
                                }`}>
                                {sec.name}
                              </Text>
                            </Pressable>
                          );
                        })
                      )}
                    </HorizontalOverflowRail>
                  ) : (
                    <TextInput
                      value={newSectionName}
                      onChangeText={setNewSectionName}
                      placeholder="Nombre de la sesion (ej: SEC-A)"
                      className="h-11 rounded-xl border border-slate-300 px-3 text-sm text-slate-900 bg-white"
                    />
                  )}
                </View>

                {/* Horario semanal de la sesión seleccionada (matriz LUN-SAB × bloques) */}
                {selectedPreviewSessionGroup ? (
                  <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                    <View className="flex-row items-center justify-between">
                      <View className="flex-row items-center gap-2">
                        <Clock size={15} color={UnefaColors.navy} strokeWidth={2.4} />
                        <Text className="text-[11px] font-black text-slate-700">
                          Horario semanal · {selectedPreviewSessionGroup.anchor.name}
                        </Text>
                      </View>
                      <Pressable
                        onPress={handleOpenSessionPreview}
                        className="rounded-lg bg-slate-100 border border-slate-200 px-2 py-1 flex-row items-center gap-1">
                        <Eye size={11} color={UnefaColors.navy} strokeWidth={2.4} />
                        <Text className="text-[10px] font-black text-slate-700">Ver</Text>
                      </Pressable>
                    </View>

                    {/* Resumen de materias de la sesión (tarjetas limpias) */}
                    <View className="gap-1.5">
                      <Text className="text-[10px] font-black text-slate-500 uppercase">
                        {selectedPreviewSessionGroup.sections.length} materia(s) en esta sesión
                      </Text>
                      <View className="gap-1.5">
                        {selectedPreviewSessionGroup.sections.map((sec) => (
                          <View
                            key={sec.id}
                            className="rounded-xl bg-slate-50 border border-slate-200 px-2.5 py-2 gap-0.5">
                            <Text
                              numberOfLines={1}
                              className="text-[11px] font-black text-slate-900">
                              {sec.subjectName}
                            </Text>
                            <View className="flex-row items-center justify-between gap-2">
                              <Text
                                numberOfLines={1}
                                className="text-[10px] font-bold text-slate-600 flex-1">
                                {sec.teacherName}
                              </Text>
                              <Text
                                numberOfLines={1}
                                className="text-[9px] font-bold text-slate-400">
                                {sec.classroom}
                              </Text>
                            </View>
                          </View>
                        ))}
                      </View>
                    </View>

                    <View className="rounded-xl border border-slate-200 overflow-hidden">
                      {/* Cabecera de días */}
                      <View className="flex-row bg-slate-900">
                        <View style={{ width: 56 }} className="py-1.5 items-center justify-center">
                          <Text className="text-[9px] font-black text-white">HORA</Text>
                        </View>
                        {DAYS_OF_WEEK.map((d) => (
                          <View
                            key={d.key}
                            style={{ flex: 1 }}
                            className="py-1.5 items-center justify-center border-l border-slate-700">
                            <Text className="text-[9px] font-black text-white">
                              {d.short}
                            </Text>
                          </View>
                        ))}
                      </View>

                      {/* Filas de bloques */}
                      {sessionPreviewMatrix.map(({ block, cells }, rowIdx) => (
                        <View
                          key={block.id}
                          className={`flex-row ${
                            rowIdx % 2 === 0 ? 'bg-white' : 'bg-slate-50'
                          }`}>
                          <View
                            style={{ width: 56 }}
                            className="py-1 px-1 items-center justify-center border-t border-slate-200">
                            <Text className="text-[8px] font-black text-slate-600">
                              {normalizeHm(block.startTime)}
                            </Text>
                            <Text className="text-[8px] font-bold text-slate-400">
                              {normalizeHm(block.endTime)}
                            </Text>
                          </View>
                          {DAYS_OF_WEEK.map((d) => {
                            const cellEntries = cells[d.key];
                            const hasContent = cellEntries.length > 0;
                            return (
                              <View
                                key={`${block.id}-${d.key}`}
                                style={{ flex: 1, minHeight: 34 }}
                                className={`border-t border-l border-slate-200 px-1 py-1 items-center justify-center ${
                                  hasContent ? 'bg-emerald-50' : ''
                                }`}>
                                {hasContent ? (
                                  <>
                                    <Text
                                      numberOfLines={1}
                                      className="text-[8px] font-black text-emerald-800">
                                      {cellEntries[0].subjectName}
                                    </Text>
                                    <Text
                                      numberOfLines={1}
                                      className="text-[7px] font-bold text-slate-500">
                                      {cellEntries[0].classroom}
                                    </Text>
                                    {cellEntries.length > 1 ? (
                                      <Text className="text-[7px] font-black text-emerald-700">
                                        +{cellEntries.length - 1}
                                      </Text>
                                    ) : null}
                                  </>
                                ) : (
                                  <Text className="text-[8px] font-bold text-slate-300">
                                    ·
                                  </Text>
                                )}
                              </View>
                            );
                          })}
                        </View>
                      ))}
                    </View>

                    <View className="flex-row items-center gap-3 flex-wrap">
                      <View className="flex-row items-center gap-1">
                        <View className="w-2.5 h-2.5 rounded bg-emerald-100 border border-emerald-300" />
                        <Text className="text-[9px] font-bold text-slate-600">
                          Bloque ocupado
                        </Text>
                      </View>
                      <View className="flex-row items-center gap-1">
                        <View className="w-2.5 h-2.5 rounded bg-white border border-slate-300" />
                        <Text className="text-[9px] font-bold text-slate-600">
                          Libre
                        </Text>
                      </View>
                    </View>
                  </View>
                ) : null}

                <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                  <Text className="text-[11px] font-black text-slate-700">
                    Materia
                  </Text>
                  <HorizontalOverflowRail>
                    {subjectsForSessionSemester.length === 0 ? (
                      <Text className="text-[11px] text-slate-500">
                        No hay materias en este semestre.
                      </Text>
                    ) : (
                      subjectsForSessionSemester.map((subj) => {
                        const active = newSectionSubjectId === subj.id;
                        return (
                          <Pressable
                            key={subj.id}
                            onPress={() => setNewSectionSubjectId(subj.id)}
                            className={`rounded-xl px-3 py-2 border ${
                              active
                                ? 'bg-slate-900 border-slate-900'
                                : 'bg-white border-slate-200'
                            }`}>
                            <Text
                              className={`text-[11px] font-black ${
                                active ? 'text-white' : 'text-slate-700'
                              }`}>
                              {subj.name}
                            </Text>
                          </Pressable>
                        );
                      })
                    )}
                  </HorizontalOverflowRail>
                </View>

                <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                  <Text className="text-[11px] font-black text-slate-700">
                    Profesor
                  </Text>
                  <Pressable
                    onPress={() => setTeacherPickerOpen(true)}
                    className="h-11 rounded-xl border border-slate-300 px-3 flex-row items-center justify-between bg-white">
                    <Text className="text-xs font-black text-slate-900">
                      {newSectionTeacherId
                        ? activeTeachers.find((t) => t.id === newSectionTeacherId)?.fullName ||
                          safeOtherCareerTeachers.find((t) => t.id === newSectionTeacherId)?.fullName ||
                          `Docente`
                        : 'Sin profesor'}
                    </Text>
                    <Search size={15} color={UnefaColors.navy} strokeWidth={2.4} />
                  </Pressable>
                </View>

               <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
  <View className="flex-row items-center justify-between">
    <Text className="text-[11px] font-black text-slate-700">
      Aula / Laboratorio
    </Text>
    <Pressable
      onPress={() => setIsEditingClassroom((v) => !v)}
      className="rounded-lg bg-slate-100 border border-slate-200 px-2 py-1 flex-row items-center gap-1">
      <Pencil size={11} color={UnefaColors.navy} strokeWidth={2.4} />
      <Text className="text-[10px] font-black text-slate-700">
        {isEditingClassroom ? 'Cancelar' : 'Editar'}
      </Text>
    </Pressable>
  </View>
  {isEditingClassroom ? (
    <View className="gap-2">
      <TextInput
        value={newSectionClassroom}
        onChangeText={setNewSectionClassroom}
        placeholder="Aula 01"
        className="h-11 rounded-xl border border-slate-300 px-3 text-sm text-slate-900 bg-white"
        editable={!isUpdatingClassroom}
      />
      {selectedExistingSection ? (
        <Pressable
          onPress={handleRequestUpdateClassroom}
          disabled={isUpdatingClassroom}
          className="h-10 rounded-xl items-center justify-center flex-row gap-2"
          style={{
            backgroundColor: UnefaColors.gold,
            opacity: isUpdatingClassroom ? 0.6 : 1,
          }}>
          {isUpdatingClassroom ? (
            <ActivityIndicator size="small" color={UnefaColors.navy} />
          ) : (
            <>
              <Save size={15} color={UnefaColors.navy} strokeWidth={2.5} />
              <Text className="text-xs font-black text-slate-950">
                Guardar aula
              </Text>
            </>
          )}
        </Pressable>
      ) : (
        <Pressable
          onPress={() => setIsEditingClassroom(false)}
          className="h-10 rounded-xl items-center justify-center flex-row gap-2 border border-slate-300 bg-slate-50">
          <Text className="text-xs font-black text-slate-700">
            Listo (se guardará con la sesión)
          </Text>
        </Pressable>
      )}
    </View>
  ) : (
    <Text className="text-xs font-black text-slate-900">
      {newSectionClassroom || 'Aula 01'}
    </Text>
  )}
</View>

                <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                  <Text className="text-[11px] font-black text-slate-700">
                    Dias y bloques horarios
                  </Text>
                  <HorizontalOverflowRail>
                    {DAYS_OF_WEEK.map((d) => {
                      const active = activeAvailabilityDay === d.key;
                      return (
                        <Pressable
                          key={d.key}
                          onPress={() => handleToggleAvailabilityDay(d.key)}
                          className={`rounded-xl px-3 py-2 border ${
                            active
                              ? 'bg-slate-900 border-slate-900'
                              : 'bg-white border-slate-200'
                          }`}>
                          <Text
                            className={`text-[11px] font-black ${
                              active ? 'text-white' : 'text-slate-700'
                            }`}>
                            {d.label}
                          </Text>
                        </Pressable>
                      );
                    })}
                  </HorizontalOverflowRail>

                  {isLoadingAvailability ? (
                    <View className="py-4 items-center">
                      <ActivityIndicator size="small" color={UnefaColors.navy} />
                    </View>
                  ) : (
                    <View className="gap-1.5">
                      {dayBlockStates.map((blk) => {
                        const selected = activeDayBlockIds.includes(blk.id);
                        const occupied = blk.isOccupied;
                        return (
                          <Pressable
                            key={blk.id}
                            onPress={() => toggleBlock(blk.id, occupied)}
                            disabled={occupied}
                            className={`rounded-xl border px-3 py-2 flex-row items-center justify-between ${
                              occupied
                                ? 'border-red-300 bg-red-50'
                                : selected
                                  ? 'border-emerald-600 bg-emerald-600'
                                  : 'border-slate-200 bg-white'
                            }`}>
                            <Text
                              className={`text-[11px] font-black ${
                                occupied
                                  ? 'text-red-700'
                                  : selected
                                    ? 'text-white'
                                    : 'text-slate-700'
                              }`}>
                              {blk.label}
                            </Text>
                            <Text
                              className={`text-[10px] font-bold ${
                                occupied
                                  ? 'text-red-600'
                                  : selected
                                    ? 'text-emerald-50'
                                    : 'text-slate-500'
                              }`}>
                              {occupied ? blk.shortNote : selected ? 'Seleccionado' : 'Disponible'}
                            </Text>
                          </Pressable>
                        );
                      })}
                    </View>
                  )}

                  {selectedChips.length > 0 ? (
                    <View className="gap-1.5 mt-1">
                      <Text className="text-[10px] font-black text-slate-500">
                        Seleccionados ({selectedChips.length})
                      </Text>
                      <View className="flex-row flex-wrap gap-1.5">
                        {selectedChips.map((chip) => (
                          <View
                            key={chip.key}
                            className="rounded-md bg-emerald-50 border border-emerald-200 px-2 py-0.5 flex-row items-center gap-1">
                            <Text className="text-[10px] font-black text-emerald-800">
                              {chip.text}
                            </Text>
                            <Pressable
                              onPress={() => toggleBlock(chip.id, false)}
                              accessibilityRole="button"
                              accessibilityLabel="Quitar bloque">
                              <X size={10} color={GREEN} strokeWidth={2.5} />
                            </Pressable>
                          </View>
                        ))}
                      </View>
                    </View>
                  ) : null}

                  {localScheduleConflicts.length > 0 ? (
                    <View className="rounded-xl bg-red-50 border border-red-200 p-2 gap-1">
                      <Text className="text-[10px] font-black text-red-800">
                        Choques detectados:
                      </Text>
                      {localScheduleConflicts.map((m, i) => (
                        <Text key={i} className="text-[10px] font-bold text-red-700">
                          • {m}
                        </Text>
                      ))}
                    </View>
                  ) : null}
                </View>

                <View className="flex-row gap-2">
                  <Pressable
                    onPress={handleAddSubjectToSession}
                    className="flex-1 h-11 rounded-xl items-center justify-center flex-row gap-2 border border-slate-300 bg-white">
                    <Plus size={15} color={UnefaColors.navy} strokeWidth={2.5} />
                    <Text className="text-xs font-black text-slate-900">
                      {editingPendingIndex !== null ? 'Guardar cambios' : 'Agregar materia'}
                    </Text>
                  </Pressable>
                  <Pressable
                    onPress={executeCreateSectionWithSubjects}
                    disabled={isCreatingSection}
                    className="flex-1 h-11 rounded-xl items-center justify-center flex-row gap-2"
                    style={{
                      backgroundColor: UnefaColors.gold,
                      opacity: isCreatingSection ? 0.6 : 1,
                    }}>
                    {isCreatingSection ? (
                      <ActivityIndicator size="small" color={UnefaColors.navy} />
                    ) : (
                      <>
                        <Save size={15} color={UnefaColors.navy} strokeWidth={2.5} />
                        <Text className="text-xs font-black text-slate-950">
                          Guardar sesion
                        </Text>
                      </>
                    )}
                  </Pressable>
                </View>

                {pendingSessionSubjects.length > 0 ? (
                  <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                    <Text className="text-[11px] font-black text-slate-700">
                      Materias en esta sesion ({pendingSessionSubjects.length})
                    </Text>
                    {pendingSessionSubjects.map((p, idx) => (
                      <View
                        key={`${p.subjectId}-${idx}`}
                        className="rounded-xl bg-slate-50 border border-slate-200 p-2 gap-1.5">
                        <View className="flex-row items-center justify-between">
                          <Text className="text-[11px] font-black text-slate-900 flex-1">
                            {p.subjectName}
                          </Text>
                          <View className="flex-row gap-1">
                            <Pressable
                              onPress={() => handleEditPendingSubject(idx)}
                              className="w-7 h-7 rounded-lg bg-white border border-slate-200 items-center justify-center">
                              <Pencil size={12} color={UnefaColors.navy} strokeWidth={2.4} />
                            </Pressable>
                            <Pressable
                              onPress={() => handleRemovePendingSubject(idx)}
                              className="w-7 h-7 rounded-lg bg-red-50 border border-red-200 items-center justify-center">
                              <Trash2 size={12} color="#dc2626" strokeWidth={2.4} />
                            </Pressable>
                          </View>
                        </View>
                        <Text className="text-[10px] font-bold text-slate-600">
                          {p.teacherName} · {p.classroom}
                        </Text>
                        <Text className="text-[10px] font-bold text-slate-500">
                          {p.slots
                            .map(
                              (s) =>
                                `${dayShort(s.day_of_week)} ${normalizeHm(s.start_time)}-${normalizeHm(s.end_time)}`,
                            )
                            .join(' / ')}
                        </Text>
                      </View>
                    ))}
                  </View>
                ) : null}

                {selectedExistingSection ? (
                  <Pressable
                    onPress={handleRequestDeleteSection}
                    disabled={isDeletingSection}
                    className="h-11 rounded-xl items-center justify-center flex-row gap-2 border border-red-300 bg-red-50"
                    style={{ opacity: isDeletingSection ? 0.6 : 1 }}>
                    {isDeletingSection ? (
                      <ActivityIndicator size="small" color="#dc2626" />
                    ) : (
                      <>
                        <Trash2 size={15} color="#dc2626" strokeWidth={2.5} />
                        <Text className="text-xs font-black text-red-700">
                          Eliminar sesion
                        </Text>
                      </>
                    )}
                  </Pressable>
                ) : null}
              </View>
            ) : null}

            {operation === 'cambiar-profesor' ? (
              <View className="rounded-2xl border border-slate-200 bg-white p-4 gap-3">
                <Text className="text-sm font-black text-slate-900">
                  Cambiar o quitar profesor
                </Text>
                <Text className="text-[11px] font-bold text-slate-600">
                  Materia y sesion
                </Text>
                <HorizontalOverflowRail>
                  {safeSections.length === 0 ? (
                    <Text className="text-[11px] text-slate-500">
                      No hay secciones registradas.
                    </Text>
                  ) : (
                    safeSections.map((sec) => {
                      const active = changeSectionId === sec.id;
                      return (
                        <Pressable
                          key={sec.id}
                          onPress={() => {
                            setChangeSectionId(sec.id);
                            setChangeTeacherId(sec.teacherId);
                          }}
                          className={`rounded-xl px-3 py-2 border ${
                            active
                              ? 'bg-slate-900 border-slate-900'
                              : 'bg-white border-slate-200'
                          }`}>
                          <Text
                            className={`text-[11px] font-black ${
                              active ? 'text-white' : 'text-slate-700'
                            }`}>
                            {sec.subjectName} · {sec.name}
                          </Text>
                        </Pressable>
                      );
                    })
                  )}
                </HorizontalOverflowRail>

                <Text className="text-[11px] font-bold text-slate-600">
                  Nuevo profesor
                </Text>
                <HorizontalOverflowRail>
                  {activeTeachers.map((t) => {
                    const active = changeTeacherId === t.id;
                    return (
                      <Pressable
                        key={t.id}
                        onPress={() => setChangeTeacherId(t.id)}
                        className={`rounded-xl px-3 py-2 border ${
                          active
                            ? 'bg-slate-900 border-slate-900'
                            : 'bg-white border-slate-200'
                        }`}>
                        <Text
                          className={`text-[11px] font-black ${
                            active ? 'text-white' : 'text-slate-700'
                          }`}>
                          {t.fullName}
                        </Text>
                      </Pressable>
                    );
                  })}
                </HorizontalOverflowRail>

                <View className="flex-row gap-2">
                  <Pressable
                    onPress={() => handleChangeOrRemoveSectionTeacher(false)}
                    disabled={isChangingTeacher}
                    className="flex-1 h-11 rounded-xl items-center justify-center flex-row gap-2"
                    style={{
                      backgroundColor: UnefaColors.gold,
                      opacity: isChangingTeacher ? 0.6 : 1,
                    }}>
                    {isChangingTeacher ? (
                      <ActivityIndicator size="small" color={UnefaColors.navy} />
                    ) : (
                      <>
                        <RefreshCw size={15} color={UnefaColors.navy} strokeWidth={2.5} />
                        <Text className="text-xs font-black text-slate-950">
                          Cambiar profesor
                        </Text>
                      </>
                    )}
                  </Pressable>
                  <Pressable
                    onPress={() => handleChangeOrRemoveSectionTeacher(true)}
                    disabled={isChangingTeacher}
                    className="flex-1 h-11 rounded-xl items-center justify-center flex-row gap-2 border border-red-300 bg-red-50"
                    style={{ opacity: isChangingTeacher ? 0.6 : 1 }}>
                    <UserMinus size={15} color="#dc2626" strokeWidth={2.5} />
                    <Text className="text-xs font-black text-red-700">
                      Quitar profesor
                    </Text>
                  </Pressable>
                </View>
              </View>
            ) : null}

            {operation === 'lista-profesores' ? (
              <View className="gap-3">
                <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                  <Text className="text-sm font-black text-slate-900">
                    Profesores
                  </Text>
                  <View className="flex-row items-center gap-2">
                    <Search size={15} color={UnefaColors.navy} strokeWidth={2.4} />
                    <TextInput
                      value={teacherSearchCedula}
                      onChangeText={setTeacherSearchCedula}
                      placeholder="Buscar por cedula o nombre"
                      className="flex-1 h-10 rounded-xl border border-slate-300 px-3 text-sm text-slate-900 bg-white"
                    />
                  </View>
                </View>

                {filteredTeachersByCedula.length === 0 ? (
                  <View className="rounded-2xl border border-slate-200 bg-white p-6 items-center">
                    <Text className="text-xs text-slate-500 text-center">
                      No se encontraron profesores.
                    </Text>
                  </View>
                ) : (
                  filteredTeachersByCedula.map((t) => (
                    <View
                      key={t.id}
                      className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                      <View className="flex-row items-center justify-between">
                        <View className="flex-1">
                          <Text className="text-sm font-black text-slate-900">
                            {t.fullName}
                          </Text>
                          <Text className="text-[10px] font-bold text-slate-500">
                            C.I. {t.cedula}
                          </Text>
                        </View>
                        <View
                          className={`px-2 py-0.5 rounded-md ${
                            t.isActive ? 'bg-emerald-100' : 'bg-red-100'
                          }`}>
                          <Text
                            className={`text-[10px] font-black ${
                              t.isActive ? 'text-emerald-700' : 'text-red-700'
                            }`}>
                            {t.isActive ? 'Activo' : 'Inactivo'}
                          </Text>
                        </View>
                      </View>
                      <Pressable
                        onPress={() => handleToggleTeacherActive(t)}
                        disabled={togglingTeacherId === t.id}
                        className={`h-10 rounded-xl items-center justify-center flex-row gap-2 border ${
                          t.isActive
                            ? 'border-red-300 bg-red-50'
                            : 'border-emerald-300 bg-emerald-50'
                        }`}
                        style={{ opacity: togglingTeacherId === t.id ? 0.6 : 1 }}>
                        {togglingTeacherId === t.id ? (
                          <ActivityIndicator size="small" color={UnefaColors.navy} />
                        ) : t.isActive ? (
                          <>
                            <UserX size={14} color="#dc2626" strokeWidth={2.5} />
                            <Text className="text-[11px] font-black text-red-700">
                              Desactivar
                            </Text>
                          </>
                        ) : (
                          <>
                            <UserCheck size={14} color={GREEN} strokeWidth={2.5} />
                            <Text className="text-[11px] font-black text-emerald-700">
                              Activar
                            </Text>
                          </>
                        )}
                      </Pressable>
                    </View>
                  ))
                )}

                {registeredProfessors.length > 0 ? (
                  <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                    <Text className="text-[11px] font-black text-slate-700">
                      Registrados recientemente ({registeredProfessors.length})
                    </Text>
                    {registeredProfessors.map((p) => (
                      <View
                        key={p.id}
                        className="rounded-xl bg-slate-50 border border-slate-200 p-2 gap-1">
                        <Text className="text-[11px] font-black text-slate-900">
                          {p.fullName}
                        </Text>
                        <Text className="text-[10px] font-bold text-slate-500">
                          C.I. {p.cedula} · {p.email}
                        </Text>
                      </View>
                    ))}
                  </View>
                ) : null}

                <Pressable
                  onPress={handleOpenAssignModal}
                  className="h-11 rounded-xl items-center justify-center flex-row gap-2 border border-slate-300 bg-white">
                  <Users size={15} color={UnefaColors.navy} strokeWidth={2.5} />
                  <Text className="text-xs font-black text-slate-900">
                    Asignar profesor desde el sistema
                  </Text>
                </Pressable>
              </View>
            ) : null}

            {operation === 'agregar-profesor' ? (
              <View className="rounded-2xl border border-slate-200 bg-white p-4 gap-3">
                <Text className="text-sm font-black text-slate-900">
                  Registrar nuevo profesor
                </Text>

                <View className="gap-1">
                  <Text className="text-[11px] font-black text-slate-700">
                    Nombre completo
                  </Text>
                  <TextInput
                    value={fullName}
                    onChangeText={(v) => {
                      setFullName(v);
                      if (errors.fullName) setErrors((e) => ({ ...e, fullName: undefined }));
                    }}
                    placeholder="Ej: Juan Perez"
                    className={`h-11 rounded-xl border px-3 text-sm text-slate-900 bg-white ${
                      errors.fullName ? 'border-red-400' : 'border-slate-300'
                    }`}
                    editable={!isSubmitting}
                  />
                  {errors.fullName ? (
                    <Text className="text-[10px] font-bold text-red-600">
                      {errors.fullName}
                    </Text>
                  ) : null}
                </View>

                <View className="gap-1">
                  <Text className="text-[11px] font-black text-slate-700">
                    Cedula
                  </Text>
                  <TextInput
                    value={cedula}
                    onChangeText={(v) => {
                      setCedula(v);
                      if (errors.cedula) setErrors((e) => ({ ...e, cedula: undefined }));
                    }}
                    placeholder="Ej: 12345678"
                    className={`h-11 rounded-xl border px-3 text-sm text-slate-900 bg-white ${
                      errors.cedula ? 'border-red-400' : 'border-slate-300'
                    }`}
                    editable={!isSubmitting}
                  />
                  {errors.cedula ? (
                    <Text className="text-[10px] font-bold text-red-600">
                      {errors.cedula}
                    </Text>
                  ) : null}
                </View>

                <View className="gap-1">
                  <Text className="text-[11px] font-black text-slate-700">
                    Correo
                  </Text>
                  <TextInput
                    value={email}
                    onChangeText={(v) => {
                      setEmail(v);
                      if (errors.email) setErrors((e) => ({ ...e, email: undefined }));
                    }}
                    placeholder="correo@ejemplo.com"
                    autoCapitalize="none"
                    keyboardType="email-address"
                    className={`h-11 rounded-xl border px-3 text-sm text-slate-900 bg-white ${
                      errors.email ? 'border-red-400' : 'border-slate-300'
                    }`}
                    editable={!isSubmitting}
                  />
                  {errors.email ? (
                    <Text className="text-[10px] font-bold text-red-600">
                      {errors.email}
                    </Text>
                  ) : null}
                </View>

                <View className="gap-1">
                  <Text className="text-[11px] font-black text-slate-700">
                    Contrasena (min. 8 caracteres)
                  </Text>
                  <View className="flex-row items-center gap-2">
                    <TextInput
                      value={password}
                      onChangeText={(v) => {
                        setPassword(v);
                        if (errors.password) setErrors((e) => ({ ...e, password: undefined }));
                      }}
                      placeholder="********"
                      secureTextEntry={!showPassword}
                      className={`flex-1 h-11 rounded-xl border px-3 text-sm text-slate-900 bg-white ${
                        errors.password ? 'border-red-400' : 'border-slate-300'
                      }`}
                      editable={!isSubmitting}
                    />
                    <Pressable
                      onPress={() => setShowPassword((v) => !v)}
                      className="w-11 h-11 rounded-xl border border-slate-300 items-center justify-center bg-white">
                      {showPassword ? (
                        <EyeOff size={16} color={UnefaColors.navy} strokeWidth={2.4} />
                      ) : (
                        <Eye size={16} color={UnefaColors.navy} strokeWidth={2.4} />
                      )}
                    </Pressable>
                  </View>
                  {errors.password ? (
                    <Text className="text-[10px] font-bold text-red-600">
                      {errors.password}
                    </Text>
                  ) : null}
                </View>

                <Pressable
                  onPress={handleSaveTeacher}
                  disabled={isSubmitting}
                  className="h-11 rounded-xl items-center justify-center flex-row gap-2"
                  style={{
                    backgroundColor: UnefaColors.gold,
                    opacity: isSubmitting ? 0.6 : 1,
                  }}>
                  {isSubmitting ? (
                    <ActivityIndicator size="small" color={UnefaColors.navy} />
                  ) : (
                    <>
                      <Save size={16} color={UnefaColors.navy} strokeWidth={2.5} />
                      <Text className="text-xs font-black text-slate-950">
                        Registrar profesor
                      </Text>
                    </>
                  )}
                </Pressable>
              </View>
            ) : null}

            {operation === 'escanear-qr' ? (
              <View className="gap-3">
                <View className="rounded-2xl border border-slate-200 bg-white p-4 gap-3">
                  <View className="flex-row items-center gap-2">
                    <QrCode size={18} color={UnefaColors.navy} strokeWidth={2.5} />
                    <Text className="text-sm font-black text-slate-900">
                      Escanear QR de profesor
                    </Text>
                  </View>
                  <Text className="text-[11px] font-bold text-slate-600">
                    Escanea el QR del profesor para marcar asistencia automaticamente. Se aplica bloqueo de 24h por profesor. Tambien puedes usar el modo Manual dentro del escaner.
                  </Text>
                  <Pressable
                    onPress={handleOpenQrModal}
                    disabled={effectiveIsPeriodFinished}
                    className="h-11 rounded-xl items-center justify-center flex-row gap-2"
                    style={{
                      backgroundColor: UnefaColors.gold,
                      opacity: effectiveIsPeriodFinished ? 0.5 : 1,
                    }}>
                    <QrCode size={16} color={UnefaColors.navy} strokeWidth={2.5} />
                    <Text className="text-xs font-black text-slate-950">
                      Abrir escaner QR / Manual
                    </Text>
                  </Pressable>
                </View>

                <View className="rounded-2xl border border-slate-200 bg-white p-3 gap-3">
                  <View className="flex-row items-center justify-between gap-2">
                    <View className="flex-row items-center gap-2">
                      <History size={15} color={UnefaColors.navy} strokeWidth={2.4} />
                      <Text className="text-[11px] font-black text-slate-700">
                        Historial de asistencias ({filteredTeacherHistory.length})
                      </Text>
                    </View>
                    <Pressable
                      onPress={() =>
                        void loadTeacherAttendanceHistory({
                          date: teacherHistoryDateFilter || undefined,
                        })
                      }
                      disabled={isLoadingTeacherHistory}
                      className="w-8 h-8 rounded-lg bg-slate-100 border border-slate-200 items-center justify-center"
                      style={{ opacity: isLoadingTeacherHistory ? 0.5 : 1 }}>
                      <RefreshCw size={13} color={UnefaColors.navy} strokeWidth={2.5} />
                    </Pressable>
                  </View>

                  <View className="gap-1">
                    <Text className="text-[10px] font-black text-slate-500">
                      Filtrar por fecha (YYYY-MM-DD)
                    </Text>
                    <View className="flex-row items-center gap-2">
                      <TextInput
                        value={teacherHistoryDateFilter}
                        onChangeText={setTeacherHistoryDateFilter}
                        placeholder="Ej: 2026-12-26"
                        keyboardType="numbers-and-punctuation"
                        className="flex-1 h-10 rounded-xl border border-slate-300 px-3 text-sm text-slate-900 bg-white"
                      />
                      {teacherHistoryDateFilter ? (
                        <Pressable
                          onPress={() => setTeacherHistoryDateFilter('')}
                          className="w-10 h-10 rounded-xl border border-slate-300 bg-white items-center justify-center">
                          <X size={14} color={UnefaColors.navy} strokeWidth={2.5} />
                        </Pressable>
                      ) : null}
                    </View>
                  </View>

                  <View className="gap-1">
                    <Text className="text-[10px] font-black text-slate-500">
                      Buscar por cedula o nombre del profesor
                    </Text>
                    <View className="flex-row items-center gap-2 rounded-xl border border-slate-300 px-3 bg-white">
                      <Search size={14} color={UnefaColors.navy} strokeWidth={2.4} />
                      <TextInput
                        value={teacherHistoryCedulaQuery}
                        onChangeText={setTeacherHistoryCedulaQuery}
                        placeholder="Ej: 18450921 o Gabriel"
                        className="flex-1 h-10 text-sm text-slate-900 bg-white"
                      />
                      {teacherHistoryCedulaQuery ? (
                        <Pressable
                          onPress={() => setTeacherHistoryCedulaQuery('')}
                          className="w-6 h-6 rounded-full items-center justify-center">
                          <X size={12} color={UnefaColors.navy} strokeWidth={2.5} />
                        </Pressable>
                      ) : null}
                    </View>
                  </View>
                </View>

                {isLoadingTeacherHistory ? (
                  <View className="rounded-2xl border border-slate-200 bg-white p-6 items-center gap-2">
                    <ActivityIndicator size="small" color={UnefaColors.navy} />
                    <Text className="text-xs text-slate-500">Cargando historial...</Text>
                  </View>
                ) : teacherHistoryError ? (
                  <View className="rounded-2xl border border-red-200 bg-red-50 p-4 gap-2">
                    <Text className="text-sm font-black text-red-800">Error</Text>
                    <Text className="text-xs text-red-700">{teacherHistoryError}</Text>
                    <Pressable
                      onPress={() =>
                        void loadTeacherAttendanceHistory({
                          date: teacherHistoryDateFilter || undefined,
                        })
                      }
                      className="mt-2 h-10 rounded-xl bg-red-600 items-center justify-center flex-row gap-2">
                      <RefreshCw size={15} color="#ffffff" strokeWidth={2.5} />
                      <Text className="text-xs font-black text-white">Reintentar</Text>
                    </Pressable>
                  </View>
                ) : teacherHistoryGroupedByDay.length === 0 ? (
                  <View className="rounded-2xl border border-slate-200 bg-white p-6 items-center">
                    <Text className="text-xs text-slate-500 text-center">
                      No hay asistencias registradas para los filtros actuales.
                    </Text>
                  </View>
                ) : (
                  teacherHistoryGroupedByDay.map((group) => (
                    <View
                      key={group.dayKey}
                      className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                      <View className="flex-row items-center justify-between">
                        <View className="flex-row items-center gap-2">
                          <Clock size={14} color={UnefaColors.navy} strokeWidth={2.4} />
                          <Text className="text-[12px] font-black text-slate-900">
                            {formatHistoryDateLabel(group.dayKey)}
                          </Text>
                        </View>
                        <View className="rounded-md bg-slate-100 border border-slate-200 px-2 py-0.5">
                          <Text className="text-[10px] font-extrabold text-slate-600">
                            {group.records.length} registro{group.records.length === 1 ? '' : 's'}
                          </Text>
                        </View>
                      </View>

                      <View className="gap-2">
                        {group.records.map((rec) => {
                          const present = isAttendancePresent(rec.attendance_status);
                          const method =
                            String(rec.registration_method ?? '').toUpperCase() === 'QR'
                              ? 'QR'
                              : 'Manual';
                          const fullName = getTeacherFullName(rec);
                          const cedula = rec.id_number ? String(rec.id_number) : 'Sin cedula';
                          const timeStr = formatHistoryTime(rec.recorded_at);

                          return (
                            <View
                              key={`${rec.id}-${rec.session_id ?? 's'}`}
                              className="rounded-xl bg-slate-50 border border-slate-200 p-2.5 gap-1.5">
                              <View className="flex-row items-center justify-between gap-2">
                                <View className="flex-1">
                                  <Text
                                    numberOfLines={1}
                                    className="text-[12px] font-black text-slate-900">
                                    {fullName}
                                  </Text>
                                  <Text className="text-[10px] font-bold text-slate-500">
                                    C.I. {cedula}
                                  </Text>
                                </View>
                                <View
                                  className={`px-2 py-0.5 rounded-md ${
                                    present ? 'bg-emerald-100' : 'bg-red-100'
                                  }`}>
                                  <Text
                                    className={`text-[10px] font-black ${
                                      present ? 'text-emerald-700' : 'text-red-700'
                                    }`}>
                                    {present ? 'Asistente' : 'Inasistente'}
                                  </Text>
                                </View>
                              </View>

                              <View className="flex-row items-center justify-between gap-2">
                                <View className="flex-row items-center gap-2">
                                  <View
                                    className={`px-1.5 py-0.5 rounded ${
                                      method === 'QR' ? 'bg-blue-100' : 'bg-amber-100'
                                    }`}>
                                    <Text
                                      className={`text-[9px] font-black ${
                                        method === 'QR' ? 'text-blue-700' : 'text-amber-800'
                                      }`}>
                                      {method}
                                    </Text>
                                  </View>
                                  <Text className="text-[10px] font-bold text-slate-600">
                                    {timeStr}
                                  </Text>
                                </View>
                                {rec.subject_name ? (
                                  <Text
                                    numberOfLines={1}
                                    className="text-[10px] font-bold text-slate-500 flex-1 text-right">
                                    {rec.subject_name}
                                  </Text>
                                ) : null}
                              </View>
                            </View>
                          );
                        })}
                      </View>
                    </View>
                  ))
                )}

                {Object.keys(lockedUntilByTeacher).length > 0 ? (
                  <View className="rounded-2xl border border-amber-200 bg-amber-50 p-3 gap-2">
                    <View className="flex-row items-center gap-2">
                      <Lock size={14} color={AMBER} strokeWidth={2.5} />
                      <Text className="text-[11px] font-black text-amber-900">
                        Bloqueados 24h ({Object.keys(lockedUntilByTeacher).length})
                      </Text>
                    </View>
                    {Object.entries(lockedUntilByTeacher).map(([key, exp]) => {
                      const remaining = formatRemaining24h(exp, Date.now());
                      return (
                        <View
                          key={key}
                          className="rounded-xl bg-white border border-amber-200 p-2">
                          <Text className="text-[10px] font-black text-amber-900">
                            {key} · {remaining}
                          </Text>
                        </View>
                      );
                    })}
                  </View>
                ) : null}
              </View>
            ) : null}
          </>
        )}
      </ScrollView>

      {/* Modal QR / Manual */}
      <QrModal
        visible={qrModalVisible}
        onClose={() => setQrModalVisible(false)}
        onScanned={handleModalQrScanned}
        teachers={activeTeachers}
        lockedUntilByTeacher={lockedUntilByTeacher}
        onConfirmManualAttendance={handleConfirmManualAttendance}
      />

      {/* Modal de vista previa de sesión (capturable como imagen) */}
      <Modal
        visible={sessionPreviewVisible}
        transparent
        statusBarTranslucent
        animationType="fade"
        onRequestClose={() => setSessionPreviewVisible(false)}>
        <View
          className="flex-1 items-center justify-center px-4 py-6"
          style={{ backgroundColor: 'rgba(6, 21, 42, 0.75)' }}>
          <View
            className="w-full max-w-[440px] max-h-[92%] overflow-hidden rounded-[24px] bg-white"
            style={{ borderWidth: 2, borderColor: UnefaColors.navy, elevation: 18 }}>
            <View
              className="flex-row items-center justify-between px-4 py-3.5"
              style={{ backgroundColor: UnefaColors.navy }}>
              <View className="flex-row items-center gap-2">
                <Clock size={18} color={UnefaColors.gold} strokeWidth={2.4} />
                <Text className="text-sm font-black text-white">
                  Horario de la sesión
                </Text>
              </View>
              <Pressable
                onPress={() => setSessionPreviewVisible(false)}
                className="w-8 h-8 rounded-full items-center justify-center"
                style={{ backgroundColor: 'rgba(255,255,255,0.16)' }}>
                <X size={16} color="#ffffff" strokeWidth={2.4} />
              </Pressable>
            </View>

            <ScrollView contentContainerStyle={{ padding: 12, gap: 12 }}>
              {/* Área capturable como imagen */}
              <View
                ref={sessionPreviewRef}
                collapsable={false}
                style={{
                  backgroundColor: '#ffffff',
                  padding: 12,
                  borderRadius: 16,
                  borderWidth: 1,
                  borderColor: '#e2e8f0',
                }}>
                <View style={{ alignItems: 'center', marginBottom: 10 }}>
                  <Text style={{ fontSize: 14, fontWeight: '900', color: '#0a2463' }}>
                    UNEFA · HORARIO SEMANAL
                  </Text>
                  <Text
                    style={{
                      fontSize: 10,
                      fontWeight: '700',
                      color: '#64748b',
                      marginTop: 2,
                      textAlign: 'center',
                    }}>
                    {careerTitle || 'Carrera'} · {periodTitle || 'Período activo'}
                  </Text>
                </View>

                <View
                  style={{
                    borderTopWidth: 2,
                    borderTopColor: '#0a2463',
                    marginBottom: 8,
                  }}
                />

                {/* Sesión + Tabla Materia | Docente */}
                <View style={{ marginBottom: 10 }}>
                  <Text style={{ fontSize: 11, fontWeight: '900', color: '#0f172a', marginBottom: 6 }}>
                    Sesión: {selectedPreviewSessionGroup?.anchor.name || '-'}
                  </Text>

                  {/* Tabla Materia | Docente */}
                  <View
                    style={{
                      borderRadius: 8,
                      borderWidth: 1,
                      borderColor: '#cbd5e1',
                      overflow: 'hidden',
                    }}>
                    {/* Cabecera */}
                    <View style={{ flexDirection: 'row', backgroundColor: '#0a2463' }}>
                      <View
                        style={{
                          flex: 1.3,
                          paddingVertical: 5,
                          paddingHorizontal: 6,
                        }}>
                        <Text style={{ fontSize: 8, fontWeight: '900', color: '#ffffff' }}>
                          MATERIA
                        </Text>
                      </View>
                      <View
                        style={{
                          flex: 1,
                          paddingVertical: 5,
                          paddingHorizontal: 6,
                          borderLeftWidth: 1,
                          borderLeftColor: '#1e3a8a',
                        }}>
                        <Text style={{ fontSize: 8, fontWeight: '900', color: '#ffffff' }}>
                          DOCENTE
                        </Text>
                      </View>
                    </View>

                    {/* Filas */}
                    {selectedPreviewSessionGroup?.sections.map((sec, idx) => (
                      <View
                        key={sec.id}
                        style={{
                          flexDirection: 'row',
                          backgroundColor: idx % 2 === 0 ? '#ffffff' : '#f8fafc',
                        }}>
                        <View
                          style={{
                            flex: 1.3,
                            paddingVertical: 5,
                            paddingHorizontal: 6,
                            borderTopWidth: 1,
                            borderTopColor: '#e2e8f0',
                            justifyContent: 'center',
                          }}>
                          <Text
                            numberOfLines={2}
                            style={{ fontSize: 9, fontWeight: '800', color: '#0f172a' }}>
                            {sec.subjectName}
                          </Text>
                        </View>
                        <View
                          style={{
                            flex: 1,
                            paddingVertical: 5,
                            paddingHorizontal: 6,
                            borderTopWidth: 1,
                            borderLeftWidth: 1,
                            borderTopColor: '#e2e8f0',
                            borderLeftColor: '#e2e8f0',
                            justifyContent: 'center',
                          }}>
                          <Text
                            numberOfLines={2}
                            style={{ fontSize: 9, fontWeight: '700', color: '#475569' }}>
                            {sec.teacherName}
                          </Text>
                        </View>
                      </View>
                    ))}
                  </View>
                </View>

                {/* Matriz semanal */}
                <View
                  style={{
                    borderRadius: 10,
                    borderWidth: 1,
                    borderColor: '#cbd5e1',
                    overflow: 'hidden',
                  }}>
                  <View style={{ flexDirection: 'row', backgroundColor: '#0a2463' }}>
                    <View
                      style={{
                        width: 46,
                        paddingVertical: 5,
                        alignItems: 'center',
                        justifyContent: 'center',
                      }}>
                      <Text style={{ fontSize: 8, fontWeight: '900', color: '#ffffff' }}>
                        HORA
                      </Text>
                    </View>
                    {DAYS_OF_WEEK.map((d) => (
                      <View
                        key={d.key}
                        style={{
                          flex: 1,
                          paddingVertical: 5,
                          alignItems: 'center',
                          justifyContent: 'center',
                          borderLeftWidth: 1,
                          borderLeftColor: '#1e3a8a',
                        }}>
                        <Text style={{ fontSize: 8, fontWeight: '900', color: '#ffffff' }}>
                          {d.short}
                        </Text>
                      </View>
                    ))}
                  </View>

                  {sessionPreviewMatrix.map(({ block, cells }, rowIdx) => (
                    <View
                      key={block.id}
                      style={{
                        flexDirection: 'row',
                        backgroundColor: rowIdx % 2 === 0 ? '#ffffff' : '#f8fafc',
                      }}>
                      <View
                        style={{
                          width: 46,
                          paddingVertical: 3,
                          paddingHorizontal: 2,
                          alignItems: 'center',
                          justifyContent: 'center',
                          borderTopWidth: 1,
                          borderTopColor: '#e2e8f0',
                        }}>
                        <Text style={{ fontSize: 7, fontWeight: '900', color: '#475569' }}>
                          {normalizeHm(block.startTime)}
                        </Text>
                        <Text style={{ fontSize: 7, fontWeight: '700', color: '#94a3b8' }}>
                          {normalizeHm(block.endTime)}
                        </Text>
                      </View>
                      {DAYS_OF_WEEK.map((d) => {
                        const cellEntries = cells[d.key];
                        const hasContent = cellEntries.length > 0;
                        return (
                          <View
                            key={`${block.id}-${d.key}`}
                            style={{
                              flex: 1,
                              minHeight: 30,
                              borderTopWidth: 1,
                              borderLeftWidth: 1,
                              borderTopColor: '#e2e8f0',
                              borderLeftColor: '#e2e8f0',
                              paddingHorizontal: 2,
                              paddingVertical: 3,
                              alignItems: 'center',
                              justifyContent: 'center',
                              backgroundColor: hasContent ? '#ecfdf5' : 'transparent',
                            }}>
                            {hasContent ? (
                              <>
                                <Text
                                  numberOfLines={1}
                                  style={{
                                    fontSize: 7,
                                    fontWeight: '900',
                                    color: '#065f46',
                                  }}>
                                  {cellEntries[0].subjectName}
                                </Text>
                                <Text
                                  numberOfLines={1}
                                  style={{
                                    fontSize: 6,
                                    fontWeight: '700',
                                    color: '#64748b',
                                  }}>
                                  {cellEntries[0].classroom}
                                </Text>
                                {cellEntries.length > 1 ? (
                                  <Text
                                    style={{
                                      fontSize: 6,
                                      fontWeight: '900',
                                      color: '#047857',
                                    }}>
                                    +{cellEntries.length - 1}
                                  </Text>
                                ) : null}
                              </>
                            ) : (
                              <Text style={{ fontSize: 7, fontWeight: '700', color: '#cbd5e1' }}>
                                ·
                              </Text>
                            )}
                          </View>
                        );
                      })}
                    </View>
                  ))}
                </View>

                <View
                  style={{
                    borderTopWidth: 1,
                    borderTopColor: '#cbd5e1',
                    marginTop: 10,
                    paddingTop: 6,
                  }}>
                  <Text
                    style={{
                      fontSize: 8,
                      fontWeight: '700',
                      color: '#94a3b8',
                      textAlign: 'center',
                    }}>
                    Generado el {formatHistoryDateLabel(new Date().toISOString())} · UNEFA
                  </Text>
                </View>
              </View>

              <View className="flex-row gap-2">
                <Pressable
                  onPress={handleCaptureSessionImage}
                  disabled={isCapturingSession}
                  className="flex-1 h-11 rounded-xl items-center justify-center flex-row gap-2"
                  style={{
                    backgroundColor: UnefaColors.gold,
                    opacity: isCapturingSession ? 0.6 : 1,
                  }}>
                  {isCapturingSession ? (
                    <ActivityIndicator size="small" color={UnefaColors.navy} />
                  ) : (
                    <>
                      <ImageIcon size={15} color={UnefaColors.navy} strokeWidth={2.5} />
                      <Text className="text-xs font-black text-slate-950">
                        Descargar como imagen
                      </Text>
                    </>
                  )}
                </Pressable>
                <Pressable
                  onPress={() => setSessionPreviewVisible(false)}
                  className="h-11 px-4 rounded-xl border border-slate-300 bg-white items-center justify-center">
                  <Text className="text-xs font-black text-slate-700">Cerrar</Text>
                </Pressable>
              </View>
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* Modal de asignación de profesor desde el sistema */}
      <Modal
        visible={assignModalVisible}
        transparent
        statusBarTranslucent
        animationType="fade"
        onRequestClose={() => setAssignModalVisible(false)}>
        <View
          className="flex-1 items-center justify-center px-4 py-6"
          style={{ backgroundColor: 'rgba(6, 21, 42, 0.75)' }}>
          <View
            className="w-full max-w-[420px] max-h-[88%] overflow-hidden rounded-[24px] bg-white"
            style={{ borderWidth: 2, borderColor: UnefaColors.navy, elevation: 18 }}>
            <View
              className="flex-row items-center justify-between px-4 py-3.5"
              style={{ backgroundColor: UnefaColors.navy }}>
              <View className="flex-row items-center gap-2">
                <Users size={18} color={UnefaColors.gold} strokeWidth={2.4} />
                <Text className="text-sm font-black text-white">
                  Asignar profesor
                </Text>
              </View>
              <Pressable
                onPress={() => setAssignModalVisible(false)}
                className="w-8 h-8 rounded-full items-center justify-center"
                style={{ backgroundColor: 'rgba(255,255,255,0.16)' }}>
                <X size={16} color="#ffffff" strokeWidth={2.4} />
              </Pressable>
            </View>

            <View className="p-3 gap-2 border-b border-slate-100">
              <View className="flex-row items-center gap-2 rounded-xl border border-slate-200 px-3">
                <Search size={15} color={UnefaColors.navy} strokeWidth={2.4} />
                <TextInput
                  value={assignSearch}
                  onChangeText={setAssignSearch}
                  placeholder="Buscar por nombre, cedula o correo"
                  className="flex-1 h-10 text-sm text-slate-900 bg-white"
                />
              </View>
              <HorizontalOverflowRail>
                {(
                  [
                    { key: 'coordinadores', label: 'Coordinadores' },
                    { key: 'directores', label: 'Directores' },
                    { key: 'estudiantes', label: 'Estudiantes' },
                  ] as { key: AssignTabKey; label: string }[]
                ).map((tab) => {
                  const active = assignTab === tab.key;
                  return (
                    <Pressable
                      key={tab.key}
                      onPress={() => setAssignTab(tab.key)}
                      className={`rounded-xl px-3 py-2 border ${
                        active
                          ? 'bg-slate-900 border-slate-900'
                          : 'bg-white border-slate-200'
                      }`}>
                      <Text
                        className={`text-[11px] font-black ${
                          active ? 'text-white' : 'text-slate-700'
                        }`}>
                        {tab.label}
                      </Text>
                    </Pressable>
                  );
                })}
              </HorizontalOverflowRail>
            </View>

            <ScrollView contentContainerStyle={{ padding: 12, gap: 8 }}>
              {isLoadingCandidates ? (
                <View className="py-8 items-center">
                  <ActivityIndicator size="small" color={UnefaColors.navy} />
                  <Text className="mt-2 text-xs text-slate-500">Cargando candidatos...</Text>
                </View>
              ) : filteredAssignCandidates.length === 0 ? (
                <Text className="text-xs text-slate-500 text-center py-6">
                  No hay candidatos disponibles.
                </Text>
              ) : (
                filteredAssignCandidates.map((c) => (
                  <View
                    key={`${c.role}-${c.id}`}
                    className="rounded-2xl border border-slate-200 bg-white p-3 gap-2">
                    <View className="flex-row items-center justify-between gap-2">
                      <View className="flex-1">
                        <Text className="text-[13px] font-black text-slate-900">
                          {c.fullName}
                        </Text>
                        <Text className="text-[10px] font-bold text-slate-500">
                          {c.role} · C.I. {c.cedula}
                        </Text>
                        {c.email ? (
                          <Text className="text-[10px] font-bold text-slate-400">
                            {c.email}
                          </Text>
                        ) : null}
                      </View>
                    </View>
                    <Pressable
                      onPress={() => handleAssignCandidate(c)}
                      disabled={isAssigningCandidateId === c.id}
                      className="h-10 rounded-xl items-center justify-center flex-row gap-2"
                      style={{
                        backgroundColor: UnefaColors.gold,
                        opacity: isAssigningCandidateId === c.id ? 0.6 : 1,
                      }}>
                      {isAssigningCandidateId === c.id ? (
                        <ActivityIndicator size="small" color={UnefaColors.navy} />
                      ) : (
                        <>
                          <UserPlus size={14} color={UnefaColors.navy} strokeWidth={2.5} />
                          <Text className="text-[11px] font-black text-slate-950">
                            Asignar como profesor
                          </Text>
                        </>
                      )}
                    </Pressable>
                  </View>
                ))
              )}
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* Modal selector de profesor */}
      <Modal
        visible={teacherPickerOpen}
        transparent
        statusBarTranslucent
        animationType="fade"
        onRequestClose={() => setTeacherPickerOpen(false)}>
        <View
          className="flex-1 items-center justify-center px-4 py-6"
          style={{ backgroundColor: 'rgba(6, 21, 42, 0.75)' }}>
          <View
            className="w-full max-w-[400px] max-h-[88%] overflow-hidden rounded-[24px] bg-white"
            style={{ borderWidth: 2, borderColor: UnefaColors.navy, elevation: 18 }}>
            <View
              className="flex-row items-center justify-between px-4 py-3.5"
              style={{ backgroundColor: UnefaColors.navy }}>
              <View className="flex-row items-center gap-2">
                <Users size={18} color={UnefaColors.gold} strokeWidth={2.4} />
                <Text className="text-sm font-black text-white">
                  Seleccionar profesor
                </Text>
              </View>
              <Pressable
                onPress={() => setTeacherPickerOpen(false)}
                className="w-8 h-8 rounded-full items-center justify-center"
                style={{ backgroundColor: 'rgba(255,255,255,0.16)' }}>
                <X size={16} color="#ffffff" strokeWidth={2.4} />
              </Pressable>
            </View>

            <View className="p-3 gap-2 border-b border-slate-100">
              <View className="flex-row items-center gap-2 rounded-xl border border-slate-200 px-3">
                <Search size={15} color={UnefaColors.navy} strokeWidth={2.4} />
                <TextInput
                  value={teacherPickerQuery}
                  onChangeText={setTeacherPickerQuery}
                  placeholder="Buscar por nombre o cedula"
                  className="flex-1 h-10 text-sm text-slate-900 bg-white"
                />
              </View>
              <HorizontalOverflowRail>
                <Pressable
                  onPress={() => setTeacherPickerGroup('career')}
                  className={`rounded-xl px-3 py-2 border ${
                    teacherPickerGroup === 'career'
                      ? 'bg-slate-900 border-slate-900'
                      : 'bg-white border-slate-200'
                  }`}>
                  <Text
                    className={`text-[11px] font-black ${
                      teacherPickerGroup === 'career' ? 'text-white' : 'text-slate-700'
                    }`}>
                    Esta carrera ({filteredCareerTeachers.length})
                  </Text>
                </Pressable>
                <Pressable
                  onPress={() => setTeacherPickerGroup('other')}
                  className={`rounded-xl px-3 py-2 border ${
                    teacherPickerGroup === 'other'
                      ? 'bg-slate-900 border-slate-900'
                      : 'bg-white border-slate-200'
                  }`}>
                  <Text
                    className={`text-[11px] font-black ${
                      teacherPickerGroup === 'other' ? 'text-white' : 'text-slate-700'
                    }`}>
                    Otras carreras ({filteredOtherCareerTeachers.length})
                  </Text>
                </Pressable>
              </HorizontalOverflowRail>
            </View>

            <ScrollView contentContainerStyle={{ padding: 12, gap: 8 }}>
              {(teacherPickerGroup === 'career'
                ? filteredCareerTeachers
                : filteredOtherCareerTeachers
              ).length === 0 ? (
                <Text className="text-xs text-slate-500 text-center py-6">
                  No hay profesores disponibles.
                </Text>
              ) : (
                (teacherPickerGroup === 'career'
                  ? filteredCareerTeachers
                  : filteredOtherCareerTeachers
                ).map((t) => (
                  <Pressable
                    key={t.id}
                    onPress={() => {
                      setNewSectionTeacherId(t.id);
                      setTeacherPickerOpen(false);
                    }}
                    className="rounded-2xl border border-slate-200 bg-white p-3">
                    <Text className="text-[13px] font-black text-slate-900">
                      {t.fullName}
                    </Text>
                    <Text className="text-[10px] font-bold text-slate-500">
                      C.I. {t.cedula}
                    </Text>
                  </Pressable>
                ))
              )}
            </ScrollView>
          </View>
        </View>
      </Modal>
    </View>
  );
}

export default CoordinadorGestionView;