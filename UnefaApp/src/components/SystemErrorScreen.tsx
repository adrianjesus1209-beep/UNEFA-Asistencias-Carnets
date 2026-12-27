import React, { useMemo } from 'react';
import { View, Text, Pressable, ScrollView, Share, useColorScheme } from 'react-native';
import {
  AlertTriangle,
  WifiOff,
  Lock,
  FileQuestion,
  ServerCrash,
  RefreshCw,
  Home,
  Share2,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { useAlert } from '@/context/AlertContext';

export type SystemErrorKind =
  | 'network'
  | 'unauthorized'
  | 'forbidden'
  | 'not-found'
  | 'server'
  | 'unknown';

export interface SystemErrorScreenProps {
  kind?: SystemErrorKind;
  statusCode?: number;
  title?: string;
  message?: string;
  technicalDetail?: string;
  onRetry?: () => void;
  onGoHome?: () => void;
  retryLabel?: string;
  homeLabel?: string;
  compact?: boolean;
}

interface ErrorPreset {
  badge: string;
  title: string;
  message: string;
  accentColor: string;
  softBg: string;
  softBgDark: string;
  Icon: React.ComponentType<{ size?: number; color?: string; strokeWidth?: number }>;
}

const PRESETS: Record<SystemErrorKind, ErrorPreset> = {
  network: {
    badge: 'SIN CONEXIÓN',
    title: 'No se pudo conectar con el servidor',
    message:
      'Verifica tu conexión a internet o el estado del servicio local/remoto e intenta nuevamente.',
    accentColor: UnefaColors.navy,
    softBg: 'rgba(6, 21, 42, 0.08)',
    softBgDark: 'rgba(96, 165, 250, 0.16)',
    Icon: WifiOff,
  },
  unauthorized: {
    badge: 'SESIÓN EXPIRADA · 401',
    title: 'Tu sesión ha caducado',
    message:
      'Por seguridad, vuelve a iniciar sesión para continuar usando el portal académico.',
    accentColor: UnefaColors.goldDark,
    softBg: UnefaColors.goldSoft,
    softBgDark: 'rgba(245, 158, 11, 0.16)',
    Icon: Lock,
  },
  forbidden: {
    badge: 'ACCESO DENEGADO · 403',
    title: 'No tienes permisos para esta vista',
    message:
      'Tu rol actual no está autorizado para consultar o modificar este recurso.',
    accentColor: UnefaColors.red,
    softBg: 'rgba(217, 41, 41, 0.1)',
    softBgDark: 'rgba(239, 68, 68, 0.18)',
    Icon: Lock,
  },
  'not-found': {
    badge: 'NO ENCONTRADO · 404',
    title: 'El recurso solicitado no existe',
    message:
      'La ruta, sección o registro pudo haber sido movido o eliminado en el período actual.',
    accentColor: UnefaColors.blue,
    softBg: 'rgba(4, 15, 217, 0.08)',
    softBgDark: 'rgba(59, 130, 246, 0.18)',
    Icon: FileQuestion,
  },
  server: {
    badge: 'ERROR DEL SERVIDOR · 500',
    title: 'Falla temporal en el backend',
    message:
      'El servidor no pudo completar la solicitud. Si el problema persiste, reporta el código de diagnóstico.',
    accentColor: UnefaColors.red,
    softBg: 'rgba(217, 41, 41, 0.1)',
    softBgDark: 'rgba(239, 68, 68, 0.18)',
    Icon: ServerCrash,
  },
  unknown: {
    badge: 'ERROR INESPERADO',
    title: 'Algo salió mal en la aplicación',
    message:
      'Se produjo un error al renderizar o procesar la información. Puedes reintentar sin perder tu sesión.',
    accentColor: UnefaColors.navy,
    softBg: 'rgba(6, 21, 42, 0.08)',
    softBgDark: 'rgba(96, 165, 250, 0.16)',
    Icon: AlertTriangle,
  },
};

export function inferErrorKind(statusCode?: number, rawMessage?: string): SystemErrorKind {
  if (statusCode === 401) return 'unauthorized';
  if (statusCode === 403) return 'forbidden';
  if (statusCode === 404) return 'not-found';
  if (typeof statusCode === 'number' && statusCode >= 500) return 'server';

  const msg = (rawMessage ?? '').toLowerCase();
  if (
    msg.includes('network') ||
    msg.includes('timeout') ||
    msg.includes('conexión') ||
    msg.includes('conexion') ||
    msg.includes('fetch')
  ) {
    return 'network';
  }
  if (msg.includes('401') || msg.includes('unauthenticated') || msg.includes('token')) {
    return 'unauthorized';
  }
  if (msg.includes('403') || msg.includes('forbidden') || msg.includes('permiso')) {
    return 'forbidden';
  }
  if (msg.includes('404') || msg.includes('not found')) {
    return 'not-found';
  }
  if (msg.includes('500') || msg.includes('502') || msg.includes('503') || msg.includes('server')) {
    return 'server';
  }
  return 'unknown';
}

export function SystemErrorScreen({
  kind,
  statusCode,
  title,
  message,
  technicalDetail,
  onRetry,
  onGoHome,
  retryLabel = 'Reintentar',
  homeLabel = 'Ir al inicio',
  compact = false,
}: SystemErrorScreenProps) {
  const { showSuccess, showError } = useAlert();
  const systemScheme = useColorScheme();
  const isDark = systemScheme === 'dark';

  const resolvedKind = useMemo(
    () => kind ?? inferErrorKind(statusCode, message ?? technicalDetail),
    [kind, statusCode, message, technicalDetail],
  );

  const preset = PRESETS[resolvedKind];
  const Icon = preset.Icon;
  const badgeText = statusCode ? `${preset.badge.split('·')[0].trim()} · ${statusCode}` : preset.badge;
  const softBg = isDark ? preset.softBgDark : preset.softBg;

  // Colores del tema según el esquema del sistema
  const colors = {
    pageBg: isDark ? '#020617' : '#f8fafc',
    cardBg: isDark ? '#0f172a' : '#ffffff',
    cardBorder: isDark ? '#1e293b' : '#e2e8f0',
    cardInnerBorder: isDark ? '#334155' : '#e2e8f0',
    title: isDark ? '#f1f5f9' : '#0f172a',
    message: isDark ? '#cbd5e1' : '#475569',
    codeBg: isDark ? '#1e293b' : '#f8fafc',
    codeText: isDark ? '#94a3b8' : '#475569',
    codeBorder: isDark ? '#334155' : '#e2e8f0',
    btnSecondaryBg: isDark ? '#1e293b' : '#ffffff',
    btnSecondaryBorder: isDark ? '#334155' : '#cbd5e1',
    btnSecondaryText: isDark ? '#e2e8f0' : '#1e293b',
    btnGhostBg: isDark ? '#1e293b' : '#f8fafc',
    btnGhostBorder: isDark ? '#334155' : '#e2e8f0',
    btnGhostText: isDark ? '#cbd5e1' : '#334155',
    techLabel: isDark ? '#fbbf24' : '#f59e0b',
    techText: isDark ? '#e2e8f0' : '#0f172a',
  };

  const handleShareDiagnostic = async () => {
    try {
      const payload = [
        `UnefaApp - Diagnóstico de error`,
        `Tipo: ${resolvedKind}`,
        statusCode ? `HTTP: ${statusCode}` : null,
        `Mensaje: ${message || preset.message}`,
        technicalDetail ? `Detalle: ${technicalDetail}` : null,
      ]
        .filter(Boolean)
        .join('\n');

      await Share.share({ message: payload });
      showSuccess('Diagnóstico listo', 'Se abrió el menú para compartir o copiar el detalle.');
    } catch (err: any) {
      showError('No se pudo compartir', err?.message || 'Intenta copiar el detalle manualmente.');
    }
  };

  return (
    <ScrollView
      contentContainerStyle={{
        flexGrow: 1,
        justifyContent: 'center',
        padding: compact ? 16 : 24,
      }}
      style={{ backgroundColor: colors.pageBg }}>
      <View
        style={{
          width: '100%',
          alignSelf: 'center',
          maxWidth: 460,
          backgroundColor: colors.cardBg,
          borderRadius: 22,
          borderWidth: 1,
          borderColor: colors.cardBorder,
          padding: 20,
          gap: 16,
        }}>
        <View
          style={{
            flexDirection: 'row',
            alignItems: 'center',
            justifyContent: 'space-between',
            gap: 8,
          }}>
          <View
            style={{
              paddingHorizontal: 10,
              paddingVertical: 4,
              borderRadius: 999,
              backgroundColor: softBg,
            }}>
            <Text
              style={{
                fontSize: 10,
                fontWeight: '900',
                letterSpacing: 1.5,
                textTransform: 'uppercase',
                color: preset.accentColor,
              }}>
              {badgeText}
            </Text>
          </View>
        </View>

        <View style={{ flexDirection: 'row', alignItems: 'flex-start', gap: 14 }}>
          <View
            style={{
              width: 48,
              height: 48,
              borderRadius: 16,
              alignItems: 'center',
              justifyContent: 'center',
              borderWidth: 1,
              borderColor: colors.cardInnerBorder,
              backgroundColor: softBg,
            }}>
            <Icon size={24} color={preset.accentColor} strokeWidth={2.2} />
          </View>
          <View style={{ flex: 1, gap: 4 }}>
            <Text style={{ fontSize: 16, fontWeight: '900', color: colors.title }}>
              {title || preset.title}
            </Text>
            <Text
              style={{
                fontSize: 12,
                fontWeight: '500',
                color: colors.message,
                lineHeight: 20,
              }}>
              {message || preset.message}
            </Text>
          </View>
        </View>

        {technicalDetail ? (
          <View
            style={{
              borderRadius: 12,
              backgroundColor: colors.codeBg,
              borderWidth: 1,
              borderColor: colors.codeBorder,
              paddingHorizontal: 14,
              paddingVertical: 10,
            }}>
            <Text
              style={{
                fontSize: 10,
                fontWeight: '900',
                letterSpacing: 1,
                textTransform: 'uppercase',
                color: colors.techLabel,
                marginBottom: 4,
              }}>
              Detalle técnico
            </Text>
            <Text
              style={{
                fontSize: 11,
                fontFamily: 'monospace',
                color: colors.techText,
              }}
              numberOfLines={6}>
              {technicalDetail}
            </Text>
          </View>
        ) : null}

        <View style={{ gap: 8, paddingTop: 4 }}>
          {onRetry ? (
            <Pressable
              onPress={onRetry}
              accessibilityRole="button"
              accessibilityLabel={retryLabel}
              style={{
                flexDirection: 'row',
                alignItems: 'center',
                justifyContent: 'center',
                gap: 8,
                paddingVertical: 12,
                borderRadius: 12,
                backgroundColor: UnefaColors.navy,
              }}>
              <RefreshCw size={16} color="#ffffff" strokeWidth={2.3} />
              <Text style={{ fontSize: 12, fontWeight: '900', color: '#ffffff' }}>
                {retryLabel}
              </Text>
            </Pressable>
          ) : null}

          <View style={{ flexDirection: 'row', gap: 8 }}>
            {onGoHome ? (
              <Pressable
                onPress={onGoHome}
                accessibilityRole="button"
                accessibilityLabel={homeLabel}
                style={{
                  flex: 1,
                  flexDirection: 'row',
                  alignItems: 'center',
                  justifyContent: 'center',
                  gap: 6,
                  paddingVertical: 10,
                  borderRadius: 12,
                  borderWidth: 1,
                  borderColor: colors.btnSecondaryBorder,
                  backgroundColor: colors.btnSecondaryBg,
                }}>
                <Home size={15} color={UnefaColors.navy} />
                <Text style={{ fontSize: 12, fontWeight: '900', color: colors.btnSecondaryText }}>
                  {homeLabel}
                </Text>
              </Pressable>
            ) : null}

            <Pressable
              onPress={handleShareDiagnostic}
              accessibilityRole="button"
              accessibilityLabel="Compartir diagnóstico"
              style={{
                flexDirection: 'row',
                alignItems: 'center',
                justifyContent: 'center',
                gap: 6,
                paddingHorizontal: 14,
                paddingVertical: 10,
                borderRadius: 12,
                borderWidth: 1,
                borderColor: colors.btnGhostBorder,
                backgroundColor: colors.btnGhostBg,
              }}>
              <Share2 size={15} color={colors.btnGhostText} />
              <Text style={{ fontSize: 12, fontWeight: '700', color: colors.btnGhostText }}>
                Diagnóstico
              </Text>
            </Pressable>
          </View>
        </View>
      </View>
    </ScrollView>
  );
}