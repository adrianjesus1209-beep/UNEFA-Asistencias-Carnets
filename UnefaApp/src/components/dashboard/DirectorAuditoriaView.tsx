import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  View,
  Text,
  TextInput,
  Pressable,
  Modal,
} from 'react-native';
import {
  ShieldCheck,
  Search,
  RefreshCw,
  Clock,
  Globe,
  User,
  ChevronLeft,
  ChevronRight,
  ChevronDown,
  ChevronUp,
  AlertCircle,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import {
  AuditActionOption,
  AuditLogItem,
  AuditPaginationMeta,
  getAuditLogs,
} from '@/services/audit';
import {
  DirectorCareerItem,
  DirectorCoordinatorOption,
  getDirectorDashboard,
} from '@/services/director';
import { ListSkeleton } from './SystemSkeletons';

const PER_PAGE = 8;

function resolveFriendlyDetail(
  detail: string,
  action: string,
  careers: DirectorCareerItem[],
  coordinators: DirectorCoordinatorOption[],
): string {
  const trimmed = detail.trim();
  if (!trimmed) return '';
  if (trimmed === 'WEB') return 'Acceso desde navegador web';
  if (trimmed === 'SANCTUM') {
    return action.includes('FAILED')
      ? 'Credenciales inválidas en aplicación móvil'
      : 'Sesión cerrada en aplicación móvil';
  }
  if (trimmed.startsWith('unefa-app-')) {
    return 'Acceso desde aplicación móvil';
  }

  let formatted = trimmed;

  formatted = formatted.replace(/\bcarrera\s+id\s+(\d+)\b/gi, (_, idStr) => {
    const found = careers.find((c) => Number(c.id) === Number(idStr));
    return found ? `carrera ${found.nombre}` : 'la carrera';
  });

  formatted = formatted.replace(/\bcoordinador\s+id\s+(\d+)\b/gi, (_, idStr) => {
    const found = coordinators.find((coord) => Number(coord.id) === Number(idStr));
    return found ? `coordinador ${found.nombre}` : 'el coordinador';
  });

  formatted = formatted.replace(/\s*\(?\bid\s+\d+\)?/gi, '');

  return formatted.replace(/\s{2,}/g, ' ').trim();
}

export function DirectorAuditoriaView() {
  const [logs, setLogs] = useState<AuditLogItem[]>([]);
  const [actions, setActions] = useState<AuditActionOption[]>([]);
  const [careers, setCareers] = useState<DirectorCareerItem[]>([]);
  const [coordinators, setCoordinators] = useState<DirectorCoordinatorOption[]>([]);
  const [showActionTags, setShowActionTags] = useState<boolean>(false);
  const [selectedAction, setSelectedAction] = useState<string>('ALL');
  const [searchText, setSearchText] = useState<string>('');
  const [page, setPage] = useState<number>(1);
  const [pagination, setPagination] = useState<AuditPaginationMeta>({
    total: 0,
    page: 1,
    per_page: PER_PAGE,
    last_page: 1,
  });
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [errorModalMessage, setErrorModalMessage] = useState<string | null>(null);
  const isFirstMount = useRef<boolean>(true);

  const loadCatalogs = useCallback(async () => {
    try {
      const payload = await getDirectorDashboard();
      if (Array.isArray(payload?.carreras)) {
        setCareers(payload.carreras);
      }
      if (Array.isArray(payload?.coordinadores)) {
        const uniqueMap = new Map<number, DirectorCoordinatorOption>();
        for (const coord of payload.coordinadores) {
          const id = Number(coord.id);
          if (!uniqueMap.has(id)) {
            uniqueMap.set(id, { ...coord, id });
          }
        }
        setCoordinators(Array.from(uniqueMap.values()));
      }
    } catch {
      // No bloquea la vista de auditoría
    }
  }, []);

  const loadLogs = useCallback(
    async (opts?: { action?: string; search?: string; page?: number }) => {
      const targetAction = opts?.action ?? selectedAction;
      const targetSearch = opts?.search ?? searchText;
      const targetPage = opts?.page ?? page;

      setIsLoading(true);
      try {
        const res = await getAuditLogs({
          action: targetAction,
          search: targetSearch,
          page: targetPage,
          per_page: PER_PAGE,
        });

        setLogs(Array.isArray(res?.logs) ? res.logs : []);
        setActions(Array.isArray(res?.actions) ? res.actions : []);
        if (res?.pagination) {
          setPagination(res.pagination);
          setPage(res.pagination.page);
        }
      } catch (err: any) {
        setErrorModalMessage(err?.message || 'No se pudo cargar la bitácora.');
      } finally {
        setIsLoading(false);
      }
    },
    [selectedAction, searchText, page],
  );

  useEffect(() => {
    loadCatalogs();
    loadLogs({ action: 'ALL', search: '', page: 1 });
    isFirstMount.current = false;
  }, []);

  useEffect(() => {
    if (isFirstMount.current) return;

    const timer = setTimeout(() => {
      setPage(1);
      loadLogs({ action: selectedAction, search: searchText, page: 1 });
    }, 250);

    return () => clearTimeout(timer);
  }, [searchText, selectedAction]);

  const handleSelectAction = (actionValue: string) => {
    setSelectedAction(actionValue);
  };

  const handleChangePage = (nextPage: number) => {
    if (nextPage < 1 || nextPage > pagination.last_page || nextPage === page || isLoading) {
      return;
    }
    setPage(nextPage);
    loadLogs({ action: selectedAction, search: searchText, page: nextPage });
  };

  const selectedActionLabel =
    selectedAction === 'ALL'
      ? 'Todas las acciones'
      : actions.find((a) => a.value === selectedAction)?.label ?? selectedAction;

  return (
    <View className="gap-4">
      <Modal
        transparent
        visible={Boolean(errorModalMessage)}
        animationType="fade"
        onRequestClose={() => setErrorModalMessage(null)}>
        <View className="flex-1 bg-slate-950/60 items-center justify-center px-5">
          <View className="w-full max-w-[380px] bg-white rounded-[22px] p-5 border-2 border-red-600 gap-4">
            <View className="flex-row items-start gap-3">
              <View className="w-10 h-10 rounded-2xl bg-red-50 items-center justify-center">
                <AlertCircle size={22} color="#dc2626" />
              </View>
              <View className="flex-1 gap-1">
                <Text className="text-base font-black text-slate-900">Error de auditoría</Text>
                <Text className="text-xs font-medium text-slate-600 leading-5">
                  {errorModalMessage}
                </Text>
              </View>
            </View>
            <View className="flex-row justify-end">
              <Pressable
                onPress={() => setErrorModalMessage(null)}
                className="px-4 py-2.5 rounded-xl active:opacity-80"
                style={{ backgroundColor: UnefaColors.navy }}>
                <Text className="text-xs font-black text-white">Entendido</Text>
              </Pressable>
            </View>
          </View>
        </View>
      </Modal>

      <View className="bg-white rounded-[18px] p-4 border border-slate-200 gap-3">
        <View className="flex-row items-center justify-between">
          <View className="flex-row items-center gap-2">
            <ShieldCheck size={18} color={UnefaColors.navy} />
            <View>
              <Text className="text-[10px] font-black tracking-widest uppercase text-slate-400">
                BITÁCORA DEL SISTEMA
              </Text>
              <Text className="text-base font-black text-slate-900">
                Auditoría ({pagination.total})
              </Text>
            </View>
          </View>

          <Pressable
            onPress={() => {
              loadCatalogs();
              loadLogs({ action: selectedAction, search: searchText, page });
            }}
            className="flex-row items-center gap-1 px-3 py-2 rounded-xl bg-slate-100 active:opacity-80">
            <RefreshCw size={14} color="#0f172a" />
            <Text className="text-xs font-bold text-slate-800">Actualizar</Text>
          </Pressable>
        </View>

        <View className="flex-row items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
          <Search size={16} color="#64748b" />
          <TextInput
            value={searchText}
            onChangeText={setSearchText}
            placeholder="Buscar en tiempo real: persona, cédula, acción, IP..."
            placeholderTextColor="#94a3b8"
            className="flex-1 text-xs font-semibold text-slate-900"
          />
          {searchText.length > 0 ? (
            <Pressable onPress={() => setSearchText('')}>
              <Text className="text-[11px] font-bold text-slate-500">Limpiar</Text>
            </Pressable>
          ) : null}
        </View>

        <View className="gap-2">
          <Pressable
            onPress={() => setShowActionTags((prev) => !prev)}
            className="flex-row items-center justify-between px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 active:opacity-80">
            <Text className="text-xs font-bold text-slate-700">
              Acción: <Text className="font-black text-slate-900">{selectedActionLabel}</Text>
            </Text>
            <View className="flex-row items-center gap-1">
              <Text className="text-[11px] font-bold text-slate-500">
                {showActionTags ? 'Ocultar' : 'Ver todas'}
              </Text>
              {showActionTags ? (
                <ChevronUp size={15} color="#475569" />
              ) : (
                <ChevronDown size={15} color="#475569" />
              )}
            </View>
          </Pressable>

          {showActionTags ? (
            <View className="flex-row flex-wrap gap-1.5 pt-1">
              <Pressable
                onPress={() => handleSelectAction('ALL')}
                className={`px-2.5 py-1.5 rounded-lg border ${
                  selectedAction === 'ALL'
                    ? 'bg-slate-900 border-slate-900'
                    : 'bg-slate-50 border-slate-200'
                }`}>
                <Text
                  className={`text-[11px] font-bold ${
                    selectedAction === 'ALL' ? 'text-white' : 'text-slate-700'
                  }`}>
                  Todas las acciones
                </Text>
              </Pressable>

              {actions.map((act) => {
                const active = selectedAction === act.value;
                return (
                  <Pressable
                    key={act.value}
                    onPress={() => handleSelectAction(act.value)}
                    className={`px-2.5 py-1.5 rounded-lg border ${
                      active ? 'bg-blue-700 border-blue-700' : 'bg-slate-50 border-slate-200'
                    }`}>
                    <Text
                      className={`text-[11px] font-bold ${
                        active ? 'text-white' : 'text-slate-700'
                      }`}>
                      {act.label}
                    </Text>
                  </Pressable>
                );
              })}
            </View>
          ) : null}
        </View>
      </View>

      {isLoading ? (
        <ListSkeleton rows={5} />
      ) : logs.length === 0 ? (
        <View className="bg-white rounded-[18px] p-6 border border-slate-200 items-center">
          <Text className="text-xs font-bold text-slate-500">
            No hay registros que coincidan con la búsqueda o el filtro.
          </Text>
        </View>
      ) : (
        <View className="gap-2.5">
          {logs.map((item, index) => {
            const isFailed = item.action.includes('FAILED');
            const friendlyDetail = resolveFriendlyDetail(
              item.detail,
              item.action,
              careers,
              coordinators,
            );

            return (
              <View
                key={`${item.action}-${item.created_at}-${index}`}
                className="bg-white rounded-[16px] p-3.5 border border-slate-200 gap-2">
                <View className="flex-row items-center justify-between gap-2">
                  <View
                    className={`px-2.5 py-1 rounded-lg ${
                      isFailed ? 'bg-red-50' : 'bg-blue-50'
                    }`}>
                    <Text
                      className={`text-[11px] font-black ${
                        isFailed ? 'text-red-700' : 'text-blue-800'
                      }`}>
                      {item.action_label}
                    </Text>
                  </View>
                </View>

                {friendlyDetail ? (
                  <Text className="text-xs font-semibold text-slate-800">{friendlyDetail}</Text>
                ) : null}

                <View className="flex-row flex-wrap items-center gap-3 pt-1 border-t border-slate-100">
                  <View className="flex-row items-center gap-1">
                    <User size={12} color="#64748b" />
                    <Text className="text-[11px] font-semibold text-slate-600">
                      {item.actor}
                      {item.cedula ? ` (${item.cedula})` : ''}
                    </Text>
                  </View>

                  {item.ip_address ? (
                    <View className="flex-row items-center gap-1">
                      <Globe size={12} color="#64748b" />
                      <Text className="text-[11px] font-semibold text-slate-600">
                        IP: {item.ip_address}
                      </Text>
                    </View>
                  ) : null}

                  <View className="flex-row items-center gap-1">
                    <Clock size={12} color="#64748b" />
                    <Text className="text-[11px] font-semibold text-slate-500">
                      {item.created_at}
                    </Text>
                  </View>
                </View>
              </View>
            );
          })}
        </View>
      )}

      {pagination.total > 0 ? (
        <View className="bg-white rounded-[18px] px-3 py-2.5 border border-slate-200 flex-row items-center justify-between gap-2">
          <Pressable
            disabled={pagination.page <= 1 || isLoading}
            onPress={() => handleChangePage(pagination.page - 1)}
            className="flex-row items-center gap-1 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 disabled:opacity-40 active:opacity-80">
            <ChevronLeft size={15} color="#0f172a" />
            <Text className="text-xs font-black text-slate-800">Anterior</Text>
          </Pressable>

          <Text className="text-xs font-bold text-slate-600 text-center flex-1">
            Página {pagination.page} de {pagination.last_page}
          </Text>

          <Pressable
            disabled={pagination.page >= pagination.last_page || isLoading}
            onPress={() => handleChangePage(pagination.page + 1)}
            className="flex-row items-center gap-1 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 disabled:opacity-40 active:opacity-80">
            <Text className="text-xs font-black text-slate-800">Siguiente</Text>
            <ChevronRight size={15} color="#0f172a" />
          </Pressable>
        </View>
      ) : null}
    </View>
  );
}