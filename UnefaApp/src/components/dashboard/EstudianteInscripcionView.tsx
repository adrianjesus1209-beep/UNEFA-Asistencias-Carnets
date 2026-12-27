import React, {
  forwardRef,
  useCallback,
  useEffect,
  useImperativeHandle,
  useMemo,
  useState,
} from 'react';
import {
  View,
  Text,
  TextInput,
  Pressable,
  ActivityIndicator,
  Modal,
  ScrollView,
} from 'react-native';
import {
  CheckSquare,
  Square,
  Calendar,
  Clock,
  User,
  MapPin,
  BookOpen,
  CalendarPlus,
  Search,
  X,
} from 'lucide-react-native';
import { Colors, UnefaColors } from '@/constants/theme';
import { getToken } from '@/services/tokenStorage';
import { API_URL } from '@/services/api';
import { useAlert } from '@/context/AlertContext';
import { ToastBanner, type ToastTone } from './ToastBanner';

const DAY_LABELS_ES: Record<string, string> = {
  monday: 'Lun',
  mon: 'Lun',
  lunes: 'Lun',
  tuesday: 'Mar',
  tue: 'Mar',
  martes: 'Mar',
  wednesday: 'Mie',
  wed: 'Mie',
  miercoles: 'Mie',
  'miércoles': 'Mie',
  thursday: 'Jue',
  thu: 'Jue',
  jueves: 'Jue',
  friday: 'Vie',
  fri: 'Vie',
  viernes: 'Vie',
  saturday: 'Sab',
  sat: 'Sab',
  sabado: 'Sab',
  'sábado': 'Sab',
  sunday: 'Dom',
  sun: 'Dom',
  domingo: 'Dom',
};

function formatDaySpanish(rawDay: string): string {
  const normalized = rawDay.trim().toLowerCase();
  if (DAY_LABELS_ES[normalized]) {
    return DAY_LABELS_ES[normalized];
  }
  const clean = normalized.slice(0, 3);
  return DAY_LABELS_ES[clean] ?? clean.charAt(0).toUpperCase() + clean.slice(1);
}

function stripEmojis(text: string): string {
  return text
    .replace(/[\p{Extended_Pictographic}\p{Emoji_Presentation}]/gu, '')
    .replace(/\s{2,}/g, ' ')
    .trim();
}

interface OfferSection {
  section_id: number;
  section_name: string;
  teacher_name: string;
  classroom: string;
  schedule_slots: {
    day_of_week: string;
    start_time: string;
    end_time: string;
    classroom?: string;
  }[];
  is_enrolled: boolean;
}

interface OfferSubject {
  subject_id: number;
  subject_name: string;
  subject_code?: string;
  semester: number;
  credit_units: number;
  sections: OfferSection[];
}

interface OfferSemester {
  semester: number;
  label: string;
  subjects: OfferSubject[];
}

interface ActivePeriodInfo {
  id: number;
  name: string;
  start_date?: string | null;
  status?: string;
}

export interface EstudianteInscripcionViewHandle {
  openModal: () => Promise<boolean>;
  closeModal: () => void;
}

export interface EstudianteInscripcionViewProps {
  token?: string | null;
  userId?: number | string | null;
  refreshTrigger?: number;
  visible?: boolean;
  onClose?: () => void;
  onEnrolled?: () => void | Promise<void>;
  onAvailabilityChange?: (hasNewPeriodPending: boolean, period: ActivePeriodInfo | null) => void;
}

export const EstudianteInscripcionView = forwardRef<
  EstudianteInscripcionViewHandle,
  EstudianteInscripcionViewProps
>(function EstudianteInscripcionView(
  {
    token: propToken,
    userId,
    refreshTrigger = 0,
    visible: controlledVisible,
    onClose,
    onEnrolled,
    onAvailabilityChange,
  },
  ref,
) {
  const { showError, showSuccess } = useAlert();
  const [loading, setLoading] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [period, setPeriod] = useState<ActivePeriodInfo | null>(null);
  const [semesters, setSemesters] = useState<OfferSemester[]>([]);
  const [statusMessage, setStatusMessage] = useState<string | null>(null);

  const [semesterFilter, setSemesterFilter] = useState<'all' | number>('all');
  const [searchQuery, setSearchQuery] = useState('');
  const [selectedBySubject, setSelectedBySubject] = useState<Record<number, number>>({});

  const [alreadyEnrolled, setAlreadyEnrolled] = useState(false);
  const [hasNewPeriodPending, setHasNewPeriodPending] = useState(false);
  const [modalOpen, setModalOpen] = useState(false);

  const [modalToast, setModalToast] = useState<{
    visible: boolean;
    tone: ToastTone;
    title: string;
    message: string;
  }>({ visible: false, tone: 'error', title: '', message: '' });

  const notify = (tone: ToastTone, title: string, message: string) => {
    if (modalOpen) {
      setModalToast({ visible: true, tone, title, message });
    }
    if (tone === 'success') {
      showSuccess(title, message);
    } else {
      showError(title, message);
    }
  };

  useEffect(() => {
    if (typeof controlledVisible === 'boolean') {
      setModalOpen(controlledVisible);
    }
  }, [controlledVisible]);

  const checkOffer = useCallback(async (): Promise<boolean> => {
    try {
      setLoading(true);
      const token = propToken ?? (await getToken());
      const base = API_URL.replace(/\/+$/, '');
      const res = await fetch(`${base}/api/v1/student/enrollment-offer`, {
        headers: {
          ...(token ? { Authorization: `Bearer ${token}` } : {}),
          Accept: 'application/json',
        },
      });
      const json = await res.json().catch(() => null);

      const activePeriodObj: ActivePeriodInfo | null = json?.period ?? null;
      const loadedSemesters: OfferSemester[] = Array.isArray(json?.semesters)
        ? json.semesters
        : [];

      const isAlreadyEnrolled = Boolean(
        json?.already_enrolled_in_period ||
          loadedSemesters.some((sem) =>
            (sem.subjects ?? []).some((subj) =>
              (subj.sections ?? []).some((sec) => sec.is_enrolled),
            ),
          ),
      );

      setAlreadyEnrolled(isAlreadyEnrolled);

      if (isAlreadyEnrolled || !res.ok || json?.ok === false) {
        setPeriod(null);
        setSemesters([]);
        setSelectedBySubject({});
        setSemesterFilter('all');
        setSearchQuery('');
        setHasNewPeriodPending(false);
        setStatusMessage(null);
        setModalOpen(false);
        onAvailabilityChange?.(false, null);
        return false;
      }

      if (activePeriodObj?.id) {
        setPeriod(activePeriodObj);
        setSemesters(loadedSemesters);
        setSelectedBySubject({});
        setSemesterFilter('all');
        setSearchQuery('');
        setHasNewPeriodPending(true);
        setStatusMessage(
          loadedSemesters.length === 0
            ? (json?.message ||
                'El periodo esta activo, pero aun no hay secciones cargadas para tu carrera.')
            : null,
        );
        onAvailabilityChange?.(loadedSemesters.length > 0, activePeriodObj);
        return loadedSemesters.length > 0;
      }

      setPeriod(null);
      setSemesters([]);
      setHasNewPeriodPending(false);
      setStatusMessage(null);
      onAvailabilityChange?.(false, null);
      return false;
    } catch {
      setHasNewPeriodPending(false);
      setModalOpen(false);
      onAvailabilityChange?.(false, null);
      return false;
    } finally {
      setLoading(false);
    }
  }, [propToken, userId, onAvailabilityChange]);

  useEffect(() => {
    checkOffer();
  }, [checkOffer, refreshTrigger]);

  const handleCloseModal = useCallback(() => {
    setModalToast((prev) => ({ ...prev, visible: false }));
    setModalOpen(false);
    onClose?.();
  }, [onClose]);

  const handlePressOpenButton = useCallback(async () => {
    setModalOpen(true);
    if (!period || semesters.length === 0) {
      const ok = await checkOffer();
      if (!ok) {
        setModalOpen(false);
        showError(
          'Sin secciones disponibles',
          statusMessage ||
            'Hay un periodo activo, pero todavia no hay materias o secciones abiertas para tu carrera.',
        );
      }
    }
  }, [period, semesters.length, checkOffer, statusMessage, showError]);

  useImperativeHandle(
    ref,
    () => ({
      openModal: async () => {
        setModalOpen(true);
        const available = await checkOffer();
        if (!available) {
          setModalOpen(false);
          return false;
        }
        return true;
      },
      closeModal: handleCloseModal,
    }),
    [checkOffer, handleCloseModal],
  );

  const toggleSection = (subjectId: number, sectionId: number) => {
    setSelectedBySubject((prev) => {
      const next = { ...prev };
      if (next[subjectId] === sectionId) {
        delete next[subjectId];
      } else {
        next[subjectId] = sectionId;
      }
      return next;
    });
  };

  const lowestSelectedSemester = useMemo(() => {
    const selectedSems: number[] = [];
    for (const sem of semesters) {
      for (const subj of sem.subjects ?? []) {
        if (selectedBySubject[subj.subject_id] !== undefined) {
          selectedSems.push(Number(subj.semester || sem.semester));
        }
      }
    }
    if (selectedSems.length === 0) return null;
    return Math.min(...selectedSems);
  }, [semesters, selectedBySubject]);

  const handleConfirmEnrollment = async () => {
    if (!period) return;

    const sectionIds = Object.values(selectedBySubject);
    if (sectionIds.length === 0) {
      notify(
        'error',
        'Selecciona materias',
        'Elige al menos una seccion de uno o mas semestres.',
      );
      return;
    }

    try {
      setSubmitting(true);
      const token = propToken ?? (await getToken());
      const base = API_URL.replace(/\/+$/, '');
      const res = await fetch(`${base}/api/v1/student/enrollments`, {
        method: 'POST',
        headers: {
          ...(token ? { Authorization: `Bearer ${token}` } : {}),
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({ section_ids: sectionIds }),
      });
      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        notify(
          'error',
          'No se pudo inscribir',
          json?.message || 'Revisa los horarios seleccionados.',
        );
        return;
      }

      setModalToast((prev) => ({ ...prev, visible: false }));
      setModalOpen(false);
      onClose?.();
      setAlreadyEnrolled(true);
      setHasNewPeriodPending(false);
      setPeriod(null);
      setSemesters([]);
      setSelectedBySubject({});
      setSemesterFilter('all');
      setSearchQuery('');
      onAvailabilityChange?.(false, null);

      const registeredSem = json?.current_semester ?? lowestSelectedSemester;
      showSuccess(
        'Inscripcion guardada',
        json?.message ||
          (registeredSem
            ? `Semestre ${registeredSem} y materias registrados correctamente.`
            : 'Materias registradas correctamente.'),
      );
      await onEnrolled?.();
    } finally {
      setSubmitting(false);
    }
  };

  const filteredSemesters = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();

    return semesters
      .filter((sem) => semesterFilter === 'all' || sem.semester === semesterFilter)
      .map((sem) => {
        const semesterMatchesQuery =
          q.length > 0 &&
          (sem.label.toLowerCase().includes(q) ||
            String(sem.semester) === q ||
            `semestre ${sem.semester}`.includes(q));

        const subjects = (sem.subjects ?? []).filter((subj) => {
          if (!q || semesterMatchesQuery) return true;
          const haystack = [
            subj.subject_name,
            subj.subject_code ?? '',
            sem.label,
            `semestre ${subj.semester}`,
          ]
            .join(' ')
            .toLowerCase();
          return haystack.includes(q);
        });

        return {
          ...sem,
          subjects,
        };
      })
      .filter((sem) => sem.subjects.length > 0);
  }, [semesters, semesterFilter, searchQuery]);

  const selectedCountBySemester = useMemo(() => {
    const counts: Record<number, number> = {};
    for (const sem of semesters) {
      let c = 0;
      for (const subj of sem.subjects ?? []) {
        if (selectedBySubject[subj.subject_id] !== undefined) {
          c += 1;
        }
      }
      if (c > 0) {
        counts[sem.semester] = c;
      }
    }
    return counts;
  }, [semesters, selectedBySubject]);

  const totalSelected = useMemo(
    () => Object.keys(selectedBySubject).length,
    [selectedBySubject],
  );

  const activeSemestersCount = useMemo(
    () => Object.keys(selectedCountBySemester).length,
    [selectedCountBySemester],
  );

  if (alreadyEnrolled || !hasNewPeriodPending) {
    return null;
  }

  return (
    <>
      {!modalOpen && (
        <Pressable
          onPress={handlePressOpenButton}
          className="absolute bottom-24 right-4 z-30 flex-row items-center gap-2 px-4 py-3 rounded-2xl"
          style={{
            backgroundColor: UnefaColors.gold,
            borderWidth: 1,
            borderColor: UnefaColors.goldLight,
          }}>
          <CalendarPlus size={18} color={UnefaColors.navy} strokeWidth={2.4} />
          <Text className="text-xs font-black" style={{ color: UnefaColors.navy }}>
            Inscribir materias
          </Text>
        </Pressable>
      )}

      <Modal
        visible={modalOpen}
        transparent
        animationType="none"
        onRequestClose={handleCloseModal}>
        <View
          className="flex-1 items-center justify-center px-4 py-6"
          style={{ backgroundColor: 'rgba(6, 21, 42, 0.65)' }}>
          <View
            className="w-full max-w-md max-h-[88%] rounded-3xl overflow-hidden"
            style={{
              backgroundColor: Colors.light.background,
              borderWidth: 1,
              borderColor: Colors.light.borderSubtle,
            }}>
            <View
              className="px-4 py-3.5 flex-row items-center justify-between"
              style={{ backgroundColor: UnefaColors.navy }}>
              <View className="flex-row items-center gap-2 flex-1">
                <BookOpen size={18} color={UnefaColors.gold} />
                <Text
                  className="text-sm font-black"
                  style={{ color: Colors.light.background }}
                  numberOfLines={1}>
                  Oferta academica - {stripEmojis(period?.name ?? 'Cargando...')}
                </Text>
              </View>
              <Pressable
                onPress={handleCloseModal}
                className="w-8 h-8 rounded-full items-center justify-center"
                style={{ backgroundColor: 'rgba(255, 255, 255, 0.14)' }}>
                <X size={16} color={Colors.light.background} />
              </Pressable>
            </View>

            {loading ? (
              <View className="py-10 items-center">
                <ActivityIndicator size="small" color={UnefaColors.navy} />
              </View>
            ) : (
              <ScrollView contentContainerStyle={{ padding: 14, gap: 12 }}>
                <View
                  className="rounded-[18px] p-4 gap-1"
                  style={{
                    backgroundColor: Colors.light.backgroundSecondary,
                    borderWidth: 1,
                    borderColor: Colors.light.borderSubtle,
                  }}>
                  <Text
                    className="text-[10px] font-black tracking-widest uppercase"
                    style={{ color: UnefaColors.blue }}>
                    OFERTA DISPONIBLE - {stripEmojis(period?.name ?? '')}
                  </Text>
                  <Text
                    className="text-base font-black"
                    style={{ color: Colors.light.text }}>
                    Inscripcion de semestre y materias
                  </Text>
                  <Text
                    className="text-xs"
                    style={{ color: Colors.light.textMuted }}>
                    Aun no tienes materias inscritas. Busca por semestre o materia y selecciona secciones.
                  </Text>
                </View>

                <View
                  className="rounded-2xl p-3 gap-2.5"
                  style={{
                    backgroundColor: Colors.light.backgroundCard,
                    borderWidth: 1,
                    borderColor: Colors.light.borderSubtle,
                  }}>
                  <View
                    className="flex-row items-center gap-2 rounded-xl px-3 h-10"
                    style={{
                      backgroundColor: Colors.light.backgroundSecondary,
                      borderWidth: 1,
                      borderColor: Colors.light.borderSubtle,
                    }}>
                    <Search size={15} color={Colors.light.textMuted} />
                    <TextInput
                      value={searchQuery}
                      onChangeText={setSearchQuery}
                      placeholder="Buscar semestre (ej. 1, 2) o materia"
                      placeholderTextColor={Colors.light.textMuted}
                      className="flex-1 text-xs"
                      style={{ color: Colors.light.text }}
                    />
                    {searchQuery.length > 0 ? (
                      <Pressable onPress={() => setSearchQuery('')}>
                        <X size={14} color={Colors.light.textMuted} />
                      </Pressable>
                    ) : null}
                  </View>

                  <ScrollView horizontal showsHorizontalScrollIndicator={false}>
                    <View className="flex-row gap-2">
                      <Pressable
                        onPress={() => setSemesterFilter('all')}
                        className="px-3 py-1.5 rounded-xl"
                        style={{
                          backgroundColor:
                            semesterFilter === 'all'
                              ? UnefaColors.navy
                              : Colors.light.backgroundSecondary,
                          borderWidth: 1,
                          borderColor:
                            semesterFilter === 'all'
                              ? UnefaColors.navy
                              : Colors.light.borderSubtle,
                        }}>
                        <Text
                          className="text-xs font-black"
                          style={{
                            color:
                              semesterFilter === 'all'
                                ? Colors.light.background
                                : Colors.light.textSecondary,
                          }}>
                          Todos
                        </Text>
                      </Pressable>

                      {semesters.map((sem) => {
                        const isSelectedFilter = semesterFilter === sem.semester;
                        const pickedInSem = selectedCountBySemester[sem.semester] ?? 0;
                        return (
                          <Pressable
                            key={sem.semester}
                            onPress={() => setSemesterFilter(sem.semester)}
                            className="px-3 py-1.5 rounded-xl flex-row items-center gap-1.5"
                            style={{
                              backgroundColor: isSelectedFilter
                                ? UnefaColors.blue
                                : Colors.light.backgroundSecondary,
                              borderWidth: 1,
                              borderColor: isSelectedFilter
                                ? UnefaColors.blue
                                : Colors.light.borderSubtle,
                            }}>
                            <Text
                              className="text-xs font-black"
                              style={{
                                color: isSelectedFilter
                                  ? Colors.light.background
                                  : Colors.light.textSecondary,
                              }}>
                              {sem.label}
                            </Text>
                            {pickedInSem > 0 ? (
                              <View
                                className="px-1.5 py-0.5 rounded-full"
                                style={{
                                  backgroundColor: isSelectedFilter
                                    ? 'rgba(255, 255, 255, 0.22)'
                                    : UnefaColors.blueSoft,
                                }}>
                                <Text
                                  className="text-[10px] font-black"
                                  style={{
                                    color: isSelectedFilter
                                      ? Colors.light.background
                                      : UnefaColors.blueDeep,
                                  }}>
                                  {pickedInSem}
                                </Text>
                              </View>
                            ) : null}
                          </Pressable>
                        );
                      })}
                    </View>
                  </ScrollView>
                </View>

                {filteredSemesters.length === 0 ? (
                  <View
                    className="rounded-[18px] p-5 items-center gap-2"
                    style={{
                      backgroundColor: Colors.light.backgroundCard,
                      borderWidth: 1,
                      borderColor: Colors.light.borderSubtle,
                    }}>
                    <Text
                      className="text-xs font-bold text-center"
                      style={{ color: Colors.light.textSecondary }}>
                      No se encontraron materias ni semestres con ese filtro.
                    </Text>
                    <Pressable
                      onPress={() => {
                        setSemesterFilter('all');
                        setSearchQuery('');
                      }}
                      className="px-3 py-1.5 rounded-xl"
                      style={{
                        backgroundColor: Colors.light.backgroundTertiary,
                        borderWidth: 1,
                        borderColor: Colors.light.borderGrid,
                      }}>
                      <Text
                        className="text-xs font-black"
                        style={{ color: Colors.light.text }}>
                        Limpiar filtro
                      </Text>
                    </Pressable>
                  </View>
                ) : (
                  filteredSemesters.map((sem) => (
                    <View
                      key={sem.semester}
                      className="rounded-[18px] p-4 gap-3"
                      style={{
                        backgroundColor: Colors.light.backgroundCard,
                        borderWidth: 1,
                        borderColor: Colors.light.borderSubtle,
                      }}>
                      <View className="flex-row items-center justify-between">
                        <View className="flex-row items-center gap-2">
                          <Calendar size={16} color={UnefaColors.navy} />
                          <Text
                            className="text-sm font-black"
                            style={{ color: Colors.light.text }}>
                            {sem.label}
                          </Text>
                        </View>
                        {selectedCountBySemester[sem.semester] ? (
                          <Text
                            className="text-[11px] font-black"
                            style={{ color: UnefaColors.blue }}>
                            {selectedCountBySemester[sem.semester]} seleccionada
                            {selectedCountBySemester[sem.semester] === 1 ? '' : 's'}
                          </Text>
                        ) : null}
                      </View>

                      {(sem.subjects ?? []).map((subj) => (
                        <View
                          key={subj.subject_id}
                          className="rounded-xl p-3 gap-2"
                          style={{
                            backgroundColor: Colors.light.backgroundSecondary,
                            borderWidth: 1,
                            borderColor: Colors.light.borderSubtle,
                          }}>
                          <Text
                            className="text-[13px] font-black"
                            style={{ color: Colors.light.text }}>
                            {subj.subject_code ? `${subj.subject_code} - ` : ''}
                            {subj.subject_name} (Sem. {subj.semester})
                          </Text>

                          {(subj.sections ?? []).map((sec) => {
                            const isChecked =
                              selectedBySubject[subj.subject_id] === sec.section_id;
                            const scheduleText =
                              Array.isArray(sec.schedule_slots) && sec.schedule_slots.length > 0
                                ? sec.schedule_slots
                                    .map(
                                      (sl) =>
                                        `${formatDaySpanish(sl.day_of_week)} ${sl.start_time.slice(0, 5)}-${sl.end_time.slice(0, 5)}`,
                                    )
                                    .join(' - ')
                                : 'Horario por confirmar';

                            return (
                              <Pressable
                                key={sec.section_id}
                                onPress={() => toggleSection(subj.subject_id, sec.section_id)}
                                className="rounded-xl p-2.5 gap-1"
                                style={{
                                  backgroundColor: isChecked
                                    ? UnefaColors.blueSoft
                                    : Colors.light.background,
                                  borderWidth: 1,
                                  borderColor: isChecked
                                    ? UnefaColors.blue
                                    : Colors.light.borderSubtle,
                                }}>
                                <View className="flex-row items-center justify-between">
                                  <Text
                                    className="text-xs font-black"
                                    style={{ color: Colors.light.text }}>
                                    Seccion {sec.section_name}
                                  </Text>
                                  {isChecked ? (
                                    <CheckSquare size={18} color={UnefaColors.blue} />
                                  ) : (
                                    <Square size={18} color={Colors.light.textMuted} />
                                  )}
                                </View>

                                <View className="flex-row items-center gap-1.5">
                                  <User size={12} color={Colors.light.textSecondary} />
                                  <Text
                                    className="text-[11px] font-semibold"
                                    style={{ color: Colors.light.textSecondary }}>
                                    Profesor: {sec.teacher_name}
                                  </Text>
                                </View>

                                <View className="flex-row items-center gap-1.5">
                                  <Clock size={12} color={UnefaColors.goldDark} />
                                  <Text
                                    className="text-[11px] font-bold"
                                    style={{ color: UnefaColors.goldDark }}>
                                    {scheduleText}
                                  </Text>
                                </View>

                                <View className="flex-row items-center gap-1.5">
                                  <MapPin size={12} color={Colors.light.textSecondary} />
                                  <Text
                                    className="text-[11px]"
                                    style={{ color: Colors.light.textMuted }}>
                                    Aula: {sec.classroom}
                                  </Text>
                                </View>
                              </Pressable>
                            );
                          })}
                        </View>
                      ))}
                    </View>
                  ))
                )}
              </ScrollView>
            )}

            <View
              className="p-4 gap-1.5"
              style={{
                backgroundColor: Colors.light.backgroundSecondary,
                borderTopWidth: 1,
                borderTopColor: Colors.light.backgroundTertiary,
              }}>
              {lowestSelectedSemester !== null ? (
                <Text
                  className="text-[11px] font-bold text-center"
                  style={{ color: UnefaColors.blueDeep }}>
                  Semestre en curso a registrar: Semestre {lowestSelectedSemester}
                  {activeSemestersCount > 1
                    ? ` (con materias de ${activeSemestersCount} semestres)`
                    : ''}
                </Text>
              ) : null}
              <Pressable
                disabled={submitting || totalSelected === 0}
                onPress={handleConfirmEnrollment}
                className="h-12 rounded-xl items-center justify-center"
                style={{
                  backgroundColor: UnefaColors.gold,
                  opacity: submitting || totalSelected === 0 ? 0.55 : 1,
                }}>
                {submitting ? (
                  <ActivityIndicator size="small" color={UnefaColors.navy} />
                ) : (
                  <Text
                    className="text-xs font-black"
                    style={{ color: UnefaColors.navy }}>
                    Confirmar inscripcion ({totalSelected} materia
                    {totalSelected === 1 ? '' : 's'})
                  </Text>
                )}
              </Pressable>
            </View>
          </View>
        </View>

        <ToastBanner
          visible={modalToast.visible}
          tone={modalToast.tone}
          title={stripEmojis(modalToast.title)}
          message={stripEmojis(modalToast.message)}
          onDismiss={() => setModalToast((prev) => ({ ...prev, visible: false }))}
        />
      </Modal>
    </>
  );
});