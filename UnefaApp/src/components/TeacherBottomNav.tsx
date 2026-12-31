import React from 'react';
import { View, Text, Pressable, Platform, StyleSheet } from 'react-native';
import { BookOpen, IdCard, ClipboardList, User } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';

export type TeacherTab = 'inicio' | 'carnet' | 'actas' | 'perfil';

interface TeacherBottomNavProps {
  activeTab: TeacherTab;
  lastSyncedAt?: string | null;
  isSyncing?: boolean;
  onPressClase: () => void;
  onPressCarnet: () => void;
  onPressActas: () => void;
  onPressPerfil: () => void;
}


export function TeacherBottomNav({
  activeTab,
  lastSyncedAt,
  isSyncing = false,
  onPressClase,
  onPressCarnet,
  onPressActas,
  onPressPerfil,
}: TeacherBottomNavProps) {
  const getColor = (tab: TeacherTab) =>
    activeTab === tab ? UnefaColors.blue : '#475569';

  return (
    <View
      style={[
        styles.wrapper,
        Platform.OS === 'ios' ? styles.iosPadding : styles.androidPadding,
      ]}>
      

      <View style={styles.bar}>
        <Pressable
          style={[styles.tab, activeTab === 'inicio' && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: activeTab === 'inicio' }}
          accessibilityLabel="Clase"
          onPress={onPressClase}>
          <BookOpen
            size={20}
            color={getColor('inicio')}
            strokeWidth={activeTab === 'inicio' ? 2.5 : 2}
          />
          <Text
            style={[
              styles.label,
              activeTab === 'inicio' && styles.labelActive,
            ]}>
            Clase
          </Text>
          <View
            style={[
              styles.indicator,
              activeTab === 'inicio' && styles.indicatorActive,
            ]}
          />
        </Pressable>

        <Pressable
          style={[styles.tab, activeTab === 'carnet' && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: activeTab === 'carnet' }}
          accessibilityLabel="Mi Carnet"
          onPress={onPressCarnet}>
          <IdCard
            size={20}
            color={getColor('carnet')}
            strokeWidth={activeTab === 'carnet' ? 2.5 : 2}
          />
          <Text
            style={[
              styles.label,
              activeTab === 'carnet' && styles.labelActive,
            ]}>
            Carnet
          </Text>
          <View
            style={[
              styles.indicator,
              activeTab === 'carnet' && styles.indicatorActive,
            ]}
          />
        </Pressable>

        <Pressable
          style={[styles.tab, activeTab === 'actas' && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: activeTab === 'actas' }}
          accessibilityLabel="Actas"
          onPress={onPressActas}>
          <ClipboardList
            size={20}
            color={getColor('actas')}
            strokeWidth={activeTab === 'actas' ? 2.5 : 2}
          />
          <Text
            style={[
              styles.label,
              activeTab === 'actas' && styles.labelActive,
            ]}>
            Actas
          </Text>
          <View
            style={[
              styles.indicator,
              activeTab === 'actas' && styles.indicatorActive,
            ]}
          />
        </Pressable>

        <Pressable
          style={[styles.tab, activeTab === 'perfil' && styles.tabActive]}
          accessibilityRole="tab"
          accessibilityState={{ selected: activeTab === 'perfil' }}
          accessibilityLabel="Perfil"
          onPress={onPressPerfil}>
          <User
            size={20}
            color={getColor('perfil')}
            strokeWidth={activeTab === 'perfil' ? 2.5 : 2}
          />
          <Text
            style={[
              styles.label,
              activeTab === 'perfil' && styles.labelActive,
            ]}>
            Perfil
          </Text>
          <View
            style={[
              styles.indicator,
              activeTab === 'perfil' && styles.indicatorActive,
            ]}
          />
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
    backgroundColor: 'rgba(13, 148, 136, 0.1)',
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
    maxWidth: '75%',
  },
  statusDot: {
    width: 6,
    height: 6,
    borderRadius: 999,
    backgroundColor: '#0d9488',
  },
  statusText: {
    fontSize: 10,
    fontWeight: '800',
    color: '#0f766e',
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
    backgroundColor: 'rgba(29, 78, 216, 0.08)',
  },
  label: {
    fontSize: 11,
    fontWeight: '600',
    color: '#64748b',
  },
  labelActive: {
    color: UnefaColors.blue,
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
});