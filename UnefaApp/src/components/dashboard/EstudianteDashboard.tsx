/** Inicio del estudiante: carnet digital con QR, métricas, asignaturas inscritas y trámites disponibles. */
import React from 'react';
import { View, Text, Image, StyleSheet, ActivityIndicator, Pressable } from 'react-native';
import { User, QrCode, CheckCircle2, Clock, ChevronRight } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { MetricsGrid } from './MetricsGrid';
import { RealUser } from '@/services/user';

interface EstudianteDashboardProps {
  user?: RealUser | null;
  onPressSubject?: (sectionId: number, subjectName: string) => void; // <-- NUEVO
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

function getOrdinalSuffix(semester: number): string {
  if (semester === 1 || semester === 3) return 'er';
  if (semester === 2) return 'do';
  if (semester >= 4 && semester <= 6) return 'to';
  return 'mo';
}

function resolveCarnetPhotoUri(rawPhoto: unknown): string | null {
  if (typeof rawPhoto !== 'string') return null;
  const trimmed = rawPhoto.trim();
  if (!trimmed) return null;

  if (
    trimmed.startsWith('http://') ||
    trimmed.startsWith('https://') ||
    trimmed.startsWith('file://') ||
    trimmed.startsWith('content://') ||
    trimmed.startsWith('data:')
  ) {
    return trimmed;
  }

  const baseUrl = (process.env.EXPO_PUBLIC_API_URL ?? '').replace(/\/+$/, '');
  const cleanPath = trimmed.replace(/^\/+/, '');
  const storagePath = cleanPath.startsWith('storage/') ? cleanPath : `storage/${cleanPath}`;

  return baseUrl ? `${baseUrl}/${storagePath}` : `/${storagePath}`;
}

export function EstudianteDashboard({ user, onPressSubject }: EstudianteDashboardProps) {
  if (!user || !user.profile) {
    return (
      <View className="rounded-[18px] border border-slate-200 bg-slate-50 p-6 items-center justify-center">
        <ActivityIndicator size="small" color={UnefaColors.navy} />
        <Text className="mt-2 text-xs font-semibold text-slate-500">
          Cargando datos del estudiante...
        </Text>
      </View>
    );
  }

  const profile = user.profile;
  const roles = Array.isArray(user.roles) ? user.roles : [];
  const studentRole = roles.find((r) => r.role_name === 'Student');
  const careerName = profile.career?.career_name || 'Carrera no asignada';
  const idType = profile.id_type || 'V';
  const idNumber = profile.id_number || '';
  const cedulaFormatted = idNumber ? `${idType}-${idNumber}` : 'Cédula no registrada';

  const fullName =
    [
      profile.first_name,
      profile.middle_name,
      profile.last_name,
      profile.second_last_name,
    ]
      .filter(Boolean)
      .join(' ') ||
    user.username ||
    'Estudiante';

  const rawEnrollments = Array.isArray((user as any).enrollments)
    ? (user as any).enrollments
    : Array.isArray((user as any).subjects)
      ? (user as any).subjects
      : [];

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
      section_id: entry.section_id ?? section.id, // <-- IMPORTANTE: guardamos el ID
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

  const promedioGeneral =
    typeof (user as any).gpa === 'number'
      ? Number((user as any).gpa).toFixed(2)
      : typeof (user as any).average_grade === 'number'
        ? Number((user as any).average_grade).toFixed(2)
        : '0.00';

  const asistenciaGlobal =
    typeof (user as any).attendance_rate === 'number'
      ? `${Number((user as any).attendance_rate).toFixed(1)}%`
      : '0.0%';

  const activePeriodObj = (user as any).active_period;
  const periodName =
    activePeriodObj?.period_name ??
    activePeriodObj?.nombre ??
    activePeriodObj?.name ??
    (user as any).period_name ??
    (user as any).periodo?.nombre ??
    'Sin período';

  const credentialNumber =
    studentRole?.pivot?.credential_number ??
    (studentRole as any)?.credential_number ??
    'No asignada';

  const photoUri = resolveCarnetPhotoUri(
    (user as any).photo_url ?? profile.profile_picture ?? (user as any).foto
  );

  return (
    <View className="gap-5">
      {/* Carnet Digital */}
      <View
        className="rounded-[18px] p-4 border"
        style={{ backgroundColor: UnefaColors.navy, borderColor: 'rgba(242, 184, 7, 0.4)' }}>
        <View
          className="flex-row justify-between pb-2.5 mb-3.5"
          style={styles.carnetHeaderBorder}>
          <View className="flex-1">
            <Text className="text-[8px] font-black tracking-wide text-slate-300">
              REPÚBLICA BOLIVARIANA DE VENEZUELA
            </Text>
            <Text className="text-[7px] text-slate-400 tracking-wide">
              MINISTERIO DEL PODER POPULAR PARA LA DEFENSA
            </Text>
            <Text
              className="text-[11px] font-black tracking-wide mt-0.5"
              style={{ color: UnefaColors.gold }}>
              UNEFA · CARNET DE ASISTENCIA DIGITAL
            </Text>
          </View>
          <View
            className="px-2 py-0.5 rounded-md self-start"
            style={{ backgroundColor: UnefaColors.gold }}>
            <Text className="text-[11px] font-black" style={{ color: UnefaColors.navy }}>
              {periodName}
            </Text>
          </View>
        </View>

        <View className="flex-row gap-3.5">
          <View
            className="w-[78px] h-24 rounded-xl bg-white items-center justify-center border-2 overflow-hidden"
            style={{ borderColor: UnefaColors.gold }}>
            {photoUri ? (
              <Image
                source={{ uri: photoUri }}
                resizeMode="cover"
                className="w-full h-full"
              />
            ) : (
              <View className="items-center justify-center p-1">
                <User size={38} color="#64748b" />
                <Text className="text-[8px] font-black text-slate-500 text-center mt-1">
                  FOTO ESTUDIANTE
                </Text>
              </View>
            )}
          </View>
          <View className="flex-1">
            <Text className="text-[13px] font-black text-white mb-0.5">
              {fullName}
            </Text>
            <Text className="text-xs font-black mb-0.5" style={{ color: UnefaColors.gold }}>
              {cedulaFormatted}
            </Text>
            <Text className="text-[10px] font-bold text-slate-300 mb-0.5">
              {careerName}
            </Text>
            <Text className="text-[9px] font-black text-emerald-400 mb-2">
              CONDICIÓN: {profile.has_dragged_subjects ? 'REGULAR CON ARRASTRE' : 'REGULAR ACTIVO'}
            </Text>
            <View className="flex-row items-center gap-2 bg-white rounded-lg p-1">
              <View className="w-11 h-11 items-center justify-center">
                <QrCode size={40} color={UnefaColors.navy} />
              </View>
              <View className="flex-1">
                <Text className="text-[10px] font-bold text-slate-900 font-mono tracking-widest">
                  {user.username || 'SIN-USUARIO'}
                </Text>
                <Text className="text-[8px] font-bold text-slate-400 font-mono">
<<<<<<< HEAD
                  MAT: {credentialNumber}
=======
                  MAT: 2022-04921-UNEFA
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
                </Text>
              </View>
            </View>
          </View>
        </View>
      </View>

      {/* Métricas */}
      <MetricsGrid
        items={[
          { value: semesterLabel, label: 'Semestre en curso' },
          { value: `${materiasInscritas}`, label: 'Materias inscritas' },
          { value: promedioGeneral, label: 'Promedio general', valueColor: UnefaColors.blue },
          { value: asistenciaGlobal, label: 'Asistencia global', valueColor: UnefaColors.green },
        ]}
      />

      {/* Asignaturas */}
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
              className="bg-slate-50 rounded-2xl p-3.5 mb-2.5 border border-slate-200 active:bg-slate-100"
            >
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
  carnetHeaderBorder: {
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255, 255, 255, 0.15)',
  },
  subjectFooterBorder: {
    borderTopWidth: 1,
    borderTopColor: '#e2e8f0',
  },
});