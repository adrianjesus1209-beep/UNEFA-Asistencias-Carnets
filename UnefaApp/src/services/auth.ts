import { apiRequest } from './api';
import {
  clearAuth,
  getToken,
  saveToken,
  saveUser,
  type StoredUser,
} from './tokenStorage';

export type LoginPayload = {
  login: string;
  password: string;
  director_code?: string;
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

export type ActivePeriodResponse = {
  ok: boolean;
  active_period?: string | null;
  period?: {
    id: number;
    period_name: string;
    start_date: string;
    end_date?: string | null;
    status: string;
  } | null;
};

export type CareerItem = {
  id: number;
  career_code?: string | null;
  career_name: string;
};

export type RegisterPayload = {
  first_name: string;
  last_name: string;
  nationality: 'V' | 'E';
  identity_number: string;
  email: string;
  password: string;
  password_confirmation: string;
  career_id: number;
  phone?: string;
};

export type RegisterResponse = {
  ok: boolean;
  role?: string;
  current_semester?: number;
  active_period?: string | null;
  career?: {
    id: number;
    career_name: string;
  };
  message: string;
  user?: {
    id: number;
    username: string;
    email: string;
    status: string;
  };
};

function extractTokenString(raw: unknown): string | null {
  if (typeof raw === 'string' && raw.trim() !== '') {
    return raw.trim();
  }
  if (raw && typeof raw === 'object') {
    const obj = raw as Record<string, unknown>;
    if (typeof obj.token === 'string' && obj.token.trim() !== '') {
      return obj.token.trim();
    }
    if (typeof obj.plainTextToken === 'string' && obj.plainTextToken.trim() !== '') {
      return obj.plainTextToken.trim();
    }
    if (obj.data && typeof obj.data === 'object') {
      const inner = obj.data as Record<string, unknown>;
      if (typeof inner.token === 'string' && inner.token.trim() !== '') {
        return inner.token.trim();
      }
    }
  }
  return null;
}

export async function getActiveAcademicPeriod(): Promise<string | null> {
  try {
    const res = await apiRequest<ActivePeriodResponse>(
      '/api/v1/academic-period/active',
      { method: 'GET' },
    );
    const name = res?.active_period ?? res?.period?.period_name ?? null;
    return typeof name === 'string' && name.trim() !== '' ? name.trim() : null;
  } catch {
    return null;
  }
}

export async function getCareers(): Promise<CareerItem[]> {
  try {
    const res = await apiRequest<{ ok: boolean; careers?: CareerItem[] }>(
      '/api/v1/careers',
      { method: 'GET' },
    );
    return Array.isArray(res?.careers) ? res.careers : [];
  } catch {
    return [];
  }
}

export async function registerStudent(
  payload: RegisterPayload,
): Promise<RegisterResponse> {
  return apiRequest<RegisterResponse>('/api/v1/auth/register', {
    method: 'POST',
    body: payload,
  });
}

export async function login(payload: LoginPayload): Promise<LoginResponse> {
  const deviceName =
    payload.device_name ?? `unefa-app-${Date.now().toString(36)}`;

  const body: Record<string, string> = {
    login: payload.login,
    password: payload.password,
    device_name: deviceName,
  };

  if (payload.director_code && payload.director_code.trim() !== '') {
    body.director_code = payload.director_code.trim();
  }

  const response = await apiRequest<LoginResponse & Record<string, unknown>>(
    '/api/v1/auth/login',
    {
      method: 'POST',
      body,
    },
  );

  const resolvedToken = extractTokenString(response?.token) ?? extractTokenString(response);
  if (!resolvedToken) {
    throw new Error(
      typeof response?.message === 'string' && response.message.trim() !== ''
        ? response.message
        : 'El servidor no devolvio un token valido al iniciar sesion.',
    );
  }

  await saveToken(resolvedToken);

  const rawUser = response?.user;
  if (rawUser && typeof rawUser === 'object') {
    const storedUser: StoredUser = {
      id: rawUser.id ?? '',
      username: typeof rawUser.username === 'string' ? rawUser.username : '',
      email: typeof rawUser.email === 'string' ? rawUser.email : '',
      role: typeof response.role === 'string' ? response.role : 'estudiante',
      profile:
        rawUser.profile && typeof rawUser.profile === 'object'
          ? {
              first_name:
                typeof rawUser.profile.first_name === 'string'
                  ? rawUser.profile.first_name
                  : undefined,
              last_name:
                typeof rawUser.profile.last_name === 'string'
                  ? rawUser.profile.last_name
                  : undefined,
              id_number:
                typeof rawUser.profile.id_number === 'string'
                  ? rawUser.profile.id_number
                  : undefined,
              id_type:
                typeof rawUser.profile.id_type === 'string'
                  ? rawUser.profile.id_type
                  : undefined,
            }
          : undefined,
    };

    await saveUser(storedUser);
  }

  return {
    ...response,
    token: resolvedToken,
  };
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