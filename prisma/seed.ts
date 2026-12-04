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
import { slugify } from '@foodtech/shared';
import { Role } from '../server/src/generated/prisma/client';
import { createPrismaClient } from '../server/src/utils/createPrismaClient';
import { hashPassword } from '../server/src/utils/password';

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

// ── Catalog ──────────────────────────────────────────────────────────────
// [name, serving, price (MAD cents), kcal, protein g, carbs g, fat g, stock, lowStockThreshold]
type Row = [string, string, number, number, number, number, number, number, number];

const catalog: {
  name: string;
  description: string;
  min: number;
  max: number | null;
  items: Row[];
}[] = [
  {
    name: 'Base',
    description: 'Start with one or two bases.',
    min: 1,
    max: 2,
    items: [
      ['White rice', '150 g', 1000, 195, 4.0, 42, 0.4, 120, 20],
      ['Brown rice', '150 g', 1200, 168, 3.9, 35, 1.4, 100, 20],
      ['Quinoa', '150 g', 1500, 180, 6.6, 32, 2.9, 80, 15],
      ['Mixed greens', '75 g', 800, 15, 1.1, 2.6, 0.2, 90, 15],
      ['Whole-wheat wrap', '1 wrap', 600, 170, 5.5, 29, 4.0, 60, 10],
    ],
  },
  {
    name: 'Protein',
    description: 'Pick up to two proteins.',
    min: 1,
    max: 2,
    items: [
      ['Grilled chicken breast', '120 g', 2500, 198, 37, 0, 4.3, 80, 15],
      ['Beef kofta', '120 g', 2800, 300, 24, 3, 21, 50, 10],
      ['Grilled salmon', '120 g', 3800, 250, 26, 0, 15, 12, 5],
      ['Falafel', '4 pieces', 1800, 333, 13.3, 31.8, 17.8, 70, 10],
      ['Firm tofu', '120 g', 1700, 173, 18.8, 3.4, 10.5, 40, 8],
      ['Boiled egg', '1 egg', 500, 78, 6.3, 0.6, 5.3, 100, 20],
    ],
  },
  {
    name: 'Vegetables',
    description: 'Up to five, as much as you like of each.',
    min: 0,
    max: 5,
    items: [
      ['Cherry tomatoes', '80 g', 400, 14, 0.7, 3.1, 0.2, 150, 20],
      ['Cucumber', '80 g', 300, 12, 0.5, 2.9, 0.1, 150, 20],
      ['Roasted peppers', '80 g', 500, 30, 0.8, 5, 1, 100, 15],
      ['Sweet corn', '80 g', 500, 77, 2.6, 17, 1.1, 100, 15],
      ['Avocado', '½ avocado', 1200, 112, 1.4, 6, 10.3, 30, 8],
      ['Red onion', '30 g', 200, 12, 0.3, 2.8, 0, 120, 20],
      ['Chickpeas', '80 g', 600, 131, 7.1, 21.9, 2.1, 100, 15],
    ],
  },
  {
    name: 'Sauces',
    description: 'Up to two sauces.',
    min: 0,
    max: 2,
    items: [
      ['Tahini', '15 g', 400, 89, 2.6, 3.2, 8, 200, 30],
      ['Harissa yogurt', '30 g', 400, 35, 1.5, 2, 2.4, 150, 20],
      ['Chermoula', '15 g', 400, 60, 0.2, 0.8, 6.3, 150, 20],
      ['Lemon & olive oil', '10 g', 300, 80, 0, 0.3, 9, 200, 30],
    ],
  },
  {
    name: 'Toppings',
    description: 'Finish with up to three toppings.',
    min: 0,
    max: 3,
    items: [
      ['Feta', '30 g', 700, 79, 4.3, 1.2, 6.4, 80, 10],
      ['Toasted almonds', '15 g', 600, 87, 3.2, 3.2, 7.5, 80, 10],
      ['Black olives', '30 g', 400, 35, 0.3, 1.9, 3.2, 100, 15],
      ['Sesame seeds', '5 g', 200, 29, 0.9, 1.2, 2.5, 200, 30],
    ],
  },
];

const meals: { name: string; description: string; featured?: boolean; recipe: [string, number][] }[] = [
  {
    name: 'Chicken Power Bowl',
    description: 'Brown rice, grilled chicken, avocado and crunchy vegetables with lemon & olive oil.',
    featured: true,
    recipe: [['Brown rice', 1], ['Grilled chicken breast', 1], ['Cherry tomatoes', 1], ['Cucumber', 1], ['Avocado', 1], ['Lemon & olive oil', 1]],
  },
  {
    name: 'Salmon Quinoa Bowl',
    description: 'Quinoa and greens topped with grilled salmon, avocado, sesame and chermoula.',
    featured: true,
    recipe: [['Quinoa', 1], ['Mixed greens', 1], ['Grilled salmon', 1], ['Cucumber', 1], ['Avocado', 1], ['Chermoula', 1], ['Sesame seeds', 1]],
  },
  {
    name: 'Falafel Wrap',
    description: 'Crispy falafel in a whole-wheat wrap with tomatoes, cucumber, onion and tahini.',
    recipe: [['Whole-wheat wrap', 1], ['Falafel', 1], ['Cherry tomatoes', 1], ['Cucumber', 1], ['Red onion', 1], ['Tahini', 1]],
  },
  {
    name: 'Kofta Rice Plate',
    description: 'Spiced beef kofta on white rice with roasted peppers and harissa yogurt.',
    recipe: [['White rice', 1], ['Beef kofta', 1], ['Roasted peppers', 1], ['Red onion', 1], ['Harissa yogurt', 1]],
  },
  {
    name: 'Green Tofu Bowl',
    description: 'Plant-based: greens, tofu, chickpeas and corn with tahini and toasted almonds.',
    recipe: [['Mixed greens', 1], ['Firm tofu', 1], ['Chickpeas', 1], ['Sweet corn', 1], ['Cucumber', 1], ['Tahini', 1], ['Toasted almonds', 1]],
  },
  {
    name: 'High-Protein Plate',
    description: 'Double chicken, two eggs, brown rice and greens — built for training days.',
    featured: true,
    recipe: [['Brown rice', 1], ['Mixed greens', 1], ['Grilled chicken breast', 2], ['Boiled egg', 2], ['Lemon & olive oil', 1]],
  },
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

async function seedCatalog() {
  await prisma.restaurantSettings.upsert({
    where: { id: 1 },
    update: {},
    create: { id: 1, restaurantName: 'FoodTech Kitchen', currency: 'MAD', taxRateBps: 1000, isAcceptingOrders: true },
  });

  const ids = new Map<string, string>();
  let created = 0;
  for (const [ci, c] of catalog.entries()) {
    const category = await prisma.ingredientCategory.upsert({
      where: { slug: slugify(c.name) },
      update: {},
      create: {
        name: c.name,
        slug: slugify(c.name),
        description: c.description,
        sortOrder: ci,
        minSelections: c.min,
        maxSelections: c.max,
      },
    });
    for (const [ii, [name, serving, price, kcal, p, carbs, fat, stock, threshold]] of c.items.entries()) {
      const slug = slugify(name);
      const existing = await prisma.ingredient.findUnique({ where: { slug } });
      const ingredient =
        existing ??
        (await prisma.ingredient.create({
          data: {
            categoryId: category.id,
            name,
            slug,
            servingLabel: serving,
            priceCents: price,
            calories: kcal,
            protein: p,
            carbs,
            fat,
            maxQuantity: c.name === 'Protein' || c.name === 'Base' ? 3 : 4,
            sortOrder: ii,
            inventory: { create: { quantityAvailable: stock, lowStockThreshold: threshold } },
          },
        }));
      if (!existing) created++;
      ids.set(name, ingredient.id);
    }
  }
  console.log(`  ✓ catalog: ${catalog.length} categories, ${ids.size} ingredients (${created} new)`);

  let newMeals = 0;
  for (const [mi, m] of meals.entries()) {
    const slug = slugify(m.name);
    if (await prisma.meal.findUnique({ where: { slug } })) continue;
    await prisma.meal.create({
      data: {
        name: m.name,
        slug,
        description: m.description,
        isFeatured: Boolean(m.featured),
        sortOrder: mi,
        ingredients: {
          create: m.recipe.map(([name, quantity]) => {
            const ingredientId = ids.get(name);
            if (!ingredientId) throw new Error(`Seed recipe references unknown ingredient "${name}"`);
            return { ingredientId, quantity };
          }),
        },
      },
    });
    newMeals++;
  }
  console.log(`  ✓ menu: ${meals.length} meals (${newMeals} new)`);
}

async function main() {
  if (process.env.NODE_ENV === 'production') {
    throw new Error('Refusing to seed development data when NODE_ENV=production.');
  }
  const defaultPassword = await seedUsers();
  await seedCatalog();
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
