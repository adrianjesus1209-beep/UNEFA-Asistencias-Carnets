import { apiRequest } from './api';
import { getToken } from './tokenStorage';

export type ChangePasswordPayload = {
  current_password: string;
  password: string;
  password_confirmation: string;
};

export async function changePassword(payload: ChangePasswordPayload): Promise<string> {
  const token = await getToken();
  if (!token) {
    throw new Error('No hay sesión activa. Inicia sesión nuevamente.');
  }

  const response = await apiRequest<{ message: string }>('/api/v1/auth/change-password', {
    method: 'POST',
    token,
    body: {
      current_password: payload.current_password,
      password: payload.password,
      password_confirmation: payload.password_confirmation,
    },
  });

  return response.message;
}