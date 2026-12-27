/** Banner de sesión activa con icono, identidad y matrícula del rol más botón de cerrar sesión y cambiar rol. */
import React from 'react';
import { View, Text, Pressable, StyleSheet } from 'react-native';
import {
  GraduationCap,
  BookOpen,
  ClipboardCheck,
  ShieldCheck,
  LogOut,
  Users,
} from 'lucide-react-native';
import { EntityRole, RoleConfig } from './types';

interface SessionBannerProps {
  activeRole: EntityRole;
  config: RoleConfig;
  onLogout: () => void;
  /** Lista de roles activos del usuario (para mostrar el botón "Cambiar rol") */
  userRoles?: string[];
  /** Callback para abrir el selector de rol */
  onChangeRole?: () => void;
}

const ROLE_ICON: Record<EntityRole, React.ReactNode> = {
  estudiante: <GraduationCap size={28} color="#ffffff" />,
  profesor: <BookOpen size={28} color="#ffffff" />,
  coordinador: <ClipboardCheck size={28} color="#ffffff" />,
  director: <ShieldCheck size={28} color="#ffffff" />,
};

export function SessionBanner({
  activeRole,
  config,
  onLogout,
  userRoles,
  onChangeRole,
}: SessionBannerProps) {
  const canSwitchRole =
    (userRoles?.length ?? 0) > 1 && typeof onChangeRole === 'function';

  return (
    <View
      className="bg-white rounded-[18px] p-[18px] mb-5"
      style={[styles.shadow, { borderWidth: 1.5, borderColor: config.accentColor }]}>

      {/* Profile row */}
      <View className="flex-row gap-3.5 items-center mb-3.5">
        <View
          className="w-[54px] h-[54px] rounded-2xl items-center justify-center"
          style={{ backgroundColor: config.accentColor }}>
          {ROLE_ICON[activeRole]}
        </View>
        <View className="flex-1">
          <Text className="text-base font-black text-slate-900 mb-0.5">{config.name}</Text>
          <Text className="text-[13px] font-bold mb-0.5" style={{ color: config.accentColor }}>
            {config.cedula}
          </Text>
          <Text className="text-xs font-semibold text-slate-500">{config.department}</Text>
          <Text className="text-[11px] text-slate-400 mt-0.5">{config.subtitle}</Text>
        </View>
      </View>

      {/* Botón "Cambiar rol" (solo si hay múltiples roles) */}
      {canSwitchRole ? (
        <Pressable
          onPress={onChangeRole}
          accessibilityRole="button"
          accessibilityLabel="Cambiar rol"
          className="flex-row items-center justify-center gap-2 py-2.5 mb-2.5 rounded-xl border"
          style={{
            borderColor: config.accentColor,
            backgroundColor: `${config.accentColor}14`, // 8% opacity
          }}>
          <Users size={15} color={config.accentColor} strokeWidth={2.4} />
          <Text className="text-xs font-black" style={{ color: config.accentColor }}>
            Cambiar rol ({userRoles?.length} disponibles)
          </Text>
        </Pressable>
      ) : null}

      {/* Footer: logout */}
      <View className="flex-row items-center justify-between pt-3"
        style={styles.footerBorder}>
        <View className="flex-row items-center gap-1.5">
          <Text className="text-[11px] font-semibold text-slate-400"></Text>
          <Text className="text-[11px] font-black text-slate-900 font-mono">
            
          </Text>
        </View>
        <Pressable
          className="flex-row items-center gap-1 py-1 px-2 rounded-md"
          onPress={onLogout}>
          <LogOut size={14} color="#ef4444" />
          <Text className="text-xs font-bold text-red-500">Cerrar sesión</Text>
        </Pressable>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  shadow: {
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.05,
    shadowRadius: 8,
    elevation: 3,
  },
  footerBorder: {
    borderTopWidth: StyleSheet.hairlineWidth,
    borderTopColor: '#e2e8f0',
  },
});