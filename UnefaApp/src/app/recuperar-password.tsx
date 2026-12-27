import React, { useEffect, useMemo, useRef, useState } from 'react';
import {
  View,
  Text,
  ScrollView,
  TextInput,
  Pressable,
  ActivityIndicator,
  Modal,
  Animated,
} from 'react-native';
import { Image } from 'expo-image';
import { useRouter } from 'expo-router';
import { SafeAreaView, useSafeAreaInsets } from 'react-native-safe-area-context';
import * as Clipboard from 'expo-clipboard';
import {
  ShieldCheck,
  KeyRound,
  Lock,
  Search,
  AlertTriangle,
  ArrowLeft,
  Eye,
  EyeOff,
  X,
  CheckCircle2,
  XCircle,
  Copy,
  Check,
  HelpCircle,
  UserCheck,
  Clock,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { Header } from '@/components/Header';
import { BottomNav } from '@/components/BottomNav';
import { QrModal } from '@/components/QrModal';
import { API_URL } from '@/services/api';

interface SecurityQuestionPrompt {
  question_id: number;
  question_text: string;
}

interface CheckCedulaResponse {
  ok?: boolean;
  exists?: boolean;
  user_id?: number;
  id_type?: 'V' | 'E';
  id_number?: string;
  full_name?: string;
  roles?: string[];
  role?: string;
  is_director?: boolean;
  has_security_questions?: boolean;
  questions?: SecurityQuestionPrompt[];
  message?: string;
}

type Purpose = 'password' | 'director_code';
type ToastTone = 'error' | 'success';

interface ToastBannerState {
  visible: boolean;
  tone: ToastTone;
  title: string;
  message: string;
  onDismiss?: () => void;
}

const FALLBACK_QUESTIONS: SecurityQuestionPrompt[] = [
  { question_id: 1, question_text: 'Cual es el nombre de tu primera mascota?' },
  { question_id: 2, question_text: 'Cual es tu ciudad de nacimiento?' },
];

const BASE_API_URL = API_URL.replace(/\/+$/, '');

function detectDirectorRole(data: CheckCedulaResponse | null): boolean {
  if (!data) return false;
  if (data.is_director === true) return true;

  const candidates: string[] = [];
  if (Array.isArray(data.roles)) {
    for (const r of data.roles) {
      if (typeof r === 'string') {
        candidates.push(r);
      } else if (r && typeof r === 'object') {
        const obj = r as Record<string, unknown>;
        if (typeof obj.role_name === 'string') candidates.push(obj.role_name);
        if (typeof obj.name === 'string') candidates.push(obj.name);
      }
    }
  }
  if (typeof data.role === 'string') {
    candidates.push(data.role);
  }

  return candidates.some((entry) => {
    const low = entry.toLowerCase().trim();
    return low.includes('director') || low.includes('super admin');
  });
}

export default function RecuperarPasswordScreen() {
  const router = useRouter();
  const insets = useSafeAreaInsets();

  const [nacionalidad, setNacionalidad] = useState<'V' | 'E'>('V');
  const [cedula, setCedula] = useState('');

  const [checkingCedula, setCheckingCedula] = useState(false);
  const [submitting, setSubmitting] = useState(false);

  const [verifiedName, setVerifiedName] = useState<string>('');
  const [isDirector, setIsDirector] = useState<boolean>(false);
  const [noQuestionsAccount, setNoQuestionsAccount] = useState(false);
  const [questions, setQuestions] = useState<SecurityQuestionPrompt[]>([]);

  const [purpose, setPurpose] = useState<Purpose>('password');
  const [directorChoiceModalVisible, setDirectorChoiceModalVisible] = useState(false);

  const [questionsModalVisible, setQuestionsModalVisible] = useState(false);
  const [answer1, setAnswer1] = useState('');
  const [answer2, setAnswer2] = useState('');

  const [passwordModalVisible, setPasswordModalVisible] = useState(false);
  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showPasswords, setShowPasswords] = useState(false);

  const [directorCodeModalVisible, setDirectorCodeModalVisible] = useState(false);
  const [recoveredDirectorCode, setRecoveredDirectorCode] = useState<string | null>(null);
  const [recoveredExpiresAt, setRecoveredExpiresAt] = useState<string | null>(null);
  const [copiedCode, setCopiedCode] = useState(false);

  const [toast, setToast] = useState<ToastBannerState>({
    visible: false,
    tone: 'error',
    title: '',
    message: '',
  });

  const toastAnim = useRef(new Animated.Value(0)).current;
  const toastTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const [qrOpen, setQrOpen] = useState(false);

  const formattedCedula = `${nacionalidad}-${cedula.trim()}`;

  const clearToastTimer = () => {
    if (toastTimerRef.current) {
      clearTimeout(toastTimerRef.current);
      toastTimerRef.current = null;
    }
  };

  const showToast = (
    tone: ToastTone,
    title: string,
    message: string,
    onDismiss?: () => void,
    durationMs = 3400,
  ) => {
    clearToastTimer();
    setToast({
      visible: true,
      tone,
      title,
      message,
      onDismiss,
    });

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

  const dismissToast = () => {
    clearToastTimer();
    const callback = toast.onDismiss;
    Animated.timing(toastAnim, {
      toValue: 0,
      duration: 180,
      useNativeDriver: true,
    }).start(({ finished }) => {
      if (finished) {
        setToast((prev) => ({ ...prev, visible: false, onDismiss: undefined }));
        if (callback) {
          callback();
        }
      }
    });
  };

  useEffect(() => {
    return () => {
      clearToastTimer();
    };
  }, []);

  const resetVerificationState = () => {
    setVerifiedName('');
    setIsDirector(false);
    setNoQuestionsAccount(false);
    setQuestions([]);
    setAnswer1('');
    setAnswer2('');
    setNewPassword('');
    setConfirmPassword('');
    setRecoveredDirectorCode(null);
    setRecoveredExpiresAt(null);
    setCopiedCode(false);
    setDirectorChoiceModalVisible(false);
    setQuestionsModalVisible(false);
    setPasswordModalVisible(false);
    setDirectorCodeModalVisible(false);
  };

  const activeQuestions = useMemo(
    () => (questions.length >= 2 ? questions.slice(0, 2) : FALLBACK_QUESTIONS),
    [questions],
  );

  const buildAnswersPayload = () => {
    const q1 = activeQuestions[0] ?? FALLBACK_QUESTIONS[0];
    const q2 = activeQuestions[1] ?? FALLBACK_QUESTIONS[1];

    return [
      { question_id: q1.question_id, answer: answer1.trim() },
      { question_id: q2.question_id, answer: answer2.trim() },
    ];
  };

  const openQuestionsForPurpose = (targetPurpose: Purpose) => {
    setPurpose(targetPurpose);
    setAnswer1('');
    setAnswer2('');
    setNewPassword('');
    setConfirmPassword('');
    setRecoveredDirectorCode(null);
    setRecoveredExpiresAt(null);
    setCopiedCode(false);
    setDirectorChoiceModalVisible(false);
    setPasswordModalVisible(false);
    setDirectorCodeModalVisible(false);
    setQuestionsModalVisible(true);
  };

  const handleCheckCedula = async () => {
    const cleanCedula = cedula.trim();
    if (!cleanCedula) {
      showToast('error', 'Cedula requerida', 'Ingresa el numero de cedula para verificar tu cuenta.');
      return;
    }
    if (!/^\d+$/.test(cleanCedula)) {
      showToast('error', 'Cedula invalida', 'El numero de cedula debe contener solo digitos.');
      return;
    }

    setCheckingCedula(true);
    resetVerificationState();

    try {
      const res = await fetch(`${BASE_API_URL}/api/v1/auth/recovery/check-cedula`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({
          id_type: nacionalidad,
          id_number: cleanCedula,
          cedula: `${nacionalidad}-${cleanCedula}`,
        }),
      });

      const data: CheckCedulaResponse | null = await res.json().catch(() => null);

      if (!res.ok || !data?.exists) {
        showToast(
          'error',
          'Cedula no registrada',
          data?.message || `La cedula ${nacionalidad}-${cleanCedula} no esta registrada.`,
        );
        return;
      }

      const directorFlag = detectDirectorRole(data);
      setVerifiedName(data.full_name || 'Usuario registrado');
      setIsDirector(directorFlag);

      if (!data.has_security_questions) {
        setNoQuestionsAccount(true);
        showToast(
          'error',
          'Sin preguntas de seguridad',
          data.message ||
            'Esta cedula esta registrada, pero no tiene preguntas de seguridad configuradas.',
        );
        return;
      }

      const loadedQuestions =
        Array.isArray(data.questions) && data.questions.length >= 2
          ? data.questions.slice(0, 2)
          : FALLBACK_QUESTIONS;

      setQuestions(loadedQuestions);

      if (directorFlag) {
        setDirectorChoiceModalVisible(true);
      } else {
        openQuestionsForPurpose('password');
      }
    } catch {
      showToast(
        'error',
        'Error de conexion',
        'No se pudo validar la cedula con el servidor. Verifica tu conexion.',
      );
    } finally {
      setCheckingCedula(false);
    }
  };

  const handleVerifySecurityQuestions = async () => {
    if (answer1.trim().length < 1 || answer2.trim().length < 1) {
      showToast('error', 'Respuestas requeridas', 'Responde ambas preguntas de seguridad.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await fetch(`${BASE_API_URL}/api/v1/auth/recovery/verify-questions`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({
          id_type: nacionalidad,
          id_number: cedula.trim(),
          cedula: `${nacionalidad}-${cedula.trim()}`,
          answers: buildAnswersPayload(),
        }),
      });

      const data = await res.json().catch(() => null);
      if (!res.ok || data?.ok === false) {
        showToast(
          'error',
          'Verificacion fallida',
          data?.message || 'Una o ambas respuestas de seguridad son incorrectas.',
        );
        return;
      }

      setQuestionsModalVisible(false);

      if (purpose === 'director_code') {
        setRecoveredDirectorCode(null);
        setRecoveredExpiresAt(null);
        setCopiedCode(false);
        setDirectorCodeModalVisible(true);
        showToast(
          'success',
          'Preguntas verificadas',
          'Respuestas correctas. Ya puedes generar tu codigo de acceso.',
        );
      } else {
        setNewPassword('');
        setConfirmPassword('');
        setShowPasswords(false);
        setPasswordModalVisible(true);
        showToast(
          'success',
          'Preguntas verificadas',
          'Respuestas correctas. Ingresa tu nueva contrasena.',
        );
      }
    } catch {
      showToast(
        'error',
        'Error de conexion',
        'No se pudo comprobar tus preguntas de seguridad.',
      );
    } finally {
      setSubmitting(false);
    }
  };

  const handleSubmitPasswordRecovery = async () => {
    if (newPassword.length < 8) {
      showToast('error', 'Contrasena corta', 'La nueva contrasena debe tener al menos 8 caracteres.');
      return;
    }
    if (newPassword !== confirmPassword) {
      showToast('error', 'No coinciden', 'La nueva contrasena y su confirmacion deben ser iguales.');
      return;
    }

    setSubmitting(true);
    try {
      const res = await fetch(`${BASE_API_URL}/api/v1/auth/recovery/reset-password`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({
          id_type: nacionalidad,
          id_number: cedula.trim(),
          cedula: `${nacionalidad}-${cedula.trim()}`,
          answers: buildAnswersPayload(),
          password: newPassword,
          password_confirmation: confirmPassword,
        }),
      });

      const data = await res.json().catch(() => null);
      if (!res.ok || data?.ok === false) {
        showToast(
          'error',
          'No se pudo recuperar',
          data?.message || 'No se pudo actualizar la contrasena.',
        );
        return;
      }

      setPasswordModalVisible(false);
      showToast(
        'success',
        'Contrasena actualizada',
        data?.message || 'Tu contrasena ha sido restablecida correctamente.',
        () => router.replace('/login' as any),
      );
    } catch {
      showToast('error', 'Error de conexion', 'No se pudo completar el cambio de contrasena.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleGenerateDirectorCode = async () => {
    setSubmitting(true);
    setRecoveredDirectorCode(null);
    setRecoveredExpiresAt(null);
    setCopiedCode(false);

    try {
      const res = await fetch(`${BASE_API_URL}/api/v1/auth/recovery/director-code`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({
          id_type: nacionalidad,
          id_number: cedula.trim(),
          cedula: `${nacionalidad}-${cedula.trim()}`,
          answers: buildAnswersPayload(),
        }),
      });

      const data = await res.json().catch(() => null);
      if (!res.ok || data?.ok === false || !data?.access_code) {
        showToast(
          'error',
          'Verificacion fallida',
          data?.message || 'No se pudo generar el codigo de acceso del Director.',
        );
        return;
      }

      const codeText = String(data.access_code);
      setRecoveredDirectorCode(codeText);
      setRecoveredExpiresAt(data?.expires_at ? String(data.expires_at) : null);
      showToast(
        'success',
        'Codigo generado',
        data?.message || `Codigo de acceso generado: ${codeText}`,
      );
    } catch {
      showToast('error', 'Error de conexion', 'No se pudo recuperar el codigo de acceso.');
    } finally {
      setSubmitting(false);
    }
  };

  const handleCopyDirectorCode = async () => {
    if (!recoveredDirectorCode) return;
    await Clipboard.setStringAsync(recoveredDirectorCode);
    setCopiedCode(true);
    showToast(
      'success',
      'Codigo copiado',
      `El codigo ${recoveredDirectorCode} se copio al portapapeles.`,
    );
  };

  const handleDoneDirectorCode = () => {
    clearToastTimer();
    setToast((prev) => ({ ...prev, visible: false, onDismiss: undefined }));
    setDirectorCodeModalVisible(false);
    router.replace('/login' as any);
  };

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
          zIndex: 9999,
          elevation: 9999,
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
              ? 'border-red-600 bg-red-600'
              : 'border-emerald-600 bg-emerald-600'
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
    <SafeAreaView className="flex-1 bg-white">
      <Header subtitle="Recuperar acceso" showBack={true} />

      <ScrollView
        className="flex-1"
        contentContainerClassName="items-center pb-10"
        showsVerticalScrollIndicator={false}
        keyboardShouldPersistTaps="handled">
        <View className="w-full max-w-[480px] px-4 pt-4">
          <View
            className="mb-4 rounded-[18px] border p-[18px]"
            style={{
              backgroundColor: UnefaColors.blueDeep,
              borderColor: UnefaColors.blue,
            }}>
            <View className="flex-row items-center justify-between">
              <View className="flex-row items-center gap-3 flex-1">
                <View className="h-[42px] w-[42px] items-center justify-center rounded-[13px] bg-white">
                  <Image
                    source={require('@/assets/images/unefa-logo.png')}
                    className="h-[34px] w-[34px]"
                    contentFit="contain"
                    accessibilityLabel="Logo de la UNEFA"
                  />
                </View>
                <View className="flex-1">
                  <Text className="mb-[3px] text-[10px] font-semibold tracking-[1px] text-white/75">
                    SEGURIDAD Y ACCESO
                  </Text>
                  <Text className="text-[17px] font-black text-white" numberOfLines={1}>
                    Recuperar acceso
                  </Text>
                </View>
              </View>
              <View
                className="rounded-full px-2.5 py-1.5"
                style={{ backgroundColor: UnefaColors.gold }}>
                <ShieldCheck size={16} color={UnefaColors.navy} />
              </View>
            </View>
            <Text className="mt-3.5 text-xs leading-[18px] text-white/80">
              Verifica tu cedula para responder tus preguntas de seguridad y recuperar tu contrasena o codigo de acceso.
            </Text>
          </View>

          <View className="mb-5 rounded-[22px] border border-slate-200 bg-white p-5 shadow-lg">
            <Text className="mb-1 text-[22px] font-black text-neutral-950">
              Validacion de cedula
            </Text>
            <Text className="mb-4 text-[13px] leading-[18px] text-slate-600">
              Ingresa tu documento de identidad para continuar.
            </Text>

            <View className="mb-4">
              <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">
                Documento de identidad
              </Text>
              <View className="flex-row gap-2">
                <View className="flex-row rounded-xl bg-slate-100 p-[3px]">
                  <Pressable
                    className="items-center justify-center rounded-[10px] px-3 py-2.5"
                    style={nacionalidad === 'V' ? { backgroundColor: UnefaColors.blue } : undefined}
                    onPress={() => {
                      setNacionalidad('V');
                      resetVerificationState();
                    }}>
                    <Text
                      className={`text-[13px] font-extrabold ${
                        nacionalidad === 'V' ? 'text-white' : 'text-slate-500'
                      }`}>
                      V-
                    </Text>
                  </Pressable>
                  <Pressable
                    className="items-center justify-center rounded-[10px] px-3 py-2.5"
                    style={nacionalidad === 'E' ? { backgroundColor: UnefaColors.blue } : undefined}
                    onPress={() => {
                      setNacionalidad('E');
                      resetVerificationState();
                    }}>
                    <Text
                      className={`text-[13px] font-extrabold ${
                        nacionalidad === 'E' ? 'text-white' : 'text-slate-500'
                      }`}>
                      E-
                    </Text>
                  </Pressable>
                </View>

                <TextInput
                  className="h-12 flex-1 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-neutral-950"
                  value={cedula}
                  onChangeText={(val) => {
                    setCedula(val.replace(/\D/g, ''));
                    if (verifiedName || noQuestionsAccount) {
                      resetVerificationState();
                    }
                  }}
                  keyboardType="numeric"
                  maxLength={12}
                  returnKeyType="search"
                  onSubmitEditing={handleCheckCedula}
                  placeholder="Ej. 28123456"
                  placeholderTextColor="#94a3b8"
                />
              </View>
            </View>

            <Pressable
              className="flex-row items-center justify-center gap-2 rounded-[14px] py-3.5"
              style={{ backgroundColor: UnefaColors.blue }}
              onPress={handleCheckCedula}
              disabled={checkingCedula}>
              {checkingCedula ? (
                <ActivityIndicator color="#ffffff" size="small" />
              ) : (
                <>
                  <Search size={17} color="#ffffff" />
                  <Text className="text-xs font-black text-white">
                    Validar cedula
                  </Text>
                </>
              )}
            </Pressable>

            {noQuestionsAccount && (
              <View className="mt-4 rounded-2xl border border-amber-300 bg-amber-50 p-3.5 gap-1.5">
                <View className="flex-row items-center gap-2">
                  <AlertTriangle size={17} color={UnefaColors.navy} />
                  <Text className="text-xs font-black text-amber-950 flex-1">
                    Sin preguntas de seguridad ({formattedCedula})
                  </Text>
                </View>
                <Text className="text-xs leading-[17px] text-amber-900">
                  {verifiedName} no tiene preguntas de seguridad activas. Contacta a Control de Estudios.
                </Text>
              </View>
            )}

            <Pressable
              className="mt-5 flex-row items-center justify-center gap-1.5 rounded-[14px] border border-slate-300 py-3"
              onPress={() => router.replace('/login' as any)}>
              <ArrowLeft size={15} color={UnefaColors.navy} />
              <Text className="text-xs font-bold" style={{ color: UnefaColors.navy }}>
                Volver a iniciar sesion
              </Text>
            </Pressable>
          </View>
        </View>
      </ScrollView>

      {/* Modal opciones Director */}
      <Modal
        visible={directorChoiceModalVisible && isDirector}
        transparent
        animationType="fade"
        onRequestClose={() => setDirectorChoiceModalVisible(false)}>
        <View className="flex-1 items-center justify-center bg-black/60 px-4">
          <View
            className="w-full max-w-md rounded-3xl bg-white border overflow-hidden"
            style={{ borderColor: UnefaColors.blue }}>
            <View
              className="px-4 py-3.5 flex-row items-center justify-between"
              style={{ backgroundColor: UnefaColors.blueDeep }}>
              <View className="flex-row items-center gap-2 flex-1">
                <UserCheck size={17} color={UnefaColors.gold} />
                <Text className="text-sm font-black text-white">
                  Recuperacion · {formattedCedula}
                </Text>
              </View>
              <Pressable
                onPress={() => setDirectorChoiceModalVisible(false)}
                className="w-8 h-8 rounded-full bg-white/15 items-center justify-center">
                <X size={16} color="#ffffff" />
              </Pressable>
            </View>

            <View className="p-4 gap-3">
              <Text className="text-xs leading-[18px] text-slate-600">
                Cuenta de Director verificada ({verifiedName}). Selecciona que deseas recuperar:
              </Text>

              <Pressable
                className="flex-row items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5"
                onPress={() => openQuestionsForPurpose('password')}>
                <View
                  className="h-9 w-9 items-center justify-center rounded-xl"
                  style={{ backgroundColor: UnefaColors.blue }}>
                  <Lock size={17} color="#ffffff" />
                </View>
                <View className="flex-1">
                  <Text className="text-xs font-black" style={{ color: UnefaColors.navy }}>
                    Recuperar / cambiar contrasena
                  </Text>
                  <Text className="text-[11px] text-slate-500">
                    Comprueba tus preguntas y define una nueva clave.
                  </Text>
                </View>
              </Pressable>

              <Pressable
                className="flex-row items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5"
                onPress={() => openQuestionsForPurpose('director_code')}>
                <View
                  className="h-9 w-9 items-center justify-center rounded-xl"
                  style={{ backgroundColor: UnefaColors.gold }}>
                  <KeyRound size={17} color={UnefaColors.navy} />
                </View>
                <View className="flex-1">
                  <Text className="text-xs font-black" style={{ color: UnefaColors.navy }}>
                    Recuperar codigo de acceso
                  </Text>
                  <Text className="text-[11px] text-slate-600">
                    Comprueba tus preguntas para generar un nuevo codigo de Director.
                  </Text>
                </View>
              </Pressable>
            </View>
          </View>
        </View>
        {renderToastBanner()}
      </Modal>

      {/* Modal 1: Preguntas de seguridad */}
      <Modal
        visible={questionsModalVisible}
        transparent
        animationType="fade"
        onRequestClose={() => setQuestionsModalVisible(false)}>
        <View className="flex-1 items-center justify-center bg-black/60 px-4">
          <View
            className="w-full max-w-md rounded-3xl bg-white border overflow-hidden"
            style={{ borderColor: UnefaColors.blue }}>
            <View
              className="px-4 py-3.5 flex-row items-center justify-between"
              style={{ backgroundColor: UnefaColors.blueDeep }}>
              <View className="flex-row items-center gap-2 flex-1">
                <HelpCircle size={17} color={UnefaColors.gold} />
                <Text className="text-sm font-black text-white">
                  Preguntas de seguridad
                </Text>
              </View>
              <Pressable
                onPress={() => setQuestionsModalVisible(false)}
                className="w-8 h-8 rounded-full bg-white/15 items-center justify-center">
                <X size={16} color="#ffffff" />
              </Pressable>
            </View>

            <View className="p-4 gap-3.5">
              <View className="gap-1.5">
                <Text className="text-xs font-bold" style={{ color: UnefaColors.navy }}>
                  1. {activeQuestions[0].question_text}
                </Text>
                <TextInput
                  className="h-11 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-xs text-slate-950"
                  value={answer1}
                  onChangeText={setAnswer1}
                  placeholder="Escribe tu respuesta..."
                  placeholderTextColor="#94a3b8"
                />
              </View>

              <View className="gap-1.5">
                <Text className="text-xs font-bold" style={{ color: UnefaColors.navy }}>
                  2. {activeQuestions[1].question_text}
                </Text>
                <TextInput
                  className="h-11 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-xs text-slate-950"
                  value={answer2}
                  onChangeText={setAnswer2}
                  placeholder="Escribe tu respuesta..."
                  placeholderTextColor="#94a3b8"
                />
              </View>

              <Pressable
                className="mt-1 flex-row items-center justify-center gap-2 rounded-[14px] py-3.5"
                style={{ backgroundColor: UnefaColors.gold }}
                onPress={handleVerifySecurityQuestions}
                disabled={submitting}>
                {submitting ? (
                  <ActivityIndicator color={UnefaColors.navy} size="small" />
                ) : (
                  <>
                    <ShieldCheck size={16} color={UnefaColors.navy} />
                    <Text className="text-xs font-black" style={{ color: UnefaColors.navy }}>
                      Comprobar preguntas
                    </Text>
                  </>
                )}
              </Pressable>
            </View>
          </View>
        </View>
        {renderToastBanner()}
      </Modal>

      {/* Modal 2: Cambiar clave */}
      <Modal
        visible={passwordModalVisible}
        transparent
        animationType="fade"
        onRequestClose={() => setPasswordModalVisible(false)}>
        <View className="flex-1 items-center justify-center bg-black/60 px-4">
          <View
            className="w-full max-w-md rounded-3xl bg-white border overflow-hidden"
            style={{ borderColor: UnefaColors.blue }}>
            <View
              className="px-4 py-3.5 flex-row items-center justify-between"
              style={{ backgroundColor: UnefaColors.blueDeep }}>
              <View className="flex-row items-center gap-2 flex-1">
                <Lock size={17} color={UnefaColors.gold} />
                <Text className="text-sm font-black text-white">
                  Cambiar contrasena
                </Text>
              </View>
              <Pressable
                onPress={() => setPasswordModalVisible(false)}
                className="w-8 h-8 rounded-full bg-white/15 items-center justify-center">
                <X size={16} color="#ffffff" />
              </Pressable>
            </View>

            <View className="p-4 gap-3.5">
              <View className="gap-1.5">
                <View className="flex-row items-center justify-between">
                  <Text className="text-xs font-bold" style={{ color: UnefaColors.navy }}>
                    Nueva contrasena
                  </Text>
                  <Pressable
                    className="flex-row items-center gap-1"
                    onPress={() => setShowPasswords((prev) => !prev)}>
                    {showPasswords ? (
                      <EyeOff size={14} color={UnefaColors.blue} />
                    ) : (
                      <Eye size={14} color={UnefaColors.blue} />
                    )}
                    <Text className="text-[11px] font-bold" style={{ color: UnefaColors.blue }}>
                      {showPasswords ? 'Ocultar' : 'Mostrar'}
                    </Text>
                  </Pressable>
                </View>
                <TextInput
                  className="h-11 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-xs text-slate-950"
                  value={newPassword}
                  onChangeText={setNewPassword}
                  secureTextEntry={!showPasswords}
                  placeholder="Minimo 8 caracteres"
                  placeholderTextColor="#94a3b8"
                />
              </View>

              <View className="gap-1.5">
                <Text className="text-xs font-bold" style={{ color: UnefaColors.navy }}>
                  Confirmar nueva contrasena
                </Text>
                <TextInput
                  className="h-11 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-xs text-slate-950"
                  value={confirmPassword}
                  onChangeText={setConfirmPassword}
                  secureTextEntry={!showPasswords}
                  placeholder="Repite la nueva contrasena"
                  placeholderTextColor="#94a3b8"
                />
              </View>

              <Pressable
                className="mt-1 flex-row items-center justify-center gap-2 rounded-[14px] py-3.5"
                style={{ backgroundColor: UnefaColors.gold }}
                onPress={handleSubmitPasswordRecovery}
                disabled={submitting}>
                {submitting ? (
                  <ActivityIndicator color={UnefaColors.navy} size="small" />
                ) : (
                  <>
                    <Check size={16} color={UnefaColors.navy} />
                    <Text className="text-xs font-black" style={{ color: UnefaColors.navy }}>
                      Guardar nueva contrasena
                    </Text>
                  </>
                )}
              </Pressable>
            </View>
          </View>
        </View>
        {renderToastBanner()}
      </Modal>

      {/* Modal 3: Codigo de acceso del Director */}
      <Modal
        visible={directorCodeModalVisible}
        transparent
        animationType="fade"
        onRequestClose={() => setDirectorCodeModalVisible(false)}>
        <View className="flex-1 items-center justify-center bg-black/60 px-4">
          <View
            className="w-full max-w-md rounded-3xl bg-white border overflow-hidden"
            style={{ borderColor: UnefaColors.blue }}>
            <View
              className="px-4 py-3.5 flex-row items-center justify-between"
              style={{ backgroundColor: UnefaColors.blueDeep }}>
              <View className="flex-row items-center gap-2 flex-1">
                <KeyRound size={17} color={UnefaColors.gold} />
                <Text className="text-sm font-black text-white">
                  Codigo de acceso · Director
                </Text>
              </View>
              <Pressable
                onPress={() => setDirectorCodeModalVisible(false)}
                className="w-8 h-8 rounded-full bg-white/15 items-center justify-center">
                <X size={16} color="#ffffff" />
              </Pressable>
            </View>

            <View className="p-4 gap-3.5">
              {!recoveredDirectorCode ? (
                <>
                  <Text className="text-xs leading-[18px] text-slate-600">
                    Preguntas comprobadas. Genera tu codigo de acceso de Director.
                  </Text>

                  <Pressable
                    className="flex-row items-center justify-center gap-2 rounded-[14px] py-3.5"
                    style={{ backgroundColor: UnefaColors.gold }}
                    onPress={handleGenerateDirectorCode}
                    disabled={submitting}>
                    {submitting ? (
                      <ActivityIndicator color={UnefaColors.navy} size="small" />
                    ) : (
                      <>
                        <KeyRound size={16} color={UnefaColors.navy} />
                        <Text className="text-xs font-black" style={{ color: UnefaColors.navy }}>
                          Generar codigo de acceso
                        </Text>
                      </>
                    )}
                  </Pressable>
                </>
              ) : (
                <View className="gap-3.5">
                  <View
                    className="rounded-2xl border p-4 gap-1.5"
                    style={{
                      backgroundColor: '#f8fafc',
                      borderColor: UnefaColors.blue,
                    }}>
                    <View className="flex-row items-center gap-1.5">
                      <KeyRound size={14} color={UnefaColors.blue} />
                      <Text
                        className="text-[11px] font-black uppercase tracking-wider"
                        style={{ color: UnefaColors.blue }}>
                        Codigo generado
                      </Text>
                    </View>
                    <Text
                      className="text-2xl font-black tracking-widest"
                      style={{ color: UnefaColors.navy }}>
                      {recoveredDirectorCode}
                    </Text>
                    {recoveredExpiresAt ? (
                      <View className="flex-row items-center gap-1.5 mt-1">
                        <Clock size={12} color="#475569" />
                        <Text className="text-[11px] text-slate-600">
                          Vigente hasta: {recoveredExpiresAt}
                        </Text>
                      </View>
                    ) : null}
                  </View>

                  <View className="flex-row gap-2.5">
                    <Pressable
                      className="flex-1 flex-row items-center justify-center gap-2 rounded-[14px] border py-3.5"
                      style={{
                        backgroundColor: '#ffffff',
                        borderColor: UnefaColors.blue,
                      }}
                      onPress={handleCopyDirectorCode}>
                      {copiedCode ? (
                        <Check size={16} color={UnefaColors.blue} />
                      ) : (
                        <Copy size={16} color={UnefaColors.blue} />
                      )}
                      <Text
                        className="text-xs font-black"
                        style={{ color: UnefaColors.blue }}>
                        {copiedCode ? 'Copiado' : 'Copiar'}
                      </Text>
                    </Pressable>

                    <Pressable
                      className="flex-1 flex-row items-center justify-center gap-1.5 rounded-[14px] py-3.5"
                      style={{ backgroundColor: UnefaColors.gold }}
                      onPress={handleDoneDirectorCode}>
                      <Check size={16} color={UnefaColors.navy} />
                      <Text
                        className="text-xs font-black"
                        style={{ color: UnefaColors.navy }}>
                        Listo
                      </Text>
                    </Pressable>
                  </View>
                </View>
              )}
            </View>
          </View>
        </View>
        {renderToastBanner()}
      </Modal>

      {!(
        (directorChoiceModalVisible && isDirector) ||
        questionsModalVisible ||
        passwordModalVisible ||
        directorCodeModalVisible
      ) && renderToastBanner()}

      <BottomNav activeTab="portal" onOpenQr={() => setQrOpen(true)} />
    </SafeAreaView>
  );
}