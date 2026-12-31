import React, { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from 'react';
import { AppState, AppStateStatus } from 'react-native';
import * as LocalAuthentication from 'expo-local-authentication';
import * as SecureStore from 'expo-secure-store';
import { RealUser, getMe } from '@/services/user';
import { getToken, getUser, saveUser, clearAuth } from '@/services/tokenStorage';
import { logout as apiLogout } from '@/services/auth';
import { useRouter } from 'expo-router';

interface AuthContextData {
  user: RealUser | null;
  isLoading: boolean;
  isSyncingSession: boolean;
  isBiometricLocked: boolean;
  sessionVersion: number;
  lastSyncedAt: string | null;
  userRoles: string[];
  activeRole: string | null;
  setActiveRole: (role: string) => Promise<void>;
  hasRole: (role: string) => boolean;
  unlockWithBiometrics: () => Promise<boolean>;
  prepareBiometricLockAfterSplash: () => Promise<void>;
  refreshUser: (opts?: { force?: boolean }) => Promise<RealUser | null>;
  logout: () => Promise<void>;
}

const AuthContext = createContext<AuthContextData>({} as AuthContextData);

const ACTIVE_ROLE_KEY = 'unefa_active_role';

function formatTimeNow(): string {
  const now = new Date();
  const hh = String(now.getHours()).padStart(2, '0');
  const mm = String(now.getMinutes()).padStart(2, '0');
  return `${hh}:${mm}`;
}

/** Normaliza el nombre del rol del backend a un entity role unificado */
function normalizeRoleName(raw: string): string {
  const n = raw.trim().toLowerCase();
  if (n === 'student' || n === 'estudiante') return 'estudiante';
  if (
    n === 'teacher' ||
    n === 'professor' ||
    n === 'docente' ||
    n === 'profesor' ||
    n === 'profesora'
  ) {
    return 'profesor';
  }
  if (
    n === 'academic coordinator' ||
    n === 'coordinator' ||
    n === 'coordinador'
  ) {
    return 'coordinador';
  }
  if (
    n === 'director' ||
    n === 'super administrator' ||
    n === 'super admin'
  ) {
    return 'director';
  }
  return n;
}

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<RealUser | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [isSyncingSession, setIsSyncingSession] = useState(false);
  const [isBiometricLocked, setIsBiometricLocked] = useState(false);
  const [sessionVersion, setSessionVersion] = useState(0);
  const [lastSyncedAt, setLastSyncedAt] = useState<string | null>(null);
  const [activeRole, setActiveRoleState] = useState<string | null>(null);

  const router = useRouter();
  const appStateRef = useRef<AppStateStatus>(
    (AppState.currentState as AppStateStatus) ?? 'active',
  );
  const syncInFlightRef = useRef<Promise<RealUser | null> | null>(null);

  // Todos los roles activos del usuario, normalizados y únicos
  const userRoles = useMemo<string[]>(() => {
    if (!user || !Array.isArray(user.roles)) return [];
    const activeRoles = user.roles
      .filter((r: any) => r.pivot?.is_active === 1 || r.pivot?.is_active === true)
      .map((r: any) => normalizeRoleName(String(r.role_name ?? '')))
      .filter((r: string) => r !== '');
    return Array.from(new Set(activeRoles));
  }, [user]);

  const clearLocalSession = useCallback(async () => {
    await clearAuth();
    setUser(null);
    setIsBiometricLocked(false);
    setLastSyncedAt(null);
    setSessionVersion((v) => v + 1);
    setActiveRoleState(null);
    try {
      await SecureStore.deleteItemAsync(ACTIVE_ROLE_KEY);
    } catch {
      // ignore
    }
  }, []);

  const refreshUser = useCallback(
    async (opts?: { force?: boolean }): Promise<RealUser | null> => {
      const token = await getToken();
      if (!token) {
        setIsLoading(false);
        return null;
      }

      if (syncInFlightRef.current && !opts?.force) {
        return syncInFlightRef.current;
      }

      const task = (async (): Promise<RealUser | null> => {
        setIsSyncingSession(true);
        try {
          const userData = await getMe();
          if (!userData) {
            return null;
          }

          setUser(userData);
          setLastSyncedAt(formatTimeNow());
          setSessionVersion((v) => v + 1);

          await saveUser({
            id: userData.id,
            username: userData.username,
            email: userData.email,
            role:
              userData.roles?.find((r) => r.pivot?.is_active === 1)?.role_name ??
              userData.roles?.[0]?.role_name ??
              'estudiante',
            profile: userData.profile
              ? {
                  first_name: userData.profile.first_name,
                  last_name: userData.profile.last_name,
                  id_number: userData.profile.id_number,
                  id_type: userData.profile.id_type,
                }
              : undefined,
          });

          return userData;
        } catch (err: any) {
          const status = err?.status ?? err?.response?.status;
          if (status === 401) {
            await clearLocalSession();
            router.replace('/login' as any);
            return null;
          }
          return null;
        } finally {
          setIsSyncingSession(false);
          setIsLoading(false);
          syncInFlightRef.current = null;
        }
      })();

      syncInFlightRef.current = task;
      return task;
    },
    [clearLocalSession, router],
  );

  const setActiveRole = useCallback(
    async (role: string) => {
      const normalized = normalizeRoleName(role);
      if (!userRoles.includes(normalized)) return;
      setActiveRoleState(normalized);
      try {
        await SecureStore.setItemAsync(ACTIVE_ROLE_KEY, normalized);
      } catch {
        // Si falla SecureStore, igual cambia el rol en memoria
      }
    },
    [userRoles],
  );

  const hasRole = useCallback(
    (role: string) => userRoles.includes(normalizeRoleName(role)),
    [userRoles],
  );

  // Auto-selección de rol al cargar `user` o cambiar `userRoles`
  useEffect(() => {
    if (!user) {
      setActiveRoleState(null);
      return;
    }

    if (userRoles.length === 0) {
      setActiveRoleState(null);
      return;
    }

    if (userRoles.length === 1) {
      // Un solo rol → seleccionarlo automáticamente
      setActiveRoleState(userRoles[0]);
      return;
    }

    // Múltiples roles: leer el último seleccionado
    (async () => {
      try {
        const saved = await SecureStore.getItemAsync(ACTIVE_ROLE_KEY);
        if (saved && userRoles.includes(saved)) {
          setActiveRoleState(saved);
        } else {
          // No hay selección previa válida → forzar selección
          setActiveRoleState(null);
        }
      } catch {
        setActiveRoleState(null);
      }
    })();
  }, [user, userRoles]);

  const unlockWithBiometrics = useCallback(async (): Promise<boolean> => {
    try {
      const hasHardware = await LocalAuthentication.hasHardwareAsync();
      const isEnrolled = await LocalAuthentication.isEnrolledAsync();

      const canUseBiometric = hasHardware && isEnrolled;

      let result: LocalAuthentication.LocalAuthenticationResult;

      if (canUseBiometric) {
        result = await LocalAuthentication.authenticateAsync({
          promptMessage: 'Desbloquea UNEFA App con tu huella',
          cancelLabel: 'Cancelar',
          fallbackLabel: 'Usar PIN del teléfono',
          disableDeviceFallback: false,
        });
      } else {
        const hasDeviceCredential = await LocalAuthentication.isEnrolledAsync();
        if (!hasDeviceCredential) {
          setIsBiometricLocked(false);
          await refreshUser({ force: true });
          return true;
        }

        result = await LocalAuthentication.authenticateAsync({
          promptMessage: 'Desbloquea UNEFA App con tu PIN del teléfono',
          cancelLabel: 'Cancelar',
          disableDeviceFallback: false,
        });
      }

      if (result.success) {
        setIsBiometricLocked(false);
        await refreshUser({ force: true });
        return true;
      }

      setIsBiometricLocked(true);
      return false;
    } catch {
      setIsBiometricLocked(true);
      return false;
    }
  }, [refreshUser]);

  const prepareBiometricLockAfterSplash = useCallback(async () => {
    if (!user) {
      setIsBiometricLocked(false);
      return;
    }

    setIsBiometricLocked(true);
  }, [user]);

  const logout = async () => {
    try {
      await apiLogout();
    } catch {
      // Si falla la petición de logout en red, igual limpiamos la sesión local.
    } finally {
      await clearLocalSession();
      setIsLoading(false);
      router.replace('/login' as any);
    }
  };

  useEffect(() => {
    let isMounted = true;

    async function loadInitialData() {
      const [token, cachedUser] = await Promise.all([getToken(), getUser()]);
      if (!isMounted) return;

      if (!token && !cachedUser) {
        setUser(null);
        setIsBiometricLocked(false);
        setIsLoading(false);
        return;
      }

      if (cachedUser) {
        setUser((prev) => prev ?? (cachedUser as unknown as RealUser));
        setIsLoading(false);
      }

      if (token) {
        await refreshUser({ force: true });
      } else {
        setIsLoading(false);
      }
    }

    loadInitialData();

    return () => {
      isMounted = false;
    };
  }, [refreshUser]);

  useEffect(() => {
    const subscription = AppState.addEventListener('change', (nextState) => {
      const prevState = appStateRef.current;
      appStateRef.current = nextState;

      const cameToForeground =
        (prevState === 'background' || prevState === 'inactive') && nextState === 'active';

      if (cameToForeground && !isBiometricLocked) {
        refreshUser({ force: true }).catch(() => {});
      }
    });

    return () => {
      subscription.remove();
    };
  }, [isBiometricLocked, refreshUser]);

  return (
    <AuthContext.Provider
      value={{
        user,
        isLoading,
        isSyncingSession,
        isBiometricLocked,
        sessionVersion,
        lastSyncedAt,
        userRoles,
        activeRole,
        setActiveRole,
        hasRole,
        unlockWithBiometrics,
        prepareBiometricLockAfterSplash,
        refreshUser,
        logout,
      }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  return useContext(AuthContext);
}