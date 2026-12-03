/** Cabecera con logo UNEFA, subtítulo de pantalla, botón de volver y hamburguesa opcional de menú. */
import React from 'react';
import { View, Text, Pressable } from 'react-native';
import { Image } from 'expo-image';
import { useRouter } from 'expo-router';
import { ArrowLeft, Menu } from 'lucide-react-native';

interface HeaderProps {
  subtitle: string;
  showBack?: boolean;
  onMenuPress?: () => void;
}

export function Header({ subtitle, showBack, onMenuPress }: HeaderProps) {
  const router = useRouter();

  const handleGoHome = () => {
    if (router.canGoBack()) {
      router.back();
    } else {
      router.replace('/landing');
    }
  };

  return (
    <View className="h-[58px] px-4 flex-row items-center justify-between bg-white border-b border-slate-200 z-50">
      <Pressable
        className="flex-row items-center gap-2.5"
        onPress={handleGoHome}
        accessibilityRole="button"
        accessibilityLabel="Ir al inicio">
        <View className="w-9 h-9 rounded-lg items-center justify-center bg-white p-0.5 border border-slate-200">
          <Image
            source={require('@/assets/images/unefa-logo.png')}
            style={{ width: 30, height: 30 }}
            contentFit="contain"
          />
        </View>
        <View className="justify-center">
          <Text className="text-base font-black tracking-wider text-slate-900">
            UNEFA
          </Text>
          <Text className="text-[10px] text-slate-500 font-semibold uppercase tracking-wide">
            {subtitle}
          </Text>
        </View>
      </Pressable>
    </View>
  );
}