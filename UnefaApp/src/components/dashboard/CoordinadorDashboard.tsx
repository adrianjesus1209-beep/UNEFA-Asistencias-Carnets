/** Panel del coordinador: métricas de carrera y gráfico de supervisión con métrica seleccionable por sección. */
import React, { useState } from 'react';
import { View, Text, Pressable } from 'react-native';
import { UnefaColors } from '@/constants/theme';
import { MetricsGrid } from './MetricsGrid';

export type SupervisionMetricId = 'estudiantes' | 'asistencia' | 'actas';

interface SupervisionMetricOption {
  id: SupervisionMetricId;
  label: string;
  color: string;
}

interface SupervisionSeriesPoint {
  section: string;
  value: number;
  max: number;
  detail: string;
}

const SUPERVISION_METRICS: SupervisionMetricOption[] = [
  { id: 'estudiantes', label: 'Matrícula', color: UnefaColors.blue },
  { id: 'asistencia', label: 'Asistencia', color: UnefaColors.green },
  { id: 'actas', label: 'Actas', color: '#b45309' },
];

function getSupervisionSeries(metricId: SupervisionMetricId): SupervisionSeriesPoint[] {
  if (metricId === 'asistencia') {
    return [
      { section: '07S-2611-D1', value: 95, max: 100, detail: '95% asistencia' },
      { section: '07S-2612-D1', value: 91, max: 100, detail: '91% asistencia' },
      { section: '08S-2611-N1', value: 94, max: 100, detail: '94% asistencia' },
    ];
  }

  if (metricId === 'actas') {
    return [
      { section: '07S-2611-D1', value: 6, max: 8, detail: '6/8 actas' },
      { section: '07S-2612-D1', value: 7, max: 8, detail: '7/8 actas' },
      { section: '08S-2611-N1', value: 5, max: 8, detail: '5/8 actas' },
    ];
  }

  return [
    { section: '07S-2611-D1', value: 28, max: 35, detail: '28 estudiantes' },
    { section: '07S-2612-D1', value: 31, max: 35, detail: '31 estudiantes' },
    { section: '08S-2611-N1', value: 25, max: 35, detail: '25 estudiantes' },
  ];
}

function SupervisionBarChart({
  data,
  color,
}: {
  data: SupervisionSeriesPoint[];
  color: string;
}) {
  return (
    <View className="gap-2.5 rounded-2xl border border-slate-200 bg-slate-50 p-3">
      {data.map((item) => {
        const safeMax = item.max > 0 ? item.max : 1;
        const pct = Math.max(0, Math.min(100, (item.value / safeMax) * 100));

        return (
          <View key={item.section} className="gap-1">
            <View className="flex-row items-center justify-between">
              <Text className="text-[11px] font-bold text-slate-700">{item.section}</Text>
              <Text className="text-[11px] font-black text-slate-800">{item.value}</Text>
            </View>
            <View className="h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
              <View
                className="h-full rounded-full"
                style={{ width: `${pct}%`, backgroundColor: color }}
              />
            </View>
          </View>
        );
      })}
    </View>
  );
}

export function CoordinadorDashboard() {
  const [metricId, setMetricId] = useState<SupervisionMetricId>('estudiantes');
  const activeMetric =
    SUPERVISION_METRICS.find((metric) => metric.id === metricId) ?? SUPERVISION_METRICS[0];
  const series = getSupervisionSeries(metricId);

  return (
    <View className="gap-5">
      <MetricsGrid
        items={[
          { value: '645', label: 'Matrícula carrera' },
          { value: '22', label: 'Docentes adscritos' },
          { value: '24', label: 'Secciones activas', valueColor: '#b45309' },
          { value: '93.8%', label: 'Asistencia global', valueColor: UnefaColors.green },
        ]}
      />

      {/* Supervisión en tiempo real con gráfico dinámico */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row justify-between items-start mb-3.5">
          <View>
            <Text
              className="text-[10px] font-black tracking-widest uppercase mb-0.5"
              style={{ color: UnefaColors.blue }}>
              SUPERVISIÓN DE CARRERA
            </Text>
            <Text className="text-base font-black text-slate-900">cátedras y docentes</Text>
          </View>
          <View className="px-2 py-1 rounded-lg" style={{ backgroundColor: 'rgba(180, 83, 9, 0.1)' }}>
            <Text className="text-[11px] font-black text-amber-700">Guacara · Activo</Text>
          </View>
        </View>

        {/* Selector de métrica del gráfico */}
        <View className="flex-row gap-2 mb-3.5">
          {SUPERVISION_METRICS.map((metric) => {
            const isActive = metric.id === metricId;
            return (
              <Pressable
                key={metric.id}
                onPress={() => setMetricId(metric.id)}
                accessibilityRole="button"
                accessibilityState={{ selected: isActive }}
                accessibilityLabel={`Ver ${metric.label}`}
                className={`flex-1 items-center justify-center rounded-xl border px-2 py-2.5 ${
                  isActive ? 'border-transparent' : 'border-slate-200 bg-white'
                }`}
                style={isActive ? { backgroundColor: metric.color } : undefined}>
                <Text
                  numberOfLines={2}
                  className={`text-center text-[11px] font-black leading-4 ${
                    isActive ? 'text-white' : 'text-slate-600'
                  }`}>
                  {metric.label}
                </Text>
              </Pressable>
            );
          })}
        </View>

        {/* Gráfico de barras por sección */}
        <SupervisionBarChart data={series} color={activeMetric.color} />

        {/* Detalle por sección */}
        <View className="mt-3 gap-1.5">
          {series.map((item) => (
            <View
              key={item.section}
              className="flex-row items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
              <Text className="text-[11px] font-black text-slate-700">{item.section}</Text>
              <Text className="text-[11px] font-bold" style={{ color: activeMetric.color }}>
                {item.detail}
              </Text>
            </View>
          ))}
        </View>

        {/* Laboratorios: dato fuera de las métricas del gráfico */}
        <View className="mt-2.5 flex-row items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
          <Text className="flex-1 text-[11px] text-slate-500">Disponibilidad de laboratorios</Text>
          <Text className="text-[11px] font-black text-amber-700">5 salas · 100% funcional</Text>
        </View>
      </View>
    </View>
  );
}