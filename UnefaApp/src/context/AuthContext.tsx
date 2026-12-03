// src/context/AuthContext.tsx
import React, { createContext, useContext, useEffect, useState } from 'react';
import { RealUser, getMe } from '@/services/user';
import { getToken, clearAuth } from '@/services/tokenStorage';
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
      setUser(userData);
    } catch {
      await clearAuth();
      setUser(null);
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
      const token = await getToken();
      if (!isMounted) return;

      if (token) {
        await refreshUser();
      } else {
        setUser(null);
        setIsLoading(false);
      }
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