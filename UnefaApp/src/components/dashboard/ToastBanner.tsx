import React, { useEffect, useRef } from 'react';
import { Animated, Pressable, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import {
  AlertCircle,
  CheckCircle2,
  Info,
  X,
  XCircle,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';

export type ToastTone = 'error' | 'success' | 'warning' | 'info';

export interface ToastBannerProps {
  visible: boolean;
  tone: ToastTone;
  title: string;
  message: string;
  durationMs?: number;
  onDismiss: () => void;
  onAfterDismiss?: () => void;
}

function getToastPalette(tone: ToastTone) {
  switch (tone) {
    case 'error':
      return {
        bg: '#dc2626',
        border: '#b91c1c',
        text: '#ffffff',
        subtext: 'rgba(255,255,255,0.95)',
        iconBg: 'rgba(255,255,255,0.18)',
        closeBg: 'rgba(255,255,255,0.16)',
      };
    case 'success':
      return {
        bg: '#059669',
        border: '#047857',
        text: '#ffffff',
        subtext: 'rgba(255,255,255,0.95)',
        iconBg: 'rgba(255,255,255,0.18)',
        closeBg: 'rgba(255,255,255,0.16)',
      };
    case 'warning':
      return {
        bg: '#f59e0b',
        border: '#d97706',
        text: '#0f172a',
        subtext: '#0f172a',
        iconBg: 'rgba(15,23,42,0.12)',
        closeBg: 'rgba(15,23,42,0.12)',
      };
    default:
      return {
        bg: UnefaColors.blue,
        border: UnefaColors.navy,
        text: '#ffffff',
        subtext: 'rgba(255,255,255,0.95)',
        iconBg: 'rgba(255,255,255,0.18)',
        closeBg: 'rgba(255,255,255,0.16)',
      };
  }
}

export function ToastBanner({
  visible,
  tone,
  title,
  message,
  durationMs = 3400,
  onDismiss,
  onAfterDismiss,
}: ToastBannerProps) {
  const insets = useSafeAreaInsets();
  const anim = useRef(new Animated.Value(0)).current;
  const afterDismissRef = useRef(onAfterDismiss);
  afterDismissRef.current = onAfterDismiss;

  useEffect(() => {
    if (!visible) return;
    anim.setValue(0);
    Animated.timing(anim, {
      toValue: 1,
      duration: 220,
      useNativeDriver: true,
    }).start();

    const timer = setTimeout(() => {
      Animated.timing(anim, {
        toValue: 0,
        duration: 180,
        useNativeDriver: true,
      }).start(({ finished }) => {
        if (finished) {
          onDismiss();
          afterDismissRef.current?.();
        }
      });
    }, durationMs);

    return () => clearTimeout(timer);
  }, [visible, title, message, tone, durationMs, anim, onDismiss]);

  if (!visible) return null;

  const palette = getToastPalette(tone);

  const renderIcon = () => {
    switch (tone) {
      case 'error':
        return <XCircle size={20} color={palette.text} />;
      case 'success':
        return <CheckCircle2 size={20} color={palette.text} />;
      case 'warning':
        return <AlertCircle size={20} color={palette.text} />;
      default:
        return <Info size={20} color={palette.text} />;
    }
  };

  return (
    <Animated.View
      pointerEvents="box-none"
      style={{
        position: 'absolute',
        top: insets.top + 10,
        left: 16,
        right: 16,
        zIndex: 99999,
        elevation: 99999,
        opacity: anim,
        transform: [
          {
            translateY: anim.interpolate({
              inputRange: [0, 1],
              outputRange: [-20, 0],
            }),
          },
        ],
      }}>
      <View
        className="mx-auto w-full max-w-[480px] rounded-2xl border p-3.5 shadow-xl"
        style={{
          backgroundColor: palette.bg,
          borderColor: palette.border,
        }}>
        <View className="flex-row items-center gap-3">
          <View
            className="h-9 w-9 items-center justify-center rounded-xl"
            style={{ backgroundColor: palette.iconBg }}>
            {renderIcon()}
          </View>
          <View className="flex-1 gap-0.5">
            <Text className="text-xs font-black" style={{ color: palette.text }}>
              {title}
            </Text>
            <Text
              className="text-[11px] font-semibold leading-[16px]"
              style={{ color: palette.subtext }}>
              {message}
            </Text>
          </View>
          <Pressable
            onPress={() => {
              onDismiss();
              afterDismissRef.current?.();
            }}
            className="h-7 w-7 items-center justify-center rounded-full"
            style={{ backgroundColor: palette.closeBg }}
            accessibilityLabel="Cerrar notificación">
            <X size={14} color={palette.text} />
          </Pressable>
        </View>
      </View>
    </Animated.View>
  );
}