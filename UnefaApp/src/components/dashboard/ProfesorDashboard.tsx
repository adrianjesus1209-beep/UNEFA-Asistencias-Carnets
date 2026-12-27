import React, { useCallback, useEffect, useState } from 'react';
import { View, Text, Pressable, StyleSheet } from 'react-native';
import { useRouter } from 'expo-router';
import { Users, Clock, MapPin } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { COURSES, getCourseStats } from '@/constants/attendance';
import { apiRequest } from '@/services/api';
import { getToken } from '@/services/tokenStorage';
import { useAlert } from '@/context/AlertContext';
import { MetricsGrid } from './MetricsGrid';
import { ListSkeleton, MetricsGridSkeleton } from './SystemSkeletons';

interface TeacherCourseCard {
  id: string | number;
  section: string;
  name: string;
  room: string;
  schedule: string;
  studentsCount: number;
  attendanceRate: number;
}

interface TeacherCoursesResponse {
  courses?: {
    id: string | number;
    section: string;
    name: string;
    room?: string;
    schedule?: string;
    students?: { status?: string }[];
    students_count?: number;
    attendance_rate?: number;
  }[];
  total_sessions?: number;
}

interface ProfesorDashboardProps {
  onSyncStateChange?: (state: { isSyncing: boolean; lastSyncedAt?: string }) => void;
}

function formatSyncTime(date = new Date()): string {
  const hh = String(date.getHours()).padStart(2, '0');
  const mm = String(date.getMinutes()).padStart(2, '0');
  return `${hh}:${mm}`;
}

export function ProfesorDashboard({ onSyncStateChange }: ProfesorDashboardProps) {
  const router = useRouter();
  const { showError } = useAlert();
  const [courseCards, setCourseCards] = useState<TeacherCourseCard[]>([]);
  const [totalSessions, setTotalSessions] = useState<number | null>(null);
  const [loading, setLoading] = useState<boolean>(true);

  const loadTeacherData = useCallback(async () => {
    setLoading(true);
    onSyncStateChange?.({ isSyncing: true });
    try {
      const token = await getToken();
      if (!token) {
        const fallback = COURSES.map((c) => {
          const stats = getCourseStats(c);
          return {
            id: c.id,
            section: c.section,
            name: c.name,
            room: c.room,
            schedule: c.schedule,
            studentsCount: stats.total,
            attendanceRate: stats.total > 0 ? (stats.present / stats.total) * 100 : 0,
          };
        });
        setCourseCards(fallback);
        setTotalSessions(32);
        onSyncStateChange?.({ isSyncing: false, lastSyncedAt: formatSyncTime() });
        return;
      }

      const data = await apiRequest<TeacherCoursesResponse>('/api/v1/teacher/courses', {
        method: 'GET',
        token,
      });

      const list = Array.isArray(data?.courses) ? data.courses : [];
      const mapped: TeacherCourseCard[] = list.map((item) => {
        const studentsArr = Array.isArray(item.students) ? item.students : [];
        const count =
          typeof item.students_count === 'number' ? item.students_count : studentsArr.length;
        const presentCount = studentsArr.filter((s) => s.status === 'asistente').length;
        const rate =
          typeof item.attendance_rate === 'number'
            ? item.attendance_rate
            : count > 0
              ? (presentCount / count) * 100
              : 0;

        return {
          id: item.id,
          section: item.section,
          name: item.name,
          room: item.room || 'Sin aula',
          schedule: item.schedule || 'Horario no asignado',
          studentsCount: count,
          attendanceRate: rate,
        };
      });

      setCourseCards(mapped);
      setTotalSessions(typeof data?.total_sessions === 'number' ? data.total_sessions : 0);
      onSyncStateChange?.({ isSyncing: false, lastSyncedAt: formatSyncTime() });
    } catch (err: any) {
      setCourseCards([]);
      setTotalSessions(0);
      onSyncStateChange?.({ isSyncing: false });
      showError(
        'Error al cargar cátedra',
        err?.message || 'No se pudieron obtener las secciones asignadas.',
      );
    } finally {
      setLoading(false);
    }
  }, [onSyncStateChange, showError]);

  useEffect(() => {
    loadTeacherData();
  }, [loadTeacherData]);

  const totalStudents = courseCards.reduce((acc, c) => acc + c.studentsCount, 0);
  const avgAttendanceNum =
    courseCards.length > 0
      ? courseCards.reduce((acc, c) => acc + c.attendanceRate, 0) / courseCards.length
      : 0;
  const avgAttendance = `${avgAttendanceNum.toFixed(1)}%`;

  return (
    <View className="gap-5">
      {loading ? (
        <MetricsGridSkeleton count={4} />
      ) : (
        <MetricsGrid
          items={[
            { value: String(courseCards.length), label: 'Secciones asignadas' },
            { value: String(totalStudents), label: 'Alumnos matriculados' },
            {
              value: String(totalSessions ?? 0),
              label: 'Clases impartidas',
              valueColor: '#0d9488',
            },
            {
              value: avgAttendance,
              label: 'Asistencia promedio',
              valueColor: UnefaColors.green,
            },
          ]}
        />
      )}

      {/* Secciones a cargo */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row justify-between items-start mb-3.5">
          <View>
            <Text
              className="text-[10px] font-black tracking-widest uppercase mb-0.5"
              style={{ color: UnefaColors.blue }}>
              CÁTEDRA ACTIVA
            </Text>
            <Text className="text-base font-black text-slate-900">Secciones</Text>
          </View>
          <View
            className="px-2 py-1 rounded-lg"
            style={{ backgroundColor: 'rgba(13, 148, 136, 0.1)' }}>
            <Text className="text-[11px] font-black" style={{ color: '#0d9488' }}>
              Activas
            </Text>
          </View>
        </View>

        {loading ? (
          <ListSkeleton rows={3} />
        ) : courseCards.length === 0 ? (
          <View className="bg-slate-50 rounded-2xl p-4 border border-slate-200">
            <Text className="text-xs font-bold text-slate-700">
              No hay secciones asignadas para este período.
            </Text>
          </View>
        ) : (
          courseCards.map((course) => (
            <View
              key={String(course.id)}
              className="bg-slate-50 rounded-2xl p-3.5 mb-3 border border-slate-200">
              <View className="flex-row justify-between items-start mb-2">
                <View className="flex-1 pr-2">
                  <Text
                    className="text-[11px] font-black uppercase"
                    style={{ color: '#0d9488' }}>
                    {course.section}
                  </Text>
                  <Text className="text-[15px] font-black text-slate-900">{course.name}</Text>
                </View>
                <View
                  className="px-2 py-1 rounded-xl items-center"
                  style={{ backgroundColor: 'rgba(13, 148, 136, 0.1)' }}>
                  <Text className="text-[13px] font-black" style={{ color: '#0d9488' }}>
                    {`${course.attendanceRate.toFixed(1)}%`}
                  </Text>
                  <Text className="text-[9px] font-bold" style={{ color: '#0d9488' }}>
                    Asistencia
                  </Text>
                </View>
              </View>

              <View className="flex-row flex-wrap items-center gap-3 mb-3">
                <View className="flex-row items-center gap-1">
                  <Users size={12} color="#64748b" />
                  <Text className="text-[11px] font-semibold text-slate-500">
                    {course.studentsCount} estudiantes
                  </Text>
                </View>
                <View className="flex-row items-center gap-1">
                  <Clock size={12} color="#64748b" />
                  <Text className="text-[11px] font-semibold text-slate-500">
                    {course.schedule}
                  </Text>
                </View>
                <View className="flex-row items-center gap-1">
                  <MapPin size={12} color="#64748b" />
                  <Text className="text-[11px] font-semibold text-slate-500">
                    {course.room}
                  </Text>
                </View>
              </View>

              <View className="flex-row gap-2 pt-2.5" style={styles.courseActionBorder}>
                <Pressable
                  className="bg-white border border-slate-300 px-3 py-2 rounded-xl justify-center active:bg-slate-100"
                  accessibilityRole="button"
                  accessibilityLabel={`Ver planilla de ${course.name}`}
                  onPress={() => router.push(`/actas?course=${course.id}`)}>
                  <Text className="text-xs font-bold text-slate-700">Ver Planilla</Text>
                </Pressable>
              </View>
            </View>
          ))
        )}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  courseActionBorder: {
    borderTopWidth: StyleSheet.hairlineWidth,
    borderTopColor: '#e2e8f0',
  },
});