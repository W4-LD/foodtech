import { useContext, useEffect, useRef } from 'react';
import type { ServerToClientEvents } from '@foodtech/shared';
import { RealtimeContext } from '../context/RealtimeContext';

export function useRealtime() {
  return useContext(RealtimeContext);
}

/** Subscribe to a server event for the component's lifetime. */
export function useSocketEvent<E extends keyof ServerToClientEvents>(event: E, handler: ServerToClientEvents[E]) {
  const { socket } = useRealtime();
  const ref = useRef(handler);
  ref.current = handler;

  useEffect(() => {
    if (!socket) return;
    const listener = ((...args: Parameters<ServerToClientEvents[E]>) =>
      (ref.current as (...a: unknown[]) => void)(...args)) as unknown as ServerToClientEvents[E];
    // Socket.IO's typed `on` needs the cast for a generic event name.
    (socket.on as (e: string, l: unknown) => void)(event, listener);
    return () => {
      (socket.off as (e: string, l: unknown) => void)(event, listener);
    };
  }, [socket, event]);
}
