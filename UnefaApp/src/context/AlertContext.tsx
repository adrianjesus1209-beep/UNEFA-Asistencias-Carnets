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
  Modal,
  Pressable,
  Text,
  View,
} from 'react-native';
import {
  AlertCircle,
  CheckCircle2,
  HelpCircle,
  Info,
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

const AUTO_DISMISS_MS = 5000;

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
    normalized.includes('fall')
  ) {
    return 'danger';
  }
  if (
    normalized.includes('incompleto') ||
    normalized.includes('requerido') ||
    normalized.includes('atención') ||
    normalized.includes('aviso') ||
    normalized.includes('valid')
  ) {
    return 'warning';
  }
  if (
    normalized.includes('éxito') ||
    normalized.includes('exitoso') ||
    normalized.includes('guardado') ||
    normalized.includes('registrad') ||
    normalized.includes('actualizad')
  ) {
    return 'success';
  }
  return 'info';
}

export function AlertProvider({ children }: { children: React.ReactNode }) {
  const [alertState, setAlertState] = useState<ActiveAlertState>({
    visible: false,
    tone: 'info',
    title: '',
    message: '',
    requiresAuthorization: false,
    isSubmitting: false,
  });

  const alertSeqRef = useRef(0);

  const hideAlert = useCallback(() => {
    setAlertState((prev) => ({
      ...prev,
      visible: false,
      isSubmitting: false,
      onConfirm: undefined,
      onCancel: undefined,
    }));
  }, []);

  const showAlert = useCallback((options: AlertOptions) => {
    alertSeqRef.current += 1;
    const requiresAuthorization = Boolean(
      options.cancelLabel || options.onConfirm || options.tone === 'confirm',
    );
    const shouldAutoDismiss =
      options.autoDismiss !== undefined ? options.autoDismiss : !requiresAuthorization;

    setAlertState({
      visible: true,
      tone: options.tone ?? 'info',
      title: options.title,
      message: options.message,
      confirmLabel: options.confirmLabel ?? 'Entendido',
      cancelLabel: options.cancelLabel ?? (requiresAuthorization ? 'Cancelar' : undefined),
      onConfirm: options.onConfirm,
      onCancel: options.onCancel,
      requiresAuthorization: !shouldAutoDismiss,
      isSubmitting: false,
    });
  }, []);

  const showSuccess = useCallback(
    (title: string, message: string, confirmLabel = 'Entendido') => {
      showAlert({ tone: 'success', title, message, confirmLabel, autoDismiss: true });
    },
    [showAlert],
  );

  const showWarning = useCallback(
    (title: string, message: string, confirmLabel = 'Entendido') => {
      showAlert({ tone: 'warning', title, message, confirmLabel, autoDismiss: true });
    },
    [showAlert],
  );

  const showError = useCallback(
    (title: string, message: string, confirmLabel = 'Entendido') => {
      showAlert({ tone: 'danger', title, message, confirmLabel, autoDismiss: true });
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
    if (!alertState.visible || alertState.requiresAuthorization || alertState.isSubmitting) {
      return;
    }

    const timer = setTimeout(() => {
      hideAlert();
    }, AUTO_DISMISS_MS);

    return () => clearTimeout(timer);
  }, [
    alertState.visible,
    alertState.requiresAuthorization,
    alertState.isSubmitting,
    alertState.title,
    alertState.message,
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
      // Solo ocultar si no se abrió una nueva alerta (ej. showSuccess / showError)
      if (alertSeqRef.current === seqAtStart) {
        hideAlert();
      }
    } catch {
      if (alertSeqRef.current === seqAtStart) {
        setAlertState((prev) => ({ ...prev, isSubmitting: false }));
      }
    }
  };

  const renderIcon = () => {
    switch (alertState.tone) {
      case 'danger':
        return <AlertCircle size={22} color="#dc2626" />;
      case 'warning':
        return <AlertCircle size={22} color="#d97706" />;
      case 'success':
        return <CheckCircle2 size={22} color="#059669" />;
      case 'confirm':
        return <HelpCircle size={22} color="#059669" />;
      default:
        return <Info size={22} color={UnefaColors.navy} />;
    }
  };

  const getIconBgClass = () => {
    switch (alertState.tone) {
      case 'danger':
        return 'bg-red-50';
      case 'warning':
        return 'bg-amber-50';
      case 'success':
      case 'confirm':
        return 'bg-emerald-50';
      default:
        return 'bg-slate-100';
    }
  };

  const getConfirmBgColor = () => {
    switch (alertState.tone) {
      case 'danger':
        return '#dc2626';
      case 'warning':
        return '#d97706';
      case 'success':
      case 'confirm':
        return '#059669';
      default:
        return UnefaColors.navy;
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

      <Modal
        transparent
        visible={alertState.visible}
        animationType="fade"
        onRequestClose={() => {
          if (!alertState.requiresAuthorization) {
            hideAlert();
          }
        }}>
        <View className="flex-1 bg-slate-950/55 items-center justify-center px-5">
          <View className="w-full max-w-[380px] bg-white rounded-[22px] p-5 border border-slate-200 gap-4">
            <View className="flex-row items-start gap-3">
              <View
                className={`w-10 h-10 rounded-2xl items-center justify-center ${getIconBgClass()}`}>
                {renderIcon()}
              </View>
              <View className="flex-1 gap-1">
                <Text className="text-base font-black text-slate-900">{alertState.title}</Text>
                <Text className="text-xs font-medium text-slate-600 leading-5">
                  {alertState.message}
                </Text>
              </View>
            </View>

            <View className="flex-row justify-end gap-2 pt-1">
              {alertState.requiresAuthorization && alertState.cancelLabel ? (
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
                style={{ backgroundColor: getConfirmBgColor() }}>
                <Text className="text-xs font-black text-white">
                  {alertState.isSubmitting
                    ? 'Guardando...'
                    : alertState.confirmLabel || 'Aceptar'}
                </Text>
              </Pressable>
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