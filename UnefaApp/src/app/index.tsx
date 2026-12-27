/** Pantalla inicial: animación UNEFA y, al terminar, pide huella o PIN del teléfono para desbloquear la sesión. */
import { useCallback, useEffect, useRef, useState } from 'react';
import { ActivityIndicator, Pressable, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { Redirect } from 'expo-router';
import * as LocalAuthentication from 'expo-local-authentication';
import { Fingerprint, LogOut, Lock } from 'lucide-react-native';
import { useAuth } from '@/context/AuthContext';
import { useAlert } from '@/context/AlertContext';
import { UnefaColors } from '@/constants/theme';
import { StartupSplashAnimation } from '@/components/StartupSplashAnimation';

function getUserDisplayName(user: any): string {
  const fullName = [user?.profile?.first_name, user?.profile?.last_name]
    .map((part) => (typeof part === 'string' ? part.trim() : ''))
    .filter(Boolean)
    .join(' ');

  if (fullName) return fullName;
  if (typeof user?.username === 'string' && user.username.trim()) {
    return user.username.trim();
  }
  return 'usuario';
}

export default function IndexScreen() {
  const {
    user,
    isLoading,
    isBiometricLocked,
    unlockWithBiometrics,
    prepareBiometricLockAfterSplash,
    refreshUser,
    logout,
  } = useAuth();

  const { showWarning } = useAlert();
  const [splashFinished, setSplashFinished] = useState(false);
  const [syncingAfterUnlock, setSyncingAfterUnlock] = useState(false);
  const [hasBiometricHardware, setHasBiometricHardware] = useState<boolean>(false);
  const autoPromptedOnProtectedScreen = useRef(false);

  const navyColor = (UnefaColors as any)?.navy ?? '#0A2463';
  const goldColor = (UnefaColors as any)?.gold ?? (UnefaColors as any)?.amber ?? '#F59E0B';

  // Detectar si el teléfono tiene hardware biométrico + huella enrolada
  useEffect(() => {
    (async () => {
      try {
        const hasHardware = await LocalAuthentication.hasHardwareAsync();
        const isEnrolled = await LocalAuthentication.isEnrolledAsync();
        setHasBiometricHardware(Boolean(hasHardware && isEnrolled));
      } catch {
        setHasBiometricHardware(false);
      }
    })();
  }, []);

  const handleUnlock = useCallback(async () => {
    setSyncingAfterUnlock(true);
    try {
      const unlocked = await unlockWithBiometrics();
      if (unlocked && typeof refreshUser === 'function') {
        try {
          await refreshUser({ force: true });
        } catch {
          showWarning(
            'Sin conexión al actualizar',
            'Se desbloqueó la sesión, pero no se pudieron refrescar los datos al instante.',
          );
        }
      }
    } finally {
      setSyncingAfterUnlock(false);
    }
  }, [unlockWithBiometrics, refreshUser, showWarning]);

  // Al terminar el splash: refrescar usuario y activar bloqueo (huella o PIN del teléfono)
  const handleSplashFinish = async () => {
    if (typeof refreshUser === 'function') {
      try {
        await refreshUser({ force: true });
      } catch {
        showWarning(
          'Sin conexión al actualizar',
          'No se pudieron refrescar los datos al instante. Se usarán los datos en caché.',
        );
      }
    }
    if (typeof prepareBiometricLockAfterSplash === 'function') {
      await prepareBiometricLockAfterSplash();
    }
    setSplashFinished(true);
  };

  // Dispara la autenticación (huella o PIN del teléfono) al mostrar "Sesión protegida"
  useEffect(() => {
    if (!splashFinished || isLoading || !user || !isBiometricLocked) {
      return;
    }

    if (autoPromptedOnProtectedScreen.current) {
      return;
    }

    autoPromptedOnProtectedScreen.current = true;
    handleUnlock();
  }, [splashFinished, isLoading, user, isBiometricLocked, handleUnlock]);

  // 1. Animación inicial
  if (!splashFinished) {
    return <StartupSplashAnimation onFinish={handleSplashFinish} />;
  }

  // 2. Espera mientras carga la sesión o sincroniza
  if (isLoading || syncingAfterUnlock) {
    return (
      <View className="flex-1 items-center justify-center" style={{ backgroundColor: navyColor }}>
        <ActivityIndicator size="large" color={goldColor} />
      </View>
    );
  }

  // 3. Pantalla "Sesión protegida" con huella o PIN del teléfono
  if (user && isBiometricLocked) {
    const displayName = getUserDisplayName(user);
    const buttonLabel = hasBiometricHardware
      ? 'Desbloquear con huella'
      : 'Desbloquear con PIN del teléfono';
    const screenLabel = hasBiometricHardware
      ? 'Desbloquea con tu huella o el PIN del teléfono'
      : 'Desbloquea con el PIN o patrón de tu teléfono';

    return (
      <SafeAreaView className="flex-1 bg-white items-center justify-center px-6">
        <View className="w-full max-w-[380px] items-center gap-5">
          <View
            className="w-20 h-20 rounded-3xl items-center justify-center"
            style={{ backgroundColor: 'rgba(10, 36, 99, 0.08)' }}>
            {hasBiometricHardware ? (
              <Fingerprint size={42} color={navyColor} strokeWidth={2} />
            ) : (
              <Lock size={42} color={navyColor} strokeWidth={2} />
            )}
          </View>

          <View className="items-center gap-1.5">
            <Text className="text-lg font-black text-slate-900 text-center">
              Sesión protegida
            </Text>
            <Text className="text-xs font-semibold text-slate-500 text-center">
              Hola {displayName}
            </Text>
            <Text className="text-[11px] font-medium text-slate-400 text-center mt-1">
              {screenLabel}
            </Text>
          </View>

          <Pressable
            onPress={handleUnlock}
            accessibilityRole="button"
            accessibilityLabel={buttonLabel}
            className="w-full py-3.5 rounded-2xl flex-row items-center justify-center gap-2 active:opacity-85"
            style={{ backgroundColor: navyColor }}>
            {hasBiometricHardware ? (
              <Fingerprint size={18} color="#ffffff" />
            ) : (
              <Lock size={18} color="#ffffff" />
            )}
            <Text className="text-xs font-black text-white uppercase tracking-wide">
              {buttonLabel}
            </Text>
          </Pressable>

          <Pressable
            onPress={() => logout()}
            accessibilityRole="button"
            accessibilityLabel="Cerrar sesión"
            className="flex-row items-center gap-1.5 py-2 px-4">
            <LogOut size={14} color="#dc2626" />
            <Text className="text-xs font-bold text-red-600">
              Cerrar sesión e ingresar con otra cuenta
            </Text>
          </Pressable>
        </View>
      </SafeAreaView>
    );
  }

  // 4. Hay usuario y ya desbloqueó → directo al dashboard
  if (user) {
    return <Redirect href="/dashboard" />;
  }

  // 5. No hay usuario → al landing para iniciar sesión
  return <Redirect href="/landing" />;
}