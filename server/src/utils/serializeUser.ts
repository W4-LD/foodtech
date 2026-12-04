import type { User } from '../generated/prisma/client';
import type { PublicUser } from '@foodtech/shared';

/** Strips sensitive fields (passwordHash) before a user leaves the server. */
export function toPublicUser(user: User): PublicUser {
  return {
    id: user.id,
    name: user.name,
    email: user.email,
    phone: user.phone,
    role: user.role,
    createdAt: user.createdAt.toISOString(),
    updatedAt: user.updatedAt.toISOString(),
  };
}
