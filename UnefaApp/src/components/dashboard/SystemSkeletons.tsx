/** Esqueletos reutilizables de carga con Moti para dashboards, tarjetas, listas y sesiones. */
import React from 'react';
import { View } from 'react-native';
import { MotiSkeleton } from './MotiSkeleton';

export function CardSkeleton({ lines = 3 }: { lines?: number }) {
  return (
    <View className="bg-white rounded-[18px] p-4 border border-slate-200 gap-3">
      <MotiSkeleton width={130} height={11} radius={6} />
      <MotiSkeleton width={220} height={18} radius={8} />
      {Array.from({ length: lines }).map((_, idx) => (
        <MotiSkeleton key={idx} width="100%" height={14} radius={8} />
      ))}
    </View>
  );
}

export function ListSkeleton({ rows = 4 }: { rows?: number }) {
  return (
    <View className="gap-2.5">
      {Array.from({ length: rows }).map((_, idx) => (
        <View
          key={idx}
          className="flex-row items-center gap-3 bg-white rounded-2xl p-3.5 border border-slate-200">
          <MotiSkeleton width={42} height={42} radius={999} />
          <View className="flex-1 gap-2">
            <MotiSkeleton width={190} height={14} radius={6} />
            <MotiSkeleton width={130} height={11} radius={6} />
          </View>
        </View>
      ))}
    </View>
  );
}

export function MetricsGridSkeleton({ count = 4 }: { count?: number }) {
  return (
    <View className="flex-row flex-wrap gap-2.5">
      {Array.from({ length: count }).map((_, idx) => (
        <View
          key={idx}
          className="flex-1 min-w-[45%] bg-slate-50 rounded-2xl p-3.5 border border-slate-200 items-center gap-2">
          <MotiSkeleton width={68} height={24} radius={8} />
          <MotiSkeleton width={104} height={12} radius={6} />
        </View>
      ))}
    </View>
  );
}

export function ActasListSkeleton({ rows = 5 }: { rows?: number }) {
  return (
    <View className="gap-4">
      <CardSkeleton lines={1} />
      <MetricsGridSkeleton count={3} />
      <View className="bg-white rounded-[18px] border border-slate-200 p-3.5 gap-3.5">
        {Array.from({ length: rows }).map((_, idx) => (
          <View key={idx} className="gap-2 pb-3 border-b border-slate-100">
            <View className="flex-row items-center justify-between gap-2">
              <MotiSkeleton width={180} height={15} radius={6} />
              <MotiSkeleton width={76} height={22} radius={999} />
            </View>
            <MotiSkeleton width={110} height={11} radius={6} />
            <View className="flex-row gap-2 pt-1">
              <MotiSkeleton width={92} height={30} radius={8} />
              <MotiSkeleton width={92} height={30} radius={8} />
            </View>
          </View>
        ))}
      </View>
    </View>
  );
}

export function CoordinadorDashboardSkeleton() {
  return (
    <View className="gap-5">
      <MetricsGridSkeleton count={4} />

      <View className="bg-white rounded-[18px] p-4 border border-slate-200 gap-3">
        <MotiSkeleton width={140} height={10} radius={6} />
        <MotiSkeleton width={190} height={18} radius={8} />

        <View className="flex-row gap-2 my-1">
          <MotiSkeleton width={92} height={36} radius={12} />
          <MotiSkeleton width={92} height={36} radius={12} />
          <MotiSkeleton width={92} height={36} radius={12} />
        </View>

        <View className="rounded-2xl border border-slate-200 bg-slate-50 p-3 gap-2.5">
          <MotiSkeleton width="100%" height={14} radius={999} />
          <MotiSkeleton width="100%" height={14} radius={999} />
          <MotiSkeleton width="100%" height={14} radius={999} />
        </View>
      </View>
    </View>
  );
}

export function DashboardScreenSkeleton() {
  return (
    <View className="w-full px-4 pt-4 gap-4" style={{ maxWidth: 480 }}>
      <CardSkeleton lines={2} />
      <CoordinadorDashboardSkeleton />
    </View>
  );
}