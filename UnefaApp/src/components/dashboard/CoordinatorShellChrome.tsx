import React from 'react';
import { View, Text, Pressable } from 'react-native';
import { ArrowLeft, RefreshCw } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import {
  CoordinatorBottomNav,
  type CoordinatorTab,
} from '@/components/CoordinatorBottomNav';

const TAB_META: Record<CoordinatorTab, { badge: string; helper: string }> = {
  inicio: { badge: 'MENÚ ACTIVO · REPORTES', helper: 'Métricas y supervisión' },
  catedras: { badge: 'MENÚ ACTIVO · CÁTEDRAS', helper: 'Detalle de cátedras' },
  gestion: { badge: 'MENÚ ACTIVO · GESTIÓN', helper: 'Períodos, materias y horarios' },
  carnet: { badge: 'MENÚ ACTIVO · CARNET', helper: 'Credencial institucional' },
  perfil: { badge: 'MENÚ ACTIVO · PERFIL', helper: 'Datos de cuenta' },
};

interface CoordinatorTopBarProps {
  activeTab: CoordinatorTab;
  title: string;
  subtitle?: string;
  lastSyncedAt?: string | null;
  isSyncing?: boolean;
  onBack: () => void;
  onRefresh: () => void;
}

export function CoordinatorTopBar({
  activeTab,
  title,
  subtitle,
  lastSyncedAt,
  isSyncing = false,
  onBack,
  onRefresh,
}: CoordinatorTopBarProps) {
  const meta = TAB_META[activeTab];

  return (
    <View
      className="px-4 py-3 border-b border-slate-200 gap-2"
      style={{ backgroundColor: UnefaColors.navy }}>
      <View className="flex-row items-center gap-2.5">
        <Pressable
          onPress={onBack}
          accessibilityRole="button"
          accessibilityLabel="Regresar"
          className="h-9 px-3 rounded-xl bg-white/15 border border-white/25 flex-row items-center gap-1.5">
          <ArrowLeft size={16} color="#ffffff" strokeWidth={2.5} />
          <Text className="text-xs font-black text-white">Regresar</Text>
        </Pressable>

        <View className="flex-1">
          <Text numberOfLines={1} className="text-sm font-black text-white">
            {title}
          </Text>
          {subtitle ? (
            <Text numberOfLines={1} className="text-[10px] font-semibold text-amber-300">
              {subtitle}
            </Text>
          ) : null}
        </View>

        <Pressable
          onPress={onRefresh}
          disabled={isSyncing}
          accessibilityRole="button"
          accessibilityLabel="Actualizar datos"
          className="h-9 w-9 rounded-xl bg-white/15 border border-white/25 items-center justify-center">
          <RefreshCw size={15} color={UnefaColors.gold} strokeWidth={2.5} />
        </Pressable>
      </View>

      <View className="flex-row items-center justify-between rounded-xl bg-white/10 px-3 py-1.5">
        <Text className="text-[10px] font-black tracking-wider text-amber-300">
          {meta.badge}
        </Text>
        <Text className="text-[10px] font-semibold text-slate-200">
          {isSyncing
            ? 'Actualizando...'
            : lastSyncedAt
              ? `Actualizado ${lastSyncedAt}`
              : meta.helper}
        </Text>
      </View>
    </View>
  );
}

interface CoordinatorScreenShellProps {
  activeTab: CoordinatorTab;
  title: string;
  subtitle?: string;
  lastSyncedAt?: string | null;
  isSyncing?: boolean;
  onBack: () => void;
  onRefresh: () => void;
  onSelectTab: (tab: CoordinatorTab) => void;
  children: React.ReactNode;
}

export function CoordinatorScreenShell({
  activeTab,
  title,
  subtitle,
  lastSyncedAt,
  isSyncing,
  onBack,
  onRefresh,
  onSelectTab,
  children,
}: CoordinatorScreenShellProps) {
  return (
    <View className="flex-1 bg-slate-50">
      <CoordinatorTopBar
        activeTab={activeTab}
        title={title}
        subtitle={subtitle}
        lastSyncedAt={lastSyncedAt}
        isSyncing={isSyncing}
        onBack={onBack}
        onRefresh={onRefresh}
      />

      <View className="flex-1">{children}</View>

      <CoordinatorBottomNav
        activeTab={activeTab}
        lastSyncedAt={lastSyncedAt}
        isSyncing={isSyncing}
        onPressInicio={() => onSelectTab('inicio')}
        onPressReportes={() => onSelectTab('inicio')}
        onPressCatedras={() => onSelectTab('catedras')}
        onPressGestion={() => onSelectTab('gestion')}
        onPressCarnet={() => onSelectTab('carnet')}
        onPressPerfil={() => onSelectTab('perfil')}
      />
    </View>
  );
}