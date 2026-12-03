import { useCallback, useEffect, useRef, useState } from 'react';
import { AppState, AppStateStatus } from 'react-native';
import {
  AttendanceSummary,
  getStudentAttendances,
  StudentEnrollmentAttendance,
} from '@/services/attendance';

interface UseRealtimeAttendanceOptions {
  enabled: boolean;
  intervalMs?: number;
}

export function useRealtimeAttendance({
  enabled,
  intervalMs = 15000,
}: UseRealtimeAttendanceOptions) {
  const [enrollments, setEnrollments] = useState<StudentEnrollmentAttendance[]>([]);
  const [summary, setSummary] = useState<AttendanceSummary | null>(null);
  const [isInitialLoading, setIsInitialLoading] = useState(false);
  const [isSyncing, setIsSyncing] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [lastUpdatedAt, setLastUpdatedAt] = useState<Date | null>(null);

  const hasLoadedOnceRef = useRef(false);
  const isFetchingRef = useRef(false);

  const fetchAttendances = useCallback(async (isBackground = false) => {
    if (!enabled || isFetchingRef.current) return;

    isFetchingRef.current = true;
    if (!isBackground && !hasLoadedOnceRef.current) {
      setIsInitialLoading(true);
    } else {
      setIsSyncing(true);
    }

    try {
      const res = await getStudentAttendances();
      setEnrollments(res.enrollments);
      setSummary(res.summary);
      setErrorMessage(null);
      setLastUpdatedAt(new Date());
      hasLoadedOnceRef.current = true;
    } catch (err: any) {
      setErrorMessage(err?.message ?? 'No se pudieron sincronizar las asistencias.');
    } finally {
      isFetchingRef.current = false;
      setIsInitialLoading(false);
      setIsSyncing(false);
    }
  }, [enabled]);

  useEffect(() => {
    if (!enabled) return;

    fetchAttendances(hasLoadedOnceRef.current);

    const intervalId = setInterval(() => {
      if (AppState.currentState === 'active') {
        fetchAttendances(true);
      }
    }, intervalMs);

    const handleAppStateChange = (nextState: AppStateStatus) => {
      if (nextState === 'active') {
        fetchAttendances(true);
      }
    };

    const subscription = AppState.addEventListener('change', handleAppStateChange);

    return () => {
      clearInterval(intervalId);
      subscription.remove();
    };
  }, [enabled, intervalMs, fetchAttendances]);

  return {
    enrollments,
    summary,
    isInitialLoading,
    isSyncing,
    errorMessage,
    lastUpdatedAt,
    refreshNow: () => fetchAttendances(true),
  };
}