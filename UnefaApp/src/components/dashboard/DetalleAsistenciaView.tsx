import React, { useCallback, useEffect, useState } from 'react';
import { View, Text, Pressable } from 'react-native';
import {
  ArrowLeft,
  Calendar,
  CheckCircle2,
  XCircle,
  Clock,
  AlertCircle,
  RefreshCw,
} from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { apiRequest } from '@/services/api';
import { getToken } from '@/services/tokenStorage';
import { MotiSkeleton } from './MotiSkeleton';
import { CardSkeleton, ListSkeleton } from './SystemSkeletons';

interface AttendanceRecord {
  id: number;
  date: string;
  status: string;
  color: string;
  method: string;
}

interface Props {
  sectionId: number;
  subjectName: string;
  onBack: () => void;
  refreshTrigger?: number;
}

function RecordCardSkeleton() {
  return (
    <View className="flex-row items-center p-3.5 rounded-2xl border border-slate-200 bg-slate-50">
      <View className="mr-3">
        <MotiSkeleton width={28} height={28} radius={999} />
      </View>
      <View className="flex-1 gap-1.5">
        <MotiSkeleton width={135} height={14} radius={6} />
        <MotiSkeleton width={95} height={11} radius={6} />
      </View>
      <MotiSkeleton width={64} height={22} radius={8} />
    </View>
  );
}

export function DetalleAsistenciaView({
  sectionId,
  subjectName,
  onBack,
  refreshTrigger = 0,
}: Props) {
  const [history, setHistory] = useState<AttendanceRecord[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [error, setError] = useState('');

  const loadHistory = useCallback(
    async (silent = false) => {
      if (!silent) {
        setIsLoading(true);
      } else {
        setIsRefreshing(true);
      }
      try {
        const token = await getToken();
        const response = await apiRequest<{ history: AttendanceRecord[] }>(
          `/api/v1/student/sections/${sectionId}/attendance`,
          { token },
        );
        setHistory(Array.isArray(response?.history) ? response.history : []);
        setError('');
      } catch (err: any) {
        setError(err?.message || 'No se pudo cargar el historial.');
      } finally {
        if (!silent) {
          setIsLoading(false);
        } else {
          setIsRefreshing(false);
        }
      }
    },
    [sectionId],
  );

  useEffect(() => {
    loadHistory(false);
  }, [loadHistory]);

  useEffect(() => {
    if (refreshTrigger > 0) {
      loadHistory(true);
    }
  }, [refreshTrigger, loadHistory]);

  const getIcon = (color: string) => {
    switch (color) {
      case 'green':
        return <CheckCircle2 size={18} color="#059669" />;
      case 'red':
        return <XCircle size={18} color="#dc2626" />;
      case 'amber':
        return <Clock size={18} color="#d97706" />;
      case 'blue':
        return <AlertCircle size={18} color="#2563eb" />;
      default:
        return <Calendar size={18} color="#64748b" />;
    }
  };

  const getBg = (color: string) => {
    switch (color) {
      case 'green':
        return 'bg-emerald-50 border-emerald-200';
      case 'red':
        return 'bg-red-50 border-red-200';
      case 'amber':
        return 'bg-amber-50 border-amber-200';
      case 'blue':
        return 'bg-blue-50 border-blue-200';
      default:
        return 'bg-slate-50 border-slate-200';
    }
  };

  const getTextColor = (color: string) => {
    switch (color) {
      case 'green':
        return '#059669';
      case 'red':
        return '#dc2626';
      case 'amber':
        return '#d97706';
      case 'blue':
        return '#2563eb';
      default:
        return '#64748b';
    }
  };

  if (isLoading) {
    return (
      <View className="gap-4">
        <CardSkeleton lines={2} />
        <View className="bg-white rounded-[18px] p-4 border border-slate-200 gap-3">
          <RecordCardSkeleton />
          <RecordCardSkeleton />
          <RecordCardSkeleton />
          <ListSkeleton rows={2} />
        </View>
      </View>
    );
  }

  return (
    <View className="bg-white rounded-[18px] border border-slate-200 overflow-hidden">
      <View className="flex-row items-center justify-between p-4 border-b border-slate-200">
        <View className="flex-row items-center flex-1 mr-2">
          <Pressable onPress={onBack} className="mr-3 p-2 bg-slate-100 rounded-full">
            <ArrowLeft size={20} color={UnefaColors.navy} />
          </Pressable>
          <View className="flex-1">
            <Text className="text-[10px] font-black text-unefa-blue uppercase">
              Historial de Asistencia
            </Text>
            <Text className="text-base font-black text-slate-900" numberOfLines={1}>
              {subjectName}
            </Text>
          </View>
        </View>
        <Pressable
          onPress={() => loadHistory(true)}
          className="p-2 bg-slate-100 rounded-full"
          accessibilityLabel="Actualizar historial">
          <RefreshCw size={16} color={UnefaColors.navy} />
        </Pressable>
      </View>

      <View className="p-4">
        {isRefreshing ? (
          <View className="gap-3">
            <RecordCardSkeleton />
            <RecordCardSkeleton />
            <RecordCardSkeleton />
          </View>
        ) : error ? (
          <Text className="text-center text-red-500 my-8">{error}</Text>
        ) : history.length === 0 ? (
          <Text className="text-center text-slate-500 my-8">
            No hay registros de asistencia para esta materia.
          </Text>
        ) : (
          <View className="gap-3">
            {history.map((record) => (
              <View
                key={record.id}
                className={`flex-row items-center p-3.5 rounded-2xl border ${getBg(record.color)}`}>
                <View className="mr-3">{getIcon(record.color)}</View>
                <View className="flex-1">
                  <Text className="text-sm font-black text-slate-900">{record.date}</Text>
                  <Text className="text-[11px] font-semibold text-slate-500">
                    Registro: {record.method === 'QR' ? 'Escaneo QR' : 'Manual'}
                  </Text>
                </View>
                <View className="px-2 py-1 rounded-lg bg-white/50">
                  <Text className="text-xs font-black" style={{ color: getTextColor(record.color) }}>
                    {record.status}
                  </Text>
                </View>
              </View>
            ))}
          </View>
        )}
      </View>
    </View>
  );
}