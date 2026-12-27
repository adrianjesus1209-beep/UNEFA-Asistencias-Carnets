// src/services/tokenStorage.ts
import * as SecureStore from 'expo-secure-store';

const TOKEN_KEY = 'unefa.auth.token';
const USER_KEY = 'unefa.auth.user';

export type StoredUser = {
  id: number | string;
  username: string;
  email: string;
  role: string;
  profile?: {
    first_name?: string;
    last_name?: string;
    id_number?: string;
    id_type?: string;
  };
};

export async function saveToken(token: unknown): Promise<void> {
  if (typeof token !== 'string' || token.trim() === '') {
    throw new Error('El servidor no devolvio un token de autenticacion valido.');
  }
  await SecureStore.setItemAsync(TOKEN_KEY, token.trim());
}

export async function getToken(): Promise<string | null> {
  try {
    const val = await SecureStore.getItemAsync(TOKEN_KEY);
    return typeof val === 'string' && val.trim() !== '' ? val : null;
  } catch {
    return null;
  }
}

export async function deleteToken(): Promise<void> {
  try {
    await SecureStore.deleteItemAsync(TOKEN_KEY);
  } catch {
    // Ignorar fallo al borrar clave inexistente
  }
}

export async function saveUser(user: StoredUser | null | undefined): Promise<void> {
  if (!user || typeof user !== 'object') {
    await deleteUser();
    return;
  }

  const sanitizedUser: StoredUser = {
    id: user.id ?? '',
    username: typeof user.username === 'string' ? user.username : '',
    email: typeof user.email === 'string' ? user.email : '',
    role: typeof user.role === 'string' ? user.role : 'estudiante',
    profile:
      user.profile && typeof user.profile === 'object'
        ? {
            first_name:
              typeof user.profile.first_name === 'string' ? user.profile.first_name : undefined,
            last_name:
              typeof user.profile.last_name === 'string' ? user.profile.last_name : undefined,
            id_number:
              typeof user.profile.id_number === 'string' ? user.profile.id_number : undefined,
            id_type:
              typeof user.profile.id_type === 'string' ? user.profile.id_type : undefined,
          }
        : undefined,
  };

  await SecureStore.setItemAsync(USER_KEY, JSON.stringify(sanitizedUser));
}

export async function getUser(): Promise<StoredUser | null> {
  try {
    const raw = await SecureStore.getItemAsync(USER_KEY);
    if (typeof raw !== 'string' || raw.trim() === '') {
      return null;
    }
    const parsed = JSON.parse(raw);
    return parsed && typeof parsed === 'object' ? (parsed as StoredUser) : null;
  } catch {
    return null;
  }
}

export async function deleteUser(): Promise<void> {
  try {
    await SecureStore.deleteItemAsync(USER_KEY);
  } catch {
    // Ignorar fallo al borrar clave inexistente
  }
}

export async function clearAuth(): Promise<void> {
  await Promise.all([deleteToken(), deleteUser()]);
}