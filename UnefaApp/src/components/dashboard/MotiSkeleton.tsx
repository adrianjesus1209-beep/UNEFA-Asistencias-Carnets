/** Componente base de Skeleton animado con Moti para usar en toda la app. */
import React from 'react';
import { DimensionValue, ViewStyle } from 'react-native';
import { MotiView } from 'moti';

export interface MotiSkeletonProps {
  width?: DimensionValue;
  height?: DimensionValue;
  radius?: number;
  className?: string;
  style?: ViewStyle;
}

const SKELETON_TRANSITION: any = {
  type: 'timing',
  duration: 750,
  loop: true,
  repeatReverse: true,
};

export function MotiSkeleton({
  width = '100%',
  height = 16,
  radius = 12,
  className = '',
  style,
}: MotiSkeletonProps) {
  return (
    <MotiView
      from={{ opacity: 0.35 }}
      animate={{ opacity: 0.9 }}
      transition={SKELETON_TRANSITION}
      className={`bg-slate-300 ${className}`}
      style={[
        {
          width,
          height,
          borderRadius: radius,
        },
        style,
      ]}
    />
  );
}