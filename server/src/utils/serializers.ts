import {
  computeMealTotals,
  type CategoryDTO,
  type IngredientDTO,
  type MealDTO,
  type OrderDTO,
} from '@foodtech/shared';
import type { Prisma } from '../generated/prisma/client';

// ── Ingredients ─────────────────────────────────────────────────────────

/** Always load ingredients with this include so availability can be computed. */
export const INGREDIENT_INCLUDE = {
  inventory: true,
  category: { select: { isActive: true } },
} satisfies Prisma.IngredientInclude;

export type IngredientRow = Prisma.IngredientGetPayload<{ include: typeof INGREDIENT_INCLUDE }>;

export function stockOf(i: IngredientRow): number | null {
  return i.inventory && i.inventory.trackStock ? i.inventory.quantityAvailable : null;
}

/** Can a customer order this ingredient right now? */
export function canOrderIngredient(i: IngredientRow, portionsNeeded = 1): boolean {
  if (!i.isActive || !i.isAvailable || !i.category.isActive) return false;
  const stock = stockOf(i);
  return stock === null || stock >= portionsNeeded;
}

export function toIngredientDTO(i: IngredientRow): IngredientDTO {
  return {
    id: i.id,
    categoryId: i.categoryId,
    name: i.name,
    slug: i.slug,
    description: i.description,
    servingLabel: i.servingLabel,
    priceCents: i.priceCents,
    calories: i.calories,
    protein: i.protein,
    carbs: i.carbs,
    fat: i.fat,
    maxQuantity: i.maxQuantity,
    isActive: i.isActive,
    isAvailable: i.isAvailable,
    canOrder: canOrderIngredient(i),
    stock: stockOf(i),
    sortOrder: i.sortOrder,
  };
}

export function toCategoryDTO(c: {
  id: string;
  name: string;
  slug: string;
  description: string | null;
  sortOrder: number;
  minSelections: number;
  maxSelections: number | null;
  isActive: boolean;
}): CategoryDTO {
  return {
    id: c.id,
    name: c.name,
    slug: c.slug,
    description: c.description,
    sortOrder: c.sortOrder,
    minSelections: c.minSelections,
    maxSelections: c.maxSelections,
    isActive: c.isActive,
  };
}

// ── Meals ───────────────────────────────────────────────────────────────

export const MEAL_INCLUDE = {
  ingredients: { include: { ingredient: { include: INGREDIENT_INCLUDE } } },
} satisfies Prisma.MealInclude;

export type MealRow = Prisma.MealGetPayload<{ include: typeof MEAL_INCLUDE }>;

export function toMealDTO(m: MealRow): MealDTO {
  const ingredients = [...m.ingredients]
    .sort((a, b) => a.ingredient.sortOrder - b.ingredient.sortOrder)
    .map((mi) => ({ ingredient: toIngredientDTO(mi.ingredient), quantity: mi.quantity }));
  return {
    id: m.id,
    name: m.name,
    slug: m.slug,
    description: m.description,
    imageUrl: m.imageUrl,
    isActive: m.isActive,
    isFeatured: m.isFeatured,
    sortOrder: m.sortOrder,
    ingredients,
    totals: computeMealTotals(ingredients.map((x) => ({ ...x.ingredient, quantity: x.quantity }))),
    canOrder:
      m.isActive &&
      ingredients.length > 0 &&
      m.ingredients.every((mi) => canOrderIngredient(mi.ingredient, mi.quantity)),
  };
}

// ── Orders ──────────────────────────────────────────────────────────────

export const ORDER_INCLUDE = {
  user: { select: { id: true, name: true } },
  items: { include: { ingredients: true }, orderBy: { createdAt: 'asc' } },
  statusHistory: {
    include: { changedBy: { select: { id: true, name: true, role: true } } },
    orderBy: { createdAt: 'asc' },
  },
} satisfies Prisma.OrderInclude;

export type OrderRow = Prisma.OrderGetPayload<{ include: typeof ORDER_INCLUDE }>;

export function toOrderDTO(o: OrderRow): OrderDTO {
  return {
    id: o.id,
    orderNumber: o.orderNumber,
    status: o.status,
    paymentMethod: o.paymentMethod,
    currency: o.currency,
    subtotalCents: o.subtotalCents,
    taxCents: o.taxCents,
    totalCents: o.totalCents,
    nutrition: { calories: o.totalCalories, protein: o.totalProtein, carbs: o.totalCarbs, fat: o.totalFat },
    notes: o.notes,
    createdAt: o.createdAt.toISOString(),
    updatedAt: o.updatedAt.toISOString(),
    customer: { id: o.user.id, name: o.user.name },
    items: o.items.map((it) => ({
      id: it.id,
      mealId: it.mealId,
      name: it.name,
      quantity: it.quantity,
      unitPriceCents: it.unitPriceCents,
      lineTotalCents: it.lineTotalCents,
      calories: it.calories,
      protein: it.protein,
      carbs: it.carbs,
      fat: it.fat,
      notes: it.notes,
      ingredients: it.ingredients.map((x) => ({
        ingredientId: x.ingredientId,
        name: x.name,
        quantity: x.quantity,
        unitPriceCents: x.unitPriceCents,
      })),
    })),
    history: o.statusHistory.map((h) => ({
      id: h.id,
      fromStatus: h.fromStatus,
      toStatus: h.toStatus,
      note: h.note,
      createdAt: h.createdAt.toISOString(),
      changedBy: h.changedBy,
    })),
  };
}
