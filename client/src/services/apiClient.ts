import type { ApiFieldError, ApiResponse } from '../types';

const API_BASE = import.meta.env.VITE_API_BASE_URL ?? '/api';

export class ApiError extends Error {
  constructor(
    public readonly status: number,
    message: string,
    public readonly errors?: ApiFieldError[],
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

type UnauthorizedHandler = () => void;
let onUnauthorized: UnauthorizedHandler | null = null;

/** Lets the auth layer react when any request finds the session gone. */
export function setUnauthorizedHandler(handler: UnauthorizedHandler | null) {
  onUnauthorized = handler;
}

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  body?: unknown;
  signal?: AbortSignal;
  headers?: Record<string, string>;
  /** Skip the global 401 handler (used by the auth endpoints themselves). */
  skipAuthHandler?: boolean;
}

/**
 * Small fetch wrapper: sends cookies, encodes JSON, and turns
 * `{ success: false }` responses into thrown ApiErrors.
 */
export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<T> {
  const { method = 'GET', body, signal, skipAuthHandler, headers } = options;

  let response: Response;
  try {
    response = await fetch(`${API_BASE}${path}`, {
      method,
      signal,
      credentials: 'include',
      headers: { ...(body !== undefined ? { 'Content-Type': 'application/json' } : {}), ...headers },
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch (err) {
    if ((err as Error).name === 'AbortError') throw err;
    throw new ApiError(0, 'Unable to reach the server. Check your connection.');
  }

  let payload: ApiResponse<T> | null = null;
  try {
    payload = (await response.json()) as ApiResponse<T>;
  } catch {
    // Non-JSON response (e.g. proxy error page)
  }

  if (!response.ok || !payload || payload.success === false) {
    if (response.status === 401 && !skipAuthHandler) onUnauthorized?.();
    const message =
      payload && payload.success === false ? payload.message : `Request failed (${response.status})`;
    const errors = payload && payload.success === false ? payload.errors : undefined;
    throw new ApiError(response.status, message, errors);
  }

  return payload.data;
}
