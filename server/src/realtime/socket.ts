import type { Server as HttpServer } from 'node:http';
import { parse as parseCookie } from 'cookie';
import { signedCookie } from 'cookie-parser';
import { Server } from 'socket.io';
import type { ClientToServerEvents, Role, ServerToClientEvents } from '@foodtech/shared';
import { env } from '../config/env';
import { sessionService } from '../services/session.service';
import { SESSION_COOKIE_NAME } from '../utils/cookies';

export interface SocketData {
  userId: string;
  role: Role;
  sessionId: string;
}

export type IO = Server<ClientToServerEvents, ServerToClientEvents, Record<string, never>, SocketData>;

let io: IO | null = null;

export const rooms = {
  user: (id: string) => `user:${id}`,
  session: (id: string) => `session:${id}`,
  kitchen: 'kitchen', // chefs + admins
  admin: 'admin',
};

/**
 * Socket.IO on the same HTTP server and path (/socket.io). Connections are
 * authenticated with the same HTTP-only session cookie as the REST API.
 */
export function initRealtime(server: HttpServer): IO {
  io = new Server(server, {
    path: '/socket.io',
    cors: { origin: env.clientOrigins, credentials: true },
    serveClient: false,
  });

  io.use(async (socket, next) => {
    try {
      const header = socket.handshake.headers.cookie;
      const raw = header ? parseCookie(header)[SESSION_COOKIE_NAME] : undefined;
      const token = raw ? signedCookie(raw, env.SESSION_SECRET) : false;
      if (!token) return next(new Error('unauthorized'));
      const session = await sessionService.findValid(token);
      if (!session) return next(new Error('unauthorized'));
      socket.data = { userId: session.user.id, role: session.user.role, sessionId: session.id };
      next();
    } catch {
      next(new Error('unauthorized'));
    }
  });

  io.on('connection', (socket) => {
    const { userId, role, sessionId } = socket.data;
    socket.join([rooms.user(userId), rooms.session(sessionId)]);
    if (role === 'CHEF' || role === 'ADMIN') socket.join(rooms.kitchen);
    if (role === 'ADMIN') socket.join(rooms.admin);
    socket.on('ping', (cb) => typeof cb === 'function' && cb('pong'));
  });

  return io;
}

/** Null until initRealtime() runs (e.g. in scripts), so callers no-op. */
export function getIO(): IO | null {
  return io;
}

/** Drop a logged-out session's sockets. */
export function disconnectSession(sessionId: string) {
  io?.in(rooms.session(sessionId)).disconnectSockets(true);
}

/** Force a user's sockets to reconnect (e.g. after a role change). */
export function disconnectUser(userId: string) {
  io?.in(rooms.user(userId)).disconnectSockets(true);
}
