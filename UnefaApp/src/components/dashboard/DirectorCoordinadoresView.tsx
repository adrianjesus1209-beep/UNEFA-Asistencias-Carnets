import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
  Modal,
  Pressable,
  ScrollView,
  Text,
  TextInput,
  View,
} from 'react-native';
import {
  BookPlus,
  ChevronDown,
  ChevronUp,
  GraduationCap,
  Link2,
  Search,
  UserCheck,
  UserMinus,
  UserPlus,
  Users,
  UserX,
  X,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { useAlert } from '@/context/AlertContext';
import {
  activateCoordinator,
  assignCareerCoordinator,
  assignTeacherAsCoordinator,
  deactivateCoordinator,
  DirectorCareerItem,
  DirectorCoordinatorOption,
  DirectorTeacherOption,
  getDirectorDashboard,
  registerCareer,
  registerCoordinator,
} from '@/services/director';
import { ListSkeleton } from './SystemSkeletons';

export function DirectorCoordinadoresView() {
  const { showSuccess, showWarning, showError, showConfirm } = useAlert();

  const [carreras, setCarreras] = useState<DirectorCareerItem[]>([]);
  const [coordinadores, setCoordinadores] = useState<DirectorCoordinatorOption[]>([]);
  const [profesores, setProfesores] = useState<DirectorTeacherOption[]>([]);
  const [isLoadingData, setIsLoadingData] = useState<boolean>(true);

  // Modal: Registrar nuevo coordinador
  const [showCoordModal, setShowCoordModal] = useState<boolean>(false);
  const [idType, setIdType] = useState<'V' | 'E' | 'P'>('V');
  const [idNumber, setIdNumber] = useState<string>('');
  const [firstName, setFirstName] = useState<string>('');
  const [lastName, setLastName] = useState<string>('');
  const [email, setEmail] = useState<string>('');
  const [password, setPassword] = useState<string>('');
  const [newCoordCareerId, setNewCoordCareerId] = useState<number | null>(null);
  const [isSavingCoord, setIsSavingCoord] = useState<boolean>(false);
  const [togglingCoordId, setTogglingCoordId] = useState<number | null>(null);

  // Modal: Asignar una coordinación a un profesor existente
  const [showAssignTeacherModal, setShowAssignTeacherModal] = useState<boolean>(false);
  const [teacherSearch, setTeacherSearch] = useState<string>('');
  const [selectedTeacherId, setSelectedTeacherId] = useState<number | null>(null);
  const [selectedTeacherCareerId, setSelectedTeacherCareerId] = useState<number | null>(null);
  const [isAssigningTeacher, setIsAssigningTeacher] = useState<boolean>(false);

  // Panel: Vinculación carrera <-> coordinador
  const [showAssignPanel, setShowAssignPanel] = useState<boolean>(true);
  const [assignCareerId, setAssignCareerId] = useState<number | null>(null);
  const [assignCoordinatorId, setAssignCoordinatorId] = useState<number | null>(null);
  const [isAssigning, setIsAssigning] = useState<boolean>(false);

  // Formulario: Registrar nueva carrera
  const [showCareerForm, setShowCareerForm] = useState<boolean>(false);
  const [careerCode, setCareerCode] = useState<string>('');
  const [careerName, setCareerName] = useState<string>('');
  const [careerCoordId, setCareerCoordId] = useState<number | null>(null);
  const [isSavingCareer, setIsSavingCareer] = useState<boolean>(false);

  const activeCoordinadores = useMemo(
    () => coordinadores.filter((c) => c.is_active !== false),
    [coordinadores],
  );

  const filteredProfesores = useMemo(() => {
    const q = teacherSearch.trim().toLowerCase();
    if (!q) return profesores;
    return profesores.filter((p) => {
      const nameMatch = (p.nombre || '').toLowerCase().includes(q);
      const cedulaMatch = (p.cedula || '').toLowerCase().includes(q);
      const emailMatch = (p.email || '').toLowerCase().includes(q);
      return nameMatch || cedulaMatch || emailMatch;
    });
  }, [profesores, teacherSearch]);

  const loadCatalogs = useCallback(
    async (preferredCareerId?: number | null) => {
      setIsLoadingData(true);
      try {
        const payload: any = await getDirectorDashboard();
        const rawCareers =
          Array.isArray(payload?.catalogo_carreras) && payload.catalogo_carreras.length > 0
            ? payload.catalogo_carreras
            : Array.isArray(payload?.carreras)
              ? payload.carreras
              : [];

        const careerList: DirectorCareerItem[] = rawCareers.map((c: any) => ({
          ...c,
          id: Number(c.id),
          coordinador_id:
            c.coordinador_id !== null && c.coordinador_id !== undefined
              ? Number(c.coordinador_id)
              : null,
        }));

        const coordMap = new Map<number, DirectorCoordinatorOption>();
        if (Array.isArray(payload?.coordinadores)) {
          for (const coord of payload.coordinadores) {
            const id = Number(coord.id);
            if (!coordMap.has(id)) {
              coordMap.set(id, {
                ...coord,
                id,
                is_active: coord.is_active !== false,
              });
            }
          }
        }
        const coordList = Array.from(coordMap.values());
        const firstActiveId = coordList.find((c) => c.is_active !== false)?.id ?? null;

        const teacherList: DirectorTeacherOption[] = Array.isArray(payload?.profesores)
          ? payload.profesores.map((t: any) => ({
              ...t,
              id: Number(t.id),
            }))
          : [];

        setCarreras(careerList);
        setCoordinadores(coordList);
        setProfesores(teacherList);

        const targetCareerId = preferredCareerId ?? assignCareerId;
        if (targetCareerId) {
          const found = careerList.find((c) => c.id === targetCareerId);
          if (found) {
            setAssignCareerId(found.id);
            setAssignCoordinatorId(found.coordinador_id ?? firstActiveId);
          }
        }
      } catch (err: any) {
        showError(
          'Error al cargar',
          err?.message || 'No se pudieron cargar carreras, coordinadores y profesores.',
        );
      } finally {
        setIsLoadingData(false);
      }
    },
    [assignCareerId, showError],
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

  const resetCoordForm = () => {
    setIdType('V');
    setIdNumber('');
    setFirstName('');
    setLastName('');
    setEmail('');
    setPassword('');
    setNewCoordCareerId(null);
  };

  const handleRegisterCoordinator = async () => {
    if (!idNumber.trim() || !firstName.trim() || !lastName.trim() || !email.trim() || !password) {
      showWarning(
        'Campos incompletos',
        'Completa cédula, nombre, apellido, correo y contraseña para registrar al coordinador.',
      );
      return;
    }

    if (newCoordCareerId !== null) {
      const targetCareer = carreras.find((c) => Number(c.id) === Number(newCoordCareerId));
      if (targetCareer?.coordinador_id) {
        showError(
          'Carrera ocupada',
          `La carrera ${targetCareer.nombre} ya tiene un coordinador asignado. Cada carrera solo puede tener uno.`,
        );
        return;
      }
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

      resetCoordForm();
      setShowCoordModal(false);
      await loadCatalogs();
      showSuccess('Registro exitoso', res?.message || 'Coordinador registrado correctamente.');
    } catch (err: any) {
      showError('No se pudo registrar', err?.message || 'Verifica los datos ingresados.');
    } finally {
      setIsSavingCoord(false);
    }
  };

  const handleAssignTeacherCoordinator = async () => {
    if (!selectedTeacherId) {
      showWarning('Selecciona un profesor', 'Elige un profesor de la lista para continuar.');
      return;
    }

    if (!selectedTeacherCareerId) {
      showWarning('Selecciona una carrera', 'Elige la carrera que coordinará el profesor.');
      return;
    }

    const targetCareer = carreras.find((c) => Number(c.id) === Number(selectedTeacherCareerId));
    if (
      targetCareer?.coordinador_id &&
      Number(targetCareer.coordinador_id) !== Number(selectedTeacherId)
    ) {
      showError(
        'Carrera ocupada',
        `La carrera ${targetCareer.nombre} ya tiene asignado a ${targetCareer.coordinador}. Cada carrera solo puede tener un coordinador.`,
      );
      return;
    }

    setIsAssigningTeacher(true);
    try {
      const res = await assignTeacherAsCoordinator({
        teacher_id: Number(selectedTeacherId),
        career_id: Number(selectedTeacherCareerId),
      });

      setShowAssignTeacherModal(false);
      setSelectedTeacherId(null);
      setSelectedTeacherCareerId(null);
      setTeacherSearch('');
      await loadCatalogs(Number(selectedTeacherCareerId));
      showSuccess(
        'Coordinación asignada',
        res?.message || 'El profesor ahora también tiene permisos de coordinador.',
      );
    } catch (err: any) {
      showError(
        'No se pudo asignar',
        err?.message || 'Ocurrió un error al asignar la coordinación al profesor.',
      );
    } finally {
      setIsAssigningTeacher(false);
    }
  };

  const executeDeactivateCoordinator = async (coord: DirectorCoordinatorOption) => {
    const coordIdNum = Number(coord.id);
    setTogglingCoordId(coordIdNum);
    try {
      const res = await deactivateCoordinator(coordIdNum);
      await loadCatalogs();
      showSuccess(
        'Coordinador desactivado',
        res?.message || `${coord.nombre} ha sido desactivado.`,
      );
    } catch (err: any) {
      showError(
        'No se pudo desactivar',
        err?.message || 'Ocurrió un error al desactivar el coordinador.',
      );
    } finally {
      setTogglingCoordId(null);
    }
  };

  const executeActivateCoordinator = async (coord: DirectorCoordinatorOption) => {
    const coordIdNum = Number(coord.id);
    setTogglingCoordId(coordIdNum);
    try {
      const res = await activateCoordinator(coordIdNum);
      await loadCatalogs();
      showSuccess(
        'Coordinador activado',
        res?.message || `${coord.nombre} ya se encuentra activo.`,
      );
    } catch (err: any) {
      showError(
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
      showConfirm({
        tone: 'danger',
        title: 'Desactivar coordinador',
        message: `¿Deseas desactivar el rol de coordinación de ${coord.nombre}? Se liberará su carrera asignada (si también es profesor, conservará su rol docente).`,
        confirmLabel: 'Desactivar',
        onConfirm: () => executeDeactivateCoordinator(coord),
      });
    } else {
      showConfirm({
        tone: 'confirm',
        title: 'Activar coordinador',
        message: `¿Deseas activar a ${coord.nombre}? Podrá ingresar y ser asignado a una carrera.`,
        confirmLabel: 'Activar',
        onConfirm: () => executeActivateCoordinator(coord),
      });
    }
  };

  const handleSaveCoordinatorAssignment = async () => {
    const careerIdNum = Number(assignCareerId);
    const coordinatorIdNum = assignCoordinatorId ? Number(assignCoordinatorId) : null;

    if (!careerIdNum) {
      showWarning('Selecciona una carrera', 'Primero elige la carrera a gestionar.');
      return;
    }

    if (!coordinatorIdNum) {
      showWarning(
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
      showWarning(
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

      await loadCatalogs(careerIdNum);
      showSuccess(
        'Asignación actualizada',
        res?.message || 'Coordinador actualizado correctamente.',
      );
    } catch (err: any) {
      showError('No se pudo asignar', err?.message || 'Ocurrió un error al actualizar.');
    } finally {
      setIsAssigning(false);
    }
  };

  const executeRemoveCareerCoordinator = async () => {
    const careerIdNum = Number(assignCareerId);
    if (!careerIdNum) return;

    setIsAssigning(true);
    try {
      const res = await assignCareerCoordinator({
        career_id: careerIdNum,
        coordinator_id: null,
      });

      setAssignCoordinatorId(activeCoordinadores[0]?.id ?? null);
      await loadCatalogs(careerIdNum);
      showSuccess('Coordinador removido', res?.message || 'Coordinador eliminado de la carrera.');
    } catch (err: any) {
      showError('No se pudo quitar', err?.message || 'Ocurrió un error al quitar el coordinador.');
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
      showWarning('Sin coordinador', 'Esta carrera no tiene un coordinador asignado.');
      return;
    }

    showConfirm({
      tone: 'danger',
      title: 'Quitar coordinador',
      message: `¿Seguro que deseas quitar a ${selectedCareer.coordinador} de ${selectedCareer.nombre}?`,
      confirmLabel: 'Quitar',
      onConfirm: executeRemoveCareerCoordinator,
    });
  };

  const handleRegisterCareer = async () => {
    if (!careerCode.trim() || !careerName.trim()) {
      showWarning('Campos requeridos', 'Ingresa el código y el nombre de la carrera.');
      return;
    }

    setIsSavingCareer(true);
    try {
      const res = await registerCareer({
        career_code: careerCode.trim().toUpperCase(),
        career_name: careerName.trim(),
        coordinator_id: careerCoordId !== null ? Number(careerCoordId) : null,
      });

      setCareerCode('');
      setCareerName('');
      setCareerCoordId(null);
      setShowCareerForm(false);
      await loadCatalogs();
      showSuccess('Carrera registrada', res?.message || 'Carrera registrada correctamente.');
    } catch (err: any) {
      showError('No se pudo registrar', err?.message || 'Verifica los datos de la carrera.');
    } finally {
      setIsSavingCareer(false);
    }
  };

  const isSameCoordinator =
    selectedCareer &&
    selectedCareer.coordinador_id !== null &&
    selectedCareer.coordinador_id !== undefined &&
    Number(selectedCareer.coordinador_id) === Number(assignCoordinatorId);

  return (
    <View className="gap-5">
      {isLoadingData ? <ListSkeleton rows={3} /> : null}

      {/* Tarjeta principal de Coordinadores + 2 botones (Modal registro y Modal asignar coordinación) */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200 gap-3">
        <View className="flex-row items-center gap-2">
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

        <View className="flex-row gap-2">
          <Pressable
            onPress={() => setShowCoordModal(true)}
            className="flex-1 flex-row items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl active:opacity-80"
            style={{ backgroundColor: UnefaColors.navy }}>
            <UserPlus size={14} color="#ffffff" />
            <Text className="text-xs font-black text-white">Registrar coordinador</Text>
          </Pressable>

          <Pressable
            onPress={() => setShowAssignTeacherModal(true)}
            className="flex-1 flex-row items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl active:opacity-80"
            style={{ backgroundColor: UnefaColors.blue }}>
            <GraduationCap size={15} color="#ffffff" />
            <Text className="text-xs font-black text-white">Asignar una coordinación</Text>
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
      </View>

      {/* Panel de Vinculación Académica */}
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

      {/* Tarjeta de Carreras */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200 gap-3">
        <View className="flex-row items-center justify-between gap-2">
          <View className="flex-row items-center gap-2 flex-1">
            <BookPlus size={18} color="#0d9488" />
            <View className="flex-1">
              <Text className="text-[10px] font-black tracking-widest uppercase text-slate-400">
                OFERTA ACADÉMICA
              </Text>
              <Text className="text-base font-black text-slate-900">
                Carreras ({carreras.length})
              </Text>
            </View>
          </View>

          <Pressable
            onPress={() => setShowCareerForm((prev) => !prev)}
            className="flex-row items-center gap-1.5 px-3 py-2 rounded-xl active:opacity-80"
            style={{ backgroundColor: '#0d9488' }}>
            <BookPlus size={14} color="#ffffff" />
            <Text className="text-xs font-black text-white">
              {showCareerForm ? 'Ocultar' : 'Registrar'}
            </Text>
          </Pressable>
        </View>

        {carreras.length === 0 ? (
          <Text className="text-xs text-slate-400 py-1">
            No hay carreras registradas todavía.
          </Text>
        ) : (
          <View className="gap-1.5">
            {carreras.map((career) => (
              <View
                key={career.id}
                className="bg-slate-50 rounded-xl px-3 py-2.5 border border-slate-200 gap-0.5">
                <View className="flex-row items-center justify-between gap-2">
                  <Text className="text-xs font-black text-slate-900 flex-1">
                    {career.nombre}
                  </Text>
                  {career.codigo ? (
                    <View className="px-2 py-0.5 rounded-md bg-teal-50 border border-teal-200">
                      <Text className="text-[10px] font-black text-teal-800">
                        {career.codigo}
                      </Text>
                    </View>
                  ) : null}
                </View>
                <Text className="text-[11px] font-semibold text-slate-500">
                  Coordinador: {career.coordinador || 'Sin coordinador asignado'}
                </Text>
              </View>
            ))}
          </View>
        )}

        {showCareerForm ? (
          <View className="mt-1 pt-3 border-t border-slate-200 gap-3">
            <Text className="text-xs font-black text-slate-800">Nueva carrera</Text>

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
        ) : null}
      </View>

      {/* MODAL: Registrar Nuevo Coordinador */}
      <Modal
        visible={showCoordModal}
        transparent
        animationType="fade"
        statusBarTranslucent
        onRequestClose={() => setShowCoordModal(false)}>
        <View
          className="flex-1 items-center justify-center px-4"
          style={{ backgroundColor: 'rgba(6, 21, 42, 0.65)' }}>
          <View className="w-full max-w-[440px] max-h-[90%] rounded-[22px] bg-white overflow-hidden border border-slate-200">
            <View
              className="flex-row items-center justify-between px-4 py-3.5"
              style={{ backgroundColor: UnefaColors.navy }}>
              <View className="flex-row items-center gap-2">
                <UserPlus size={18} color="#ffffff" />
                <Text className="text-sm font-black text-white">
                  Registrar coordinador
                </Text>
              </View>
              <Pressable
                onPress={() => setShowCoordModal(false)}
                hitSlop={8}
                className="h-7 w-7 items-center justify-center rounded-lg"
                style={{ backgroundColor: 'rgba(255,255,255,0.18)' }}>
                <X size={16} color="#ffffff" />
              </Pressable>
            </View>

            <ScrollView className="p-4" contentContainerStyle={{ gap: 12, paddingBottom: 20 }}>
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
                    Asignar carrera al crear (opcional, solo 1 coordinador por carrera):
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
                      const hasCoord = c.coordinador_id !== null && c.coordinador_id !== undefined;
                      const selected = newCoordCareerId === cId;
                      return (
                        <Pressable
                          key={cId}
                          onPress={() => {
                            if (hasCoord) {
                              showWarning(
                                'Carrera ocupada',
                                `${c.nombre} ya tiene asignado a ${c.coordinador}.`,
                              );
                              return;
                            }
                            setNewCoordCareerId(cId);
                          }}
                          className={`px-2.5 py-1.5 rounded-lg border ${
                            selected
                              ? 'bg-slate-900 border-slate-900'
                              : hasCoord
                                ? 'bg-amber-50 border-amber-200'
                                : 'bg-slate-50 border-slate-200'
                          }`}>
                          <Text
                            className={`text-[11px] font-bold ${
                              selected
                                ? 'text-white'
                                : hasCoord
                                  ? 'text-amber-800'
                                  : 'text-slate-700'
                            }`}>
                            {c.nombre}
                            {hasCoord ? ' (Ocupada)' : ''}
                          </Text>
                        </Pressable>
                      );
                    })}
                  </View>
                </View>
              ) : null}

              <View className="flex-row gap-2 pt-2">
                <Pressable
                  onPress={() => setShowCoordModal(false)}
                  className="flex-1 py-3 rounded-xl items-center justify-center bg-slate-100 border border-slate-200">
                  <Text className="text-xs font-black text-slate-700">Cancelar</Text>
                </Pressable>
                <Pressable
                  disabled={isSavingCoord}
                  onPress={handleRegisterCoordinator}
                  className="flex-1 py-3 rounded-xl items-center justify-center active:opacity-80 disabled:opacity-50"
                  style={{ backgroundColor: UnefaColors.navy }}>
                  <Text className="text-xs font-black text-white">
                    {isSavingCoord ? 'Guardando...' : 'Guardar coordinador'}
                  </Text>
                </Pressable>
              </View>
            </ScrollView>
          </View>
        </View>
      </Modal>

      {/* MODAL: Asignar una coordinación a un profesor existente */}
      <Modal
        visible={showAssignTeacherModal}
        transparent
        animationType="fade"
        statusBarTranslucent
        onRequestClose={() => setShowAssignTeacherModal(false)}>
        <View
          className="flex-1 items-center justify-center px-4"
          style={{ backgroundColor: 'rgba(6, 21, 42, 0.65)' }}>
          <View className="w-full max-w-[440px] max-h-[90%] rounded-[22px] bg-white overflow-hidden border border-slate-200">
            <View
              className="flex-row items-center justify-between px-4 py-3.5"
              style={{ backgroundColor: UnefaColors.blue }}>
              <View className="flex-row items-center gap-2">
                <GraduationCap size={18} color="#ffffff" />
                <Text className="text-sm font-black text-white">
                  Asignar una coordinación
                </Text>
              </View>
              <Pressable
                onPress={() => setShowAssignTeacherModal(false)}
                hitSlop={8}
                className="h-7 w-7 items-center justify-center rounded-lg"
                style={{ backgroundColor: 'rgba(255,255,255,0.18)' }}>
                <X size={16} color="#ffffff" />
              </Pressable>
            </View>

            <ScrollView className="p-4" contentContainerStyle={{ gap: 12, paddingBottom: 20 }}>
              <Text className="text-xs text-slate-600 leading-5">
                Selecciona un profesor para otorgarle también permisos de{' '}
                <Text className="font-black text-slate-900">Coordinador Académico</Text>. El
                profesor conservará su rol docente.
              </Text>

              <View className="flex-row items-center bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 gap-2">
                <Search size={15} color="#64748b" />
                <TextInput
                  value={teacherSearch}
                  onChangeText={setTeacherSearch}
                  placeholder="Buscar profesor por nombre o cédula..."
                  placeholderTextColor="#94a3b8"
                  className="flex-1 text-xs font-semibold text-slate-900"
                />
              </View>

              <View className="gap-1.5">
                <Text className="text-[11px] font-black uppercase tracking-wider text-slate-500">
                  1. Profesores disponibles ({filteredProfesores.length})
                </Text>

                {filteredProfesores.length === 0 ? (
                  <Text className="text-xs text-slate-400 py-2 text-center">
                    No se encontraron profesores con ese criterio.
                  </Text>
                ) : (
                  <View className="gap-1.5">
                    {filteredProfesores.map((prof) => {
                      const selected = selectedTeacherId === Number(prof.id);
                      return (
                        <Pressable
                          key={prof.id}
                          onPress={() => setSelectedTeacherId(Number(prof.id))}
                          className={`rounded-xl p-3 border ${
                            selected
                              ? 'bg-blue-50 border-blue-600'
                              : 'bg-slate-50 border-slate-200'
                          }`}>
                          <View className="flex-row items-center justify-between gap-2">
                            <Text className="text-xs font-black text-slate-900 flex-1">
                              {prof.nombre}
                            </Text>
                            {prof.is_coordinator ? (
                              <View className="px-2 py-0.5 rounded-md bg-amber-100">
                                <Text className="text-[10px] font-black text-amber-800">
                                  Ya es Coordinador
                                </Text>
                              </View>
                            ) : null}
                          </View>
                          <Text className="text-[11px] font-semibold text-slate-500 mt-0.5">
                            {prof.cedula ? `${prof.cedula}` : ''}
                            {prof.email ? ` · ${prof.email}` : ''}
                          </Text>
                          {Array.isArray(prof.carreras) && prof.carreras.length > 0 ? (
                            <Text className="text-[10px] font-bold text-blue-700 mt-1">
                              Coordina: {prof.carreras.join(', ')}
                            </Text>
                          ) : null}
                        </Pressable>
                      );
                    })}
                  </View>
                )}
              </View>

              <View className="gap-1.5 pt-1">
                <Text className="text-[11px] font-black uppercase tracking-wider text-slate-500">
                  2. Selecciona la carrera (1 coordinador por carrera)
                </Text>
                <View className="flex-row flex-wrap gap-1.5">
                  {carreras.map((c) => {
                    const cId = Number(c.id);
                    const hasCoord = c.coordinador_id !== null && c.coordinador_id !== undefined;
                    const selected = selectedTeacherCareerId === cId;

                    return (
                      <Pressable
                        key={cId}
                        onPress={() => {
                          if (hasCoord && Number(c.coordinador_id) !== Number(selectedTeacherId)) {
                            showWarning(
                              'Carrera con coordinador',
                              `${c.nombre} ya tiene asignado a ${c.coordinador}. Cada carrera solo puede tener uno.`,
                            );
                            return;
                          }
                          setSelectedTeacherCareerId(cId);
                        }}
                        className={`px-3 py-2 rounded-xl border ${
                          selected
                            ? 'bg-blue-700 border-blue-700'
                            : hasCoord
                              ? 'bg-amber-50 border-amber-200'
                              : 'bg-slate-50 border-slate-200'
                        }`}>
                        <Text
                          className={`text-xs font-bold ${
                            selected
                              ? 'text-white'
                              : hasCoord
                                ? 'text-amber-800'
                                : 'text-slate-800'
                          }`}>
                          {c.nombre}
                          {hasCoord ? ' (Ocupada)' : ''}
                        </Text>
                      </Pressable>
                    );
                  })}
                </View>
              </View>

              <View className="flex-row gap-2 pt-2">
                <Pressable
                  onPress={() => setShowAssignTeacherModal(false)}
                  className="flex-1 py-3 rounded-xl items-center justify-center bg-slate-100 border border-slate-200">
                  <Text className="text-xs font-black text-slate-700">Cancelar</Text>
                </Pressable>
                <Pressable
                  disabled={isAssigningTeacher || !selectedTeacherId || !selectedTeacherCareerId}
                  onPress={handleAssignTeacherCoordinator}
                  className="flex-1 py-3 rounded-xl items-center justify-center active:opacity-80 disabled:opacity-50"
                  style={{ backgroundColor: UnefaColors.blue }}>
                  <Text className="text-xs font-black text-white">
                    {isAssigningTeacher ? 'Asignando...' : 'Asignar coordinación'}
                  </Text>
                </Pressable>
              </View>
            </ScrollView>
          </View>
        </View>
      </Modal>
    </View>
  );
}