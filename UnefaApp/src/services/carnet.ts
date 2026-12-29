import * as FileSystem from 'expo-file-system/legacy';
import * as Sharing from 'expo-sharing';
import Constants from 'expo-constants';
import { getToken } from '@/services/tokenStorage';

function getApiBaseUrl(): string {
  const extraUrl = Constants.expoConfig?.extra?.apiUrl;
  if (typeof extraUrl === 'string' && extraUrl.trim()) {
    return extraUrl.replace(/\/+$/, '');
  }
  return 'http://192.168.111.243:8000';
}

function getDocumentDirectoryUri(): string {
  const fsAny = FileSystem as unknown as {
    Paths?: { document?: { uri?: string }; cache?: { uri?: string } };
    documentDirectory?: string | null;
    cacheDirectory?: string | null;
  };

  const rawDir =
    fsAny.documentDirectory ??
    fsAny.Paths?.document?.uri ??
    fsAny.cacheDirectory ??
    fsAny.Paths?.cache?.uri ??
    '';

  if (!rawDir) return '';
  return rawDir.endsWith('/') ? rawDir : `${rawDir}/`;
}

export async function downloadUserCarnet(): Promise<void> {
  const token = await getToken();
  if (!token) {
    throw new Error('No hay sesión activa para descargar el carnet.');
  }

  const docDir = getDocumentDirectoryUri();
  if (!docDir) {
    throw new Error('No se pudo acceder al directorio de archivos del dispositivo.');
  }

  const apiUrl = getApiBaseUrl();
  const fileUri = `${docDir}carnet-unefa.pdf`;

  const result = await FileSystem.downloadAsync(
    `${apiUrl}/api/v1/carnet/download`,
    fileUri,
    {
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: 'application/pdf',
      },
    }
  );

  if (result.status !== 200) {
    throw new Error('No se pudo generar o descargar el carnet.');
  }

  if (await Sharing.isAvailableAsync()) {
    await Sharing.shareAsync(result.uri, {
      mimeType: 'application/pdf',
      dialogTitle: 'Guardar o compartir carnet UNEFA',
    });
  }
}