/** Raíz Expo Router: providers de SafeArea y tema, splash screen, ErrorBoundary y Stack de pantallas. */
import '@/global.css';
import { useEffect } from 'react';
import { Stack, useRouter, type ErrorBoundaryProps } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useColorScheme } from 'react-native';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AppThemeProvider } from '@/context/ThemeContext';
import { AuthProvider } from '@/context/AuthContext';
import { AlertProvider } from '@/context/AlertContext';
import { SystemErrorScreen, inferErrorKind } from '@/components/SystemErrorScreen';

// Previene el ocultamiento automático de la pantalla de inicio.
SplashScreen.preventAutoHideAsync();

/**
 * Boundary de Expo Router: captura errores no controlados de renderizado en rutas
 * y muestra la pantalla del sistema con opción de reintento o retorno al inicio.
 */
export function ErrorBoundary({ error, retry }: ErrorBoundaryProps) {
  const router = useRouter();
  const detail = error?.message || 'Error inesperado en la aplicación.';
  const kind = inferErrorKind(undefined, detail);
  const systemScheme = useColorScheme();
  const statusBarStyle = systemScheme === 'dark' ? 'light' : 'dark';

  return (
    <SafeAreaProvider>
      <AppThemeProvider>
        <AlertProvider>
          <StatusBar style={statusBarStyle} />
          <SystemErrorScreen
            kind={kind}
            title="Error inesperado en la ruta"
            message="Ocurrió un problema al cargar la vista. Puedes reintentar o volver al inicio."
            technicalDetail={__DEV__ ? detail : undefined}
            onRetry={retry}
            retryLabel="Reintentar vista"
            onGoHome={() => router.replace('/dashboard')}
            homeLabel="Ir al inicio"
          />
        </AlertProvider>
      </AppThemeProvider>
    </SafeAreaProvider>
  );
}

// Configuración del navegador principal y transición de pantallas.
function RootNavigator() {
  const systemScheme = useColorScheme();
  const isDark = systemScheme === 'dark';
  const statusBarStyle = isDark ? 'light' : 'dark';
  const contentBg = isDark ? '#0b1120' : '#ffffff';

  useEffect(() => {
    SplashScreen.hideAsync().catch(() => {});
  }, []);

  return (
    <>
      <StatusBar style={statusBarStyle} />
      <Stack
        screenOptions={{
          headerShown: false,
          animation: 'fade',
          contentStyle: { backgroundColor: contentBg },
        }}>
        <Stack.Screen name="index" />
        <Stack.Screen name="landing" />
        <Stack.Screen name="login" />
        <Stack.Screen name="registro" />
        <Stack.Screen name="dashboard" />
        <Stack.Screen name="actas" />
        <Stack.Screen name="error" />
        <Stack.Screen name="+not-found" />
      </Stack>
    </>
  );
}

/**
 * Componente raíz con proveedores de contexto y tema global.
 */
export default function RootLayout() {
  return (
    <SafeAreaProvider>
      <AppThemeProvider>
        <AlertProvider>
          <AuthProvider>
            <RootNavigator />
          </AuthProvider>
        </AlertProvider>
      </AppThemeProvider>
    </SafeAreaProvider>
  );
}