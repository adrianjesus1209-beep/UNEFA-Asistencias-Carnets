/** Hook delgado que devuelve los colores del tema claro del contexto y reexporta useAppTheme. */
import { useAppTheme } from '@/context/ThemeContext';

export function useTheme() {
  const { colors } = useAppTheme();
  return colors;
}

export { useAppTheme };
