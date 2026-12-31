import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useRef,
  useState,
} from 'react';
import {
  Alert,
  AlertButton,
  AlertOptions as NativeAlertOptions,
  Animated,
  Modal,
  Pressable,
  Text,
  View,
} from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  AlertCircle,
  CheckCircle2,
  HelpCircle,
  Info,
  X,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';

export type AlertTone = 'info' | 'success' | 'warning' | 'danger' | 'confirm';

export interface AlertOptions {
  tone?: AlertTone;
  title: string;
  message: string;
  confirmLabel?: string;
  cancelLabel?: string;
  onConfirm?: () => void | Promise<void>;
  onCancel?: () => void;
  autoDismiss?: boolean;
  durationMs?: number;
}

interface ActiveAlertState extends AlertOptions {
  visible: boolean;
  requiresAuthorization: boolean;
  isSubmitting: boolean;
}

interface AlertContextValue {
  showAlert: (options: AlertOptions) => void;
  showSuccess: (title: string, message: string, confirmLabel?: string) => void;
  showWarning: (title: string, message: string, confirmLabel?: string) => void;
  showError: (title: string, message: string, confirmLabel?: string) => void;
  showConfirm: (options: {
    tone?: AlertTone;
    title: string;
    message: string;
    confirmLabel: string;
    cancelLabel?: string;
    onConfirm: () => void | Promise<void>;
    onCancel?: () => void;
  }) => void;
  hideAlert: () => void;
}

const AUTO_DISMISS_MS = 3600;

const AlertContext = createContext<AlertContextValue | null>(null);

function inferToneFromTitleAndButtons(
  title: string,
  buttons?: AlertButton[],
): AlertTone {
  const hasMultipleButtons = Array.isArray(buttons) && buttons.length > 1;
  if (hasMultipleButtons) {
    const hasDestructive = buttons.some((b) => b.style === 'destructive');
    return hasDestructive ? 'danger' : 'confirm';
  }

  const normalized = title.toLowerCase();
  if (
    normalized.includes('error') ||
    normalized.includes('no se pudo') ||
    normalized.includes('fall') ||
    normalized.includes('inválid') ||
    normalized.includes('invalido') ||
    normalized.includes('vencid') ||
    normalized.includes('denegad') ||
    normalized.includes('terminado') ||
    normalized.includes('bloquead') ||
    normalized.includes('ocupado') ||
    normalized.includes('eliminar') ||
    normalized.includes('quitar')
  ) {
    return 'danger';
  }
  if (
    normalized.includes('incompleto') ||
    normalized.includes('requerido') ||
    normalized.includes('atención') ||
    normalized.includes('atencion') ||
    normalized.includes('aviso') ||
    normalized.includes('valid') ||
    normalized.includes('desactivar')
  ) {
    return 'warning';
  }
  if (
    normalized.includes('éxito') ||
    normalized.includes('exito') ||
    normalized.includes('exitoso') ||
    normalized.includes('guardado') ||
    normalized.includes('registrad') ||
    normalized.includes('actualizad') ||
    normalized.includes('concedido') ||
    normalized.includes('activad')
  ) {
    return 'success';
  }
  return 'info';
}

function getTonePalette(tone: AlertTone) {
  switch (tone) {
    case 'danger':
      return {
        headerBg: '#dc2626',
        headerText: '#ffffff',
        accent: '#ffffff',
        accentIcon: '#ffffff',
        bg: '#dc2626',
        border: '#b91c1c',
        iconBg: 'rgba(255, 255, 255, 0.18)',
        modalAccent: UnefaColors.red,
        modalIconBg: 'rgba(217, 41, 41, 0.12)',
      };
    case 'warning':
      return {
        headerBg: '#b45309',
        headerText: '#ffffff',
        accent: '#0f172a',
        accentIcon: '#0f172a',
        bg: '#f59e0b',
        border: '#d97706',
        iconBg: 'rgba(15, 23, 42, 0.12)',
        modalAccent: '#b45309',
        modalIconBg: 'rgba(180, 83, 9, 0.14)',
      };
    case 'success':
      return {
        headerBg: '#059669',
        headerText: '#ffffff',
        accent: '#ffffff',
        accentIcon: '#ffffff',
        bg: '#059669',
        border: '#047857',
        iconBg: 'rgba(255, 255, 255, 0.18)',
        modalAccent: UnefaColors.green,
        modalIconBg: 'rgba(22, 163, 74, 0.14)',
      };
    case 'confirm':
      return {
        headerBg: UnefaColors.navy,
        headerText: '#ffffff',
        accent: '#ffffff',
        accentIcon: UnefaColors.gold,
        bg: UnefaColors.navy,
        border: UnefaColors.blue,
        iconBg: 'rgba(255, 255, 255, 0.16)',
        modalAccent: UnefaColors.navy,
        modalIconBg: UnefaColors.blueSoft,
      };
    default:
      return {
        headerBg: UnefaColors.blue,
        headerText: '#ffffff',
        accent: '#ffffff',
        accentIcon: '#ffffff',
        bg: UnefaColors.blue,
        border: UnefaColors.navy,
        iconBg: 'rgba(255, 255, 255, 0.18)',
        modalAccent: UnefaColors.blue,
        modalIconBg: UnefaColors.blueSoft,
      };
  }
}

export function AlertProvider({ children }: { children: React.ReactNode }) {
  const insets = useSafeAreaInsets();
  const [alertState, setAlertState] = useState<ActiveAlertState>({
    visible: false,
    tone: 'info',
    title: '',
    message: '',
    requiresAuthorization: false,
    isSubmitting: false,
  });

  const alertSeqRef = useRef(0);
  const toastAnim = useRef(new Animated.Value(0)).current;
  const dismissTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const clearDismissTimer = useCallback(() => {
    if (dismissTimerRef.current) {
      clearTimeout(dismissTimerRef.current);
      dismissTimerRef.current = null;
    }
  }, []);

  const hideAlert = useCallback(() => {
    clearDismissTimer();
    Animated.timing(toastAnim, {
      toValue: 0,
      duration: 170,
      useNativeDriver: true,
    }).start(({ finished }) => {
      if (finished) {
        setAlertState((prev) => ({
          ...prev,
          visible: false,
          isSubmitting: false,
          onConfirm: undefined,
          onCancel: undefined,
        }));
      }
    });
  }, [clearDismissTimer, toastAnim]);

  const showAlert = useCallback(
    (options: AlertOptions) => {
      clearDismissTimer();
      alertSeqRef.current += 1;

      const requiresAuthorization = Boolean(
        options.cancelLabel || options.onConfirm || options.tone === 'confirm',
      );
      const shouldAutoDismiss =
        options.autoDismiss !== undefined
          ? options.autoDismiss
          : !requiresAuthorization;

      setAlertState({
        visible: true,
        tone: options.tone ?? 'info',
        title: options.title,
        message: options.message,
        confirmLabel: options.confirmLabel ?? 'Entendido',
        cancelLabel:
          options.cancelLabel ?? (requiresAuthorization ? 'Cancelar' : undefined),
        onConfirm: options.onConfirm,
        onCancel: options.onCancel,
        requiresAuthorization: !shouldAutoDismiss,
        isSubmitting: false,
        durationMs: options.durationMs ?? AUTO_DISMISS_MS,
      });

      toastAnim.setValue(0);
      Animated.timing(toastAnim, {
        toValue: 1,
        duration: 220,
        useNativeDriver: true,
      }).start();
    },
    [clearDismissTimer, toastAnim],
  );

  const showSuccess = useCallback(
    (title: string, message: string, confirmLabel = 'Entendido') => {
      showAlert({
        tone: 'success',
        title,
        message,
        confirmLabel,
        autoDismiss: true,
      });
    },
    [showAlert],
  );

  const showWarning = useCallback(
    (title: string, message: string, confirmLabel = 'Entendido') => {
      showAlert({
        tone: 'warning',
        title,
        message,
        confirmLabel,
        autoDismiss: true,
      });
    },
    [showAlert],
  );

  const showError = useCallback(
    (title: string, message: string, confirmLabel = 'Entendido') => {
      showAlert({
        tone: 'danger',
        title,
        message,
        confirmLabel,
        autoDismiss: true,
      });
    },
    [showAlert],
  );

  const showConfirm = useCallback(
    (options: {
      tone?: AlertTone;
      title: string;
      message: string;
      confirmLabel: string;
      cancelLabel?: string;
      onConfirm: () => void | Promise<void>;
      onCancel?: () => void;
    }) => {
      showAlert({
        tone: options.tone ?? 'confirm',
        title: options.title,
        message: options.message,
        confirmLabel: options.confirmLabel,
        cancelLabel: options.cancelLabel ?? 'Cancelar',
        onConfirm: options.onConfirm,
        onCancel: options.onCancel,
        autoDismiss: false,
      });
    },
    [showAlert],
  );

  useEffect(() => {
    const originalAlert = Alert.alert;

    Alert.alert = (
      title: string,
      message?: string,
      buttons?: AlertButton[],
      _options?: NativeAlertOptions,
    ) => {
      const safeTitle = title || 'Aviso';
      const safeMessage = message || '';
      const inferredTone = inferToneFromTitleAndButtons(safeTitle, buttons);

      if (!buttons || buttons.length === 0) {
        showAlert({
          tone: inferredTone,
          title: safeTitle,
          message: safeMessage,
          confirmLabel: 'Entendido',
          autoDismiss: true,
        });
        return;
      }

      if (buttons.length === 1) {
        const singleBtn = buttons[0];
        showAlert({
          tone: inferredTone,
          title: safeTitle,
          message: safeMessage,
          confirmLabel: singleBtn.text || 'Entendido',
          onConfirm: singleBtn.onPress
            ? () => {
                singleBtn.onPress?.();
              }
            : undefined,
          autoDismiss: true,
        });
        return;
      }

      const cancelBtn =
        buttons.find((b) => b.style === 'cancel') ?? buttons[0];
      const confirmBtn =
        [...buttons].reverse().find((b) => b.style !== 'cancel') ??
        buttons[buttons.length - 1];

      showConfirm({
        tone: confirmBtn.style === 'destructive' ? 'danger' : 'confirm',
        title: safeTitle,
        message: safeMessage,
        cancelLabel: cancelBtn?.text || 'Cancelar',
        confirmLabel: confirmBtn?.text || 'Confirmar',
        onCancel: cancelBtn?.onPress
          ? () => {
              cancelBtn.onPress?.();
            }
          : undefined,
        onConfirm: () => {
          confirmBtn?.onPress?.();
        },
      });
    };

    return () => {
      Alert.alert = originalAlert;
    };
  }, [showAlert, showConfirm]);

  useEffect(() => {
    if (
      !alertState.visible ||
      alertState.requiresAuthorization ||
      alertState.isSubmitting
    ) {
      return;
    }

    dismissTimerRef.current = setTimeout(() => {
      hideAlert();
    }, alertState.durationMs ?? AUTO_DISMISS_MS);

    return () => clearDismissTimer();
  }, [
    alertState.visible,
    alertState.requiresAuthorization,
    alertState.isSubmitting,
    alertState.title,
    alertState.message,
    alertState.durationMs,
    clearDismissTimer,
    hideAlert,
  ]);

  const handleCancel = () => {
    if (alertState.isSubmitting) return;
    const cancelCb = alertState.onCancel;
    hideAlert();
    if (cancelCb) cancelCb();
  };

  const handleConfirm = async () => {
    if (alertState.isSubmitting) return;
    const confirmCb = alertState.onConfirm;
    const seqAtStart = alertSeqRef.current;

    if (!confirmCb) {
      hideAlert();
      return;
    }

    setAlertState((prev) => ({ ...prev, isSubmitting: true }));
    try {
      await confirmCb();
      if (alertSeqRef.current === seqAtStart) {
        hideAlert();
      }
    } catch {
      if (alertSeqRef.current === seqAtStart) {
        setAlertState((prev) => ({ ...prev, isSubmitting: false }));
      }
    }
  };

  const palette = getTonePalette(alertState.tone ?? 'info');
  const isWarning = alertState.tone === 'warning';

  const renderToastIcon = () => {
    const color = palette.accentIcon;
    switch (alertState.tone) {
      case 'danger':
        return <AlertCircle size={20} color={color} strokeWidth={2.4} />;
      case 'warning':
        return <AlertCircle size={20} color={color} strokeWidth={2.4} />;
      case 'success':
        return <CheckCircle2 size={20} color={color} strokeWidth={2.4} />;
      case 'confirm':
        return <HelpCircle size={20} color={color} strokeWidth={2.4} />;
      default:
        return <Info size={20} color={color} strokeWidth={2.4} />;
    }
  };

  const renderModalIcon = () => {
    switch (alertState.tone) {
      case 'danger':
        return <AlertCircle size={20} color={UnefaColors.red} strokeWidth={2.4} />;
      case 'warning':
        return <AlertCircle size={20} color="#b45309" strokeWidth={2.4} />;
      case 'success':
        return <CheckCircle2 size={20} color={UnefaColors.green} strokeWidth={2.4} />;
      case 'confirm':
        return <HelpCircle size={22} color={UnefaColors.navy} strokeWidth={2.4} />;
      default:
        return <Info size={20} color={UnefaColors.blue} strokeWidth={2.4} />;
    }
  };

  return (
    <AlertContext.Provider
      value={{
        showAlert,
        showSuccess,
        showWarning,
        showError,
        showConfirm,
        hideAlert,
      }}>
      {children}

      {/* Notificacion emergente flotante sobre el contenido */}
      {alertState.visible && !alertState.requiresAuthorization ? (
        <Animated.View
          pointerEvents="box-none"
          style={{
            position: 'absolute',
            top: insets.top + 10,
            left: 16,
            right: 16,
            zIndex: 99999,
            elevation: 99999,
            opacity: toastAnim,
            transform: [
              {
                translateY: toastAnim.interpolate({
                  inputRange: [0, 1],
                  outputRange: [-20, 0],
                }),
              },
            ],
          }}>
          <View
            className="mx-auto w-full max-w-[460px] flex-row items-center gap-3 rounded-2xl border p-3.5 shadow-xl"
            style={{
              backgroundColor: palette.bg,
              borderColor: palette.border,
            }}>
            <View
              className="h-9 w-9 items-center justify-center rounded-xl"
              style={{ backgroundColor: palette.iconBg }}>
              {renderToastIcon()}
            </View>

            <View className="flex-1 gap-0.5">
              <Text
                className="text-xs font-black"
                style={{ color: palette.accent }}>
                {alertState.title}
              </Text>
              {alertState.message ? (
                <Text
                  className="text-[11px] font-semibold leading-[16px]"
                  style={{
                    color: isWarning ? '#0f172a' : 'rgba(255,255,255,0.96)',
                  }}>
                  {alertState.message}
                </Text>
              ) : null}
            </View>

            <Pressable
              onPress={hideAlert}
              hitSlop={8}
              className="h-7 w-7 items-center justify-center rounded-full"
              style={{
                backgroundColor: isWarning
                  ? 'rgba(15,23,42,0.12)'
                  : 'rgba(255,255,255,0.16)',
              }}
              accessibilityLabel="Cerrar notificacion">
              <X size={14} color={palette.accent} strokeWidth={2.4} />
            </Pressable>
          </View>
        </Animated.View>
      ) : null}

      {/* Ventana modal solo cuando se requiere confirmacion explicita */}
      <Modal
        transparent
        statusBarTranslucent
        visible={alertState.visible && alertState.requiresAuthorization}
        animationType="fade"
        onRequestClose={handleCancel}>
        <View
          className="flex-1 items-center justify-center px-5"
          style={{ backgroundColor: 'rgba(6, 21, 42, 0.65)' }}>
          <View
            className="w-full max-w-[380px] overflow-hidden rounded-[22px] bg-white"
            style={{
              borderWidth: 2,
              borderColor: palette.modalAccent,
              elevation: 18,
            }}>
            <View
              className="flex-row items-center justify-between px-4 py-3"
              style={{ backgroundColor: palette.headerBg }}>
              <View className="flex-row items-center gap-2">
                <HelpCircle
                  size={17}
                  color={palette.headerText}
                  strokeWidth={2.4}
                />
                <Text
                  className="text-[11px] font-black uppercase tracking-wider"
                  style={{ color: palette.headerText }}>
                  {alertState.tone === 'danger'
                    ? 'Confirmacion critica'
                    : 'Confirmacion'}
                </Text>
              </View>
              <Pressable
                disabled={alertState.isSubmitting}
                onPress={handleCancel}
                hitSlop={8}
                className="h-7 w-7 items-center justify-center rounded-lg"
                style={{ backgroundColor: 'rgba(255,255,255,0.18)' }}
                accessibilityLabel="Cerrar ventana">
                <X size={14} color={palette.headerText} strokeWidth={2.4} />
              </Pressable>
            </View>

            <View className="p-5 gap-4">
              <View className="flex-row items-start gap-3">
                <View
                  className="w-10 h-10 rounded-2xl items-center justify-center"
                  style={{ backgroundColor: palette.modalIconBg }}>
                  {renderModalIcon()}
                </View>
                <View className="flex-1 gap-1">
                  <Text
                    className="text-base font-black"
                    style={{ color: UnefaColors.navy }}>
                    {alertState.title}
                  </Text>
                  <Text className="text-xs font-medium text-slate-600 leading-5">
                    {alertState.message}
                  </Text>
                </View>
              </View>

              <View className="flex-row justify-end gap-2 pt-1">
                {alertState.cancelLabel ? (
                  <Pressable
                    disabled={alertState.isSubmitting}
                    onPress={handleCancel}
                    className="px-4 py-2.5 rounded-xl bg-slate-100 border border-slate-200 active:opacity-80 disabled:opacity-50">
                    <Text className="text-xs font-black text-slate-700">
                      {alertState.cancelLabel}
                    </Text>
                  </Pressable>
                ) : null}

                <Pressable
                  disabled={alertState.isSubmitting}
                  onPress={handleConfirm}
                  className="px-4 py-2.5 rounded-xl active:opacity-80 disabled:opacity-50"
                  style={{ backgroundColor: palette.modalAccent }}>
                  <Text className="text-xs font-black text-white">
                    {alertState.isSubmitting
                      ? 'Guardando...'
                      : alertState.confirmLabel || 'Aceptar'}
                  </Text>
                </Pressable>
              </View>
            </View>
          </View>
        </View>
      </Modal>
    </AlertContext.Provider>
  );
}

export function useAlert(): AlertContextValue {
  const ctx = useContext(AlertContext);
  if (!ctx) {
    throw new Error('useAlert debe usarse dentro de AlertProvider.');
  }
  return ctx;
}