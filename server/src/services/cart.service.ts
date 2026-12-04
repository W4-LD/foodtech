import {
  computeMealTotals,
  computeTax,
  scaleTotals,
  sumTotals,
  validateMealSelection,
  type addCartItemSchema,
  type CartDTO,
  type CartItemDTO,
  type updateCartItemSchema,
} from '@foodtech/shared';
import type { z } from 'zod';
import type { Prisma } from '../generated/prisma/client';
import { AppError } from '../utils/AppError';
import { prisma } from '../utils/prisma';
import { canOrderIngredient, INGREDIENT_INCLUDE, stockOf, type IngredientRow } from '../utils/serializers';
import { catalogService } from './catalog.service';
import { settingsService } from './settings.service';

type AddItemData = z.output<typeof addCartItemSchema>;
type UpdateItemData = z.output<typeof updateCartItemSchema>;

export const MAX_CART_ITEMS = 30;

const CART_INCLUDE = {
  items: {
    orderBy: { createdAt: 'asc' },
    include: { ingredients: { include: { ingredient: { include: INGREDIENT_INCLUDE } } } },
  },
} satisfies Prisma.CartInclude;

type CartRow = Prisma.CartGetPayload<{ include: typeof CART_INCLUDE }>;

/** Portions of each ingredient the whole cart needs (for stock checks). */
export function portionsNeeded(items: { quantity: number; ingredients: { ingredientId: string; quantity: number }[] }[]) {
  const need = new Map<string, number>();
  for (const it of items) {
    for (const ing of it.ingredients) {
      need.set(ing.ingredientId, (need.get(ing.ingredientId) ?? 0) + ing.quantity * it.quantity);
    }
  }
  return need;
}

async function getOrCreateCart(userId: string): Promise<CartRow> {
  return prisma.cart.upsert({
    where: { userId },
    update: {},
    create: { userId },
    include: CART_INCLUDE,
  });
}

async function buildCartDTO(cart: CartRow): Promise<CartDTO> {
  const [settings, ruleCategories] = await Promise.all([settingsService.get(), catalogService.getRuleCategories()]);
  const ingredientRows = new Map<string, IngredientRow>();
  for (const it of cart.items) for (const ci of it.ingredients) ingredientRows.set(ci.ingredientId, ci.ingredient);
  const orderable = [...ingredientRows.values()].filter((r) => r.isActive && r.category.isActive);

  const items: CartItemDTO[] = cart.items.map((it) => {
    const selection = it.ingredients.map((ci) => ({ ingredientId: ci.ingredientId, quantity: ci.quantity }));
    const issues = validateMealSelection(selection, ruleCategories, orderable);
    for (const ci of it.ingredients) {
      if (!canOrderIngredient(ci.ingredient)) issues.push(`${ci.ingredient.name} is not available right now.`);
    }
    const unit = computeMealTotals(it.ingredients.map((ci) => ({ ...ci.ingredient, quantity: ci.quantity })));
    return {
      id: it.id,
      mealId: it.mealId,
      name: it.name,
      quantity: it.quantity,
      notes: it.notes,
      ingredients: it.ingredients
        .sort((a, b) => a.ingredient.sortOrder - b.ingredient.sortOrder)
        .map((ci) => ({
          ingredientId: ci.ingredientId,
          name: ci.ingredient.name,
          quantity: ci.quantity,
          priceCents: ci.ingredient.priceCents,
          canOrder: canOrderIngredient(ci.ingredient),
        })),
      unit,
      line: scaleTotals(unit, it.quantity),
      issues: [...new Set(issues)],
    };
  });

  const blockers: string[] = [];
  if (!settings.isAcceptingOrders) blockers.push('The kitchen is not accepting orders right now.');
  if (items.some((i) => i.issues.length)) blockers.push('Some items need attention before checkout.');
  for (const [ingredientId, need] of portionsNeeded(
    cart.items.map((it) => ({ quantity: it.quantity, ingredients: it.ingredients })),
  )) {
    const row = ingredientRows.get(ingredientId)!;
    const stock = stockOf(row);
    if (stock !== null && stock < need && stock > 0) {
      blockers.push(`Only ${stock} portion${stock === 1 ? '' : 's'} of ${row.name} left (your cart needs ${need}).`);
    }
  }

  const totals = sumTotals(items.map((i) => i.line));
  const taxCents = computeTax(totals.priceCents, settings.taxRateBps);
  return {
    id: cart.id,
    items,
    itemCount: items.reduce((n, i) => n + i.quantity, 0),
    currency: settings.currency,
    subtotalCents: totals.priceCents,
    taxCents,
    taxRateBps: settings.taxRateBps,
    totalCents: totals.priceCents + taxCents,
    nutrition: { calories: totals.calories, protein: totals.protein, carbs: totals.carbs, fat: totals.fat },
    canCheckout: items.length > 0 && blockers.length === 0,
    blockers,
  };
}

export const cartService = {
  async get(userId: string): Promise<CartDTO> {
    return buildCartDTO(await getOrCreateCart(userId));
  },

  /** Validates the selection (rules + availability) before it enters the cart. */
  async addItem(userId: string, data: AddItemData): Promise<CartDTO> {
    const { problems, unavailable, rows } = await catalogService.evaluateSelection(data.ingredients);
    if (data.ingredients.some((s) => !rows.has(s.ingredientId))) {
      throw AppError.badRequest('One of the ingredients does not exist');
    }
    if (problems.length) {
      throw AppError.badRequest(problems[0]!, problems.map((message) => ({ field: 'ingredients', message })));
    }
    if (unavailable.length) {
      throw AppError.conflict(`Not available right now: ${unavailable.join(', ')}`);
    }

    let mealName: string | null = null;
    if (data.mealId) {
      const meal = await prisma.meal.findUnique({ where: { id: data.mealId }, select: { name: true, isActive: true } });
      if (!meal || !meal.isActive) throw AppError.badRequest('This meal is no longer on the menu');
      mealName = meal.name;
    }

    const cart = await getOrCreateCart(userId);
    if (cart.items.length >= MAX_CART_ITEMS) throw AppError.conflict(`Your cart can hold up to ${MAX_CART_ITEMS} items`);

    await prisma.cartItem.create({
      data: {
        cartId: cart.id,
        mealId: data.mealId ?? null,
        name: data.name ?? mealName ?? 'Custom meal',
        quantity: data.quantity,
        notes: data.notes,
        ingredients: {
          create: data.ingredients.map((s) => ({ ingredientId: s.ingredientId, quantity: s.quantity })),
        },
      },
    });
    await prisma.cart.update({ where: { id: cart.id }, data: { updatedAt: new Date() } });
    return this.get(userId);
  },

  async updateItem(userId: string, itemId: string, data: UpdateItemData): Promise<CartDTO> {
    const { count } = await prisma.cartItem.updateMany({
      where: { id: itemId, cart: { userId } },
      data: {
        ...(data.quantity !== undefined ? { quantity: data.quantity } : {}),
        ...(data.notes !== undefined ? { notes: data.notes } : {}),
      },
    });
    if (!count) throw AppError.notFound('Cart item not found');
    return this.get(userId);
  },

  async removeItem(userId: string, itemId: string): Promise<CartDTO> {
    const { count } = await prisma.cartItem.deleteMany({ where: { id: itemId, cart: { userId } } });
    if (!count) throw AppError.notFound('Cart item not found');
    return this.get(userId);
  },

  async clear(userId: string): Promise<CartDTO> {
    await prisma.cartItem.deleteMany({ where: { cart: { userId } } });
    return this.get(userId);
  },

  include: CART_INCLUDE,
};
