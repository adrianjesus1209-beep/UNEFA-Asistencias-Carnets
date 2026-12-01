/** Gráfico de barras sin dependencias: guías 0-100%, valor encima de cada barra y código de sección debajo. */
import React from 'react';
import { View, Text } from 'react-native';
import { SupervisionSectionValue } from '@/constants/coordinator';

interface SupervisionBarChartProps {
  data: SupervisionSectionValue[];
  color: string;
}

const CHART_HEIGHT = 140;
const Y_LABEL_WIDTH = 24;
const GUIDES = [100, 75, 50, 25, 0];

/**
 * Gráfico de barras por sección (sin dependencias): guías horizontales,
 * valor numérico sobre cada barra y código de sección debajo.
 */
export function SupervisionBarChart({ data, color }: SupervisionBarChartProps) {
  return (
    <View accessibilityRole="image" accessibilityLabel="Gráfico de barras por sección">
      <View style={{ height: CHART_HEIGHT }}>
        {/* Guías horizontales con escala 0-100% */}
        {GUIDES.map((pct) => (
          <View
            key={pct}
            style={{
              position: 'absolute',
              left: 0,
              right: 0,
              bottom: (pct / 100) * CHART_HEIGHT,
              flexDirection: 'row',
              alignItems: 'center',
            }}>
            <Text style={{ width: Y_LABEL_WIDTH }} className="text-[9px] font-bold text-slate-300">
              {pct}
            </Text>
            <View
              style={{
                flex: 1,
                borderTopWidth: 1,
                borderTopColor: '#e2e8f0',
                borderStyle: 'dashed',
              }}
            />
          </View>
        ))}

        {/* Barras por sección */}
        <View
          className="h-full flex-row items-end gap-3"
          style={{ paddingLeft: Y_LABEL_WIDTH }}>
          {data.map((item) => {
            const barHeight = Math.max(8, (item.value / 100) * CHART_HEIGHT);
            return (
              <View
                key={item.section}
                className="h-full flex-1 items-center justify-end"
                accessible
                accessibilityRole="text"
                accessibilityLabel={`${item.section}: ${item.value}% (${item.detail})`}>
                <Text className="mb-1 text-[10px] font-black" style={{ color }}>
                  {item.value}%
                </Text>
                <View
                  style={{
                    width: '70%',
                    height: barHeight,
                    backgroundColor: color,
                    borderTopLeftRadius: 6,
                    borderTopRightRadius: 6,
                    opacity: 0.85,
                  }}
                />
              </View>
            );
          })}
        </View>
      </View>

      {/* Códigos de sección */}
      <View className="mt-2 flex-row gap-3" style={{ paddingLeft: Y_LABEL_WIDTH }}>
        {data.map((item) => (
          <Text key={item.section} className="flex-1 text-center text-[10px] font-black text-slate-500">
            {item.section}
          </Text>
        ))}
      </View>
    </View>
  );
}
