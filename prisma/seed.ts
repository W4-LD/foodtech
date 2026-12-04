/**
 * Development seed (safe to run repeatedly).
 *
 * 1. Dev accounts, one per role (upserted; the password is reset each run):
 *      admin@example.com (ADMIN) · chef@example.com (CHEF) · customer@example.com (CUSTOMER)
 * 2. Starter catalog: categories, ingredients, menu meals, stock and
 *    restaurant settings. These are CREATE-ONLY: existing rows (matched by
 *    slug) are left untouched, so re-seeding never overwrites admin edits.
 *
 * Nutrition values are typical published figures per portion (approximate);
 * review them before using the catalog in production.
 *
 * The password comes from SEED_DEV_PASSWORD, or the documented default.
 * The script refuses to run when NODE_ENV=production.
 */
import 'dotenv/config';
import { Role } from '../server/src/generated/prisma/client';
import { createPrismaClient } from '../server/src/utils/createPrismaClient';
import { hashPassword } from '../server/src/utils/password';
import { seedCatalog } from './catalog';

const DEFAULT_DEV_PASSWORD = 'FoodTech#Dev2026';

if (!process.env.DATABASE_URL) {
  console.error('DATABASE_URL is not set. Copy .env.example to .env first.');
  process.exit(1);
}

const prisma = createPrismaClient(process.env.DATABASE_URL);

const devUsers: { name: string; email: string; phone: string | null; role: Role }[] = [
  { name: 'Ada Admin', email: 'admin@example.com', phone: null, role: Role.ADMIN },
  { name: 'Charlie Chef', email: 'chef@example.com', phone: null, role: Role.CHEF },
  { name: 'Casey Customer', email: 'customer@example.com', phone: '+1 555 0100', role: Role.CUSTOMER },
];

async function seedUsers() {
  const password = process.env.SEED_DEV_PASSWORD?.trim() || DEFAULT_DEV_PASSWORD;
  const passwordHash = await hashPassword(password);
  for (const u of devUsers) {
    const user = await prisma.user.upsert({
      where: { email: u.email },
      update: { name: u.name, role: u.role, passwordHash },
      create: { ...u, passwordHash },
    });
    console.log(`  ✓ ${user.role.padEnd(8)} ${user.email}`);
  }
  return process.env.SEED_DEV_PASSWORD?.trim() ? null : DEFAULT_DEV_PASSWORD;
}

async function main() {
  if (process.env.NODE_ENV === 'production') {
    throw new Error('Refusing to seed development data when NODE_ENV=production.');
  }
  const defaultPassword = await seedUsers();
  await seedCatalog(prisma);
  console.log(
    defaultPassword
      ? `\nSeeded. Dev account password: ${defaultPassword}`
      : '\nSeeded with the password from SEED_DEV_PASSWORD.',
  );
}

main()
  .catch((err) => {
    console.error('Seed failed:', err instanceof Error ? err.message : err);
    process.exitCode = 1;
  })
  .finally(() => prisma.$disconnect());
