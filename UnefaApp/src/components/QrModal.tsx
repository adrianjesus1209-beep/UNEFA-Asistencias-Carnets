import React, { useEffect, useState } from 'react';
import { View, Text, Modal, Pressable, ActivityIndicator } from 'react-native';
import { CameraView, useCameraPermissions } from 'expo-camera';
import { QrCode, X } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { markStudentAttendanceQr } from '@/services/attendance';

export interface QrScanResult {
  ok: boolean;
  message?: string;
  student_id?: number | string | null;
  studentId?: number | string | null;
  recorded_at?: string | null;
  recordedAt?: string | null;
  qr_code?: string;
  raw?: unknown;
}

interface QrModalProps {
  visible: boolean;
  onClose: () => void;
  sectionId?: number | null;
  sessionId?: number | null;
  sessionDate?: string;
  weekNumber?: number;
  observation?: string;
  onScanned?: (result: QrScanResult) => void | Promise<void>;
}

export function QrModal({
  visible,
  onClose,
  sectionId,
  sessionId,
  sessionDate,
  weekNumber = 1,
  observation,
  onScanned,
}: QrModalProps) {
  const [permission, requestPermission] = useCameraPermissions();
  const [locked, setLocked] = useState(false);
  const [feedbackError, setFeedbackError] = useState<string | null>(null);

  useEffect(() => {
    if (visible) {
      setLocked(false);
      setFeedbackError(null);
    }
  }, [visible]);

  const handleBarcodeScanned = async ({ data }: { data: string }) => {
    const cleanValue = data?.trim();
    if (locked || !cleanValue) return;

    setLocked(true);
    setFeedbackError(null);

    if (!sectionId || !sessionId) {
      const msg =
        'Falta sección o sesión abierta. Agrega la fecha de clase antes de escanear.';
      setFeedbackError(msg);
      setLocked(false);
      await onScanned?.({ ok: false, message: msg, qr_code: cleanValue });
      return;
    }

    try {
      const res = await markStudentAttendanceQr({
        sectionId: Number(sectionId),
        qrCode: cleanValue,
        observation: observation?.trim() || undefined,
        sessionId: Number(sessionId),
        sessionDate:
          sessionDate && /^\d{4}-\d{2}-\d{2}$/.test(sessionDate.trim())
            ? sessionDate.trim()
            : undefined,
        weekNumber: Number(weekNumber) > 0 ? Number(weekNumber) : 1,
      });

      const isOk = res?.ok !== false;
      const result: QrScanResult = {
        ok: isOk,
        message:
          res?.message ||
          (isOk
            ? 'Asistencia de estudiante guardada en la base de datos.'
            : 'No se pudo registrar la asistencia desde el QR.'),
        student_id: res?.student_id ?? null,
        recorded_at: res?.recorded_at ?? null,
        qr_code: cleanValue,
        raw: res,
      };

      if (!isOk) {
        setFeedbackError(result.message || 'Error al registrar asistencia QR.');
        setLocked(false);
        await onScanned?.(result);
        return;
      }

      await onScanned?.(result);
    } catch (err: any) {
      const msg =
        err?.message || 'Error al enviar el QR al servidor.';
      setFeedbackError(msg);
      setLocked(false);
      await onScanned?.({ ok: false, message: msg, qr_code: cleanValue });
    }
  };

  return (
    <Modal
      visible={visible}
      transparent
      animationType="fade"
      onRequestClose={onClose}>
      <View className="flex-1 items-center justify-center bg-[rgba(6,21,42,0.75)] px-5">
        <View className="w-full max-w-[380px] overflow-hidden rounded-[24px] bg-white border border-slate-200">
          <View className="flex-row items-center justify-between px-4 py-3.5 border-b border-slate-100">
            <View className="flex-row items-center gap-2">
              <QrCode size={20} color={UnefaColors.navy} />
              <Text className="text-sm font-black text-slate-900">
                Escanear QR de Carnet
              </Text>
            </View>
            <Pressable
              onPress={onClose}
              className="w-8 h-8 rounded-full bg-slate-100 items-center justify-center">
              <X size={16} color="#334155" />
            </Pressable>
          </View>

          {!permission ? (
            <View className="py-12 items-center justify-center px-6">
              <ActivityIndicator size="small" color={UnefaColors.navy} />
              <Text className="mt-2 text-xs text-slate-500">Verificando cámara...</Text>
            </View>
          ) : !permission.granted ? (
            <View className="p-6 items-center gap-3">
              <Text className="text-sm font-extrabold text-slate-900 text-center">
                Permiso de cámara necesario
              </Text>
              <Text className="text-xs text-slate-600 text-center leading-5">
                Activa la cámara para leer el código QR del carnet estudiantil y registrar la asistencia al instante.
              </Text>
              <Pressable
                onPress={requestPermission}
                className="mt-1 w-full py-3 rounded-xl items-center"
                style={{ backgroundColor: UnefaColors.gold }}>
                <Text className="text-xs font-black text-slate-950">Activar cámara</Text>
              </Pressable>
            </View>
          ) : (
            <View className="p-4 gap-3">
              <View className="h-[270px] w-full overflow-hidden rounded-2xl bg-slate-950 relative">
                <CameraView
                  style={{ flex: 1 }}
                  facing="back"
                  barcodeScannerSettings={{ barcodeTypes: ['qr'] }}
                  onBarcodeScanned={locked ? undefined : handleBarcodeScanned}
                />
                <View className="pointer-events-none absolute inset-0 items-center justify-center">
                  <View className="w-48 h-48 rounded-2xl border-2 border-amber-400" />
                </View>
              </View>

              {feedbackError ? (
                <View className="rounded-xl border border-red-200 bg-red-50 px-3 py-2">
                  <Text className="text-xs font-bold text-red-700 text-center">
                    {feedbackError}
                  </Text>
                </View>
              ) : null}

              <Text className="text-xs text-slate-500 text-center font-medium">
                {locked
                  ? 'Registrando asistencia del estudiante...'
                  : 'Apunta la cámara al QR del carnet para pasar asistencia automáticamente.'}
              </Text>
            </View>
          )}
        </View>
      </View>
    </Modal>
  );
}