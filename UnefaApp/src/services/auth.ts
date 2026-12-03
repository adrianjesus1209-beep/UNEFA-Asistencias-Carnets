// src/services/auth.ts
import { apiRequest } from './api';
import {
  clearAuth,
  getToken,
  saveToken,
  saveUser,
  type StoredUser,
} from './tokenStorage';

export type LoginPayload = {
  login: string; // "V00000000" o "00000000"
  password: string;
  device_name?: string;
};

export type LoginResponse = {
  message: string;
  token_type: 'Bearer';
  token: string;
  role: string;
  user: {
    id: number;
    username: string;
    email: string;
    status: string;
    profile?: {
      first_name?: string;
      last_name?: string;
      id_number?: string;
      id_type?: string;
    };
  };
};

export async function login(payload: LoginPayload): Promise<LoginResponse> {
  const deviceName =
    payload.device_name ?? `unefa-app-${Date.now().toString(36)}`;

  const response = await apiRequest<LoginResponse>('/api/v1/auth/login', {
    method: 'POST',
    body: {
      login: payload.login,
      password: payload.password,
      device_name: deviceName,
    },
  });

  await saveToken(response.token);

  const storedUser: StoredUser = {
    id: response.user.id,
    username: response.user.username,
    email: response.user.email,
    role: response.role,
    profile: response.user.profile,
  };

  await saveUser(storedUser);

  return response;
}

export async function logout(): Promise<string> {
  const token = await getToken();
  let backendMessage = 'Sesión cerrada correctamente.';

  try {
    if (token) {
      const data = await apiRequest<{ message?: string }>(
        '/api/v1/auth/logout',
        { method: 'POST', token },
      );
      if (data?.message) backendMessage = data.message;
    }
  } catch {
    // Si el token expiró, igual limpiamos local
  } finally {
    await clearAuth();
  }

  return backendMessage;
}