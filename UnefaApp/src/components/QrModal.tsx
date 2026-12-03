<<<<<<< HEAD
import React, { useEffect, useState } from 'react';
import { View, Text, Modal, Pressable, ActivityIndicator } from 'react-native';
import { CameraView, useCameraPermissions } from 'expo-camera';
import { QrCode, X } from 'lucide-react-native';
=======
/** Modal de prueba que solicita permiso de cámara para escanear QR sin activar la cámara real. */
import React from 'react';
import { View, Text, Modal, Pressable } from 'react-native';
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
import { UnefaColors } from '@/constants/theme';

interface QrModalProps {
  visible: boolean;
  onClose: () => void;
  onScanned?: (value: string) => void | Promise<void>;
}

export function QrModal({ visible, onClose, onScanned }: QrModalProps) {
  const [permission, requestPermission] = useCameraPermissions();
  const [locked, setLocked] = useState(false);

  useEffect(() => {
    if (visible) {
      setLocked(false);
    }
  }, [visible]);

  const handleBarcodeScanned = async ({ data }: { data: string }) => {
    if (locked || !data) return;
    setLocked(true);
    await onScanned?.(data.trim());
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