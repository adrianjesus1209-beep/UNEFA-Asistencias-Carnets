/** Redirección inicial de la app hacia /landing al entrar por la raíz. */
import { Redirect } from 'expo-router';

/**
 * Redireccion inicial de la aplicacion hacia la pantalla principal.
 */
export default function IndexScreen() {
  return <Redirect href="/landing" />;
}
