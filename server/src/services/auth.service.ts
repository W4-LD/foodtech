import { Prisma, type User } from '../generated/prisma/client';
import type { LoginData, RegisterData } from '@foodtech/shared';
import { AppError } from '../utils/AppError';
import { getDummyHash, hashPassword, verifyPassword } from '../utils/password';
import { prisma } from '../utils/prisma';
import { sessionService, type SessionContext } from './session.service';

export interface AuthResult {
  user: User;
  token: string;
}

export const authService = {
  /**
   * Public registration always creates a CUSTOMER. The role is never taken
   * from the request body; CHEF and ADMIN accounts are created by an admin
   * (or the seed script) so nobody can self-promote.
   */
  async register(data: RegisterData, ctx: SessionContext): Promise<AuthResult> {
    const passwordHash = await hashPassword(data.password);

    let user: User;
    try {
      user = await prisma.user.create({
        data: {
          name: data.name,
          email: data.email,
          phone: data.phone ?? null,
          passwordHash,
          role: 'CUSTOMER',
        },
      });
    } catch (err) {
      if (err instanceof Prisma.PrismaClientKnownRequestError && err.code === 'P2002') {
        throw AppError.conflict('An account with this email already exists');
      }
      throw err;
    }

    const token = await sessionService.create(user.id, ctx);
    return { user, token };
  },

  async login(data: LoginData, ctx: SessionContext): Promise<AuthResult> {
    const user = await prisma.user.findUnique({ where: { email: data.email } });

    // Always run a hash verification so response time doesn't reveal
    // whether the email exists.
    const valid = user
      ? await verifyPassword(user.passwordHash, data.password)
      : (await verifyPassword(await getDummyHash(), data.password), false);

    if (!user || !valid) {
      throw AppError.unauthorized('Invalid credentials');
    }

    await sessionService.purgeExpiredForUser(user.id);
    const token = await sessionService.create(user.id, ctx);
    return { user, token };
  },

  async logout(token: string | null): Promise<void> {
    if (token) await sessionService.revoke(token);
  },
};
