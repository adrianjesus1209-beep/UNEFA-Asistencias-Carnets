// src/app/_layout.tsx
import '@/global.css';
import { useEffect } from 'react';
import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AppThemeProvider } from '@/context/ThemeContext';
import { AuthProvider } from '@/context/AuthContext';
import { AlertProvider } from '@/context/AlertContext';

// Previene el ocultamiento automático de la pantalla de inicio
SplashScreen.preventAutoHideAsync();

/**
 * Configuración del navegador principal y transición de pantallas.
 */
function RootNavigator() {
  useEffect(() => {
    SplashScreen.hideAsync().catch(() => {});
  }, []);

  return (
    <>
      <StatusBar style="dark" />
      <Stack
        screenOptions={{
          headerShown: false,
          animation: 'fade',
          contentStyle: { backgroundColor: '#ffffff' },
        }}>
        <Stack.Screen name="index" />
        <Stack.Screen name="landing" />
        <Stack.Screen name="login" />
        <Stack.Screen name="registro" />
        <Stack.Screen name="dashboard" />
        <Stack.Screen name="actas" />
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