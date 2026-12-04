import { createContext, useEffect, useState, type ReactNode } from 'react';
import { io, type Socket } from 'socket.io-client';
import type { ClientToServerEvents, ServerToClientEvents } from '@foodtech/shared';
import { useAuth } from '../hooks/useAuth';

export type AppSocket = Socket<ServerToClientEvents, ClientToServerEvents>;

export interface RealtimeValue {
  socket: AppSocket | null;
  connected: boolean;
}

export const RealtimeContext = createContext<RealtimeValue>({ socket: null, connected: false });

/**
 * One Socket.IO connection per signed-in user (Phase 7). It authenticates
 * with the same HTTP-only session cookie as the API, so it only exists
 * while the user is logged in.
 */
export function RealtimeProvider({ children }: { children: ReactNode }) {
  const { user, refresh } = useAuth();
  const [socket, setSocket] = useState<AppSocket | null>(null);
  const [connected, setConnected] = useState(false);
  const userKey = user ? `${user.id}:${user.role}` : null;

  useEffect(() => {
    if (!userKey) return;
    const s: AppSocket = io({ path: '/socket.io', withCredentials: true, transports: ['websocket', 'polling'] });
    s.on('connect', () => setConnected(true));
    s.on('disconnect', (reason) => {
      setConnected(false);
      // The server dropped us (logout elsewhere, role change): re-check the session.
      if (reason === 'io server disconnect') void refresh().then(() => s.connect());
    });
    setSocket(s);
    return () => {
      s.removeAllListeners();
      s.disconnect();
      setSocket(null);
      setConnected(false);
    };
  }, [userKey, refresh]);

  return <RealtimeContext.Provider value={{ socket, connected }}>{children}</RealtimeContext.Provider>;
}
