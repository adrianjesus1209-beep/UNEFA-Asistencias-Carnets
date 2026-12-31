/** Proveedor de contexto que respeta el tema del sistema (claro/oscuro) y expone useAppTheme. */
import React, { createContext, useContext, useMemo } from 'react';
import { useColorScheme } from 'react-native';
import { Colors } from '@/constants/theme';

interface ThemeContextType {
  isDark: boolean;
  colors: typeof Colors.light;
}

const ThemeContext = createContext<ThemeContextType>({
  isDark: false,
  colors: Colors.light,
});

export function AppThemeProvider({ children }: { children: React.ReactNode }) {
  const systemScheme = useColorScheme(); // 'light' | 'dark' | null

  const value = useMemo<ThemeContextType>(() => {
    const isDark = systemScheme === 'dark';
    const palette = isDark
      ? (Colors as any).dark ?? Colors.light
      : Colors.light;

    return {
      isDark,
      colors: palette,
    };
  }, [systemScheme]);

  return (
    <ThemeContext.Provider value={value}>
      {children}
    </ThemeContext.Provider>
  );
}

export function useAppTheme() {
  return useContext(ThemeContext);
}