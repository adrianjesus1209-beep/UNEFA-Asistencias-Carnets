import React, { useEffect, useRef, useState } from 'react';
import {
  View,
  Text,
  ScrollView,
  TextInput,
  Pressable,
  ActivityIndicator,
  Modal,
} from 'react-native';
import { Image } from 'expo-image';
import { useRouter } from 'expo-router';
import { AlertCircle, CheckCircle2, Users, X } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { Header } from '@/components/Header';
import { BottomNav } from '@/components/BottomNav';
import { QrModal } from '@/components/QrModal';
import { SafeAreaView } from 'react-native-safe-area-context';
import { getActiveAcademicPeriod, login } from '@/services/auth';
import { useAuth } from '@/context/AuthContext';

type FloatingBannerState = {
  visible: boolean;
  type: 'error' | 'success';
  title: string;
  message: string;
};

const BANNER_AUTO_DISMISS_MS = 4500;

export default function LoginScreen() {
  const router = useRouter();
  const { refreshUser } = useAuth();
  const redirectTimeoutRef = useRef<ReturnType<typeof setTimeout> | null>(null);
  const bannerTimeoutRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const [activeTab, setActiveTab] = useState<'estudiante' | 'personal'>('estudiante');
  const [nacionalidad, setNacionalidad] = useState<'V' | 'E'>('V');
  const [cedula, setCedula] = useState('');
  const [password, setPassword] = useState('');
  const [directorCode, setDirectorCode] = useState('');
  const [directorModalVisible, setDirectorModalVisible] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [showForgotNote, setShowForgotNote] = useState(false);
  const [currentPeriod, setCurrentPeriod] = useState<string>('En curso');

  const [banner, setBanner] = useState<FloatingBannerState>({
    visible: false,
    type: 'error',
    title: '',
    message: '',
  });
  const [isLoading, setIsLoading] = useState(false);
  const [qrOpen, setQrOpen] = useState(false);

  const dismissBanner = () => {
    if (bannerTimeoutRef.current) {
      clearTimeout(bannerTimeoutRef.current);
      bannerTimeoutRef.current = null;
    }
    setBanner((prev) => ({ ...prev, visible: false }));
  };

  const showFloatingBanner = (
    type: 'error' | 'success',
    title: string,
    message: string,
  ) => {
    if (bannerTimeoutRef.current) {
      clearTimeout(bannerTimeoutRef.current);
    }
    setBanner({
      visible: true,
      type,
      title,
      message,
    });
    bannerTimeoutRef.current = setTimeout(() => {
      setBanner((prev) => ({ ...prev, visible: false }));
    }, BANNER_AUTO_DISMISS_MS);
  };

  useEffect(() => {
    let isMounted = true;

    getActiveAcademicPeriod().then((periodName) => {
      if (isMounted && periodName) {
        setCurrentPeriod(periodName);
      }
    });

    return () => {
      isMounted = false;
      if (redirectTimeoutRef.current) {
        clearTimeout(redirectTimeoutRef.current);
      }
      if (bannerTimeoutRef.current) {
        clearTimeout(bannerTimeoutRef.current);
      }
    };
  }, []);

  const resetDirectorChallenge = () => {
    setDirectorModalVisible(false);
    setDirectorCode('');
  };

  const performLogin = async (overrideDirectorCode?: string) => {
    if (!cedula.trim() || !password.trim()) {
      showFloatingBanner(
        'error',
        'Datos incompletos',
        'Ingresa tu número de cédula y tu contraseña institucional.',
      );
      return;
    }

    if (!/^\d+$/.test(cedula.trim())) {
      showFloatingBanner(
        'error',
        'Cédula inválida',
        'El documento de identidad debe contener solo números.',
      );
      return;
    }

    const codeToSend = (
      overrideDirectorCode !== undefined ? overrideDirectorCode : directorCode
    )
      .trim()
      .toUpperCase();

    if (directorModalVisible && overrideDirectorCode !== undefined && !codeToSend) {
      showFloatingBanner(
        'error',
        'Código requerido',
        'Ingresa el código de acceso exclusivo del Director para continuar.',
      );
      return;
    }

    setIsLoading(true);

    try {
      const loginInput = `${nacionalidad}${cedula.trim()}`;

      const response = await login({
        login: loginInput,
        password: password.trim(),
        device_name: `unefa-app-${nacionalidad}${cedula.trim()}`,
        ...(codeToSend ? { director_code: codeToSend } : {}),
      });

      setDirectorModalVisible(false);
      await refreshUser();

      showFloatingBanner(
        'success',
        'Acceso concedido',
        response.message || 'Inicio de sesión exitoso.',
      );

      if (redirectTimeoutRef.current) {
        clearTimeout(redirectTimeoutRef.current);
      }

      redirectTimeoutRef.current = setTimeout(() => {
        dismissBanner();
        router.replace('/dashboard' as any);
      }, 900);
    } catch (error: any) {
      const msg = String(error?.message ?? 'Error al iniciar sesión.');
      const normalizedMsg = msg.toLowerCase();

      if (
        normalizedMsg.includes('director') ||
        normalizedMsg.includes('código') ||
        normalizedMsg.includes('codigo')
      ) {
        if (normalizedMsg.includes('vencido')) {
          setDirectorCode('');
        }
        setDirectorModalVisible(true);
      }

      showFloatingBanner('error', 'Aviso de acceso', msg);
    } finally {
      setIsLoading(false);
    }
  };

  const handleSubmit = async () => {
    await performLogin(directorModalVisible ? directorCode : undefined);
  };

  const handleConfirmDirectorCode = async () => {
    await performLogin(directorCode);
  };

  const selectTab = (tab: 'estudiante' | 'personal') => {
    setActiveTab(tab);
    resetDirectorChallenge();
  };

  const isSuccessBanner = banner.type === 'success';

  return (
    <SafeAreaView className="flex-1 bg-white">
      <Header subtitle="Portal en línea" showBack={true} />

      {/* Mensaje emergente flotante no modal de error o éxito */}
      {banner.visible ? (
        <View
          pointerEvents="box-none"
          className="absolute left-0 right-0 top-16 z-40 items-center px-4">
          <View
            className="w-full max-w-[460px] flex-row items-start gap-3 rounded-2xl border p-3.5 shadow-lg"
            style={{
              backgroundColor: isSuccessBanner ? UnefaColors.greenSoft : '#fef2f2',
              borderColor: isSuccessBanner ? UnefaColors.green : UnefaColors.red,
            }}>
            <View className="mt-0.5">
              {isSuccessBanner ? (
                <CheckCircle2 size={20} color={UnefaColors.green} />
              ) : (
                <AlertCircle size={20} color={UnefaColors.red} />
              )}
            </View>

            <View className="flex-1">
              <Text
                className="text-xs font-black"
                style={{
                  color: isSuccessBanner ? UnefaColors.green : UnefaColors.red,
                }}>
                {banner.title}
              </Text>
              <Text className="mt-0.5 text-xs font-semibold leading-[17px] text-neutral-950">
                {banner.message}
              </Text>
            </View>

            <Pressable
              onPress={dismissBanner}
              hitSlop={8}
              className="p-0.5"
              accessibilityLabel="Cerrar mensaje">
              <X
                size={16}
                color={isSuccessBanner ? UnefaColors.green : UnefaColors.red}
              />
            </Pressable>
          </View>
        </View>
      ) : null}

      <ScrollView
        className="flex-1"
        contentContainerClassName="items-center pb-10"
        showsVerticalScrollIndicator={false}
        keyboardShouldPersistTaps="handled">
        <View className="w-full max-w-[480px] px-4 pt-4">
          <View className="mb-4 rounded-[18px] border border-unefa-blue bg-unefa-blueDeep p-[18px]">
            <View className="flex-row items-center justify-between">
              <View className="flex-row items-center gap-3">
                <View className="h-[42px] w-[42px] items-center justify-center rounded-[13px] bg-white">
                  <Image
                    source={require('@/assets/images/unefa-logo.png')}
                    className="h-[34px] w-[34px]"
                    contentFit="contain"
                    accessibilityLabel="Logo de la UNEFA"
                  />
                </View>
                <View>
                  <Text className="mb-[3px] text-[10px] font-semibold tracking-[1px] text-white/75">
                    PORTAL ACADÉMICO
                  </Text>
                  <Text className="text-[17px] font-black text-white">
                    Portal en línea
                  </Text>
                </View>
              </View>
              <View className="rounded-full bg-unefa-gold px-2.5 py-1.5">
                <Text className="text-[11px] font-black text-unefa-navy">
                  {currentPeriod}
                </Text>
              </View>
            </View>
            <Text className="mt-3.5 text-xs leading-[18px] text-white/80">
              Acceso seguro para estudiantes y personal UNEFA.
            </Text>
          </View>

          <View className="mb-5 rounded-[22px] border border-slate-200 bg-white p-5 shadow-lg">
            <View className="mb-5">
              <View className="mb-3 flex-row gap-2">
                <View className="rounded-lg bg-[rgba(4,15,217,0.1)] px-2.5 py-1">
                  <Text className="text-[11px] font-extrabold text-unefa-blue">
                    Portal / Acceso
                  </Text>
                </View>
                <View className="rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1">
                  <Text className="text-[11px] font-bold text-slate-600">
                    Periodo {currentPeriod}
                  </Text>
                </View>
              </View>

              <Text className="mb-1.5 text-[26px] font-black text-neutral-950">
                Iniciar sesión
              </Text>
              <Text className="text-[13px] leading-[18px] text-slate-600">
                Selecciona tu tipo de usuario para continuar con el acceso.
              </Text>
            </View>

            <View className="mb-5 flex-row rounded-xl bg-slate-100 p-1">
              <Pressable
                className={`flex-1 flex-row items-center justify-center gap-1.5 rounded-[10px] py-3 ${
                  activeTab === 'personal' ? 'bg-unefa-blue' : ''
                }`}
                onPress={() => selectTab('personal')}
                accessibilityRole="tab"
                accessibilityState={{ selected: activeTab === 'personal' }}>
                <Users
                  size={17}
                  color={activeTab === 'personal' ? '#1941c6' : '#475569'}
                />
                <Text
                  className={`text-xs font-extrabold ${
                    activeTab === 'personal' ? 'text-white' : 'text-slate-600'
                  }`}>
                  Acceso para los usuarios
                </Text>
              </Pressable>
            </View>

            <Text className="mb-4 text-[13px] leading-[18px] text-slate-600">
              {activeTab === 'estudiante'
                ? 'Ingresa con tu documento de identidad y clave institucional de estudiante.'
                : 'Ingresa con tu documento de identidad y clave institucional del personal.'}
            </Text>

            <View className="mb-[18px]">
              <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">
                Documento de identidad
              </Text>
              <View className="flex-row gap-2">
                <View className="flex-row rounded-xl bg-slate-100 p-[3px]">
                  <Pressable
                    className={`items-center justify-center rounded-[10px] px-3 py-2.5 ${
                      nacionalidad === 'V' ? 'bg-unefa-blue' : ''
                    }`}
                    onPress={() => {
                      setNacionalidad('V');
                      resetDirectorChallenge();
                    }}>
                    <Text
                      className={`text-[13px] font-extrabold ${
                        nacionalidad === 'V' ? 'text-white' : 'text-slate-500'
                      }`}>
                      V-
                    </Text>
                  </Pressable>
                  <Pressable
                    className={`items-center justify-center rounded-[10px] px-3 py-2.5 ${
                      nacionalidad === 'E' ? 'bg-unefa-blue' : ''
                    }`}
                    onPress={() => {
                      setNacionalidad('E');
                      resetDirectorChallenge();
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
                    resetDirectorChallenge();
                  }}
                  keyboardType="numeric"
                  maxLength={12}
                  returnKeyType="next"
                  accessibilityLabel="Número de cédula"
                  placeholder="Ej. 28123456"
                  placeholderTextColor="#94a3b8"
                />
              </View>
            </View>

            <View className="mb-[18px]">
              <View className="mb-1.5 flex-row items-center justify-between">
                <Text className="text-[13px] font-bold text-neutral-950">
                  Contraseña institucional
                </Text>
                <Pressable onPress={() => setShowForgotNote((prev) => !prev)}>
                  <Text className="text-xs font-bold text-unefa-blue">
                    ¿La olvidaste?
                  </Text>
                </Pressable>
              </View>

              <View className="relative justify-center">
                <TextInput
                  className="h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-neutral-950"
                  value={password}
                  onChangeText={(val) => {
                    setPassword(val);
                    resetDirectorChallenge();
                  }}
                  secureTextEntry={!showPassword}
                  returnKeyType="go"
                  onSubmitEditing={handleSubmit}
                  accessibilityLabel="Contraseña institucional"
                  placeholder="••••••••••••"
                  placeholderTextColor="#94a3b8"
                />
                <Pressable
                  className="absolute right-3 px-2 py-1"
                  onPress={() => setShowPassword((prev) => !prev)}>
                  <Text className="text-xs font-bold text-unefa-blue">
                    {showPassword ? 'Ocultar' : 'Mostrar'}
                  </Text>
                </Pressable>
              </View>

              {showForgotNote && (
                <Text className="mt-1.5 text-[11px] italic leading-4 text-unefa-goldDark">
                  Contacta al departamento de Control de Estudios de tu núcleo
                  para el restablecimiento de la clave institucional.
                </Text>
              )}
            </View>

            <Pressable
              className="mt-1.5 flex-row items-center justify-center gap-2 rounded-[14px] bg-unefa-gold py-4 shadow-md"
              onPress={handleSubmit}
              disabled={isLoading}
              accessibilityRole="button">
              {isLoading && !directorModalVisible ? (
                <ActivityIndicator color={UnefaColors.navy} size="small" />
              ) : (
                <Text className="text-[15px] font-black text-unefa-navy">
                  Acceder al portal
                </Text>
              )}
            </Pressable>

            <Text className="mt-5 text-center text-[11px] leading-4 text-slate-500">
              Conexión segura con el servidor de la UNEFA.{'\n'}
              Uso exclusivo para la comunidad universitaria autorizada.
            </Text>
          </View>

          <View className="rounded-[18px] border border-slate-200 bg-white p-[18px]">
            <Text className="mb-1.5 text-xs font-extrabold text-unefa-blue">
              ¿Necesitas ayuda?
            </Text>
            <Text className="mb-2.5 text-xs leading-[18px] text-slate-600">
              Si no recuerdas tu clave o tu usuario no está activo, acude a la
              Unidad de Control de Estudios de tu núcleo.
            </Text>
            <Pressable onPress={() => router.push('/landing')}>
              <Text className="text-[13px] font-extrabold text-unefa-blue">
                Volver a la landing
              </Text>
            </Pressable>
          </View>
        </View>
      </ScrollView>

      {/* Mensaje emergente para ingresar el código del Director */}
      <Modal
        visible={directorModalVisible}
        transparent={true}
        animationType="fade"
        onRequestClose={() => {
          if (!isLoading) setDirectorModalVisible(false);
        }}>
        <View className="flex-1 items-center justify-center bg-black/55 px-5">
          <View className="w-full max-w-[400px] rounded-[22px] border border-slate-200 bg-white p-5 shadow-xl">
            <Text className="mb-1 text-lg font-black text-unefa-blue">
              Código de acceso del Director
            </Text>
            <Text className="mb-4 text-xs leading-[18px] text-slate-600">
              Se detectó una cuenta con rol de Director. Ingresa el código de
              acceso para iniciar sesión.
            </Text>

            <TextInput
              className="mb-4 h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm font-bold tracking-widest text-neutral-950"
              value={directorCode}
              onChangeText={(val) => setDirectorCode(val.toUpperCase())}
              autoCapitalize="characters"
              autoCorrect={false}
              maxLength={20}
              returnKeyType="go"
              onSubmitEditing={handleConfirmDirectorCode}
              accessibilityLabel="Código de acceso del Director"
              placeholder="Ej. BCQFE0"
              placeholderTextColor="#94a3b8"
            />

            <View className="flex-row gap-2.5">
              <Pressable
                className="flex-1 items-center justify-center rounded-xl border border-slate-300 py-3"
                onPress={() => setDirectorModalVisible(false)}
                disabled={isLoading}>
                <Text className="text-xs font-bold text-slate-700">
                  Cancelar
                </Text>
              </Pressable>

              <Pressable
                className="flex-1 flex-row items-center justify-center rounded-xl bg-unefa-gold py-3"
                onPress={handleConfirmDirectorCode}
                disabled={isLoading}>
                {isLoading ? (
                  <ActivityIndicator color={UnefaColors.navy} size="small" />
                ) : (
                  <Text className="text-xs font-black text-unefa-navy">
                    Verificar y acceder
                  </Text>
                )}
              </Pressable>
            </View>
          </View>
        </View>
      </Modal>

      <BottomNav activeTab="portal" onOpenQr={() => setQrOpen(true)} />
      <QrModal visible={qrOpen} onClose={() => setQrOpen(false)} />
    </SafeAreaView>
  );
}
