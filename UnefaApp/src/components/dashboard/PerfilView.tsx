<<<<<<< HEAD
import React, { useEffect, useState } from 'react';
import {
  View,
  Text,
  TextInput,
  Pressable,
  ActivityIndicator,
  Alert,
} from 'react-native';
import {
  User,
  Shield,
  IdCard,
  GraduationCap,
=======
/** Perfil de usuario: datos de identificación derivados del rol y formulario de cambio de contraseña con logout. */
import React, { useState } from 'react';
import { View, Text, TextInput, Pressable } from 'react-native';
import {
  User,
  Shield,
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
  KeyRound,
  Eye,
  EyeOff,
  CheckCircle2,
<<<<<<< HEAD
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { RoleConfig } from './types';
import { apiRequest } from '@/services/api';
import { getToken } from '@/services/tokenStorage';

interface PerfilViewProps {
  config: RoleConfig;
  token?: string | null;
  onLogout?: () => void;
}

const PASSWORD_REGEX = /^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[#$\/&+]).{8,16}$/;

export function PerfilView({ config, token: propToken }: PerfilViewProps) {
  const [resolvedToken, setResolvedToken] = useState<string | null>(propToken ?? null);
  const [isFormOpen, setIsFormOpen] = useState(false);

=======
  AlertCircle,
  IdCard,
  Mail,
  GraduationCap,
  LogOut,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { RoleConfig } from './types';

interface PerfilViewProps {
  config: RoleConfig;
  onLogout?: () => void;
}

export function PerfilView({ config, onLogout }: PerfilViewProps) {
  // Estados para el reseteo de contraseña
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');

  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew] = useState(false);
  const [showConfirm, setShowConfirm] = useState(false);

<<<<<<< HEAD
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [feedbackError, setFeedbackError] = useState<string | null>(null);
  const [feedbackSuccess, setFeedbackSuccess] = useState<string | null>(null);

  useEffect(() => {
    if (propToken) {
      setResolvedToken(propToken);
      return;
    }

    let active = true;
    getToken()
      .then((t) => {
        if (active) setResolvedToken(t);
      })
      .catch(() => {
        if (active) setResolvedToken(null);
      });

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

    setFeedbackError(null);
    setFeedbackSuccess(null);

    const validationError = validatePasswordForm();
    if (validationError) {
      setFeedbackError(validationError);
      return;
    }

    const activeToken = resolvedToken ?? (await getToken());
    if (!activeToken) {
      setFeedbackError('No se encontró una sesión activa. Inicia sesión nuevamente.');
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
        }
      );

      setCurrentPassword('');
      setNewPassword('');
      setConfirmPassword('');
      setFeedbackSuccess(
        response?.message || 'Contraseña actualizada correctamente.'
      );
      Alert.alert(
        'Contraseña actualizada',
        response?.message || 'Tu contraseña institucional ha sido modificada.'
      );
    } catch (err: any) {
      const msg =
        err?.message || 'No se pudo actualizar la contraseña. Verifica tus datos.';
      setFeedbackError(msg);
    } finally {
      setIsSubmitting(false);
    }
=======
  const [errorMessage, setErrorMessage] = useState('');
  const [successMessage, setSuccessMessage] = useState('');

  // Generar correo institucional representativo según el nombre
  const emailUsername = config.name
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .split(' ')
    .slice(0, 2)
    .join('.');
  const institutionalEmail = `${emailUsername}@unefa.edu.ve`;

  const handleResetPassword = () => {
    setErrorMessage('');
    setSuccessMessage('');

    if (!currentPassword.trim()) {
      setErrorMessage('Debe ingresar su contraseña institucional actual.');
      return;
    }

    if (newPassword.length < 8) {
      setErrorMessage('La nueva contraseña debe tener al menos 8 caracteres.');
      return;
    }

    if (newPassword !== confirmPassword) {
      setErrorMessage('La confirmación de la contraseña no coincide.');
      return;
    }

    // Éxito simulado
    setSuccessMessage(
      '¡Contraseña actualizada exitosamente! Sus credenciales han sido renovadas para este período académico.'
    );
    setCurrentPassword('');
    setNewPassword('');
    setConfirmPassword('');
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
  };

  return (
    <View className="gap-5">
<<<<<<< HEAD
=======
      {/* Encabezado */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row items-center gap-2 mb-1">
          <Shield size={16} color={UnefaColors.blue} />
          <Text
            className="text-[10px] font-black tracking-widest uppercase"
            style={{ color: UnefaColors.blue }}>
            PERFIL Y SEGURIDAD INSTITUCIONAL
          </Text>
        </View>
        <Text className="text-lg font-black text-slate-900 mb-1">
          Mi Perfil de Usuario
        </Text>
<<<<<<< HEAD
      </View>

=======
        <Text className="text-xs text-slate-500 leading-relaxed">
          Consulta y verificación de datos de identificación oficial y opciones de reseteo de
          credenciales de acceso.
        </Text>
      </View>

      {/* Sección 1: Datos de Identificación */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row items-center justify-between mb-4 pb-3 border-b border-slate-100">
          <View className="flex-row items-center gap-2">
            <IdCard size={18} color={UnefaColors.navy} />
            <Text className="text-sm font-black text-slate-900">
              Datos de Identificación
            </Text>
          </View>
<<<<<<< HEAD
        </View>

        <View className="bg-slate-50 rounded-2xl p-4 border border-slate-200">
=======
          <View
            className="px-2.5 py-0.5 rounded-full"
            style={{ backgroundColor: config.badgeBg }}>
            <Text
              className="text-[10px] font-black"
              style={{ color: config.badgeColor }}>
              {config.badge}
            </Text>
          </View>
        </View>

        {/* Tarjeta de identificación */}
        <View className="bg-slate-50 rounded-2xl p-4 border border-slate-200 mb-4">
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
          <View className="flex-row items-center gap-3.5 mb-3.5">
            <View
              className="w-14 h-14 rounded-2xl items-center justify-center border-2"
              style={{
                backgroundColor: UnefaColors.navy,
                borderColor: UnefaColors.gold,
              }}>
              <User size={28} color="#ffffff" />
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

<<<<<<< HEAD
=======
          {/* Grid de campos de identificación */}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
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
<<<<<<< HEAD
=======

>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
            <View className="flex-row justify-between items-center">
              <View className="flex-row items-center gap-1.5">
                <GraduationCap size={14} color="#64748b" />
                <Text className="text-xs font-bold text-slate-500">Carrera:</Text>
              </View>
              <Text className="text-xs font-bold text-slate-800 text-right max-w-[200px]">
                {config.department}
              </Text>
            </View>
<<<<<<< HEAD
=======

            <View className="flex-row justify-between items-center">
              <View className="flex-row items-center gap-1.5">
                <Mail size={14} color="#64748b" />
                <Text className="text-xs font-bold text-slate-500">Correo institucional:</Text>
              </View>
              <Text className="text-xs font-mono font-bold text-unefa-blue">
                {institutionalEmail}
              </Text>
            </View>


            <View className="flex-row justify-between items-center">
              <Text className="text-xs font-bold text-slate-500">Régimen académico:</Text>
              <Text className="text-xs font-bold text-slate-700">
                {config.subtitle}
              </Text>
            </View>
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
          </View>
        </View>
      </View>

<<<<<<< HEAD
      {/* Seguridad: Cambiar contraseña */}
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
              setFeedbackError(null);
              setFeedbackSuccess(null);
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

        {feedbackSuccess && (
          <View className="flex-row items-center gap-2 bg-emerald-50 border border-emerald-300 rounded-xl p-3 mb-3">
            <CheckCircle2 size={18} color="#059669" />
            <Text className="flex-1 text-xs font-bold text-emerald-800">
              {feedbackSuccess}
            </Text>
          </View>
        )}

        {feedbackError && (
          <View className="bg-red-50 border border-red-200 rounded-xl p-3 mb-3">
            <Text className="text-xs font-bold text-red-700">{feedbackError}</Text>
          </View>
        )}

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
=======
      {/* Sección 2: Opciones para Resetear Contraseña */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row items-center gap-2 mb-1">
          <KeyRound size={18} color={UnefaColors.blue} />
          <Text className="text-sm font-black text-slate-900">
            Opciones para Resetear Contraseña
          </Text>
        </View>
        <Text className="text-xs text-slate-500 mb-4">
          Actualice su clave de acceso para proteger su carnet digital y registros académicos.
        </Text>

        {/* Mensajes de error o éxito */}
        {errorMessage ? (
          <View className="flex-row items-center gap-2 bg-rose-50 border border-rose-300 rounded-xl p-3 mb-3">
            <AlertCircle size={16} color="#e11d48" />
            <Text className="text-xs font-bold text-rose-700 flex-1">
              {errorMessage}
            </Text>
          </View>
        ) : null}

        {successMessage ? (
          <View className="flex-row items-center gap-2 bg-emerald-50 border border-emerald-300 rounded-xl p-3 mb-3">
            <CheckCircle2 size={16} color="#059669" />
            <Text className="text-xs font-bold text-emerald-800 flex-1">
              {successMessage}
            </Text>
          </View>
        ) : null}

        {/* Formulario */}
        <View className="gap-3">
          {/* Contraseña actual */}
          <View>
            <Text className="text-xs font-extrabold uppercase text-slate-700 mb-1">
              Contraseña actual *
            </Text>
            <View className="flex-row items-center bg-slate-50 border border-slate-300 rounded-xl px-3 h-11 focus:border-unefa-blue focus:bg-white">
              <TextInput
                value={currentPassword}
                onChangeText={setCurrentPassword}
                secureTextEntry={!showCurrent}
                placeholder="Ingrese contraseña actual"
                placeholderTextColor="#94a3b8"
                className="flex-1 text-xs text-slate-900 font-medium"
              />
              <Pressable
                onPress={() => setShowCurrent(!showCurrent)}
                hitSlop={8}
                accessibilityRole="button"
                accessibilityLabel="Alternar visualización de contraseña actual">
                {showCurrent ? (
                  <EyeOff size={16} color="#64748b" />
                ) : (
                  <Eye size={16} color="#64748b" />
                )}
              </Pressable>
            </View>
          </View>

          {/* Nueva contraseña */}
          <View>
            <Text className="text-xs font-extrabold uppercase text-slate-700 mb-1">
              Nueva contraseña institucional *
            </Text>
            <View className="flex-row items-center bg-slate-50 border border-slate-300 rounded-xl px-3 h-11 focus:border-unefa-blue focus:bg-white">
              <TextInput
                value={newPassword}
                onChangeText={setNewPassword}
                secureTextEntry={!showNew}
                placeholder="Mínimo 8 caracteres"
                placeholderTextColor="#94a3b8"
                className="flex-1 text-xs text-slate-900 font-medium"
              />
              <Pressable
                onPress={() => setShowNew(!showNew)}
                hitSlop={8}
                accessibilityRole="button"
                accessibilityLabel="Alternar visualización de nueva contraseña">
                {showNew ? (
                  <EyeOff size={16} color="#64748b" />
                ) : (
                  <Eye size={16} color="#64748b" />
                )}
              </Pressable>
            </View>
          </View>

          {/* Confirmar nueva contraseña */}
          <View>
            <Text className="text-xs font-extrabold uppercase text-slate-700 mb-1">
              Confirmar nueva contraseña *
            </Text>
            <View className="flex-row items-center bg-slate-50 border border-slate-300 rounded-xl px-3 h-11 focus:border-unefa-blue focus:bg-white">
              <TextInput
                value={confirmPassword}
                onChangeText={setConfirmPassword}
                secureTextEntry={!showConfirm}
                placeholder="Repita la nueva contraseña"
                placeholderTextColor="#94a3b8"
                className="flex-1 text-xs text-slate-900 font-medium"
              />
              <Pressable
                onPress={() => setShowConfirm(!showConfirm)}
                hitSlop={8}
                accessibilityRole="button"
                accessibilityLabel="Alternar visualización de confirmación de contraseña">
                {showConfirm ? (
                  <EyeOff size={16} color="#64748b" />
                ) : (
                  <Eye size={16} color="#64748b" />
                )}
              </Pressable>
            </View>
          </View>

          {/* Botón Actualizar */}
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Actualizar contraseña"
            onPress={handleResetPassword}
            className="mt-2 py-3 rounded-xl items-center active:opacity-90"
            style={{ backgroundColor: UnefaColors.blue }}>
            <Text className="text-xs font-black text-white">
              Actualizar Contraseña
            </Text>
          </Pressable>

          {/* Opción adicional: Recuperación alternativa */}
          <View className="mt-2 pt-3 border-t border-slate-100 items-center">
            <Text className="text-[11px] text-slate-500 text-center">
              ¿Olvidó su contraseña actual? Puede restablecerla mediante las{' '}
              <Text className="font-bold text-unefa-blue">
                Preguntas de Seguridad (RF-04)
              </Text>{' '}
              configuradas en su expediente.
            </Text>
          </View>
        </View>
      </View>

      {/* Opción de cierre de sesión */}
      {onLogout && (
        <View className="items-center pb-2">
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Cerrar sesión institucional"
            onPress={onLogout}
            className="flex-row items-center gap-2 py-3 px-5 rounded-xl bg-slate-100 border border-slate-300 active:bg-slate-200">
            <LogOut size={16} color={UnefaColors.navy} />
            <Text className="text-xs font-black" style={{ color: UnefaColors.navy }}>
              Cerrar sesión institucional
            </Text>
          </Pressable>
        </View>
      )}
    </View>
  );
}
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
