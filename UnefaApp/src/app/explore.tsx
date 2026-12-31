/** Ruta legada que redirige a /landing mediante Redirect de expo-router. */
import { Redirect } from 'expo-router';

export default function ExploreRedirect() {
  return <Redirect href="/landing" />;
}
