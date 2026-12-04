import { createContext, useCallback, useEffect, useMemo, useState, type ReactNode } from 'react';
import { setUnauthorizedHandler } from '../services/apiClient';
import { authService } from '../services/authService';
import type { AuthStatus, LoginInput, PublicUser, RegisterInput } from '../types';

export interface AuthContextValue {
  user: PublicUser | null;
  status: AuthStatus;
  /** True right after the user logged out on purpose (don't remember the page). */
  loggedOut: boolean;
  login: (input: LoginInput) => Promise<PublicUser>;
  register: (input: RegisterInput) => Promise<PublicUser>;
  logout: () => Promise<void>;
  refresh: () => Promise<void>;
}

export const AuthContext = createContext<AuthContextValue | null>(null);

/**
 * Holds the signed-in user. The source of truth is the server session
 * (HTTP-only cookie); on load we ask GET /api/auth/me who we are.
 */
export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<PublicUser | null>(null);
  const [status, setStatus] = useState<AuthStatus>('loading');
  const [loggedOut, setLoggedOut] = useState(false);

  const applyUser = useCallback((u: PublicUser | null) => {
    if (u) setLoggedOut(false);
    setUser(u);
    setStatus(u ? 'authenticated' : 'unauthenticated');
  }, []);

  const refresh = useCallback(async () => {
    try {
      applyUser(await authService.me());
    } catch {
      applyUser(null);
    }
  }, [applyUser]);

  useEffect(() => {
    const controller = new AbortController();
    authService
      .me(controller.signal)
      .then(applyUser)
      .catch((err: Error) => {
        if (err.name !== 'AbortError') applyUser(null);
      });
    return () => controller.abort();
  }, [applyUser]);

  // If any API call reports 401 (session expired/revoked), drop the user.
  useEffect(() => {
    setUnauthorizedHandler(() => applyUser(null));
    return () => setUnauthorizedHandler(null);
  }, [applyUser]);

  const login = useCallback(
    async (input: LoginInput) => {
      const u = await authService.login(input);
      applyUser(u);
      return u;
    },
    [applyUser],
  );

  const register = useCallback(
    async (input: RegisterInput) => {
      const u = await authService.register(input);
      applyUser(u);
      return u;
    },
    [applyUser],
  );

  const logout = useCallback(async () => {
    try {
      await authService.logout();
    } finally {
      setLoggedOut(true);
      applyUser(null);
    }
  }, [applyUser]);

  const value = useMemo(
    () => ({ user, status, loggedOut, login, register, logout, refresh }),
    [user, status, loggedOut, login, register, logout, refresh],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}
