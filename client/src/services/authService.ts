import type { AuthUserPayload, LoginInput, PublicUser, RegisterInput } from '../types';
import { apiRequest } from './apiClient';

export const authService = {
  async register(input: RegisterInput): Promise<PublicUser> {
    const data = await apiRequest<AuthUserPayload>('/auth/register', {
      method: 'POST',
      body: input,
      skipAuthHandler: true,
    });
    return data.user;
  },

  async login(input: LoginInput): Promise<PublicUser> {
    const data = await apiRequest<AuthUserPayload>('/auth/login', {
      method: 'POST',
      body: input,
      skipAuthHandler: true,
    });
    return data.user;
  },

  async logout(): Promise<void> {
    await apiRequest<null>('/auth/logout', { method: 'POST', skipAuthHandler: true });
  },

  async me(signal?: AbortSignal): Promise<PublicUser> {
    const data = await apiRequest<AuthUserPayload>('/auth/me', { signal, skipAuthHandler: true });
    return data.user;
  },
};
