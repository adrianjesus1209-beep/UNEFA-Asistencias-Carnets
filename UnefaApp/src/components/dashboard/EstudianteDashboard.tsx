/** Inicio del estudiante: métricas y asignaturas inscritas. */
import React, { useEffect, useRef, useState } from 'react';
import {
  View,
  Text,
  StyleSheet,
  Pressable,
} from 'react-native';
import {
  CheckCircle2,
  Clock,
  ChevronRight,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { MetricsGrid } from './MetricsGrid';
import { RealUser } from '@/services/user';
import { getToken } from '@/services/tokenStorage';
import { API_URL } from '@/services/api';
import { useAlert } from '@/context/AlertContext';
import { MotiSkeleton } from './MotiSkeleton';
import { MetricsGridSkeleton } from './SystemSkeletons';

interface EstudianteDashboardProps {
  user?: RealUser | null;
  loading?: boolean;
  onPressSubject?: (sectionId: number, subjectName: string) => void;
  onEnrollmentSuccess?: () => void | Promise<void>;
  onSyncStateChange?: (state: { isSyncing: boolean; lastSyncedAt?: string }) => void;
}

interface SubjectItem {
  section_id: number;
  code: string;
  attendance: string;
  name: string;
  prof: string;
  room: string;
  hours: string;
}

function SubjectCardSkeleton() {
  return (
    <View className="bg-slate-50 rounded-2xl p-3.5 mb-2.5 border border-slate-200 gap-2">
      <View className="flex-row justify-between items-center">
        <MotiSkeleton width={64} height={18} radius={6} />
        <MotiSkeleton width={48} height={20} radius={10} />
      </View>
      <MotiSkeleton width={190} height={15} radius={6} />
      <MotiSkeleton width={135} height={12} radius={6} />
      <View className="flex-row justify-between items-center pt-2 border-t border-slate-200">
        <MotiSkeleton width={82} height={12} radius={6} />
        <MotiSkeleton width={96} height={12} radius={6} />
      </View>
    </View>
  );
}

function getOrdinalSuffix(semester: number): string {
  if (semester === 1 || semester === 3) return 'er';
  if (semester === 2) return 'do';
  if (semester >= 4 && semester <= 6) return 'to';
  return 'mo';
}

function normalizePeriodString(value: unknown): string | null {
  if (typeof value !== 'string') return null;
  const trimmed = value.trim();
  if (!trimmed) return null;

  const lower = trimmed.toLowerCase();
  if (
    lower === 'sin período' ||
    lower === 'sin periodo' ||
    lower === 'sin período inscrito' ||
    lower === 'sin periodo inscrito' ||
    lower === 'sin período activo' ||
    lower === 'sin periodo activo'
  ) {
    return null;
  }

  return trimmed;
}

function extractPeriodFromUser(user: any): string | null {
  const candidates = [
    user?.current_period_name,
    user?.active_period?.period_name,
    user?.active_period?.name,
    user?.active_period?.nombre,
    typeof user?.active_period === 'string' ? user.active_period : null,
    user?.current_period?.period_name,
    user?.current_period?.name,
    user?.current_period?.nombre,
    typeof user?.current_period === 'string' ? user.current_period : null,
    user?.academic_period?.period_name,
    user?.academic_period?.name,
    user?.academic_period?.nombre,
    typeof user?.academic_period === 'string' ? user.academic_period : null,
    user?.period?.period_name,
    user?.period?.name,
    user?.period?.nombre,
    typeof user?.period === 'string' ? user.period : null,
    user?.period_name,
    user?.profile?.current_period_name,
    user?.profile?.period_name,
  ];

  for (const candidate of candidates) {
    const normalized = normalizePeriodString(candidate);
    if (normalized) {
      return normalized;
    }
  }

  return null;
}

function formatSyncTime(date = new Date()): string {
  const hh = String(date.getHours()).padStart(2, '0');
  const mm = String(date.getMinutes()).padStart(2, '0');
  return `${hh}:${mm}`;
}

export function EstudianteDashboard({
  user,
  loading: externalLoading = false,
  onPressSubject,
  onSyncStateChange,
}: EstudianteDashboardProps) {
  const { showError } = useAlert();
  const [initialSyncing, setInitialSyncing] = useState<boolean>(true);
  const [fetchedPeriodName, setFetchedPeriodName] = useState<string | null>(null);
  const notifiedPeriodError = useRef<boolean>(false);

  useEffect(() => {
    const timer = setTimeout(() => {
      setInitialSyncing(false);
    }, 350);
    return () => clearTimeout(timer);
  }, []);

  const rawEnrollments = Array.isArray((user as any)?.enrollments)
    ? (user as any).enrollments
    : Array.isArray((user as any)?.subjects)
      ? (user as any).subjects
      : [];

  const hasEnrolledSubjects = rawEnrollments.length > 0;
  const userPeriod = hasEnrolledSubjects ? extractPeriodFromUser(user) : null;

  useEffect(() => {
    let active = true;

    const resolveActivePeriod = async () => {
      if (!hasEnrolledSubjects) {
        if (active) setFetchedPeriodName(null);
        return;
      }

      if (userPeriod) {
        if (active) {
          setFetchedPeriodName(userPeriod);
          onSyncStateChange?.({ isSyncing: false, lastSyncedAt: formatSyncTime() });
        }
        return;
      }

      onSyncStateChange?.({ isSyncing: true });
      try {
        const token = await getToken();
        const base = String(API_URL ?? '').replace(/\/+$/, '');
        if (!base) return;

        const res = await fetch(`${base}/api/v1/student/enrollment-offer`, {
          headers: {
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
            Accept: 'application/json',
          },
        });
        const json = await res.json().catch(() => null);
        if (!active) return;

        if (!res.ok || !json) {
          onSyncStateChange?.({ isSyncing: false });
          if (!notifiedPeriodError.current) {
            notifiedPeriodError.current = true;
            showError(
              'Error de sincronización',
              json?.message || 'No se pudo consultar el período académico activo.',
            );
          }
          return;
        }

        const apiPeriodName = normalizePeriodString(
          json?.period?.name ??
            json?.period?.period_name ??
            json?.period?.nombre ??
            (typeof json?.period === 'string' ? json.period : null),
        );

        setFetchedPeriodName(apiPeriodName);
        onSyncStateChange?.({ isSyncing: false, lastSyncedAt: formatSyncTime() });
      } catch (err: any) {
        if (!active) return;
        setFetchedPeriodName(null);
        onSyncStateChange?.({ isSyncing: false });
        if (!notifiedPeriodError.current) {
          notifiedPeriodError.current = true;
          showError(
            'Error de conexión',
            err?.message || 'No se pudo verificar el período académico.',
          );
        }
      }
    };

    resolveActivePeriod();
    return () => {
      active = false;
    };
  }, [user, userPeriod, hasEnrolledSubjects, onSyncStateChange, showError]);

  if (externalLoading || initialSyncing || !user || !user.profile) {
    return (
      <View className="gap-5">
        <MetricsGridSkeleton count={4} />
        <View className="bg-white rounded-[18px] p-4 border border-slate-200">
          <SubjectCardSkeleton />
          <SubjectCardSkeleton />
          <SubjectCardSkeleton />
        </View>
      </View>
    );
  }

  const profile = user.profile;

  const subjects: SubjectItem[] = rawEnrollments.map((entry: any) => {
    const subject = entry.subject ?? entry.section?.subject ?? entry;
    const section = entry.section ?? entry;
    const attendancePct =
      typeof entry.attendance_percentage === 'number'
        ? `${entry.attendance_percentage.toFixed(1)}%`
        : entry.attendance ?? '0.0%';

    const rawSchedule =
      section.schedule ??
      section.horario ??
      entry.schedule ??
      entry.horario ??
      '';

    const scheduleParts = [
      section.day_of_week ?? section.day ?? section.dia ?? entry.day_of_week,
      section.start_time ?? section.hora_inicio,
      section.end_time ?? section.hora_fin,
    ]
      .filter(Boolean)
      .join(' ');

    const hoursLabel =
      scheduleParts ||
      section.hours ||
      entry.hours ||
      (typeof rawSchedule === 'string' && rawSchedule.trim() !== ''
        ? rawSchedule
        : 'Horario por asignar');

    return {
      section_id: entry.section_id ?? section.id,
      code: subject.subject_code ?? subject.code ?? 'SIN-COD',
      attendance: attendancePct,
      name: subject.subject_name ?? subject.name ?? 'Asignatura',
      prof: section.teacher_name ?? entry.teacher_name ?? 'Sin docente asignado',
      room: section.classroom ?? section.room ?? 'Aula por asignar',
      hours: hoursLabel,
    };
  });

  const currentSemester = Number(profile.current_semester ?? 0);
  const semesterLabel =
    currentSemester > 0 ? `${currentSemester}${getOrdinalSuffix(currentSemester)}` : '0';

  const materiasInscritas = subjects.length;

  const currentPeriodLabel = hasEnrolledSubjects
    ? (userPeriod ?? fetchedPeriodName ?? 'Sin período')
    : 'Sin período';
  const hasCurrentPeriod =
    hasEnrolledSubjects &&
    currentPeriodLabel !== 'Sin período en curso' &&
    currentPeriodLabel !== 'Sin período' &&
    currentPeriodLabel !== 'Sin periodo';

  const asistenciaGlobal =
    typeof (user as any).attendance_rate === 'number'
      ? `${Number((user as any).attendance_rate).toFixed(1)}%`
      : '0.0%';

  return (
    <View className="gap-5">
      <MetricsGrid
        items={[
          { value: semesterLabel, label: 'Semestre en curso' },
          { value: `${materiasInscritas}`, label: 'Materias inscritas' },
          {
            value: currentPeriodLabel,
            label: 'Período en curso',
            valueColor: hasCurrentPeriod ? UnefaColors.blue : '#64748b',
          },
          { value: asistenciaGlobal, label: 'Asistencia global', valueColor: UnefaColors.green },
        ]}
      />

      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row justify-between items-start mb-3.5">
          <View>
            <Text
              className="text-[10px] font-black tracking-widest uppercase mb-0.5"
              style={{ color: UnefaColors.blue }}>
              CONTROL DE ASISTENCIAS
            </Text>
            <Text className="text-base font-black text-slate-900">Mis asignaturas inscritas</Text>
          </View>
          <View className="flex-row items-center gap-1 bg-green-100 px-2 py-1 rounded-lg">
            <CheckCircle2 size={12} color={UnefaColors.green} />
            <Text className="text-[11px] font-black text-green-700">
              {user.status === 'Approved' ? 'Aprobado' : user.status || 'Activo'}
            </Text>
          </View>
        </View>

        {subjects.length === 0 ? (
          <View className="bg-slate-50 rounded-2xl p-4 border border-slate-200">
            <Text className="text-xs font-semibold text-slate-500 text-center">
              No hay asignaturas inscritas registradas en el sistema.
            </Text>
          </View>
        ) : (
          subjects.map((item, idx) => (
            <Pressable
              key={`${item.code}-${idx}`}
              onPress={() => onPressSubject?.(item.section_id, item.name)}
              className="bg-slate-50 rounded-2xl p-3.5 mb-2.5 border border-slate-200 active:bg-slate-100">
              <View className="flex-row justify-between items-center mb-1.5">
                <View className="bg-slate-200 px-1.5 py-0.5 rounded-md">
                  <Text className="text-[10px] font-black text-slate-700 font-mono">{item.code}</Text>
                </View>
                <View
                  className="px-2 py-0.5 rounded-xl"
                  style={{ backgroundColor: 'rgba(4, 15, 217, 0.1)' }}>
                  <Text className="text-[11px] font-black" style={{ color: UnefaColors.blue }}>
                    {item.attendance}
                  </Text>
                </View>
              </View>
              <Text className="text-sm font-black text-slate-900 mb-0.5">{item.name}</Text>
              <Text className="text-xs text-slate-500 mb-2">{item.prof}</Text>
              <View
                className="flex-row justify-between items-center pt-2"
                style={styles.subjectFooterBorder}>
                <View className="flex-row items-center gap-1">
                  <Clock size={12} color="#64748b" />
                  <Text className="text-[11px] font-semibold text-slate-400">{item.room}</Text>
                </View>
                <View className="flex-row items-center gap-1">
                  <Text className="text-[11px] font-bold" style={{ color: UnefaColors.blue }}>
                    {item.hours}
                  </Text>
                  <ChevronRight size={14} color={UnefaColors.blue} />
                </View>
              </View>
            </Pressable>
          ))
        )}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  subjectFooterBorder: {
    borderTopWidth: 1,
    borderTopColor: '#e2e8f0',
  },
});
