/** Tab bar del estudiante: Inicio, Carnet, Asistencia con pill dorado destacado y Perfil. */
import React from 'react';
import { View, Text, Pressable, Platform, StyleSheet } from 'react-native';
import { Home, IdCard, ListChecks, User } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';

export type StudentTab = 'inicio' | 'carnet' | 'escanear' | 'asistencia' | 'perfil';

interface StudentBottomNavProps {
  activeTab?: StudentTab;
  lastSyncedAt?: string | null;
  isSyncing?: boolean;
  onPressInicio?: () => void;
  onPressCarnet?: () => void;
  onPressEscanear?: () => void;
  onPressAsistencia?: () => void;
  onPressPerfil?: () => void;
}



export function StudentBottomNav({
  activeTab = 'inicio',
  lastSyncedAt,
  isSyncing = false,
  onPressInicio,
  onPressCarnet,
  onPressEscanear,
  onPressAsistencia,
  onPressPerfil,
}: StudentBottomNavProps) {
  const isTabActive = (tab: StudentTab) => {
    if (tab === 'escanear' || tab === 'asistencia') {
      return activeTab === 'escanear' || activeTab === 'asistencia';
    }
    return activeTab === tab;
  };

  const iconColor = (tab: StudentTab) =>
    isTabActive(tab) ? UnefaColors.blue : '#475569';

  const iconStroke = (tab: StudentTab) => (isTabActive(tab) ? 2.5 : 2);

  const handleAsistencia = onPressAsistencia ?? onPressEscanear;

  return (
    <View
      style={[
        styles.wrapper,
        Platform.OS === 'ios' ? styles.iosPadding : styles.androidPadding,
      ]}>
     
      <View style={styles.bar}>
        <Pressable
          style={[styles.tab, isTabActive('inicio') && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isTabActive('inicio') }}
          accessibilityLabel="Inicio"
          onPress={onPressInicio}>
          <Home size={22} color={iconColor('inicio')} strokeWidth={iconStroke('inicio')} />
          <Text style={[styles.label, isTabActive('inicio') && styles.labelActive]}>
            Inicio
          </Text>
          <View style={[styles.indicator, isTabActive('inicio') && styles.indicatorActive]} />
        </Pressable>

        <Pressable
          style={[styles.tab, isTabActive('carnet') && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isTabActive('carnet') }}
          accessibilityLabel="Mi Carnet digital"
          onPress={onPressCarnet}>
          <IdCard size={22} color={iconColor('carnet')} strokeWidth={iconStroke('carnet')} />
          <Text style={[styles.label, isTabActive('carnet') && styles.labelActive]}>
            Mi Carnet
          </Text>
          <View style={[styles.indicator, isTabActive('carnet') && styles.indicatorActive]} />
        </Pressable>

        <Pressable
          style={[styles.tab, isTabActive('asistencia') && styles.tabActiveQr]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isTabActive('asistencia') }}
          accessibilityLabel="Control de asistencia"
          onPress={handleAsistencia}>
          <View
            style={[
              styles.qrPill,
              isTabActive('asistencia') && styles.qrPillActive,
            ]}>
            <ListChecks
              size={20}
              color={isTabActive('asistencia') ? '#ffffff' : UnefaColors.navy}
              strokeWidth={2.5}
            />
          </View>
          <Text
            style={[
              styles.label,
              styles.labelQr,
              isTabActive('asistencia') && styles.labelQrActive,
            ]}>
            Asistencia
          </Text>
          <View
            style={[
              styles.indicator,
              styles.indicatorQr,
              isTabActive('asistencia') && styles.indicatorQrActive,
            ]}
          />
        </Pressable>

        <Pressable
          style={[styles.tab, isTabActive('perfil') && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: isTabActive('perfil') }}
          accessibilityLabel="Mi Perfil"
          onPress={onPressPerfil}>
          <User size={22} color={iconColor('perfil')} strokeWidth={iconStroke('perfil')} />
          <Text style={[styles.label, isTabActive('perfil') && styles.labelActive]}>
            Perfil
          </Text>
          <View style={[styles.indicator, isTabActive('perfil') && styles.indicatorActive]} />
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
  iosPadding: {
    paddingBottom: 12,
  },
  androidPadding: {
    paddingBottom: 6,
  },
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
    backgroundColor: 'rgba(4, 15, 217, 0.08)',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
    maxWidth: '75%',
  },
  statusDot: {
    width: 6,
    height: 6,
    borderRadius: 999,
    backgroundColor: UnefaColors.blue,
  },
  statusText: {
    fontSize: 10,
    fontWeight: '800',
    color: UnefaColors.blue,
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
    backgroundColor: 'rgba(4, 15, 217, 0.08)',
  },
  tabActiveQr: {
    backgroundColor: UnefaColors.goldSoft,
  },
  label: {
    fontSize: 10,
    fontWeight: '600',
    color: '#475569',
    marginTop: 1,
  },
  labelActive: {
    color: UnefaColors.blue,
    fontWeight: '800',
  },
  qrPill: {
    width: 36,
    height: 36,
    borderRadius: 11,
    backgroundColor: UnefaColors.goldSoft,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: -3,
  },
  qrPillActive: {
    backgroundColor: UnefaColors.gold,
  },
  labelQr: {
    color: UnefaColors.navy,
    fontWeight: '700',
  },
  labelQrActive: {
    color: UnefaColors.goldDark,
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
    backgroundColor: UnefaColors.blue,
  },
  indicatorQr: {
    backgroundColor: 'transparent',
  },
  indicatorQrActive: {
    backgroundColor: UnefaColors.goldDark,
  },
  });