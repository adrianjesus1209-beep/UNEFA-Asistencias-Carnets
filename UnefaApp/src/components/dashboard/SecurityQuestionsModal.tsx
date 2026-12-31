import React, { useEffect, useMemo, useRef, useState } from 'react';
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
  ShieldCheck,
  Lock,
  X,
  ChevronDown,
  Check,
} from 'lucide-react-native';
import { Colors, UnefaColors } from '@/constants/theme';
import { getToken } from '@/services/tokenStorage';
import { API_URL } from '@/services/api';
import { useAlert } from '@/context/AlertContext';
import { ToastBanner, type ToastTone } from './ToastBanner';

export interface SecurityQuestionItem {
  id: number;
  question_text: string;
}

export interface SavedSecurityAnswer {
  question_id: number;
  question_text: string;
  answer: string;
}

export interface SecurityQuestionsModalProps {
  visible: boolean;
  token?: string | null;
  onCompleted?: (savedAnswers: SavedSecurityAnswer[]) => void | Promise<void>;
  onDismiss?: () => void;
}

type ActiveSelect = 'q1' | 'q2' | null;

const QUESTIONS: SecurityQuestionItem[] = [
  { id: 1, question_text: 'Cual es el nombre de tu primera mascota' },
  { id: 2, question_text: 'Cual es tu ciudad de nacimiento' },
  { id: 3, question_text: 'Cual es el segundo nombre de tu madre' },
  { id: 4, question_text: 'Cual fue tu primer colegio o escuela' },
  { id: 5, question_text: 'Cual es tu comida favorita' },
];

export function SecurityQuestionsModal({
  visible,
  token: propToken,
  onCompleted,
  onDismiss,
}: SecurityQuestionsModalProps) {
  const { showError, showSuccess } = useAlert();
  const [submitting, setSubmitting] = useState(false);

  const [question1Id, setQuestion1Id] = useState<number>(1);
  const [answer1, setAnswer1] = useState('');

  const [question2Id, setQuestion2Id] = useState<number>(2);
  const [answer2, setAnswer2] = useState('');

  const [activeSelect, setActiveSelect] = useState<ActiveSelect>(null);

  const [modalToast, setModalToast] = useState<{
    visible: boolean;
    tone: ToastTone;
    title: string;
    message: string;
  }>({ visible: false, tone: 'error', title: '', message: '' });
  const pendingCompletedRef = useRef<SavedSecurityAnswer[] | null>(null);

  const notifyModal = (
    tone: ToastTone,
    title: string,
    message: string,
    saved?: SavedSecurityAnswer[],
  ) => {
    pendingCompletedRef.current = saved ?? null;
    setModalToast({ visible: true, tone, title, message });
    if (tone === 'success') {
      showSuccess(title, message);
    } else {
      showError(title, message);
    }
  };

  useEffect(() => {
    if (visible) {
      setQuestion1Id(1);
      setQuestion2Id(2);
      setAnswer1('');
      setAnswer2('');
      setActiveSelect(null);
    } else {
      setActiveSelect(null);
      setModalToast((prev) => ({ ...prev, visible: false }));
      pendingCompletedRef.current = null;
    }
  }, [visible]);

  const optionsForQ1 = useMemo(
    () => QUESTIONS.filter((q) => q.id !== question2Id),
    [question2Id],
  );

  const optionsForQ2 = useMemo(
    () => QUESTIONS.filter((q) => q.id !== question1Id),
    [question1Id],
  );

  const selectedQ1 = useMemo(
    () => QUESTIONS.find((q) => q.id === question1Id) ?? QUESTIONS[0],
    [question1Id],
  );

  const selectedQ2 = useMemo(
    () =>
      QUESTIONS.find((q) => q.id === question2Id && q.id !== question1Id) ??
      optionsForQ2[0] ??
      QUESTIONS[1],
    [question2Id, question1Id, optionsForQ2],
  );

  useEffect(() => {
    if (question1Id === question2Id) {
      const replacement = QUESTIONS.find((q) => q.id !== question1Id);
      if (replacement) {
        setQuestion2Id(replacement.id);
      }
    }
  }, [question1Id, question2Id]);

  const canSubmit = useMemo(() => {
    return (
      !submitting &&
      question1Id !== question2Id &&
      answer1.trim().length >= 2 &&
      answer2.trim().length >= 2
    );
  }, [submitting, question1Id, question2Id, answer1, answer2]);

  const handleSelectQuestion = (questionId: number) => {
    if (activeSelect === 'q1') {
      setQuestion1Id(questionId);
      if (question2Id === questionId) {
        const nextQ2 = QUESTIONS.find((q) => q.id !== questionId);
        if (nextQ2) setQuestion2Id(nextQ2.id);
      }
    } else if (activeSelect === 'q2') {
      setQuestion2Id(questionId);
    }
    setActiveSelect(null);
  };

  const handleSave = async () => {
    if (question1Id === question2Id) {
      notifyModal(
        'error',
        'Preguntas repetidas',
        'Selecciona 2 preguntas de seguridad diferentes.',
      );
      return;
    }
    if (answer1.trim().length < 2 || answer2.trim().length < 2) {
      notifyModal(
        'error',
        'Respuestas incompletas',
        'Escribe ambas respuestas para continuar.',
      );
      return;
    }

    const payloadAnswers: SavedSecurityAnswer[] = [
      {
        question_id: question1Id,
        question_text: selectedQ1?.question_text ?? '',
        answer: answer1.trim(),
      },
      {
        question_id: question2Id,
        question_text: selectedQ2?.question_text ?? '',
        answer: answer2.trim(),
      },
    ];

    try {
      setSubmitting(true);
      const token = propToken ?? (await getToken());
      const base = API_URL.replace(/\/+$/, '');

      if (!token || !base) {
        notifyModal(
          'error',
          'Sesion no disponible',
          'No se encontro un token de autenticacion o la URL de la API para guardar en el servidor.',
        );
        return;
      }

      const response = await fetch(`${base}/api/v1/security-questions`, {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${token}`,
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({
          answers: payloadAnswers.map((item) => ({
            question_id: item.question_id,
            answer: item.answer,
          })),
        }),
      });

      let data: { ok?: boolean; message?: string } | null = null;
      try {
        data = await response.json();
      } catch {
        data = null;
      }

      if (!response.ok || data?.ok === false) {
        notifyModal(
          'error',
          'No se pudo guardar',
          data?.message ??
            `Error del servidor (${response.status}) al guardar las preguntas de seguridad.`,
        );
        return;
      }

      notifyModal(
        'success',
        'Seguridad configurada',
        data?.message ?? 'Tus 2 preguntas de seguridad quedaron registradas.',
        payloadAnswers,
      );
    } catch (error) {
      const msg =
        error instanceof Error
          ? error.message
          : 'Error de red al comunicarse con el servidor.';
      notifyModal('error', 'Error de conexion', msg);
    } finally {
      setSubmitting(false);
    }
  };

  const pickerOptions = activeSelect === 'q1' ? optionsForQ1 : optionsForQ2;
  const activeSelectedId = activeSelect === 'q1' ? question1Id : question2Id;
  const pickerTitle =
    activeSelect === 'q1'
      ? 'Elegir primera pregunta'
      : 'Elegir segunda pregunta';

  return (
    <Modal
      visible={visible}
      transparent
      animationType="none"
      onRequestClose={() => {
        if (activeSelect) {
          setActiveSelect(null);
        } else {
          onDismiss?.();
        }
      }}>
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
              <Lock size={18} color={UnefaColors.gold} />
              <Text
                className="text-sm font-black"
                style={{ color: Colors.light.background }}
                numberOfLines={1}>
                Seguridad de cuenta - 2 preguntas
              </Text>
            </View>
            {onDismiss ? (
              <Pressable
                onPress={onDismiss}
                className="w-8 h-8 rounded-full items-center justify-center"
                style={{ backgroundColor: 'rgba(255, 255, 255, 0.14)' }}>
                <X size={16} color={Colors.light.background} />
              </Pressable>
            ) : null}
          </View>

          <ScrollView contentContainerStyle={{ padding: 14, gap: 12 }}>
            <View
              className="rounded-[18px] p-4 gap-1"
              style={{
                backgroundColor: Colors.light.backgroundSecondary,
                borderWidth: 1,
                borderColor: Colors.light.borderSubtle,
              }}>
              <View className="flex-row items-center gap-1.5">
                <ShieldCheck size={15} color={UnefaColors.blue} />
                <Text
                  className="text-[10px] font-black tracking-widest uppercase"
                  style={{ color: UnefaColors.blue }}>
                  CONFIGURACION INICIAL - 2 PREGUNTAS MAXIMO
                </Text>
              </View>
              <Text
                className="text-base font-black"
                style={{ color: Colors.light.text }}>
                Registra tus preguntas de seguridad
              </Text>
              <Text
                className="text-xs"
                style={{ color: Colors.light.textMuted }}>
                Abre cada selector para elegir 2 preguntas distintas y escribe sus respuestas.
              </Text>
            </View>

            <View
              className="rounded-[18px] p-4 gap-2.5"
              style={{
                backgroundColor: Colors.light.backgroundCard,
                borderWidth: 1,
                borderColor: Colors.light.borderSubtle,
              }}>
              <Text
                className="text-xs font-black"
                style={{ color: Colors.light.text }}>
                1. Primera pregunta de seguridad
              </Text>
              <Pressable
                onPress={() => setActiveSelect('q1')}
                className="min-h-[46px] px-3.5 py-2.5 rounded-xl flex-row items-center justify-between gap-2"
                style={{
                  backgroundColor: Colors.light.backgroundSecondary,
                  borderWidth: 1,
                  borderColor: Colors.light.borderGrid,
                }}>
                <Text
                  className="text-xs font-bold flex-1"
                  style={{ color: Colors.light.text }}
                  numberOfLines={2}>
                  {selectedQ1?.question_text}
                </Text>
                <ChevronDown size={18} color={UnefaColors.navy} />
              </Pressable>
              <TextInput
                value={answer1}
                onChangeText={setAnswer1}
                placeholder="Escribe tu respuesta 1"
                placeholderTextColor={Colors.light.textMuted}
                className="h-11 px-3.5 rounded-xl text-xs"
                style={{
                  backgroundColor: Colors.light.background,
                  borderWidth: 1,
                  borderColor: Colors.light.borderSubtle,
                  color: Colors.light.text,
                }}
              />
            </View>

            <View
              className="rounded-[18px] p-4 gap-2.5"
              style={{
                backgroundColor: Colors.light.backgroundCard,
                borderWidth: 1,
                borderColor: Colors.light.borderSubtle,
              }}>
              <Text
                className="text-xs font-black"
                style={{ color: Colors.light.text }}>
                2. Segunda pregunta de seguridad
              </Text>
              <Pressable
                onPress={() => setActiveSelect('q2')}
                className="min-h-[46px] px-3.5 py-2.5 rounded-xl flex-row items-center justify-between gap-2"
                style={{
                  backgroundColor: Colors.light.backgroundSecondary,
                  borderWidth: 1,
                  borderColor: Colors.light.borderGrid,
                }}>
                <Text
                  className="text-xs font-bold flex-1"
                  style={{ color: Colors.light.text }}
                  numberOfLines={2}>
                  {selectedQ2?.question_text}
                </Text>
                <ChevronDown size={18} color={UnefaColors.navy} />
              </Pressable>
              <TextInput
                value={answer2}
                onChangeText={setAnswer2}
                placeholder="Escribe tu respuesta 2"
                placeholderTextColor={Colors.light.textMuted}
                className="h-11 px-3.5 rounded-xl text-xs"
                style={{
                  backgroundColor: Colors.light.background,
                  borderWidth: 1,
                  borderColor: Colors.light.borderSubtle,
                  color: Colors.light.text,
                }}
              />
            </View>
          </ScrollView>

          <View
            className="p-4"
            style={{
              backgroundColor: Colors.light.backgroundSecondary,
              borderTopWidth: 1,
              borderTopColor: Colors.light.backgroundTertiary,
            }}>
            <Pressable
              disabled={!canSubmit}
              onPress={handleSave}
              className="h-12 rounded-xl items-center justify-center"
              style={{
                backgroundColor: UnefaColors.gold,
                opacity: canSubmit ? 1 : 0.55,
              }}>
              {submitting ? (
                <ActivityIndicator size="small" color={UnefaColors.navy} />
              ) : (
                <Text
                  className="text-xs font-black"
                  style={{ color: UnefaColors.navy }}>
                  Guardar 2 preguntas de seguridad
                </Text>
              )}
            </Pressable>
          </View>
        </View>

        {activeSelect ? (
          <View
            className="absolute inset-0 items-center justify-center px-4"
            style={{ backgroundColor: 'rgba(6, 21, 42, 0.55)' }}>
            <View
              className="w-full max-w-sm rounded-3xl overflow-hidden"
              style={{
                backgroundColor: Colors.light.background,
                borderWidth: 1,
                borderColor: Colors.light.borderSubtle,
              }}>
              <View
                className="px-4 py-3 flex-row items-center justify-between"
                style={{ backgroundColor: UnefaColors.navy }}>
                <Text
                  className="text-xs font-black"
                  style={{ color: Colors.light.background }}>
                  {pickerTitle}
                </Text>
                <Pressable
                  onPress={() => setActiveSelect(null)}
                  className="w-7 h-7 rounded-full items-center justify-center"
                  style={{ backgroundColor: 'rgba(255, 255, 255, 0.14)' }}>
                  <X size={15} color={Colors.light.background} />
                </Pressable>
              </View>

              <View className="p-3 gap-2">
                {pickerOptions.map((q) => {
                  const isCurrent = activeSelectedId === q.id;
                  return (
                    <Pressable
                      key={`${activeSelect}-${q.id}`}
                      onPress={() => handleSelectQuestion(q.id)}
                      className="px-3.5 py-3 rounded-xl flex-row items-center justify-between gap-2"
                      style={{
                        backgroundColor: isCurrent
                          ? UnefaColors.blueSoft
                          : Colors.light.backgroundSecondary,
                        borderWidth: 1,
                        borderColor: isCurrent
                          ? UnefaColors.blue
                          : Colors.light.borderSubtle,
                      }}>
                      <Text
                        className="text-xs flex-1"
                        style={{
                          fontWeight: isCurrent ? '900' : '600',
                          color: isCurrent
                            ? UnefaColors.blueDeep
                            : Colors.light.text,
                        }}>
                        {q.question_text}
                      </Text>
                      {isCurrent ? (
                        <Check size={16} color={UnefaColors.blue} />
                      ) : null}
                    </Pressable>
                  );
                })}
              </View>
            </View>
          </View>
        ) : null}
      </View>

      <ToastBanner
        visible={modalToast.visible}
        tone={modalToast.tone}
        title={modalToast.title}
        message={modalToast.message}
        onDismiss={() => setModalToast((prev) => ({ ...prev, visible: false }))}
        onAfterDismiss={() => {
          const saved = pendingCompletedRef.current;
          pendingCompletedRef.current = null;
          if (saved) {
            void onCompleted?.(saved);
          }
        }}
      />
    </Modal>
  );
}

export default SecurityQuestionsModal;