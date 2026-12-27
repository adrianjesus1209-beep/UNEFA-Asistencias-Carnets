// src/context/AuthContext.tsx
import React, { createContext, useContext, useEffect, useState } from 'react';
import { RealUser, getMe } from '@/services/user';
import { getToken, getUser, saveUser, clearAuth } from '@/services/tokenStorage';
import { logout as apiLogout } from '@/services/auth';
import { useRouter } from 'expo-router';

interface AuthContextData {
  user: RealUser | null;
  isLoading: boolean;
  refreshUser: () => Promise<void>;
  logout: () => Promise<void>;
}

const AuthContext = createContext<AuthContextData>({} as AuthContextData);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<RealUser | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const router = useRouter();

  const refreshUser = async () => {
    try {
      const userData = await getMe();
      if (userData) {
        setUser(userData);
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
      }
    } catch (error: any) {
      const status = error?.status ?? error?.response?.status;
      if (status === 401 || status === 403) {
        await clearAuth();
        setUser(null);
      }
    } finally {
      setIsLoading(false);
    }
  };

  const logout = async () => {
    try {
      await apiLogout();
    } finally {
      setUser(null);
      setIsLoading(false);
      router.replace('/login' as any);
    }
  };

  useEffect(() => {
    let isMounted = true;

    async function loadInitialData() {
      const [token, cachedUser] = await Promise.all([getToken(), getUser()]);
      if (!isMounted) return;

      if (!token) {
        setUser(null);
        setIsLoading(false);
        return;
      }

      if (cachedUser) {
        setUser((prev) => prev ?? (cachedUser as unknown as RealUser));
        setIsLoading(false);
      }

      await refreshUser();
    }

    loadInitialData();

    return () => {
      isMounted = false;
    };
  }, []);

  return (
    <AuthContext.Provider value={{ user, isLoading, refreshUser, logout }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  return useContext(AuthContext);
}