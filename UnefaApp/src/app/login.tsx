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
import { Users } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { Header } from '@/components/Header';
import { BottomNav } from '@/components/BottomNav';
import { QrModal } from '@/components/QrModal';
import { SafeAreaView } from 'react-native-safe-area-context';
import { getActiveAcademicPeriod, login } from '@/services/auth';
import { useAuth } from '@/context/AuthContext';
import { useAlert } from '@/context/AlertContext';

export default function LoginScreen() {
  const router = useRouter();
  const { refreshUser } = useAuth();
  const { showError, showSuccess } = useAlert();
  const redirectTimeoutRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const [activeTab, setActiveTab] = useState<'estudiante' | 'personal'>('estudiante');
  const [nacionalidad, setNacionalidad] = useState<'V' | 'E'>('V');
  const [cedula, setCedula] = useState('');
  const [password, setPassword] = useState('');
  const [directorCode, setDirectorCode] = useState('');
  const [directorModalVisible, setDirectorModalVisible] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [currentPeriod, setCurrentPeriod] = useState<string>('En curso');

  const [isLoading, setIsLoading] = useState(false);
  const [qrOpen, setQrOpen] = useState(false);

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
    };
  }, []);

  const resetDirectorChallenge = () => {
    setDirectorModalVisible(false);
    setDirectorCode('');
  };

  const performLogin = async (overrideDirectorCode?: string) => {
    if (!cedula.trim() || !password.trim()) {
      showError(
        'Datos incompletos',
        'Ingresa tu numero de cedula y tu contrasena institucional.',
      );
      return;
    }

    if (!/^\d+$/.test(cedula.trim())) {
      showError(
        'Cedula invalida',
        'El documento de identidad debe contener solo numeros.',
      );
      return;
    }

    const codeToSend = (
      overrideDirectorCode !== undefined ? overrideDirectorCode : directorCode
    )
      .trim()
      .toUpperCase();

    if (directorModalVisible && overrideDirectorCode !== undefined && !codeToSend) {
      showError(
        'Codigo requerido',
        'Ingresa el codigo de acceso exclusivo del Director para continuar.',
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

      showSuccess(
        'Acceso concedido',
        response.message || 'Inicio de sesion exitoso.',
      );

      if (redirectTimeoutRef.current) {
        clearTimeout(redirectTimeoutRef.current);
      }

      redirectTimeoutRef.current = setTimeout(() => {
        router.replace('/dashboard' as any);
      }, 900);
    } catch (error: any) {
      const msg = String(error?.message ?? 'Error al iniciar sesion.');
      const normalizedMsg = msg.toLowerCase();

      if (
        normalizedMsg.includes('director') ||
        normalizedMsg.includes('codigo') ||
        normalizedMsg.includes('código')
      ) {
        if (normalizedMsg.includes('vencido')) {
          setDirectorCode('');
        }
        setDirectorModalVisible(true);
      }

      showError('Error de acceso', msg);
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

  return (
    <SafeAreaView className="flex-1 bg-white">
      <Header subtitle="Portal en linea" showBack={true} />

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
                    PORTAL ACADEMICO
                  </Text>
                  <Text className="text-[17px] font-black text-white">
                    Portal en linea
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
                Iniciar sesion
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
                  color={activeTab === 'personal' ? '#ffffff' : '#475569'}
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
                  accessibilityLabel="Numero de cedula"
                  placeholder="Ej. 28123456"
                  placeholderTextColor="#94a3b8"
                />
              </View>
            </View>

            <View className="mb-[18px]">
              <View className="mb-1.5 flex-row items-center justify-between">
                <Text className="text-[13px] font-bold text-neutral-950">
                  Contrasena institucional
                </Text>
                <Pressable onPress={() => router.push('/recuperar-password' as any)}>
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
                  accessibilityLabel="Contrasena institucional"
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

            <View className="mt-6 gap-2.5 border-t border-slate-300 pt-4">
              <Text className="text-center text-xs font-semibold text-slate-600">
                ¿Todavia no tienes cuenta?
              </Text>
              <Pressable
                className="flex-row items-center justify-center rounded-[14px] border border-slate-300 py-3.5"
                onPress={() => router.push('/registro')}>
                <Text className="text-[13px] font-bold text-neutral-950">
                  Crear cuenta UNEFA
                </Text>
              </Pressable>
            </View>

            <Text className="mt-5 text-center text-[11px] leading-4 text-slate-500">
              Conexion segura con el servidor de la UNEFA.{'\n'}
              Uso exclusivo para la comunidad universitaria autorizada.
            </Text>
          </View>

          <View className="rounded-[18px] border border-slate-200 bg-white p-[18px]">
            <Text className="mb-1.5 text-xs font-extrabold text-unefa-blue">
              ¿Necesitas ayuda?
            </Text>
            <Text className="mb-2.5 text-xs leading-[18px] text-slate-600">
              Si no recuerdas tu clave o tu usuario no esta activo, acude a la
              Unidad de Control de Estudios de tu nucleo.
            </Text>
            <Pressable onPress={() => router.push('/landing')}>
              <Text className="text-[13px] font-extrabold text-unefa-blue">
                Volver a la landing
              </Text>
            </Pressable>
          </View>
        </View>
      </ScrollView>

      <Modal
        visible={directorModalVisible}
        transparent={true}
        animationType="fade"
        onRequestClose={() => {
          if (!isLoading) setDirectorModalVisible(false);
        }}>
        <View
          className="flex-1 items-center justify-center px-5"
          style={{ backgroundColor: 'rgba(6, 21, 42, 0.55)' }}>
          <View className="w-full max-w-[400px] rounded-[22px] border border-slate-200 bg-white p-5 shadow-xl">
            <Text
              className="mb-1 text-lg font-black"
              style={{ color: UnefaColors.blue }}>
              Codigo de acceso del Director
            </Text>
            <Text className="mb-4 text-xs leading-[18px] text-slate-600">
              Se detecto una cuenta con rol de Director. Ingresa el codigo de
              acceso para iniciar sesion.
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
              accessibilityLabel="Codigo de acceso del Director"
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
                className="flex-1 flex-row items-center justify-center rounded-xl py-3"
                style={{ backgroundColor: UnefaColors.gold }}
                onPress={handleConfirmDirectorCode}
                disabled={isLoading}>
                {isLoading ? (
                  <ActivityIndicator color={UnefaColors.navy} size="small" />
                ) : (
                  <Text
                    className="text-xs font-black"
                    style={{ color: UnefaColors.navy }}>
                    Verificar y acceder
                  </Text>
                )}
              </Pressable>
            </View>
          </View>
        </View>
      </Modal>

      <BottomNav activeTab="portal" onOpenQr={() => setQrOpen(true)} />
    </SafeAreaView>
  );
}