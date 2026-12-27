import React from 'react';
import { Modal, View, Text, Pressable, ScrollView } from 'react-native';
import { UnefaColors } from '@/constants/theme';
import { User, GraduationCap, Users, Shield, X } from 'lucide-react-native';

interface RoleSelectorModalProps {
  visible: boolean;
  roles: string[];
  activeRole: string | null;
  onSelect: (role: string) => void;
  onClose: () => void;
}

const ROLE_LABELS: Record<string, { label: string; icon: React.ReactNode; color: string }> = {
  estudiante: {
    label: 'Estudiante',
    icon: <GraduationCap size={20} color="#ffffff" />,
    color: UnefaColors.blue,
  },
  profesor: {
    label: 'Profesor',
    icon: <User size={20} color="#ffffff" />,
    color: UnefaColors.green,
  },
  coordinador: {
    label: 'Coordinador',
    icon: <Users size={20} color="#ffffff" />,
    color: UnefaColors.gold,
  },
  director: {
    label: 'Director',
    icon: <Shield size={20} color="#ffffff" />,
    color: UnefaColors.navy,
  },
};

export function RoleSelectorModal({
  visible,
  roles,
  activeRole,
  onSelect,
  onClose,
}: RoleSelectorModalProps) {
  const canClose = Boolean(activeRole);

  return (
    <Modal
      visible={visible}
      transparent
      statusBarTranslucent
      animationType="fade"
      onRequestClose={canClose ? onClose : () => {}}>
      <View
        className="flex-1 items-center justify-center px-4 py-6"
        style={{ backgroundColor: 'rgba(6, 21, 42, 0.75)' }}>
        <View
          className="w-full max-w-[420px] overflow-hidden rounded-[24px] bg-white"
          style={{ borderWidth: 2, borderColor: UnefaColors.navy }}>
          <View
            className="flex-row items-center justify-between px-4 py-3.5"
            style={{ backgroundColor: UnefaColors.navy }}>
            <Text className="text-sm font-black text-white">
              ¿Con qué rol quieres ingresar?
            </Text>
            {canClose ? (
              <Pressable
                onPress={onClose}
                className="w-8 h-8 rounded-full items-center justify-center"
                style={{ backgroundColor: 'rgba(255,255,255,0.16)' }}>
                <X size={16} color="#ffffff" strokeWidth={2.4} />
              </Pressable>
            ) : null}
          </View>

          <ScrollView contentContainerStyle={{ padding: 14, gap: 10 }}>
            {roles.map((role) => {
              const cfg = ROLE_LABELS[role] ?? {
                label: role,
                icon: <User size={20} color="#ffffff" />,
                color: UnefaColors.navy,
              };
              const isActive = activeRole === role;

              return (
                <Pressable
                  key={role}
                  onPress={() => onSelect(role)}
                  className={`flex-row items-center gap-3 rounded-2xl border px-4 py-3.5 ${
                    isActive
                      ? 'border-emerald-500 bg-emerald-50'
                      : 'border-slate-200 bg-slate-50'
                  }`}>
                  <View
                    className="w-11 h-11 rounded-xl items-center justify-center"
                    style={{ backgroundColor: cfg.color }}>
                    {cfg.icon}
                  </View>
                  <View className="flex-1">
                    <Text className="text-sm font-black text-slate-900">
                      {cfg.label}
                    </Text>
                    <Text className="text-[11px] font-semibold text-slate-500">
                      {isActive ? 'Rol actual' : 'Toca para cambiar'}
                    </Text>
                  </View>
                </Pressable>
              );
            })}
          </ScrollView>
        </View>
      </View>
    </Modal>
  );
}