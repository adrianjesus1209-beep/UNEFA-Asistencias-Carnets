/** Tab bar del director: Inicio, Registrar, Carnet, Auditoría y Perfil. */
import React from 'react';
import { View, Text, Pressable, Platform, StyleSheet } from 'react-native';
import { Home, ClipboardPlus, IdCard, ShieldCheck, User } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';

export type DirectorTab = 'inicio' | 'registrar' | 'carnet' | 'auditoria' | 'perfil';

interface DirectorBottomNavProps {
  activeTab?: DirectorTab;
  lastSyncedAt?: string | null;
  isSyncing?: boolean;
  onPressInicio?: () => void;
  onPressRegistrar?: () => void;
  onPressCarnet?: () => void;
  onPressAuditoria?: () => void;
  onPressPerfil?: () => void;
}

const NAVY = UnefaColors.navy;



export function DirectorBottomNav({
  activeTab = 'inicio',
  lastSyncedAt,
  isSyncing = false,
  onPressInicio,
  onPressRegistrar,
  onPressCarnet,
  onPressAuditoria,
  onPressPerfil,
}: DirectorBottomNavProps) {
  const isActive = (tab: DirectorTab) => activeTab === tab;
  const color = (tab: DirectorTab) => (isActive(tab) ? NAVY : '#475569');
  const stroke = (tab: DirectorTab) => (isActive(tab) ? 2.5 : 2);

  return (
    <View
      style={[
        styles.wrapper,
        Platform.OS === 'ios' ? styles.iosPadding : styles.androidPadding,
      ]}>
    

      <View style={styles.bar}>
        <Pressable
          style={[styles.tab, isActive('inicio') && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isActive('inicio') }}
          accessibilityLabel="Inicio"
          onPress={onPressInicio}>
          <Home size={20} color={color('inicio')} strokeWidth={stroke('inicio')} />
          <Text style={[styles.label, isActive('inicio') && styles.labelActive]}>Inicio</Text>
          <View style={[styles.indicator, isActive('inicio') && styles.indicatorActive]} />
        </Pressable>

        <Pressable
          style={[styles.tab, isActive('registrar') && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isActive('registrar') }}
          accessibilityLabel="Registrar coordinador y carreras"
          onPress={onPressRegistrar}>
          <View style={[styles.pill, isActive('registrar') && styles.pillActive]}>
            <ClipboardPlus
              size={18}
              color={isActive('registrar') ? '#ffffff' : NAVY}
              strokeWidth={2.5}
            />
          </View>
          <Text
            style={[
              styles.label,
              styles.labelHighlight,
              isActive('registrar') && styles.labelHighlightActive,
            ]}>
            Registrar
          </Text>
          <View style={[styles.indicator, isActive('registrar') && styles.indicatorActive]} />
        </Pressable>

        <Pressable
          style={[styles.tab, isActive('carnet') && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isActive('carnet') }}
          accessibilityLabel="Mi carnet directivo"
          onPress={onPressCarnet}>
          <IdCard size={20} color={color('carnet')} strokeWidth={stroke('carnet')} />
          <Text style={[styles.label, isActive('carnet') && styles.labelActive]}>Carnet</Text>
          <View style={[styles.indicator, isActive('carnet') && styles.indicatorActive]} />
        </Pressable>

        <Pressable
          style={[styles.tab, isActive('auditoria') && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isActive('auditoria') }}
          accessibilityLabel="Auditoría del portal"
          onPress={onPressAuditoria}>
          <ShieldCheck size={20} color={color('auditoria')} strokeWidth={stroke('auditoria')} />
          <Text style={[styles.label, isActive('auditoria') && styles.labelActive]}>Auditoría</Text>
          <View style={[styles.indicator, isActive('auditoria') && styles.indicatorActive]} />
        </Pressable>

        <Pressable
          style={[styles.tab, isActive('perfil') && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isActive('perfil') }}
          accessibilityLabel="Mi perfil directivo"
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
    backgroundColor: 'rgba(6, 21, 42, 0.08)',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
    maxWidth: '75%',
  },
  statusDot: {
    width: 6,
    height: 6,
    borderRadius: 999,
    backgroundColor: NAVY,
  },
  statusText: {
    fontSize: 10,
    fontWeight: '800',
    color: NAVY,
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
    backgroundColor: 'rgba(6, 21, 42, 0.08)',
  },
  label: {
    fontSize: 10,
    fontWeight: '600',
    color: '#475569',
    marginTop: 1,
  },
  labelActive: {
    color: NAVY,
    fontWeight: '800',
  },
  pill: {
    width: 34,
    height: 34,
    borderRadius: 10,
    backgroundColor: 'rgba(6, 21, 42, 0.12)',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: -2,
  },
  pillActive: {
    backgroundColor: NAVY,
  },
  labelHighlight: {
    color: NAVY,
    fontWeight: '700',
  },
  labelHighlightActive: {
    color: NAVY,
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
    backgroundColor: NAVY,
  },
});