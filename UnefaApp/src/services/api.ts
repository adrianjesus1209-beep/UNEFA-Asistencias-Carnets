import Constants from 'expo-constants';
import { getToken } from './tokenStorage';

const FALLBACK_URL = 'http://192.168.111.243:8000';

export const API_URL: string =
  process.env.EXPO_PUBLIC_API_URL ??
  (Constants.expoConfig?.extra as any)?.apiUrl ??
  FALLBACK_URL;

type RequestOptions = {
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE';
  body?: unknown;
  token?: string | null;
  headers?: Record<string, string>;
};

export async function apiRequest<T>(
  path: string,
  { method = 'GET', body, token, headers = {} }: RequestOptions = {},
): Promise<T> {
  const baseUrl = API_URL.replace(/\/+$/, '');
  const url = `${baseUrl}${path.startsWith('/') ? path : `/${path}`}`;
  const effectiveToken = token === undefined ? await getToken() : token;
  const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;

  const finalHeaders: Record<string, string> = {
    Accept: 'application/json',
    ...(!isFormData ? { 'Content-Type': 'application/json' } : {}),
    ...headers,
  };

  if (effectiveToken) {
    finalHeaders.Authorization = `Bearer ${effectiveToken}`;
  }

  const serializedBody =
    body !== undefined
      ? isFormData
        ? (body as FormData)
        : typeof body === 'string'
          ? body
          : JSON.stringify(body)
      : undefined;

  const response = await fetch(url, {
    method,
    headers: finalHeaders,
    body: serializedBody,
  });

  const text = await response.text();
  let data: any = null;

  try {
    data = text ? JSON.parse(text) : null;
  } catch {
    data = { message: text };
  }

  if (!response.ok) {
    let backendMessage: string | null = null;

    if (data?.message && typeof data.message === 'string') {
      backendMessage = data.message;
    } else if (data?.errors && typeof data.errors === 'object') {
      backendMessage = Object.values(data.errors)
        .flat()
        .filter((v): v is string => typeof v === 'string')
        .join(' ');
    } else if (typeof data === 'string') {
      backendMessage = data;
    }

    const error: any = new Error(
      backendMessage ?? `Error ${response.status} (${response.statusText})`,
    );
    error.status = response.status;
    error.payload = data;
    throw error;
  }

  return data as T;
}