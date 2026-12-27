import React, { useCallback, useEffect, useRef, useState } from 'react';
import { View, Text, Pressable, Alert, StyleSheet, ScrollView } from 'react-native';
import { UnefaColors } from '@/constants/theme';
import { getToken } from '@/services/tokenStorage';
import { API_URL } from '@/services/api';
import { MetricsGrid, MetricItem } from './MetricsGrid';
import { CoordinadorDashboardSkeleton } from './SystemSkeletons';

export type SupervisionMetricId = 'estudiantes' | 'asistencia' | 'actas';

interface SupervisionMetricOption {
  id: SupervisionMetricId;
  label: string;
  color: string;
}

export interface SupervisionSeriesPoint {
  id: string;
  section: string;
  value: number;
  max: number;
  detail: string;
}

export interface ActivePeriodSummary {
  id: number;
  name: string;
  code?: string;
  start_date?: string | null;
  end_date?: string | null;
  status?: string;
  is_active?: boolean;
}

export interface CareerSummaryItem {
  id: number;
  name: string;
  code?: string;
  campus?: string | null;
  period_name?: string | null;
  period_status?: string | null;
  metrics: MetricItem[];
  seriesByMetric?: Partial<Record<SupervisionMetricId, SupervisionSeriesPoint[]>>;
}

export interface CoordinadorDashboardProps {
  token?: string | null;
  summaryUrl?: string;
  supervisionUrl?: string;
  refreshTrigger?: number;
  onPeriodChanged?: () => void | Promise<void>;
}

const AMBER = '#b45309';

const SUPERVISION_METRICS: SupervisionMetricOption[] = [
  { id: 'estudiantes', label: 'Matrícula', color: UnefaColors.blue },
  { id: 'asistencia', label: 'Asistencia', color: UnefaColors.green },
  { id: 'actas', label: 'Actas', color: AMBER },
];

const styles = StyleSheet.create({
  chartBox: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: '#e2e8f0',
    backgroundColor: '#f8fafc',
    padding: 12,
    gap: 10,
  },
  barRowGroup: {
    gap: 4,
  },
  barHeaderRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  barTrack: {
    height: 10,
    width: '100%',
    overflow: 'hidden',
    borderRadius: 999,
    backgroundColor: '#e2e8f0',
  },
  barFill: {
    height: '100%',
    borderRadius: 999,
  },
  input: {
    borderWidth: 1,
    borderColor: '#cbd5e1',
    borderRadius: 12,
    backgroundColor: '#f8fafc',
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 13,
    color: '#0f172a',
  },
});

function getNormalizedApiBase(): string {
  return API_URL.replace(/\/+$/, '');
}

function buildUrl(explicitUrl: string | undefined, defaultPath: string, careerId?: number | null): string {
  const base = getNormalizedApiBase();
  let url = defaultPath;
  if (explicitUrl && explicitUrl.trim()) {
    const raw = explicitUrl.trim();
    url = /^https?:\/\//i.test(raw) ? raw : `${base}${raw.startsWith('/') ? raw : `/${raw}`}`;
  } else {
    url = `${base}${defaultPath}`;
  }

  if (careerId && careerId > 0) {
    const hasCareerParam = /[?&]career_id=\d+/i.test(url);
    if (hasCareerParam) {
      url = url.replace(/([?&]career_id=)\d+/i, `$1${careerId}`);
    } else {
      const sep = url.includes('?') ? '&' : '?';
      url = `${url}${sep}career_id=${careerId}`;
    }
  }
  return url;
}

function formatCareerLabel(name?: string | null, code?: string | null, id?: number | null): string {
  const cleanName =
    typeof name === 'string' && name.trim()
      ? name.trim()
      : id
        ? `Carrera #${id}`
        : 'Carrera asignada';
  const cleanCode = typeof code === 'string' && code.trim() ? code.trim() : '';
  return cleanCode ? `${cleanName} (${cleanCode})` : cleanName;
}

function parseMetrics(payload: any): {
  items: MetricItem[];
  campusLabel: string | null;
  labsSummary: string | null;
  careerName: string | null;
  careerCode: string | null;
} {
  const src = payload?.data ?? payload ?? {};
  const stats = src?.stats ?? src?.metrics ?? src;

  const formatMetric = (val: unknown, suffix = ''): string => {
    if (val === null || val === undefined || val === '') return '—';
    return `${val}${suffix}`;
  };

  const matricula =
    stats?.matricula_carrera ?? stats?.matricula ?? stats?.students_count ?? stats?.enrollments_count;
  const docentes = stats?.docentes_adscritos ?? stats?.docentes ?? stats?.teachers_count;
  const secciones = stats?.secciones_activas ?? stats?.secciones ?? stats?.sections_count;
  const asistenciaRaw = stats?.asistencia_global ?? stats?.asistencia ?? stats?.attendance_rate;
  const asistencia =
    asistenciaRaw === null || asistenciaRaw === undefined || asistenciaRaw === ''
      ? '—'
      : String(asistenciaRaw).includes('%')
        ? String(asistenciaRaw)
        : `${asistenciaRaw}%`;

  const items: MetricItem[] = [
    { value: formatMetric(matricula), label: 'Matrícula carrera' },
    { value: formatMetric(docentes), label: 'Docentes' },
    { value: formatMetric(secciones), label: 'clases activas', valueColor: AMBER },
    { value: asistencia, label: 'Asistencia global', valueColor: UnefaColors.green },
  ];

  const careerObj = src?.career ?? payload?.career ?? null;
  const careerName =
    typeof careerObj?.name === 'string' && careerObj.name.trim()
      ? careerObj.name.trim()
      : typeof careerObj?.career_name === 'string' && careerObj.career_name.trim()
        ? careerObj.career_name.trim()
        : null;
  const careerCode =
    typeof careerObj?.code === 'string' && careerObj.code.trim()
      ? careerObj.code.trim()
      : typeof careerObj?.career_code === 'string' && careerObj.career_code.trim()
        ? careerObj.career_code.trim()
        : null;

  const campusLabel =
    typeof (src?.campus ?? src?.sede ?? src?.nucleo) === 'string' &&
    (src.campus ?? src.sede ?? src.nucleo).trim()
      ? String(src.campus ?? src.sede ?? src.nucleo).trim()
      : null;

  const labsRaw = src?.laboratorios ?? src?.labs;
  let labsSummary: string | null = null;
  if (typeof labsRaw === 'string' && labsRaw.trim()) {
    labsSummary = labsRaw.trim();
  } else if (labsRaw && typeof labsRaw === 'object') {
    const rooms = labsRaw.salas ?? labsRaw.rooms ?? labsRaw.total;
    const status = labsRaw.estado ?? labsRaw.status ?? labsRaw.disponibilidad;
    if (rooms !== undefined || status !== undefined) {
      labsSummary = [rooms ? `${rooms} salas` : null, status ? String(status) : null]
        .filter(Boolean)
        .join(' · ');
    }
  }

  return { items, campusLabel, labsSummary, careerName, careerCode };
}

function parseSeries(payload: any, metricId: SupervisionMetricId): SupervisionSeriesPoint[] {
  const src = payload?.data ?? payload ?? {};
  const listCandidate = Array.isArray(src)
    ? src
    : Array.isArray(src?.[metricId])
      ? src[metricId]
      : Array.isArray(src?.series)
        ? src.series
        : Array.isArray(src?.sections)
          ? src.sections
          : Array.isArray(src?.items)
            ? src.items
            : [];

  return listCandidate
    .map((row: any, index: number) => {
      const section = String(
        row?.section ?? row?.seccion ?? row?.code ?? row?.codigo ?? row?.name ?? '',
      ).trim();
      if (!section) return null;

      const rawVal =
        row?.value ??
        row?.valor ??
        (metricId === 'estudiantes'
          ? row?.students ?? row?.matricula ?? row?.count
          : metricId === 'asistencia'
            ? row?.attendance ?? row?.asistencia ?? row?.percentage
            : row?.actas ?? row?.records ?? row?.completed);

      const numVal = Number(rawVal);
      if (Number.isNaN(numVal)) return null;

      const defaultMax = metricId === 'asistencia' ? 100 : metricId === 'actas' ? 10 : 4;
      const maxVal = Number(row?.max ?? row?.total ?? row?.capacity ?? defaultMax);
      const safeMax = !Number.isNaN(maxVal) && maxVal > 1 ? maxVal : Math.max(numVal, 1);

      const detail =
        typeof row?.detail === 'string' && row.detail.trim()
          ? row.detail.trim()
          : metricId === 'asistencia'
            ? `${numVal}% asistencia`
            : metricId === 'actas'
              ? `${numVal}/${safeMax} actas`
              : `${numVal} estudiantes`;

      const rowId = String(row?.id ?? `${index}-${section}`);

      return {
        id: rowId,
        section,
        value: numVal,
        max: safeMax,
        detail,
      };
    })
    .filter((item: SupervisionSeriesPoint | null): item is SupervisionSeriesPoint => item !== null);
}

function extractCareersArray(primaryPayload: any, secondaryPayload: any): any[] {
  const candidates = [
    primaryPayload?.careers,
    primaryPayload?.data?.careers,
    secondaryPayload?.careers,
    secondaryPayload?.data?.careers,
  ];
  for (const list of candidates) {
    if (Array.isArray(list) && list.length > 0) {
      return list;
    }
  }
  return [];
}

function normalizeCareersList(
  rawList: any[],
  fallbackCareer?: { id: number; name: string; code?: string } | null,
  fallbackMetrics?: MetricItem[],
): CareerSummaryItem[] {
  if (!rawList.length) {
    return fallbackCareer
      ? [
          {
            id: fallbackCareer.id,
            name: fallbackCareer.name,
            code: fallbackCareer.code,
            metrics: fallbackMetrics ?? parseMetrics({}).items,
          },
        ]
      : [];
  }

  const deduped = new Map<number, CareerSummaryItem>();

  rawList.forEach((c: any, idx: number) => {
    const id = Number(c?.id ?? c?.career_id ?? idx + 1);
    if (!id || Number.isNaN(id)) return;
    const name = String(c?.name ?? c?.career_name ?? `Carrera ${id}`).trim();
    const code = c?.code ?? c?.career_code ?? undefined;

    const careerMetrics = c?.metrics
      ? parseMetrics({ metrics: c.metrics, career: { id, name, code } }).items
      : c?.stats
        ? parseMetrics({ stats: c.stats, career: { id, name, code } }).items
        : fallbackMetrics ?? parseMetrics({}).items;

    deduped.set(id, {
      id,
      name,
      code,
      campus: c?.campus ?? c?.sede ?? null,
      period_name: c?.period_name ?? null,
      period_status: c?.period_status ?? null,
      metrics: careerMetrics,
    });
  });

  return Array.from(deduped.values());
}

function SupervisionBarChart({
  data,
  color,
}: {
  data: SupervisionSeriesPoint[];
  color: string;
}) {
  return (
    <View style={styles.chartBox}>
      {data.map((item) => {
        const safeMax = item.max > 0 ? item.max : 1;
        const pct = Math.max(0, Math.min(100, (item.value / safeMax) * 100));

        return (
          <View key={item.id} style={styles.barRowGroup}>
            <View style={styles.barHeaderRow}>
              <Text className="text-[11px] font-bold text-slate-700">{item.section}</Text>
              <Text className="text-[11px] font-black text-slate-800">{String(item.value)}</Text>
            </View>
            <View style={styles.barTrack}>
              <View
                style={[
                  styles.barFill,
                  { width: `${pct}%`, backgroundColor: color },
                ]}
              />
            </View>
          </View>
        );
      })}
    </View>
  );
}

function MetricSelector({
  metricId,
  onSelect,
}: {
  metricId: SupervisionMetricId;
  onSelect: (id: SupervisionMetricId) => void;
}) {
  return (
    <View className="flex-row gap-2 mb-3.5">
      {SUPERVISION_METRICS.map((metric) => {
        const isActive = metric.id === metricId;
        return (
          <Pressable
            key={metric.id}
            onPress={() => onSelect(metric.id)}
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
  );
}

export function CoordinadorDashboard({
  token: propToken,
  summaryUrl,
  supervisionUrl,
  refreshTrigger = 0,
  onPeriodChanged,
}: CoordinadorDashboardProps) {
  const [metricId, setMetricId] = useState<SupervisionMetricId>('estudiantes');
  const [selectedCareerId, setSelectedCareerId] = useState<number | null>(null);
  const [showAllCareersMode, setShowAllCareersMode] = useState<boolean>(true);
  const [careers, setCareers] = useState<CareerSummaryItem[]>([]);
  const [careerMetricsMap, setCareerMetricsMap] = useState<Record<number, MetricItem[]>>({});
  const [careerSeriesMap, setCareerSeriesMap] = useState<Record<number, SupervisionSeriesPoint[]>>({});

  const [metrics, setMetrics] = useState<MetricItem[]>(() => parseMetrics({}).items);
  const [careerName, setCareerName] = useState<string | null>(null);
  const [careerCode, setCareerCode] = useState<string | null>(null);
  const [campusLabel, setCampusLabel] = useState<string | null>(null);
  const [labsSummary, setLabsSummary] = useState<string | null>(null);
  const [series, setSeries] = useState<SupervisionSeriesPoint[]>([]);
  const [isLoading, setIsLoading] = useState<boolean>(true);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const [activePeriod, setActivePeriod] = useState<ActivePeriodSummary | null>(null);
  const [periodName, setPeriodName] = useState<string>('');
  const [periodCode, setPeriodCode] = useState<string>('');
  const [isPeriodSaving, setIsPeriodSaving] = useState<boolean>(false);
  const [isPeriodClosing, setIsPeriodClosing] = useState<boolean>(false);

  const hasLoadedOnceRef = useRef(false);
  const onPeriodChangedRef = useRef(onPeriodChanged);
  onPeriodChangedRef.current = onPeriodChanged;

  const activeMetric =
    SUPERVISION_METRICS.find((metric) => metric.id === metricId) ?? SUPERVISION_METRICS[0];

  const loadDashboardData = useCallback(async () => {
    try {
      if (!hasLoadedOnceRef.current) {
        setIsLoading(true);
      }
      setErrorMsg(null);

      const activeToken = propToken ?? (await getToken());
      if (!activeToken) {
        setErrorMsg('Sesión requerida para consultar los datos de coordinación.');
        setSeries([]);
        return;
      }

      const headers: HeadersInit = {
        Authorization: `Bearer ${activeToken}`,
        Accept: 'application/json',
      };

      const base = getNormalizedApiBase();
      const endpointPeriods = `${base}/api/v1/coordinator/periods`;

      const periodsRes = await fetch(endpointPeriods, { headers }).catch(() => null);
      const periodsJson = periodsRes ? await periodsRes.json().catch(() => null) : null;

      if (periodsRes?.ok && periodsJson?.active_period) {
        setActivePeriod(periodsJson.active_period);
      } else if (periodsRes?.ok && periodsJson?.has_active_period === false) {
        setActivePeriod(null);
      }

      const periodCareersRaw = extractCareersArray(periodsJson, null);
      const initialCareerId =
        selectedCareerId ??
        (periodCareersRaw[0] ? Number(periodCareersRaw[0]?.id ?? periodCareersRaw[0]?.career_id) : null);

      const endpointSummary = buildUrl(summaryUrl, '/api/v1/coordinator/dashboard', initialCareerId);
      const supBase = buildUrl(supervisionUrl, '/api/v1/coordinator/supervision', initialCareerId);
      const sep = supBase.includes('?') ? '&' : '?';
      const endpointSupervision = `${supBase}${sep}metric=${encodeURIComponent(metricId)}`;

      const [summaryRes, supervisionRes] = await Promise.all([
        fetch(endpointSummary, { headers }),
        fetch(endpointSupervision, { headers }),
      ]);

      const summaryJson = await summaryRes.json().catch(() => null);
      const supervisionJson = await supervisionRes.json().catch(() => null);

      if (!summaryRes.ok) {
        setErrorMsg(
          summaryJson?.message || `No se pudieron cargar las métricas (${summaryRes.status}).`,
        );
        setSeries([]);
        return;
      }

      const parsedMetrics = parseMetrics(summaryJson);
      setMetrics(parsedMetrics.items);
      setCareerName(parsedMetrics.careerName);
      setCareerCode(parsedMetrics.careerCode);
      setCampusLabel(parsedMetrics.campusLabel);
      setLabsSummary(parsedMetrics.labsSummary);

      const fallbackCareer = summaryJson?.career?.id
        ? {
            id: Number(summaryJson.career.id),
            name: String(summaryJson.career.name ?? 'Carrera'),
            code: summaryJson.career.code,
          }
        : null;

      const rawCareersList = extractCareersArray(summaryJson, periodsJson);
      const parsedCareers = normalizeCareersList(rawCareersList, fallbackCareer, parsedMetrics.items);
      setCareers(parsedCareers);

      const activeCid = selectedCareerId ?? fallbackCareer?.id ?? parsedCareers[0]?.id ?? null;
      if (activeCid && selectedCareerId === null) {
        setSelectedCareerId(activeCid);
      }

      if (!supervisionRes.ok) {
        setErrorMsg(
          supervisionJson?.message ||
            `No se pudo cargar la supervisión por sección (${supervisionRes.status}).`,
        );
        setSeries([]);
        return;
      }

      const parsedSeries = parseSeries(supervisionJson, metricId);
      setSeries(parsedSeries);

      if (parsedCareers.length > 1) {
        const entries = await Promise.all(
          parsedCareers.map(async (c) => {
            const isSelected = activeCid !== null && c.id === activeCid;
            const cSummaryUrl = buildUrl(summaryUrl, '/api/v1/coordinator/dashboard', c.id);
            const cSupUrl = buildUrl(supervisionUrl, '/api/v1/coordinator/supervision', c.id);
            const cSep = cSupUrl.includes('?') ? '&' : '?';

            const [cSumRes, cSupRes] = await Promise.all([
              isSelected ? Promise.resolve(null) : fetch(cSummaryUrl, { headers }).catch(() => null),
              isSelected
                ? Promise.resolve(null)
                : fetch(`${cSupUrl}${cSep}metric=${encodeURIComponent(metricId)}`, { headers }).catch(() => null),
            ]);

            const cSumJson = isSelected
              ? summaryJson
              : cSumRes
                ? await cSumRes.json().catch(() => null)
                : null;
            const cSupJson = isSelected
              ? supervisionJson
              : cSupRes
                ? await cSupRes.json().catch(() => null)
                : null;

            const cMetrics = cSumRes?.ok || isSelected ? parseMetrics(cSumJson).items : c.metrics;
            const cSeries = cSupRes?.ok || isSelected ? parseSeries(cSupJson, metricId) : [];

            return [c.id, cMetrics, cSeries] as const;
          }),
        );

        const metricsMap: Record<number, MetricItem[]> = {};
        const seriesMap: Record<number, SupervisionSeriesPoint[]> = {};
        for (const [cid, cMetrics, cSeries] of entries) {
          metricsMap[cid] = cMetrics;
          seriesMap[cid] = cSeries;
        }
        setCareerMetricsMap(metricsMap);
        setCareerSeriesMap(seriesMap);
      } else if (activeCid) {
        setCareerMetricsMap({ [activeCid]: parsedMetrics.items });
        setCareerSeriesMap({ [activeCid]: parsedSeries });
      }

      hasLoadedOnceRef.current = true;
    } catch (err: any) {
      setErrorMsg(err?.message || 'Error de conexión al cargar los datos de coordinación.');
      setSeries([]);
    } finally {
      setIsLoading(false);
    }
  }, [propToken, summaryUrl, supervisionUrl, metricId, selectedCareerId]);

  useEffect(() => {
    loadDashboardData();
  }, [loadDashboardData, refreshTrigger]);

  const handleCreatePeriod = async () => {
    if (activePeriod || isPeriodSaving) return;

    const trimmedName = periodName.trim();
    if (!trimmedName) {
      Alert.alert('Nombre requerido', 'Escribe el nombre del nuevo período académico.');
      return;
    }

    try {
      setIsPeriodSaving(true);
      const activeToken = propToken ?? (await getToken());
      const base = getNormalizedApiBase();
      const res = await fetch(`${base}/api/v1/coordinator/periods`, {
        method: 'POST',
        headers: {
          ...(activeToken ? { Authorization: `Bearer ${activeToken}` } : {}),
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify({
          name: trimmedName,
          code: periodCode.trim() || undefined,
        }),
      });
      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        Alert.alert('No se pudo registrar', json?.message || 'Verifica los datos del período.');
        return;
      }

      setPeriodName('');
      setPeriodCode('');
      Alert.alert('Período activado', json.message || 'Período registrado correctamente.');
      await loadDashboardData();
      await onPeriodChangedRef.current?.();
    } finally {
      setIsPeriodSaving(false);
    }
  };

  const handleClosePeriod = async () => {
    if (!activePeriod || isPeriodClosing) return;

    try {
      setIsPeriodClosing(true);
      const activeToken = propToken ?? (await getToken());
      const base = getNormalizedApiBase();
      const res = await fetch(`${base}/api/v1/coordinator/periods/${activePeriod.id}/close`, {
        method: 'POST',
        headers: {
          ...(activeToken ? { Authorization: `Bearer ${activeToken}` } : {}),
          Accept: 'application/json',
        },
      });
      const json = await res.json().catch(() => null);
      if (!res.ok || json?.ok === false) {
        Alert.alert('No se pudo terminar', json?.message || 'Intenta nuevamente.');
        return;
      }

      Alert.alert('Período terminado', json.message || 'El período activo ha finalizado.');
      await loadDashboardData();
      await onPeriodChangedRef.current?.();
    } finally {
      setIsPeriodClosing(false);
    }
  };

  if (isLoading && !hasLoadedOnceRef.current) {
    return <CoordinadorDashboardSkeleton />;
  }

  const careersToRender =
    careers.length > 1 && !showAllCareersMode && selectedCareerId
      ? careers.filter((c) => c.id === selectedCareerId)
      : careers;

  const selectedCareerObj = careers.find((c) => c.id === selectedCareerId) ?? null;

  const activeHeaderLabel = formatCareerLabel(
    selectedCareerObj?.name ?? careerName,
    selectedCareerObj?.code ?? careerCode,
    selectedCareerId,
  );

  return (
    <View style={{ gap: 20 }}>
      {careers.length > 9 ? (
        <View className="bg-white rounded-[18px] p-3.5 border border-slate-200 gap-2.5">
          <View className="flex-row items-center justify-between">
            <Text className="text-[10px] font-black tracking-widest uppercase text-slate-500">
              CARRERAS ASIGNADAS 
            </Text>
            {careers.length > 1 ? (
              <Pressable
                onPress={() => setShowAllCareersMode((prev) => !prev)}
                className="rounded-lg bg-blue-50 border border-blue-200 px-2.5 py-1">
                
              </Pressable>
            ) : null}
          </View>

          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 8 }}>
            {careers.map((c) => {
              const isSelected = selectedCareerId === c.id;
              return (
                <Pressable
                  key={c.id}
                  onPress={() => {
                    setSelectedCareerId(c.id);
                    setShowAllCareersMode(false);
                  }}
                  className={`rounded-xl border px-3 py-2 ${
                    isSelected ? 'bg-blue-900 border-blue-900' : 'bg-slate-50 border-slate-200'
                  }`}>
                  <Text className={`text-xs font-black ${isSelected ? 'text-white' : 'text-slate-800'}`}>
                    {c.name}
                  </Text>
                  {c.code ? (
                    <Text className={`text-[10px] ${isSelected ? 'text-blue-200' : 'text-slate-500'}`}>
                      {c.code}
                    </Text>
                  ) : null}
                </Pressable>
              );
            })}
          </ScrollView>
        </View>
      ) : null}

      {careersToRender.length > 1 ? (
        <View style={{ gap: 14 }}>
          <View className="bg-white rounded-[18px] p-3.5 border border-slate-200 gap-2">
            <Text className="text-[10px] font-black uppercase text-slate-600">
              Métrica activa en todas las carreras: {activeMetric.label}
            </Text>
            <MetricSelector metricId={metricId} onSelect={setMetricId} />
          </View>

          {careersToRender.map((careerItem) => {
            const cSeries = careerSeriesMap[careerItem.id] ?? [];
            const cMetrics = careerMetricsMap[careerItem.id] ?? careerItem.metrics;
            const cLabel = formatCareerLabel(careerItem.name, careerItem.code, careerItem.id);

            return (
              <View
                key={`career-card-${careerItem.id}`}
                className="bg-white rounded-[18px] p-4 border border-slate-200 gap-3">
                <View className="flex-row items-start justify-between gap-2">
                  <View className="flex-1">
                    <Text className="text-[10px] font-black uppercase text-blue-700">
                      INFORMACIÓN DE CARRERA {careerItem.code ? `· ${careerItem.code}` : ''}
                    </Text>
                    <Text className="text-base font-black text-slate-900">{cLabel}</Text>
                  </View>
                  {careerItem.period_name || activePeriod?.name ? (
                    <View className="px-2 py-1 rounded-lg bg-amber-50 border border-amber-200">
                      <Text className="text-[10px] font-black text-amber-800">
                        {careerItem.period_name || activePeriod?.name}
                      </Text>
                    </View>
                  ) : null}
                </View>

                <MetricsGrid items={cMetrics} />

                {cSeries.length > 0 ? (
                  <View style={{ gap: 8 }}>
                    <Text className="text-[10px] font-black uppercase text-slate-500">
                      {activeMetric.label} por sección · {careerItem.name}
                    </Text>
                    <SupervisionBarChart data={cSeries} color={activeMetric.color} />
                    <View style={{ gap: 6 }}>
                      {cSeries.map((item) => (
                        <View
                          key={`career-${careerItem.id}-detail-${item.id}`}
                          className="flex-row items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                          <Text className="text-[11px] font-black text-slate-700">
                            {careerItem.name} · {item.section}
                          </Text>
                          <Text className="text-[11px] font-bold" style={{ color: activeMetric.color }}>
                            {item.detail}
                          </Text>
                        </View>
                      ))}
                    </View>
                  </View>
                ) : (
                  <Text className="text-[11px] text-slate-500">
                    Sin registros de {activeMetric.label.toLowerCase()} para la carrera {cLabel}.
                  </Text>
                )}
              </View>
            );
          })}
        </View>
      ) : (
        <View style={{ gap: 14 }}>
          <View className="gap-2">
            <View className="flex-row items-center justify-between gap-2">
              <Text className="text-[11px] font-black uppercase text-slate-700 flex-1">
                Carrera: {activeHeaderLabel}
              </Text>
              {activePeriod?.name ? (
                <View className="px-2 py-0.5 rounded-md bg-blue-50 border border-blue-200">
                  <Text className="text-[10px] font-black text-blue-800">{activePeriod.name}</Text>
                </View>
              ) : null}
            </View>
            <MetricsGrid items={metrics} />
          </View>

          <View className="bg-white rounded-[18px] p-4 border border-slate-200">
            <View className="flex-row justify-between items-start mb-3.5">
              <View className="flex-1 pr-2">
                <Text
                  className="text-[10px] font-black tracking-widest uppercase mb-0.5"
                  style={{ color: UnefaColors.blue }}>
                  SUPERVISIÓN · {activeHeaderLabel.toUpperCase()}
                </Text>
                <Text className="text-base font-black text-slate-900">
                  Cátedras y docentes · {selectedCareerObj?.name ?? careerName ?? 'Carrera asignada'}
                </Text>
              </View>
              {campusLabel ? (
                <View
                  className="px-2 py-1 rounded-lg"
                  style={{ backgroundColor: 'rgba(180, 83, 9, 0.1)' }}>
                  <Text className="text-[11px] font-black text-amber-700">{campusLabel}</Text>
                </View>
              ) : null}
            </View>

            <MetricSelector metricId={metricId} onSelect={setMetricId} />

            {errorMsg ? (
              <View className="rounded-xl border border-red-200 bg-red-50 p-3" style={{ gap: 8 }}>
                <Text className="text-xs font-bold text-red-700">{errorMsg}</Text>
                <Pressable
                  onPress={loadDashboardData}
                  className="self-start rounded-lg bg-white border border-red-300 px-3 py-1.5">
                  <Text className="text-[11px] font-black text-red-700">Reintentar</Text>
                </Pressable>
              </View>
            ) : series.length === 0 ? (
              <View className="rounded-xl border border-slate-200 bg-slate-50 p-4 items-center">
                <Text className="text-xs font-semibold text-slate-500 text-center">
                  Sin registros de supervisión devueltos por el servidor para la carrera {activeHeaderLabel}.
                </Text>
              </View>
            ) : (
              <View style={{ gap: 12 }}>
                <SupervisionBarChart data={series} color={activeMetric.color} />

                <View style={{ gap: 6 }}>
                  {series.map((item) => (
                    <View
                      key={`detail-${item.id}`}
                      className="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                      <View className="flex-row items-center justify-between gap-2">
                        <Text className="text-[11px] font-black text-slate-700 flex-1" numberOfLines={1}>
                          {(selectedCareerObj?.name ?? careerName ?? 'Carrera')} · {item.section}
                        </Text>
                        <Text className="text-[11px] font-bold" style={{ color: activeMetric.color }}>
                          {item.detail}
                        </Text>
                      </View>
                    </View>
                  ))}
                </View>
              </View>
            )}

            {labsSummary ? (
              <View className="mt-2.5 flex-row items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                <Text className="flex-1 text-[11px] text-slate-500">
                  Disponibilidad de laboratorios ({selectedCareerObj?.name ?? careerName ?? 'Carrera'})
                </Text>
                <Text className="text-[11px] font-black text-amber-700">{labsSummary}</Text>
              </View>
            ) : null}
          </View>
        </View>
      )}
    </View>
  );
}