import {
  slugify,
  validateMealSelection,
  type CatalogPayload,
  type CategoryWithIngredientsDTO,
  type QuotePayload,
  computeMealTotals,
} from '@foodtech/shared';
import { z } from 'zod';
import type { categoryInputSchema, ingredientInputSchema } from '@foodtech/shared';
import { Prisma } from '../generated/prisma/client';
import { AppError } from '../utils/AppError';
import { prisma } from '../utils/prisma';
import {
  canOrderIngredient,
  INGREDIENT_INCLUDE,
  toCategoryDTO,
  toIngredientDTO,
  type IngredientRow,
} from '../utils/serializers';
import { settingsService } from './settings.service';

type CategoryData = z.output<typeof categoryInputSchema>;
type IngredientData = z.output<typeof ingredientInputSchema>;

/** Makes `base` unique within a table's slug column by appending -2, -3… */
async function uniqueSlug(
  base: string,
  exists: (slug: string) => Promise<boolean>,
): Promise<string> {
  const root = base || 'item';
  let slug = root;
  for (let n = 2; await exists(slug); n++) slug = `${root}-${n}`;
  return slug;
}

function rethrowUnique(err: unknown, message: string): never {
  if (err instanceof Prisma.PrismaClientKnownRequestError && err.code === 'P2002') {
    throw AppError.conflict(message);
  }
  throw err;
}

export const catalogService = {
  // ── Read ─────────────────────────────────────────────────────────────

  /**
   * The menu catalog grouped by category. Public callers get active
   * categories / ingredients only (sold-out ones included, flagged).
   */
  async getCatalog(opts: { includeInactive?: boolean } = {}): Promise<CatalogPayload> {
    const active = opts.includeInactive ? {} : { isActive: true };
    const [categories, settings] = await Promise.all([
      prisma.ingredientCategory.findMany({
        where: active,
        orderBy: [{ sortOrder: 'asc' }, { name: 'asc' }],
        include: {
          ingredients: {
            where: active,
            orderBy: [{ sortOrder: 'asc' }, { name: 'asc' }],
            include: INGREDIENT_INCLUDE,
          },
        },
      }),
      settingsService.get(),
    ]);
    const payload: CategoryWithIngredientsDTO[] = categories.map((c) => ({
      ...toCategoryDTO(c),
      ingredients: c.ingredients.map(toIngredientDTO),
    }));
    return { categories: payload, currency: settings.currency };
  },

  /** Loads ingredients by id (with availability info) for validation. */
  async loadIngredients(ids: string[]): Promise<Map<string, IngredientRow>> {
    const rows = await prisma.ingredient.findMany({
      where: { id: { in: ids } },
      include: INGREDIENT_INCLUDE,
    });
    return new Map(rows.map((r) => [r.id, r]));
  },

  async getRuleCategories() {
    return prisma.ingredientCategory.findMany({
      where: { isActive: true },
      select: { id: true, name: true, minSelections: true, maxSelections: true },
    });
  },

  /**
   * Validates a selection against builder rules and availability, and
   * computes authoritative totals. Used by the builder quote, cart, saved
   * meals and admin meal editing.
   */
  async evaluateSelection(
    selection: { ingredientId: string; quantity: number }[],
    opts: { requireOrderable?: boolean } = {},
  ): Promise<QuotePayload & { rows: Map<string, IngredientRow> }> {
    const rows = await this.loadIngredients(selection.map((s) => s.ingredientId));
    const categories = await this.getRuleCategories();
    const known = [...rows.values()].filter((r) => r.isActive && r.category.isActive);
    const problems = validateMealSelection(selection, categories, known);

    const unavailable: string[] = [];
    if (opts.requireOrderable !== false) {
      for (const s of selection) {
        const r = rows.get(s.ingredientId);
        if (r && r.isActive && !canOrderIngredient(r, s.quantity)) unavailable.push(r.name);
      }
    }

    const totals = computeMealTotals(
      selection.flatMap((s) => {
        const r = rows.get(s.ingredientId);
        return r ? [{ ...r, quantity: s.quantity }] : [];
      }),
    );
    return { totals, problems, unavailable, rows };
  },

  // ── Categories (admin) ───────────────────────────────────────────────

  async createCategory(data: CategoryData) {
    const slug = await uniqueSlug(slugify(data.name), async (s) =>
      Boolean(await prisma.ingredientCategory.findUnique({ where: { slug: s }, select: { id: true } })),
    );
    try {
      return toCategoryDTO(await prisma.ingredientCategory.create({ data: { ...data, slug } }));
    } catch (err) {
      rethrowUnique(err, 'A category with this name already exists');
    }
  },

  async updateCategory(id: string, data: CategoryData) {
    try {
      return toCategoryDTO(await prisma.ingredientCategory.update({ where: { id }, data }));
    } catch (err) {
      rethrowUnique(err, 'A category with this name already exists');
    }
  },

  async deleteCategory(id: string) {
    const count = await prisma.ingredient.count({ where: { categoryId: id } });
    if (count > 0) {
      throw AppError.conflict('Move or delete the ingredients in this category first');
    }
    await prisma.ingredientCategory.delete({ where: { id } });
  },

  // ── Ingredients (admin) ──────────────────────────────────────────────

  async getIngredient(id: string) {
    const row = await prisma.ingredient.findUnique({ where: { id }, include: INGREDIENT_INCLUDE });
    if (!row) throw AppError.notFound('Ingredient not found');
    return toIngredientDTO(row);
  },

  async createIngredient(data: IngredientData) {
    await this.assertCategory(data.categoryId);
    const slug = await uniqueSlug(slugify(data.name), async (s) =>
      Boolean(await prisma.ingredient.findUnique({ where: { slug: s }, select: { id: true } })),
    );
    const row = await prisma.ingredient.create({ data: { ...data, slug }, include: INGREDIENT_INCLUDE });
    return toIngredientDTO(row);
  },

  async updateIngredient(id: string, data: IngredientData) {
    await this.assertCategory(data.categoryId);
    const row = await prisma.ingredient.update({ where: { id }, data, include: INGREDIENT_INCLUDE });
    return toIngredientDTO(row);
  },

  /**
   * Hard delete. Past orders keep their snapshot (ingredient_id becomes
   * NULL); meals, carts and saved meals lose the ingredient.
   */
  async deleteIngredient(id: string) {
    const row = await prisma.ingredient.delete({ where: { id } });
    return { id: row.id, name: row.name };
  },

  async assertCategory(categoryId: string) {
    const c = await prisma.ingredientCategory.findUnique({ where: { id: categoryId }, select: { id: true } });
    if (!c) throw AppError.badRequest('Category does not exist', [{ field: 'categoryId', message: 'Unknown category' }]);
  },

  async currency() {
    return (await settingsService.get()).currency;
  },
};
