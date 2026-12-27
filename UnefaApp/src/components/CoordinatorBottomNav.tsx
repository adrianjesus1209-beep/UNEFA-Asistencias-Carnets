import React from 'react';
import { View, Text, Pressable, Platform, StyleSheet } from 'react-native';
import { ClipboardCheck, Users, IdCard, User } from 'lucide-react-native';

export type CoordinatorTab = 'inicio' | 'catedras' | 'gestion' | 'carnet' | 'perfil';

interface CoordinatorBottomNavProps {
  activeTab?: CoordinatorTab;
  lastSyncedAt?: string | null;
  isSyncing?: boolean;
  onPressInicio?: () => void;
  onPressReportes?: () => void;
  onPressCatedras?: () => void;
  onPressGestion?: () => void;
  onPressCarnet?: () => void;
  onPressPerfil?: () => void;
}

const AMBER = '#b45309';



export function CoordinatorBottomNav({
  activeTab = 'inicio',
  lastSyncedAt,
  isSyncing = false,
  onPressInicio,
  onPressReportes,
  onPressCatedras,
  onPressGestion,
  onPressCarnet,
  onPressPerfil,
}: CoordinatorBottomNavProps) {
  const isActive = (tab: CoordinatorTab) => activeTab === tab;
  const isReportesActive = isActive('inicio') || isActive('catedras');
  const color = (tab: CoordinatorTab) => (isActive(tab) ? AMBER : '#475569');
  const stroke = (tab: CoordinatorTab) => (isActive(tab) ? 2.5 : 2);

  const handlePressReportes = () => {
    if (onPressReportes) {
      onPressReportes();
      return;
    }
    if (onPressInicio) {
      onPressInicio();
      return;
    }
    onPressCatedras?.();
  };

  return (
    <View
      style={[
        styles.wrapper,
        Platform.OS === 'ios' ? styles.iosPadding : styles.androidPadding,
      ]}>
      <View style={styles.bar}>
        {/* Reportes / Inicio del Dashboard del Coordinador */}
        <Pressable
          style={[styles.tab, isReportesActive && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isReportesActive }}
          accessibilityLabel="Reportes y dashboard de coordinación"
          onPress={handlePressReportes}>
          <View style={[styles.pill, isReportesActive && styles.pillActive]}>
            <ClipboardCheck
              size={18}
              color={isReportesActive ? '#ffffff' : AMBER}
              strokeWidth={2.5}
            />
          </View>
          <Text
            style={[
              styles.label,
              styles.labelHighlight,
              isReportesActive && styles.labelHighlightActive,
            ]}>
            Inicio
          </Text>
          <View style={[styles.indicator, isReportesActive && styles.indicatorActive]} />
        </Pressable>

        {/* Gestión */}
        <Pressable
          style={[styles.tab, isActive('gestion') && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isActive('gestion') }}
          accessibilityLabel="Gestión académica"
          onPress={onPressGestion}>
          <Users size={20} color={color('gestion')} strokeWidth={stroke('gestion')} />
          <Text style={[styles.label, isActive('gestion') && styles.labelActive]}>Gestión</Text>
          <View style={[styles.indicator, isActive('gestion') && styles.indicatorActive]} />
        </Pressable>

        {/* Carnet */}
        <Pressable
          style={[styles.tab, isActive('carnet') && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isActive('carnet') }}
          accessibilityLabel="Mi carnet"
          onPress={onPressCarnet}>
          <IdCard size={20} color={color('carnet')} strokeWidth={stroke('carnet')} />
          <Text style={[styles.label, isActive('carnet') && styles.labelActive]}>Carnet</Text>
          <View style={[styles.indicator, isActive('carnet') && styles.indicatorActive]} />
        </Pressable>

        {/* Perfil */}
        <Pressable
          style={[styles.tab, isActive('perfil') && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isActive('perfil') }}
          accessibilityLabel="Mi perfil"
          onPress={onPressPerfil}>
          <User size={20} color={color('perfil')} strokeWidth={stroke('perfil')} />
          <Text style={[styles.label, isActive('perfil') && styles.labelActive]}>Perfil</Text>
          <View style={[styles.indicator, isActive('perfil') && styles.indicatorActive]} />
        </Pressable>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  wrapper: {
    backgroundColor: '#ffffff',
    borderTopWidth: 1,
    borderTopColor: '#e2e8f0',
    paddingTop: 5,
    zIndex: 50,
  },
  iosPadding: { paddingBottom: 12 },
  androidPadding: { paddingBottom: 6 },
  statusRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: 12,
    marginBottom: 4,
    gap: 8,
  },
  statusBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: 'rgba(180, 83, 9, 0.1)',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
    maxWidth: '75%',
  },
  statusDot: {
    width: 6,
    height: 6,
    borderRadius: 999,
    backgroundColor: AMBER,
  },
  statusText: {
    fontSize: 10,
    fontWeight: '800',
    color: AMBER,
  },
  syncText: {
    fontSize: 9,
    fontWeight: '700',
    color: '#64748b',
  },
  bar: {
    height: 58,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-around',
    paddingHorizontal: 4,
  },
  tab: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    gap: 2,
    borderRadius: 12,
    paddingVertical: 3,
  },
  tabActive: {
    backgroundColor: 'rgba(180, 83, 9, 0.08)',
  },
  label: {
    fontSize: 10,
    fontWeight: '600',
    color: '#475569',
    marginTop: 1,
  },
  labelActive: {
    color: AMBER,
    fontWeight: '800',
  },
  pill: {
    width: 34,
    height: 34,
    borderRadius: 10,
    backgroundColor: 'rgba(180, 83, 9, 0.12)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: -2,
  },
  pillActive: {
    backgroundColor: AMBER,
  },
  labelHighlight: {
    color: AMBER,
    fontWeight: '700',
  },
  labelHighlightActive: {
    color: AMBER,
    fontWeight: '800',
  },
  indicator: {
    width: 22,
    height: 3,
    borderRadius: 999,
    backgroundColor: 'transparent',
    marginTop: 1,
  },
  indicatorActive: {
    backgroundColor: AMBER,
  },
});