import React, { useEffect, useRef, useState } from 'react';
import {
  View,
  Text,
  ScrollView,
  TextInput,
  Pressable,
  ActivityIndicator,
} from 'react-native';
import { Image } from 'expo-image';
import { useRouter } from 'expo-router';
import { GraduationCap, Users } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { Header } from '@/components/Header';
import { BottomNav } from '@/components/BottomNav';
import { QrModal } from '@/components/QrModal';
import { SafeAreaView } from 'react-native-safe-area-context';
import { login } from '@/services/auth';
import { useAuth } from '@/context/AuthContext';

export default function LoginScreen() {
  const router = useRouter();
  const { refreshUser } = useAuth();
  const redirectTimeoutRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const [activeTab, setActiveTab] = useState<'estudiante' | 'personal'>('estudiante');
  const [nacionalidad, setNacionalidad] = useState<'V' | 'E'>('V');
  const [cedula, setCedula] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [showForgotNote, setShowForgotNote] = useState(false);

  const [errorMsg, setErrorMsg] = useState('');
  const [successMsg, setSuccessMsg] = useState('');
  const [isLoading, setIsLoading] = useState(false);
  const [qrOpen, setQrOpen] = useState(false);

  useEffect(() => {
    return () => {
      if (redirectTimeoutRef.current) {
        clearTimeout(redirectTimeoutRef.current);
      }
    };
  }, []);

  const clearMessages = () => {
    setErrorMsg('');
    setSuccessMsg('');
  };

  const handleSubmit = async () => {
    clearMessages();

    if (!cedula.trim() || !password.trim()) {
      setErrorMsg('Ingresa tu número de cédula y tu contraseña institucional.');
      return;
    }

    if (!/^\d+$/.test(cedula.trim())) {
      setErrorMsg('El documento de identidad debe contener solo números.');
      return;
    }

    setIsLoading(true);
    const role = activeTab === 'estudiante' ? 'estudiante' : staffRole;

    try {
      const loginInput = `${nacionalidad}${cedula.trim()}`;

      const response = await login({
        login: loginInput,
        password: password.trim(),
        device_name: `unefa-app-${nacionalidad}${cedula.trim()}`,
      });

      await refreshUser();

      setSuccessMsg(response.message);

      if (redirectTimeoutRef.current) {
        clearTimeout(redirectTimeoutRef.current);
      }

      redirectTimeoutRef.current = setTimeout(() => {
        router.replace('/dashboard' as any);
      }, 250);
    } catch (error: any) {
      setErrorMsg(error?.message ?? 'Error al iniciar sesión.');
    } finally {
      setIsLoading(false);
    }
  };

  const selectTab = (tab: 'estudiante' | 'personal') => {
    setActiveTab(tab);
    clearMessages();
  };

  return (
    <SafeAreaView className="flex-1 bg-white">
      <Header subtitle="Portal en línea" showBack={true} />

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
                  2026-I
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
                    Periodo 2026-I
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

            {errorMsg ? (
              <View className="mb-4 rounded-xl border border-red-300 bg-red-100 p-3">
                <Text className="text-[13px] font-bold text-unefa-red">
                  {errorMsg}
                </Text>
              </View>
            ) : null}

            {successMsg ? (
              <View className="mb-4 rounded-xl border border-green-300 bg-green-100 p-3">
                <Text className="text-[13px] font-bold leading-[18px] text-unefa-green">
                  {successMsg}
                </Text>
              </View>
            ) : null}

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
                      clearMessages();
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
                      clearMessages();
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
                    clearMessages();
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
                    clearMessages();
                  }}
                  secureTextEntry={!showPassword}
                  returnKeyType="go"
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
              {isLoading ? (
                <ActivityIndicator color={UnefaColors.navy} size="small" />
              ) : (
                <Text className="text-[15px] font-black text-unefa-navy">
                  Acceder al portal
                </Text>
              )}
            </Pressable>

            <View className="mt-6 gap-2.5 border-t border-slate-300 pt-4">
              <Text className="text-center text-xs font-semibold text-slate-600">
                ¿Todavía no tienes cuenta?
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
      <BottomNav activeTab="portal" onOpenQr={() => setQrOpen(true)} />
      <QrModal visible={qrOpen} onClose={() => setQrOpen(false)} />
    </SafeAreaView>
  );
}
