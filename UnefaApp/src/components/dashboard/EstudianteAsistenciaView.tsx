<<<<<<< HEAD
import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
  View,
  Text,
  TextInput,
  Pressable,
  ActivityIndicator,
  Modal,
} from 'react-native';
import {
  UserPlus,
  Link2,
  BookPlus,
  CheckCircle2,
  Users,
  ChevronDown,
  ChevronUp,
  UserMinus,
  UserX,
  UserCheck,
  AlertCircle,
  HelpCircle,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import {
  activateCoordinator,
  assignCareerCoordinator,
  deactivateCoordinator,
  DirectorCareerItem,
  DirectorCoordinatorOption,
  getDirectorDashboard,
  registerCareer,
  registerCoordinator,
} from '@/services/director';

type PopupTone = 'info' | 'warning' | 'danger' | 'confirm';

interface PopupState {
  visible: boolean;
  tone: PopupTone;
  title: string;
  message: string;
  confirmLabel?: string;
  cancelLabel?: string;
  onConfirm?: () => void;
}

export function DirectorCoordinadoresView() {
  const [carreras, setCarreras] = useState<DirectorCareerItem[]>([]);
  const [coordinadores, setCoordinadores] = useState<DirectorCoordinatorOption[]>([]);
  const [isLoadingData, setIsLoadingData] = useState<boolean>(true);
  const [feedback, setFeedback] = useState<string | null>(null);

  const [popup, setPopup] = useState<PopupState>({
    visible: false,
    tone: 'info',
    title: '',
    message: '',
  });

  const openNotice = (tone: PopupTone, title: string, message: string) => {
    setPopup({
      visible: true,
      tone,
      title,
      message,
      confirmLabel: 'Entendido',
    });
  };

  const openConfirm = (
    tone: PopupTone,
    title: string,
    message: string,
    confirmLabel: string,
    onConfirm: () => void,
  ) => {
    setPopup({
      visible: true,
      tone,
      title,
      message,
      confirmLabel,
      cancelLabel: 'Cancelar',
      onConfirm,
    });
  };

  const closePopup = () => {
    setPopup((prev) => ({ ...prev, visible: false, onConfirm: undefined }));
  };

  // 1) Coordinadores, activar/desactivar y formulario desplegable "Registrar coordinador"
  const [showCoordForm, setShowCoordForm] = useState<boolean>(false);
  const [idType, setIdType] = useState<'V' | 'E' | 'P'>('V');
  const [idNumber, setIdNumber] = useState<string>('');
  const [firstName, setFirstName] = useState<string>('');
  const [lastName, setLastName] = useState<string>('');
  const [email, setEmail] = useState<string>('');
  const [password, setPassword] = useState<string>('');
  const [newCoordCareerId, setNewCoordCareerId] = useState<number | null>(null);
  const [isSavingCoord, setIsSavingCoord] = useState<boolean>(false);
  const [togglingCoordId, setTogglingCoordId] = useState<number | null>(null);

  // 2) Asignar / cambiar / quitar coordinador a carrera (paso a paso)
  const [showAssignPanel, setShowAssignPanel] = useState<boolean>(true);
  const [assignCareerId, setAssignCareerId] = useState<number | null>(null);
  const [assignCoordinatorId, setAssignCoordinatorId] = useState<number | null>(null);
  const [isAssigning, setIsAssigning] = useState<boolean>(false);

  // 3) Registrar carrera
  const [careerCode, setCareerCode] = useState<string>('');
  const [careerName, setCareerName] = useState<string>('');
  const [careerCoordId, setCareerCoordId] = useState<number | null>(null);
  const [isSavingCareer, setIsSavingCareer] = useState<boolean>(false);

  const activeCoordinadores = useMemo(
    () => coordinadores.filter((c) => c.is_active !== false),
    [coordinadores],
  );

  const loadCatalogs = useCallback(
    async (preferredCareerId?: number | null) => {
      setIsLoadingData(true);
      try {
        const payload = await getDirectorDashboard();
        const careerList = Array.isArray(payload?.carreras)
          ? payload.carreras.map((c) => ({
              ...c,
              id: Number(c.id),
              coordinador_id:
                c.coordinador_id !== null && c.coordinador_id !== undefined
                  ? Number(c.coordinador_id)
                  : null,
            }))
          : [];
        const coordList = Array.isArray(payload?.coordinadores)
          ? payload.coordinadores.map((coord) => ({
              ...coord,
              id: Number(coord.id),
              is_active: coord.is_active !== false,
            }))
          : [];

        const firstActiveId = coordList.find((c) => c.is_active !== false)?.id ?? null;

        setCarreras(careerList);
        setCoordinadores(coordList);

        const targetCareerId = preferredCareerId ?? assignCareerId;
        if (targetCareerId) {
          const found = careerList.find((c) => c.id === targetCareerId);
          if (found) {
            setAssignCareerId(found.id);
            setAssignCoordinatorId(found.coordinador_id ?? firstActiveId);
          }
        }
      } catch (err: any) {
        openNotice(
          'danger',
          'Error al cargar',
          err?.message || 'No se pudieron cargar carreras y coordinadores.',
        );
      } finally {
        setIsLoadingData(false);
      }
    },
    [assignCareerId],
  );

  useEffect(() => {
    loadCatalogs();
  }, []);

  const selectedCareer = useMemo(
    () => carreras.find((c) => c.id === assignCareerId) ?? null,
    [carreras, assignCareerId],
  );

  const handleSelectCareerToManage = (career: DirectorCareerItem) => {
    const cId = Number(career.id);
    setAssignCareerId(cId);
    const currentCoord =
      career.coordinador_id !== null && career.coordinador_id !== undefined
        ? Number(career.coordinador_id)
        : null;
    const firstActiveId = activeCoordinadores[0]?.id ?? null;
    setAssignCoordinatorId(currentCoord ?? firstActiveId);
  };

  const handleRegisterCoordinator = async () => {
    setFeedback(null);
    if (!idNumber.trim() || !firstName.trim() || !lastName.trim() || !email.trim() || !password) {
      openNotice(
        'warning',
        'Campos incompletos',
        'Completa cédula, nombre, apellido, correo y contraseña para registrar al coordinador.',
      );
      return;
    }

    setIsSavingCoord(true);
    try {
      const res = await registerCoordinator({
        id_type: idType,
        id_number: idNumber.replace(/\D+/g, ''),
        first_name: firstName.trim(),
        last_name: lastName.trim(),
        email: email.trim().toLowerCase(),
        password,
        career_id: newCoordCareerId !== null ? Number(newCoordCareerId) : null,
      });

      setFeedback(res?.message || 'Coordinador registrado correctamente.');
      setIdNumber('');
      setFirstName('');
      setLastName('');
      setEmail('');
      setPassword('');
      setNewCoordCareerId(null);
      setShowCoordForm(false);
      await loadCatalogs();
      openNotice('info', 'Registro exitoso', res?.message || 'Coordinador registrado correctamente.');
    } catch (err: any) {
      openNotice(
        'danger',
        'No se pudo registrar',
        err?.message || 'Verifica los datos ingresados.',
      );
    } finally {
      setIsSavingCoord(false);
    }
  };

  const executeDeactivateCoordinator = async (coord: DirectorCoordinatorOption) => {
    setFeedback(null);
    const coordIdNum = Number(coord.id);
    setTogglingCoordId(coordIdNum);
    try {
      const res = await deactivateCoordinator(coordIdNum);
      setFeedback(res?.message || `Coordinador ${coord.nombre} desactivado.`);
      await loadCatalogs();
      openNotice(
        'info',
        'Coordinador desactivado',
        res?.message || `${coord.nombre} ha sido desactivado.`,
      );
    } catch (err: any) {
      openNotice(
        'danger',
        'No se pudo desactivar',
        err?.message || 'Ocurrió un error al desactivar el coordinador.',
      );
    } finally {
      setTogglingCoordId(null);
    }
  };

  const executeActivateCoordinator = async (coord: DirectorCoordinatorOption) => {
    setFeedback(null);
    const coordIdNum = Number(coord.id);
    setTogglingCoordId(coordIdNum);
    try {
      const res = await activateCoordinator(coordIdNum);
      setFeedback(res?.message || `Coordinador ${coord.nombre} activado.`);
      await loadCatalogs();
      openNotice(
        'info',
        'Coordinador activado',
        res?.message || `${coord.nombre} ya se encuentra activo.`,
      );
    } catch (err: any) {
      openNotice(
        'danger',
        'No se pudo activar',
        err?.message || 'Ocurrió un error al activar el coordinador.',
      );
    } finally {
      setTogglingCoordId(null);
    }
  };

  const handleConfirmToggleCoordinator = (coord: DirectorCoordinatorOption) => {
    const isCurrentlyActive = coord.is_active !== false;
    if (isCurrentlyActive) {
      openConfirm(
        'danger',
        'Desactivar coordinador',
        `¿Deseas desactivar a ${coord.nombre}? Se suspenderá su acceso activo y se liberará su carrera asignada.`,
        'Desactivar',
        () => executeDeactivateCoordinator(coord),
      );
    } else {
      openConfirm(
        'confirm',
        'Activar coordinador',
        `¿Deseas activar a ${coord.nombre}? Podrá ingresar y ser asignado a una carrera.`,
        'Activar',
        () => executeActivateCoordinator(coord),
      );
    }
  };

  const handleSaveCoordinatorAssignment = async () => {
    setFeedback(null);
    const careerIdNum = Number(assignCareerId);
    const coordinatorIdNum = assignCoordinatorId ? Number(assignCoordinatorId) : null;

    if (!careerIdNum) {
      openNotice('warning', 'Selecciona una carrera', 'Primero elige la carrera a gestionar.');
      return;
    }

    if (!coordinatorIdNum) {
      openNotice(
        'warning',
        'Selecciona un coordinador',
        'Elige un coordinador activo o usa el botón "Quitar".',
      );
      return;
    }

    const currentCoordId =
      selectedCareer?.coordinador_id !== null && selectedCareer?.coordinador_id !== undefined
        ? Number(selectedCareer.coordinador_id)
        : null;

    if (currentCoordId !== null && currentCoordId === coordinatorIdNum) {
      openNotice(
        'warning',
        'Coordinador ya asignado',
        'Este coordinador ya está asignado a la carrera seleccionada. Elige otro para cambiarlo.',
      );
      return;
    }

    setIsAssigning(true);
    try {
      const res = await assignCareerCoordinator({
        career_id: careerIdNum,
        coordinator_id: coordinatorIdNum,
      });

      setFeedback(res?.message || 'Coordinador actualizado correctamente.');
      await loadCatalogs(careerIdNum);
      openNotice(
        'info',
        'Asignación actualizada',
        res?.message || 'Coordinador actualizado correctamente.',
      );
    } catch (err: any) {
      openNotice(
        'danger',
        'No se pudo asignar',
        err?.message || 'Ocurrió un error al actualizar.',
      );
    } finally {
      setIsAssigning(false);
    }
  };

  const executeRemoveCareerCoordinator = async () => {
    setFeedback(null);
    const careerIdNum = Number(assignCareerId);
    if (!careerIdNum) return;

    setIsAssigning(true);
    try {
      const res = await assignCareerCoordinator({
        career_id: careerIdNum,
        coordinator_id: null,
      });

      setFeedback(res?.message || 'Coordinador eliminado de la carrera.');
      setAssignCoordinatorId(activeCoordinadores[0]?.id ?? null);
      await loadCatalogs(careerIdNum);
      openNotice(
        'info',
        'Coordinador removido',
        res?.message || 'Coordinador eliminado de la carrera.',
      );
    } catch (err: any) {
      openNotice(
        'danger',
        'No se pudo quitar',
        err?.message || 'Ocurrió un error al quitar el coordinador.',
      );
    } finally {
      setIsAssigning(false);
    }
  };

  const handleConfirmRemoveCareerCoordinator = () => {
    const careerIdNum = Number(assignCareerId);
    if (!careerIdNum || !selectedCareer) return;

    const currentCoordId =
      selectedCareer.coordinador_id !== null && selectedCareer.coordinador_id !== undefined
        ? Number(selectedCareer.coordinador_id)
        : null;

    if (currentCoordId === null) {
      openNotice('warning', 'Sin coordinador', 'Esta carrera no tiene un coordinador asignado.');
      return;
    }

    openConfirm(
      'danger',
      'Quitar coordinador',
      `¿Seguro que deseas quitar a ${selectedCareer.coordinador} de ${selectedCareer.nombre}?`,
      'Quitar',
      executeRemoveCareerCoordinator,
    );
  };

  const handleRegisterCareer = async () => {
    setFeedback(null);
    if (!careerCode.trim() || !careerName.trim()) {
      openNotice(
        'warning',
        'Campos requeridos',
        'Ingresa el código y el nombre de la carrera.',
      );
      return;
    }

    setIsSavingCareer(true);
    try {
      const res = await registerCareer({
        career_code: careerCode.trim().toUpperCase(),
        career_name: careerName.trim(),
        coordinator_id: careerCoordId !== null ? Number(careerCoordId) : null,
      });

      setFeedback(res?.message || 'Carrera registrada correctamente.');
      setCareerCode('');
      setCareerName('');
      setCareerCoordId(null);
      await loadCatalogs();
      openNotice('info', 'Carrera registrada', res?.message || 'Carrera registrada correctamente.');
    } catch (err: any) {
      openNotice(
        'danger',
        'No se pudo registrar',
        err?.message || 'Verifica los datos de la carrera.',
      );
    } finally {
      setIsSavingCareer(false);
    }
  };

  const isSameCoordinator =
    selectedCareer &&
    selectedCareer.coordinador_id !== null &&
    selectedCareer.coordinador_id !== undefined &&
    Number(selectedCareer.coordinador_id) === Number(assignCoordinatorId);

  const renderPopupIcon = () => {
    if (popup.tone === 'danger') {
      return <AlertCircle size={22} color="#dc2626" />;
    }
    if (popup.tone === 'warning') {
      return <AlertCircle size={22} color="#d97706" />;
    }
    if (popup.tone === 'confirm') {
      return <HelpCircle size={22} color="#059669" />;
    }
    return <CheckCircle2 size={22} color={UnefaColors.navy} />;
  };

  const getConfirmButtonColor = () => {
    if (popup.tone === 'danger') return '#dc2626';
    if (popup.tone === 'confirm') return '#059669';
    if (popup.tone === 'warning') return '#d97706';
    return UnefaColors.navy;
  };

  return (
    <View className="gap-5">
      {/* Mensaje emergente estilizado */}
      <Modal
        transparent
        visible={popup.visible}
        animationType="fade"
        onRequestClose={closePopup}>
        <View className="flex-1 bg-slate-950/55 items-center justify-center px-5">
          <View className="w-full max-w-[380px] bg-white rounded-[22px] p-5 border border-slate-200 gap-4">
            <View className="flex-row items-start gap-3">
              <View className="w-10 h-10 rounded-2xl bg-slate-100 items-center justify-center">
                {renderPopupIcon()}
              </View>
              <View className="flex-1 gap-1">
                <Text className="text-base font-black text-slate-900">{popup.title}</Text>
                <Text className="text-xs font-medium text-slate-600 leading-5">
                  {popup.message}
                </Text>
              </View>
            </View>

            <View className="flex-row justify-end gap-2 pt-1">
              {popup.cancelLabel ? (
                <Pressable
                  onPress={closePopup}
                  className="px-4 py-2.5 rounded-xl bg-slate-100 border border-slate-200 active:opacity-80">
                  <Text className="text-xs font-black text-slate-700">{popup.cancelLabel}</Text>
                </Pressable>
              ) : null}

              <Pressable
                onPress={() => {
                  const action = popup.onConfirm;
                  closePopup();
                  if (action) action();
                }}
                className="px-4 py-2.5 rounded-xl active:opacity-80"
                style={{ backgroundColor: getConfirmButtonColor() }}>
                <Text className="text-xs font-black text-white">
                  {popup.confirmLabel || 'Aceptar'}
                </Text>
              </Pressable>
            </View>
          </View>
        </View>
      </Modal>

      {feedback ? (
        <View className="bg-emerald-50 rounded-[18px] p-3.5 border border-emerald-200 flex-row items-center gap-2">
          <CheckCircle2 size={18} color="#059669" />
          <Text className="text-xs font-bold text-emerald-800 flex-1">{feedback}</Text>
        </View>
      ) : null}

      {isLoadingData ? (
        <View className="bg-white rounded-[18px] p-5 border border-slate-200 items-center">
          <ActivityIndicator size="small" color={UnefaColors.navy} />
          <Text className="text-xs font-semibold text-slate-500 mt-2">
            Cargando catálogos académicos...
          </Text>
        </View>
      ) : null}

      {/* 1. COORDINADORES REGISTRADOS, ACTIVAR / DESACTIVAR + REGISTRAR COORDINADOR */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200 gap-3">
        <View className="flex-row items-center justify-between gap-2">
          <View className="flex-row items-center gap-2 flex-1">
            <Users size={18} color={UnefaColors.navy} />
            <View className="flex-1">
              <Text className="text-[10px] font-black tracking-widest uppercase text-slate-400">
                COORDINADORES DEL NÚCLEO
              </Text>
              <Text className="text-base font-black text-slate-900">
                Coordinadores ({coordinadores.length})
              </Text>
            </View>
          </View>

          <Pressable
            onPress={() => setShowCoordForm((prev) => !prev)}
            className="flex-row items-center gap-1.5 px-3 py-2 rounded-xl active:opacity-80"
            style={{ backgroundColor: UnefaColors.navy }}>
            <UserPlus size={14} color="#ffffff" />
            <Text className="text-xs font-black text-white">Registrar coordinador</Text>
          </Pressable>
        </View>

        {coordinadores.length === 0 ? (
          <Text className="text-xs text-slate-400 py-1">
            No hay coordinadores registrados todavía.
          </Text>
        ) : (
          <View className="gap-1.5">
            {coordinadores.map((coord) => {
              const isActive = coord.is_active !== false;
              const assignedCareers = carreras
                .filter((c) => Number(c.coordinador_id) === Number(coord.id))
                .map((c) => c.nombre);
              const isBusy = togglingCoordId === Number(coord.id);

              return (
                <View
                  key={coord.id}
                  className="bg-slate-50 rounded-xl px-3 py-2.5 border border-slate-200 flex-row items-center justify-between gap-2">
                  <View className="flex-1">
                    <View className="flex-row items-center gap-1.5 flex-wrap">
                      <Text className="text-xs font-black text-slate-900">{coord.nombre}</Text>
                      <View
                        className={`px-2 py-0.5 rounded-md ${
                          isActive ? 'bg-emerald-100' : 'bg-amber-100'
                        }`}>
                        <Text
                          className={`text-[10px] font-black ${
                            isActive ? 'text-emerald-800' : 'text-amber-800'
                          }`}>
                          {isActive ? 'Activo' : 'Inactivo'}
                        </Text>
                      </View>
                    </View>
                    <Text className="text-[11px] font-semibold text-slate-500 mt-0.5">
                      {assignedCareers.length > 0
                        ? `Carrera: ${assignedCareers.join(', ')}`
                        : 'Sin carrera asignada'}
                    </Text>
                  </View>

                  <Pressable
                    disabled={isBusy}
                    onPress={() => handleConfirmToggleCoordinator(coord)}
                    className={`flex-row items-center gap-1 px-2.5 py-1.5 rounded-lg border active:opacity-80 disabled:opacity-50 ${
                      isActive
                        ? 'bg-red-50 border-red-200'
                        : 'bg-emerald-50 border-emerald-200'
                    }`}>
                    {isActive ? (
                      <>
                        <UserX size={13} color="#dc2626" />
                        <Text className="text-[11px] font-black text-red-700">
                          {isBusy ? 'Desactivando...' : 'Desactivar'}
                        </Text>
                      </>
                    ) : (
                      <>
                        <UserCheck size={13} color="#059669" />
                        <Text className="text-[11px] font-black text-emerald-700">
                          {isBusy ? 'Activando...' : 'Activar'}
                        </Text>
                      </>
                    )}
                  </Pressable>
                </View>
              );
            })}
          </View>
        )}

        {showCoordForm ? (
          <View className="mt-1 pt-3 border-t border-slate-200 gap-3">
            <Text className="text-xs font-black text-slate-800">
              Nuevo coordinador académico
            </Text>

            <View className="flex-row gap-2">
              {(['V', 'E', 'P'] as const).map((tipo) => {
                const active = idType === tipo;
                return (
                  <Pressable
                    key={tipo}
                    onPress={() => setIdType(tipo)}
                    className={`px-3 py-2 rounded-xl border ${
                      active ? 'bg-slate-900 border-slate-900' : 'bg-slate-50 border-slate-200'
                    }`}>
                    <Text
                      className={`text-xs font-black ${active ? 'text-white' : 'text-slate-700'}`}>
                      {tipo}
                    </Text>
                  </Pressable>
                );
              })}
              <TextInput
                value={idNumber}
                onChangeText={(txt) => setIdNumber(txt.replace(/\D+/g, ''))}
                placeholder="Cédula (solo números)"
                keyboardType="numeric"
                placeholderTextColor="#94a3b8"
                className="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-900"
              />
            </View>

            <View className="flex-row gap-2">
              <TextInput
                value={firstName}
                onChangeText={setFirstName}
                placeholder="Nombre"
                placeholderTextColor="#94a3b8"
                className="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-900"
              />
              <TextInput
                value={lastName}
                onChangeText={setLastName}
                placeholder="Apellido"
                placeholderTextColor="#94a3b8"
                className="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-900"
              />
            </View>

            <TextInput
              value={email}
              onChangeText={setEmail}
              placeholder="Correo electrónico"
              keyboardType="email-address"
              autoCapitalize="none"
              placeholderTextColor="#94a3b8"
              className="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-900"
            />

            <TextInput
              value={password}
              onChangeText={setPassword}
              placeholder="Contraseña (8-16 car., Mayús, minús, #$/&+)"
              secureTextEntry
              placeholderTextColor="#94a3b8"
              className="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-900"
            />

            {carreras.length > 0 ? (
              <View className="gap-1.5">
                <Text className="text-[11px] font-bold text-slate-600">
                  Asignar carrera al crear (opcional):
                </Text>
                <View className="flex-row flex-wrap gap-1.5">
                  <Pressable
                    onPress={() => setNewCoordCareerId(null)}
                    className={`px-2.5 py-1.5 rounded-lg border ${
                      newCoordCareerId === null
                        ? 'bg-slate-900 border-slate-900'
                        : 'bg-slate-50 border-slate-200'
                    }`}>
                    <Text
                      className={`text-[11px] font-bold ${
                        newCoordCareerId === null ? 'text-white' : 'text-slate-700'
                      }`}>
                      Ninguna
                    </Text>
                  </Pressable>
                  {carreras.map((c) => {
                    const cId = Number(c.id);
                    const selected = newCoordCareerId === cId;
                    return (
                      <Pressable
                        key={cId}
                        onPress={() => setNewCoordCareerId(cId)}
                        className={`px-2.5 py-1.5 rounded-lg border ${
                          selected
                            ? 'bg-slate-900 border-slate-900'
                            : 'bg-slate-50 border-slate-200'
                        }`}>
                        <Text
                          className={`text-[11px] font-bold ${
                            selected ? 'text-white' : 'text-slate-700'
                          }`}>
                          {c.nombre}
                        </Text>
                      </Pressable>
                    );
                  })}
                </View>
              </View>
            ) : null}

            <Pressable
              disabled={isSavingCoord}
              onPress={handleRegisterCoordinator}
              className="py-3 rounded-xl items-center justify-center active:opacity-80"
              style={{ backgroundColor: UnefaColors.navy }}>
              <Text className="text-xs font-black text-white">
                {isSavingCoord ? 'Guardando coordinador...' : 'Guardar coordinador'}
              </Text>
            </Pressable>
          </View>
        ) : null}
      </View>

      {/* 2. ASIGNAR / CAMBIAR / QUITAR COORDINADOR DE CARRERA */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200 gap-3">
        <Pressable
          onPress={() => setShowAssignPanel((prev) => !prev)}
          className="flex-row items-center justify-between">
          <View className="flex-row items-center gap-2 flex-1">
            <Link2 size={18} color={UnefaColors.blue} />
            <View className="flex-1">
              <Text className="text-[10px] font-black tracking-widest uppercase text-slate-400">
                VINCULACIÓN ACADÉMICA
              </Text>
              <Text className="text-base font-black text-slate-900">
                Asignar coordinador a carrera
              </Text>
            </View>
          </View>
          {showAssignPanel ? (
            <ChevronUp size={18} color="#475569" />
          ) : (
            <ChevronDown size={18} color="#475569" />
          )}
        </Pressable>

        {showAssignPanel ? (
          <View className="gap-3 pt-1">
            <View className="gap-1.5">
              <Text className="text-[11px] font-bold text-slate-700">
                1. Elige primero la carrera:
              </Text>
              <View className="flex-row flex-wrap gap-1.5">
                {carreras.map((c) => {
                  const cId = Number(c.id);
                  const selected = assignCareerId === cId;
                  return (
                    <Pressable
                      key={cId}
                      onPress={() => handleSelectCareerToManage(c)}
                      className={`px-3 py-2 rounded-xl border ${
                        selected
                          ? 'bg-blue-700 border-blue-700'
                          : 'bg-slate-50 border-slate-200'
                      }`}>
                      <Text
                        className={`text-xs font-bold ${
                          selected ? 'text-white' : 'text-slate-800'
                        }`}>
                        {c.nombre}
                      </Text>
                    </Pressable>
                  );
                })}
              </View>
            </View>

            {selectedCareer ? (
              <View className="bg-slate-50 rounded-2xl p-3 border border-slate-200 gap-3">
                <View className="flex-row items-center justify-between gap-2">
                  <View className="flex-1">
                    <Text className="text-[11px] font-bold text-slate-500">
                      Coordinador actual en {selectedCareer.nombre}:
                    </Text>
                    <Text className="text-xs font-black text-slate-900 mt-0.5">
                      {selectedCareer.coordinador || 'Sin coordinador asignado'}
                    </Text>
                  </View>

                  {selectedCareer.coordinador_id ? (
                    <Pressable
                      disabled={isAssigning}
                      onPress={handleConfirmRemoveCareerCoordinator}
                      className="flex-row items-center gap-1 px-2.5 py-2 rounded-xl bg-red-50 border border-red-200 active:opacity-80">
                      <UserMinus size={14} color="#dc2626" />
                      <Text className="text-[11px] font-black text-red-700">Quitar</Text>
                    </Pressable>
                  ) : null}
                </View>

                <View className="gap-1.5">
                  <Text className="text-[11px] font-bold text-slate-700">
                    2. Elige el coordinador activo para asignar o cambiar:
                  </Text>
                  {activeCoordinadores.length === 0 ? (
                    <Text className="text-xs text-slate-400">
                      No hay coordinadores activos disponibles.
                    </Text>
                  ) : (
                    <View className="flex-row flex-wrap gap-1.5">
                      {activeCoordinadores.map((coord) => {
                        const coordId = Number(coord.id);
                        const selected = Number(assignCoordinatorId) === coordId;
                        const isCurrentOnCareer =
                          Number(selectedCareer.coordinador_id) === coordId;

                        return (
                          <Pressable
                            key={coordId}
                            onPress={() => setAssignCoordinatorId(coordId)}
                            className={`px-3 py-2 rounded-xl border ${
                              selected
                                ? 'bg-slate-900 border-slate-900'
                                : 'bg-white border-slate-200'
                            }`}>
                            <Text
                              className={`text-xs font-bold ${
                                selected ? 'text-white' : 'text-slate-800'
                              }`}>
                              {coord.nombre}
                              {isCurrentOnCareer ? ' (Actual)' : ''}
                            </Text>
                          </Pressable>
                        );
                      })}
                    </View>
                  )}
                </View>

                {isSameCoordinator ? (
                  <Text className="text-[11px] font-bold text-amber-700">
                    Este coordinador ya está asignado a {selectedCareer.nombre}. Selecciona otro para cambiarlo.
                  </Text>
                ) : null}

                <Pressable
                  disabled={
                    isAssigning ||
                    !assignCoordinatorId ||
                    activeCoordinadores.length === 0 ||
                    Boolean(isSameCoordinator)
                  }
                  onPress={handleSaveCoordinatorAssignment}
                  className="py-3 rounded-xl items-center justify-center active:opacity-80 disabled:opacity-50"
                  style={{ backgroundColor: UnefaColors.blue }}>
                  <Text className="text-xs font-black text-white">
                    {isAssigning
                      ? 'Guardando cambio...'
                      : selectedCareer.coordinador_id
                        ? 'Cambiar coordinador de carrera'
                        : 'Asignar coordinador de carrera'}
                  </Text>
                </Pressable>
              </View>
            ) : (
              <Text className="text-xs text-slate-400">
                Toca una carrera arriba para ver su coordinador y asignarlo, cambiarlo o quitarlo.
              </Text>
            )}
          </View>
        ) : null}
      </View>

      {/* 3. REGISTRAR CARRERA */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200 gap-3">
        <View className="flex-row items-center gap-2">
          <BookPlus size={18} color="#0d9488" />
          <View>
            <Text className="text-[10px] font-black tracking-widest uppercase text-slate-400">
              OFERTA ACADÉMICA
            </Text>
            <Text className="text-base font-black text-slate-900">Registrar carrera</Text>
          </View>
        </View>

        <TextInput
          value={careerCode}
          onChangeText={setCareerCode}
          placeholder="Código de carrera (ej. SIS, TEL, ADM)"
          autoCapitalize="characters"
          placeholderTextColor="#94a3b8"
          className="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-900"
        />

        <TextInput
          value={careerName}
          onChangeText={setCareerName}
          placeholder="Nombre de la carrera"
          placeholderTextColor="#94a3b8"
          className="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-semibold text-slate-900"
        />

        {activeCoordinadores.length > 0 ? (
          <View className="gap-1.5">
            <Text className="text-[11px] font-bold text-slate-600">
              Coordinador inicial (opcional):
            </Text>
            <View className="flex-row flex-wrap gap-1.5">
              <Pressable
                onPress={() => setCareerCoordId(null)}
                className={`px-2.5 py-1.5 rounded-lg border ${
                  careerCoordId === null
                    ? 'bg-slate-900 border-slate-900'
                    : 'bg-slate-50 border-slate-200'
                }`}>
                <Text
                  className={`text-[11px] font-bold ${
                    careerCoordId === null ? 'text-white' : 'text-slate-700'
                  }`}>
                  Sin asignar
                </Text>
              </Pressable>
              {activeCoordinadores.map((coord) => {
                const coordId = Number(coord.id);
                const selected = careerCoordId === coordId;
                return (
                  <Pressable
                    key={coordId}
                    onPress={() => setCareerCoordId(coordId)}
                    className={`px-2.5 py-1.5 rounded-lg border ${
                      selected
                        ? 'bg-slate-900 border-slate-900'
                        : 'bg-slate-50 border-slate-200'
                    }`}>
                    <Text
                      className={`text-[11px] font-bold ${
                        selected ? 'text-white' : 'text-slate-700'
                      }`}>
                      {coord.nombre}
                    </Text>
                  </Pressable>
                );
              })}
            </View>
          </View>
        ) : null}

        <Pressable
          disabled={isSavingCareer}
          onPress={handleRegisterCareer}
          className="py-3 rounded-xl items-center justify-center active:opacity-80"
          style={{ backgroundColor: '#0d9488' }}>
          <Text className="text-xs font-black text-white">
            {isSavingCareer ? 'Registrando carrera...' : 'Registrar carrera'}
          </Text>
        </Pressable>
      </View>
    </View>
  );
}
=======
/** Registro de asistencias del estudiante: métricas, justificativo digital y avance por cátedra con mínimo 75%. */
import React, { useState } from 'react';
import { View, Text, Pressable, StyleSheet } from 'react-native';
import {
  ListChecks,
  CheckCircle2,
  Clock,
  Calendar,
  FileCheck2,
  AlertTriangle,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { RoleConfig } from './types';
import { MetricsGrid } from './MetricsGrid';

interface EstudianteAsistenciaViewProps {
  config: RoleConfig;
}

const SUBJECTS = [
  { code: 'SIS-701', name: 'Sistemas Distribuidos', prof: 'Prof. Elena Rivas Méndez', room: 'Lab Telemática 2', attendance: '96%', hours: '24/25 asistidas', status: 'Solvente' },
  { code: 'CIB-702', name: 'Ciberseguridad y Soberanía Nacional', prof: 'Prof. Carlos Morales', room: 'Aula A-04', attendance: '100%', hours: '20/20 asistidas', status: 'Solvente' },
  { code: 'TEL-703', name: 'Redes de Computadoras II', prof: 'Prof. Luis Sánchez', room: 'Aula C-10', attendance: '88%', hours: '22/25 asistidas', status: 'Solvente' },
  { code: 'PRY-704', name: 'Metodología y Proyecto Especial', prof: 'Prof. Carmen Gómez', room: 'Aula A-02', attendance: '95%', hours: '19/20 asistidas', status: 'Solvente' },
  { code: 'SOF-705', name: 'Ingeniería de Software Crítico', prof: 'Dr. Marcos Peña', room: 'Lab 3', attendance: '92%', hours: '23/25 asistidas', status: 'Solvente' },
];

export function EstudianteAsistenciaView({ config: _config }: EstudianteAsistenciaViewProps) {
  const [justificationSent, setJustificationSent] = useState(false);

  return (
    <View className="gap-5">
      {/* Encabezado */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row items-center gap-2 mb-1">
          <ListChecks size={18} color={UnefaColors.blue} />
          <Text
            className="text-[10px] font-black tracking-widest uppercase"
            style={{ color: UnefaColors.blue }}>
            CONTROL DE ASISTENCIAS
          </Text>
        </View>
        <Text className="text-lg font-black text-slate-900 mb-1">
          Registro Oficial de Asistencias
        </Text>
        <Text className="text-xs text-slate-500 leading-relaxed">
          Seguimiento consolidado de asistencia por cátedra y estado de solvencia reglamentaria
          para el período 2026-I.
        </Text>
      </View>

      {/* Métricas de Asistencia */}
      <MetricsGrid
        items={[
          { value: '94.5%', label: 'Asistencia global', valueColor: UnefaColors.green },
          { value: '108/115', label: 'Horas asistidas', valueColor: UnefaColors.blue },
          { value: '5', label: 'Cátedras solventes', valueColor: '#0d9488' },
          { value: '0', label: 'Inasistencias críticas', valueColor: UnefaColors.green },
        ]}
      />

      {/* Justificación de inasistencia */}
      {justificationSent ? (
        <View className="flex-row items-center gap-3 bg-emerald-50 border border-emerald-300 rounded-2xl p-4">
          <CheckCircle2 size={20} color="#059669" />
          <View className="flex-1">
            <Text className="text-xs font-black text-emerald-900">
              Solicitud de Justificación Enviada
            </Text>
            <Text className="text-[11px] text-emerald-700">
              Su justificativo fue registrado para revisión por la Coordinación Académica.
            </Text>
          </View>
        </View>
      ) : (
        <View className="bg-white rounded-[18px] p-4 border border-slate-200">
          <View className="flex-row items-center justify-between mb-2">
            <View className="flex-row items-center gap-2">
              <FileCheck2 size={16} color={UnefaColors.blue} />
              <Text className="text-xs font-black text-slate-900">
                Justificación de Inasistencia
              </Text>
            </View>
            <View className="px-2 py-0.5 rounded bg-blue-50">
              <Text className="text-[10px] font-bold text-unefa-blue">Digital</Text>
            </View>
          </View>
          <Text className="text-xs text-slate-500 mb-3 leading-4">
            Si tuviste una falta justificada por motivos de salud o laborales, puedes consignar tu
            comprobante digital.
          </Text>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Consignar justificativo de inasistencia"
            onPress={() => setJustificationSent(true)}
            className="py-2.5 px-4 rounded-xl items-center bg-slate-100 border border-slate-300 active:bg-slate-200">
            <Text className="text-xs font-black text-slate-800">
              Consignar Justificativo Médico / Laboral
            </Text>
          </Pressable>
        </View>
      )}

      {/* Listado de Asignaturas */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row justify-between items-start mb-3.5">
          <View>
            <Text className="text-base font-black text-slate-900">
              Asignaturas Inscritas
            </Text>
            <Text className="text-xs text-slate-400">
              Porcentaje acumulado por materia
            </Text>
          </View>
          <View className="flex-row items-center gap-1 bg-green-100 px-2 py-1 rounded-lg">
            <CheckCircle2 size={12} color={UnefaColors.green} />
            <Text className="text-[11px] font-black text-green-700">100% Solvente</Text>
          </View>
        </View>

        {SUBJECTS.map((item, idx) => (
          <View
            key={idx}
            className="bg-slate-50 rounded-2xl p-3.5 mb-2.5 border border-slate-200">
            <View className="flex-row justify-between items-center mb-1.5">
              <View className="bg-slate-200 px-1.5 py-0.5 rounded-md">
                <Text className="text-[10px] font-black text-slate-700 font-mono">
                  {item.code}
                </Text>
              </View>
              <View
                className="px-2 py-0.5 rounded-xl"
                style={{ backgroundColor: 'rgba(4, 15, 217, 0.1)' }}>
                <Text className="text-[11px] font-black" style={{ color: UnefaColors.blue }}>
                  {item.attendance}
                </Text>
              </View>
            </View>

            <Text className="text-sm font-black text-slate-900 mb-0.5">{item.name}</Text>
            <Text className="text-xs text-slate-500 mb-2">{item.prof}</Text>

            <View className="flex-row justify-between items-center pt-2" style={styles.footerBorder}>
              <View className="flex-row items-center gap-1">
                <Clock size={12} color="#64748b" />
                <Text className="text-[11px] font-semibold text-slate-400">{item.room}</Text>
              </View>
              <Text className="text-[11px] font-bold" style={{ color: UnefaColors.blue }}>
                {item.hours}
              </Text>
            </View>
          </View>
        ))}

        <View className="flex-row items-center gap-2 mt-2 pt-2 border-t border-slate-100 justify-center">
          <AlertTriangle size={14} color="#d97706" />
          <Text className="text-[11px] font-semibold text-slate-500">
            Límite mínimo aprobatorio reglamentario: 75% de asistencia
          </Text>
        </View>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  footerBorder: {
    borderTopWidth: StyleSheet.hairlineWidth,
    borderTopColor: '#e2e8f0',
  },
});
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069
