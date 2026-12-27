/** Barra pública Inicio/Registro/Portal que navega a landing, registro y login según la pestaña activa. */
import React from 'react';
import { View, Text, Pressable, Platform } from 'react-native';
import { usePathname, useRouter } from 'expo-router';
import { Home, FileText, User } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';

interface BottomNavProps {
  activeTab?: 'inicio' | 'registro' | 'portal';
  onPressInicio?: () => void;
  onPressRegistro?: () => void;
  onPressPortal?: () => void;
  onOpenQr?: () => void;
}

export function BottomNav({
  activeTab,
  onPressInicio,
  onPressRegistro,
  onPressPortal,
}: BottomNavProps) {
  const router = useRouter();
  const pathname = usePathname();

  const resolvedTab: 'inicio' | 'registro' | 'portal' = React.useMemo(() => {
    if (activeTab) return activeTab;
    if (pathname?.includes('registro')) return 'registro';
    if (pathname?.includes('login') || pathname?.includes('recuperar')) return 'portal';
    return 'inicio';
  }, [activeTab, pathname]);

  const getIconColor = (tab: 'inicio' | 'registro' | 'portal') =>
    resolvedTab === tab ? UnefaColors.blue : '#475569';

  return (
    <View
      className={`h-16 flex-row items-center justify-around bg-white border-t border-slate-200 pt-1.5 z-50 ${
        Platform.OS === 'ios' ? 'pb-3' : 'pb-1.5'
      }`}>
      {/* Tab: Inicio */}
      <Pressable
        className="flex-1 items-center justify-center py-1 gap-0.5"
        accessibilityRole="tab"
        accessibilityState={{ selected: resolvedTab === 'inicio' }}
        accessibilityLabel="Inicio"
        onPress={() => {
          if (onPressInicio) onPressInicio();
          else router.replace('/landing' as any);
        }}>
        <Home
          size={20}
          color={getIconColor('inicio')}
          strokeWidth={resolvedTab === 'inicio' ? 2.5 : 2}
        />
        <Text
          className={`text-[11px] ${
            resolvedTab === 'inicio'
              ? 'font-bold text-unefa-blue'
              : 'font-semibold text-slate-500'
          }`}>
          Inicio
        </Text>
      </Pressable>

      {/* Tab: Registro */}
      <Pressable
        className="flex-1 items-center justify-center py-1 gap-0.5"
        accessibilityRole="tab"
        accessibilityState={{ selected: resolvedTab === 'registro' }}
        accessibilityLabel="Crear cuenta"
        onPress={() => {
          if (onPressRegistro) onPressRegistro();
          else if (!pathname?.includes('registro')) {
            router.replace('/registro' as any);
          }
        }}>
        <FileText
          size={20}
          color={getIconColor('registro')}
          strokeWidth={resolvedTab === 'registro' ? 2.5 : 2}
        />
        <Text
          className={`text-[11px] ${
            resolvedTab === 'registro'
              ? 'font-bold text-unefa-blue'
              : 'font-semibold text-slate-500'
          }`}>
          Registro
        </Text>
      </Pressable>

      {/* Tab: Portal */}
      <Pressable
        className="flex-1 items-center justify-center py-1 gap-0.5"
        accessibilityRole="tab"
        accessibilityState={{ selected: resolvedTab === 'portal' }}
        accessibilityLabel="Portal"
        onPress={() => {
          if (onPressPortal) onPressPortal();
          else router.replace('/login' as any);
        }}>
        <User
          size={20}
          color={getIconColor('portal')}
          strokeWidth={resolvedTab === 'portal' ? 2.5 : 2}
        />
        <Text
          className={`text-[11px] ${
            resolvedTab === 'portal'
              ? 'font-bold text-unefa-blue'
              : 'font-semibold text-slate-500'
          }`}>
          Portal
        </Text>
      </Pressable>
    </View>
  );
}