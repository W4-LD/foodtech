import type { User } from '../generated/prisma/client';

declare global {
  namespace Express {
    interface Request {
      /** Set by requireAuth once the session cookie has been verified. */
      auth?: {
        user: User;
        sessionId: string;
      };
    }
  }
}

export {};
