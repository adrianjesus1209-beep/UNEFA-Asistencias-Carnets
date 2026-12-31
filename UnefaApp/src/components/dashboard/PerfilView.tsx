import React, { useEffect, useState } from 'react';
import {
  View,
  Text,
  TextInput,
  Pressable,
  ActivityIndicator,
  Image,
} from 'react-native';
import {
  User,
  Shield,
  IdCard,
  GraduationCap,
  KeyRound,
  Eye,
  EyeOff,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { RoleConfig } from './types';
import { apiRequest } from '@/services/api';
import { getToken } from '@/services/tokenStorage';
import { useAlert } from '@/context/AlertContext';
import { CardSkeleton } from './SystemSkeletons';

export interface SelectedPhotoAsset {
  uri: string;
  name: string;
  mimeType: string;
  source: 'camera' | 'gallery' | 'file';
}

interface PerfilViewProps {
  config: RoleConfig;
  token?: string | null;
  onLogout?: () => void;
  initialPhotoUri?: string | null;
  uploadUrl?: string;
  onPhotoSaved?: (photoUrl: string) => Promise<void> | void;
  onSavePhoto?: (
    asset: SelectedPhotoAsset,
    rotation: number
  ) => Promise<string | void> | string | void;
}

const PASSWORD_REGEX = /^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[#$\/&+]).{8,16}$/;

export function PerfilView({
  config,
  token: propToken,
  initialPhotoUri = null,
}: PerfilViewProps) {
  const { showError, showSuccess } = useAlert();
  const [resolvedToken, setResolvedToken] = useState<string | null>(propToken ?? null);
  const [isLoadingProfile, setIsLoadingProfile] = useState<boolean>(true);

  const [isFormOpen, setIsFormOpen] = useState(false);
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew] = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    let active = true;

    const loadSession = async () => {
      try {
        if (propToken) {
          if (active) setResolvedToken(propToken);
        } else {
          const t = await getToken();
          if (active) setResolvedToken(t);
        }
      } catch {
        if (active) setResolvedToken(null);
      } finally {
        setTimeout(() => {
          if (active) setIsLoadingProfile(false);
        }, 350);
      }
    };

    loadSession();

    return () => {
      active = false;
    };
  }, [propToken]);

  const validatePasswordForm = (): string | null => {
    if (!currentPassword.trim()) {
      return 'Debes ingresar tu contraseña actual.';
    }
    if (!PASSWORD_REGEX.test(newPassword)) {
      return 'La nueva contraseña debe tener entre 8 y 16 caracteres, incluir al menos 1 mayúscula, 1 minúscula, 1 número y 1 carácter especial (#$/&+).';
    }
    if (newPassword !== confirmPassword) {
      return 'La nueva contraseña y su confirmación no coinciden.';
    }
    if (currentPassword === newPassword) {
      return 'La nueva contraseña debe ser distinta a la contraseña actual.';
    }
    return null;
  };

  const handleChangePassword = async () => {
    if (isSubmitting) return;

    const validationError = validatePasswordForm();
    if (validationError) {
      showError('Error de validación', validationError);
      return;
    }

    const activeToken = resolvedToken ?? (await getToken());
    if (!activeToken) {
      showError(
        'Sesión requerida',
        'No se encontró una sesión activa. Inicia sesión nuevamente.',
      );
      return;
    }

    try {
      setIsSubmitting(true);

      const response = await apiRequest<{ message?: string }>(
        '/api/v1/auth/change-password',
        {
          method: 'POST',
          token: activeToken,
          body: {
            current_password: currentPassword,
            password: newPassword,
            password_confirmation: confirmPassword,
          },
        },
      );

      setCurrentPassword('');
      setNewPassword('');
      setConfirmPassword('');
      showSuccess(
        'Contraseña actualizada',
        response?.message || 'Tu contraseña institucional ha sido modificada.',
      );
    } catch (err: any) {
      const msg =
        err?.message || 'No se pudo actualizar la contraseña. Verifica tus datos.';
      showError('Error al actualizar', msg);
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isLoadingProfile) {
    return (
      <View className="gap-5">
        <CardSkeleton lines={2} />
        <CardSkeleton lines={3} />
      </View>
    );
  }

  return (
    <View className="gap-5">
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row items-center gap-2 mb-1">
          <Shield size={16} color={UnefaColors.blue} />
          <Text
            className="text-[10px] font-black tracking-widest uppercase"
            style={{ color: UnefaColors.blue }}>
            PERFIL Y SEGURIDAD
          </Text>
        </View>
        <Text className="text-lg font-black text-slate-900 mb-1">
          Mi Perfil de Usuario
        </Text>
      </View>

      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row items-center justify-between mb-4 pb-3 border-b border-slate-100">
          <View className="flex-row items-center gap-2">
            <IdCard size={18} color={UnefaColors.navy} />
            <Text className="text-sm font-black text-slate-900">
              Datos de Identificación
            </Text>
          </View>
        </View>

        <View className="bg-slate-50 rounded-2xl p-4 border border-slate-200">
          <View className="flex-row items-center gap-3.5 mb-3.5">
            <View
              className="w-14 h-14 rounded-2xl items-center justify-center border-2 overflow-hidden"
              style={{
                backgroundColor: UnefaColors.navy,
                borderColor: UnefaColors.gold,
              }}>
              {initialPhotoUri ? (
                <Image
                  source={{ uri: initialPhotoUri }}
                  className="w-full h-full"
                  resizeMode="cover"
                />
              ) : (
                <User size={28} color="#ffffff" />
              )}
            </View>
            <View className="flex-1">
              <Text className="text-base font-black text-slate-900 leading-tight">
                {config.name}
              </Text>
              <Text className="text-xs font-black text-amber-600 mt-0.5">
                {config.cedula}
              </Text>
              <Text className="text-[11px] font-semibold text-slate-500 mt-0.5">
                {config.title} UNEFA
              </Text>
            </View>
          </View>

          <View className="gap-2.5 pt-2 border-t border-slate-200">
            <View className="flex-row justify-between items-center">
              <View className="flex-row items-center gap-1.5">
                <IdCard size={14} color="#64748b" />
                <Text className="text-xs font-bold text-slate-500">Matrícula:</Text>
              </View>
              <Text className="text-xs font-mono font-black text-slate-800">
                {config.matricula}
              </Text>
            </View>
            <View className="flex-row justify-between items-center">
              <View className="flex-row items-center gap-1.5">
                <GraduationCap size={14} color="#64748b" />
                <Text className="text-xs font-bold text-slate-500">Carrera:</Text>
              </View>
              <Text className="text-xs font-bold text-slate-800 text-right max-w-[200px]">
                {config.department}
              </Text>
            </View>
          </View>
        </View>
      </View>

      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row items-center justify-between gap-2 mb-2">
          <View className="flex-row items-center gap-2">
            <KeyRound size={18} color={UnefaColors.navy} />
            <Text className="text-sm font-black text-slate-900">
              Cambiar Contraseña
            </Text>
          </View>
          <Pressable
            accessibilityRole="button"
            onPress={() => {
              setIsFormOpen((prev) => !prev);
            }}
            className="px-3 py-1.5 rounded-xl bg-slate-100 border border-slate-300">
            <Text
              className="text-xs font-black"
              style={{ color: UnefaColors.navy }}>
              {isFormOpen ? 'Ocultar' : 'Configurar'}
            </Text>
          </Pressable>
        </View>

        <Text className="text-xs text-slate-500 leading-4 mb-3">
          Usa de 8 a 16 caracteres con al menos una mayúscula, una minúscula, un número y un símbolo (#$/&+).
        </Text>

        {isFormOpen && (
          <View className="gap-3 pt-2 border-t border-slate-100">
            <View>
              <Text className="text-xs font-bold text-slate-700 mb-1">
                Contraseña actual
              </Text>
              <View className="flex-row items-center bg-slate-50 border border-slate-300 rounded-xl px-3">
                <TextInput
                  value={currentPassword}
                  onChangeText={setCurrentPassword}
                  placeholder="Ingresa tu contraseña actual"
                  placeholderTextColor="#94a3b8"
                  secureTextEntry={!showCurrent}
                  autoCapitalize="none"
                  className="flex-1 py-2.5 text-xs text-slate-900"
                />
                <Pressable
                  onPress={() => setShowCurrent((prev) => !prev)}
                  hitSlop={8}>
                  {showCurrent ? (
                    <EyeOff size={18} color="#64748b" />
                  ) : (
                    <Eye size={18} color="#64748b" />
                  )}
                </Pressable>
              </View>
            </View>

            <View>
              <Text className="text-xs font-bold text-slate-700 mb-1">
                Nueva contraseña
              </Text>
              <View className="flex-row items-center bg-slate-50 border border-slate-300 rounded-xl px-3">
                <TextInput
                  value={newPassword}
                  onChangeText={setNewPassword}
                  placeholder="Ej. ClaveSegura#2026"
                  placeholderTextColor="#94a3b8"
                  secureTextEntry={!showNew}
                  autoCapitalize="none"
                  maxLength={16}
                  className="flex-1 py-2.5 text-xs text-slate-900"
                />
                <Pressable
                  onPress={() => setShowNew((prev) => !prev)}
                  hitSlop={8}>
                  {showNew ? (
                    <EyeOff size={18} color="#64748b" />
                  ) : (
                    <Eye size={18} color="#64748b" />
                  )}
                </Pressable>
              </View>
            </View>

            <View>
              <Text className="text-xs font-bold text-slate-700 mb-1">
                Confirmar nueva contraseña
              </Text>
              <View className="flex-row items-center bg-slate-50 border border-slate-300 rounded-xl px-3">
                <TextInput
                  value={confirmPassword}
                  onChangeText={setConfirmPassword}
                  placeholder="Repite la nueva contraseña"
                  placeholderTextColor="#94a3b8"
                  secureTextEntry={!showConfirm}
                  autoCapitalize="none"
                  maxLength={16}
                  className="flex-1 py-2.5 text-xs text-slate-900"
                />
                <Pressable
                  onPress={() => setShowConfirm((prev) => !prev)}
                  hitSlop={8}>
                  {showConfirm ? (
                    <EyeOff size={18} color="#64748b" />
                  ) : (
                    <Eye size={18} color="#64748b" />
                  )}
                </Pressable>
              </View>
            </View>

            <Pressable
              disabled={isSubmitting}
              onPress={handleChangePassword}
              className="mt-1 py-3 rounded-xl items-center"
              style={{ backgroundColor: UnefaColors.blue }}>
              {isSubmitting ? (
                <ActivityIndicator size="small" color="#ffffff" />
              ) : (
                <Text className="text-xs font-black text-white">
                  Guardar nueva contraseña
                </Text>
              )}
            </Pressable>
          </View>
        )}
      </View>
    </View>
  );
}