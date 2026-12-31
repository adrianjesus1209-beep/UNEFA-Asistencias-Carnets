import { useRouter } from 'expo-router';
import { SystemErrorScreen } from '@/components/SystemErrorScreen';

export default function NotFoundScreen() {
  const router = useRouter();
  return (
    <SystemErrorScreen
      kind="not-found"
      statusCode={404}
      onRetry={() => router.back()}
      retryLabel="Volver atrás"
      onGoHome={() => router.replace('/')}
    />
  );
}