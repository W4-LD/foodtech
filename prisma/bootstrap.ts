/**
 * Production-safe bootstrap. Runs on every server start (see the start
 * command in README → Deploying) and is idempotent:
 *
 * 1. Loads the starter catalog if it is missing (create-only, never
 *    overwrites admin edits).
 * 2. Creates the FIRST admin from ADMIN_EMAIL + ADMIN_PASSWORD — only when
 *    the database has no ADMIN at all. It never changes an existing user or
 *    resets a password, so after the first run these variables can be removed.
 *
 * Unlike seed.ts it creates no example accounts and works in production.
 */
import 'dotenv/config';
import { registerSchema } from '@foodtech/shared';
import { createPrismaClient } from '../server/src/utils/createPrismaClient';
import { hashPassword } from '../server/src/utils/password';
import { seedCatalog } from './catalog';

if (!process.env.DATABASE_URL) {
  console.error('[bootstrap] DATABASE_URL is not set.');
  process.exit(1);
}

const prisma = createPrismaClient(process.env.DATABASE_URL);

async function ensureAdmin() {
  const admins = await prisma.user.count({ where: { role: 'ADMIN' } });
  if (admins > 0) {
    console.log('[bootstrap] admin account already exists — skipping');
    return;
  }
  const email = process.env.ADMIN_EMAIL?.trim();
  const password = process.env.ADMIN_PASSWORD ?? '';
  if (!email || !password) {
    console.warn('[bootstrap] no admin yet: set ADMIN_EMAIL and ADMIN_PASSWORD to create one');
    return;
  }
  // Same rules as public registration (length, upper/lowercase, digit).
  const parsed = registerSchema.safeParse({ name: process.env.ADMIN_NAME?.trim() || 'Administrator', email, password });
  if (!parsed.success) {
    console.error('[bootstrap] ADMIN_EMAIL / ADMIN_PASSWORD invalid:', parsed.error.issues.map((i) => i.message).join('; '));
    return;
  }
  const existing = await prisma.user.findUnique({ where: { email: parsed.data.email } });
  if (existing) {
    // Promote an already-registered account; its password is left untouched.
    await prisma.user.update({ where: { id: existing.id }, data: { role: 'ADMIN' } });
    console.log(`[bootstrap] promoted existing user ${parsed.data.email} to ADMIN`);
    return;
  }
  await prisma.user.create({
    data: {
      name: parsed.data.name,
      email: parsed.data.email,
      passwordHash: await hashPassword(parsed.data.password),
      role: 'ADMIN',
    },
  });
  console.log(`[bootstrap] created admin ${parsed.data.email}`);
}

async function main() {
  await seedCatalog(prisma);
  await ensureAdmin();
}

main()
  .catch((err) => {
    // Never block the app from starting because of the bootstrap.
    console.error('[bootstrap] failed:', err instanceof Error ? err.message : err);
  })
  .finally(() => prisma.$disconnect());
