/** Panel del coordinador: métricas de carrera y gráfico de supervisión con métrica seleccionable por sección. */
import React, { useState } from 'react';
import { View, Text, Pressable } from 'react-native';
import { UnefaColors } from '@/constants/theme';
import { MetricsGrid } from './MetricsGrid';
<<<<<<< HEAD

const SUPERVISION_ITEMS = [
  { title: 'Asistencia de docentes', val: '20 de 22 docentes en aula', badge: '91% Cumplimiento', desc: 'Registro validado en sistemas y laboratorios de computación.' },
  { title: 'Inasistencia Estudiantil', val: '12 casos en seguimiento', badge: 'Atención requerida', desc: 'Estudiantes con más de 3 ausencias consecutivas.' },
  { title: 'Disponibilidad de Laboratorios', val: '5 salas y laboratorios operativos', badge: '100% Funcional', desc: 'Lab Telemática, Sistemas, Redes, Física y Electrónica en uso.' },
  { title: 'Consignación de Actas y Cortes', val: '18 de 24 actas registradas', badge: 'En progreso', desc: 'Cierre de actas parciales de evaluación continua 2026-I.' },
];

const COORD_ACTIONS = [
  { title: 'Asignación de Carga Académica', desc: 'Distribución de horas docentes y aprobación de horarios' },
  { title: 'Validación de Jurados de Grado', desc: 'Aprobación de Trabajos Especiales de Grado (TEG)' },
  { title: 'Solicitudes de Cambio de Sección', desc: '5 solicitudes pendientes por cupo y compatibilidad' },
  { title: 'Reporte al Decanato Académico', desc: 'Informe mensual de rendimiento y retención estudiantil' },
];
=======
import { SupervisionBarChart } from './SupervisionBarChart';
import {
  SUPERVISION_METRICS,
  getSupervisionSeries,
  SupervisionMetricId,
} from '@/constants/coordinator';
>>>>>>> 7e00441284ba172c624db2b5d465c909838b1069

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
