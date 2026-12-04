import { z } from 'zod';
import type { MealTotals } from '../utils/mealMath';

// ── Validation ──────────────────────────────────────────────────────────

export const uuidSchema = z.uuid({ error: 'Invalid id' });

const slugify = (s: string) =>
  s
    .toLowerCase()
    .normalize('NFKD')
    .replace(/[̀-ͯ]/g, '')
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '')
    .slice(0, 80);
export { slugify };

const optionalText = (max: number) =>
  z
    .string()
    .trim()
    .max(max)
    .optional()
    .nullable()
    .transform((v) => (v ? v : null));

export const categoryInputSchema = z
  .object({
    name: z.string().trim().min(2, 'Name is too short').max(60),
    description: optionalText(300),
    sortOrder: z.coerce.number().int().min(0).max(1000).default(0),
    minSelections: z.coerce.number().int().min(0).max(20).default(0),
    maxSelections: z.coerce.number().int().min(1).max(20).nullable().default(null),
    isActive: z.boolean().default(true),
  })
  .refine((c) => c.maxSelections === null || c.maxSelections >= c.minSelections, {
    message: 'Max selections must be ≥ min selections',
    path: ['maxSelections'],
  });
export type CategoryInput = z.input<typeof categoryInputSchema>;

const macro = z.coerce.number().min(0, 'Must be ≥ 0').max(5000);

export const ingredientInputSchema = z.object({
  categoryId: uuidSchema,
  name: z.string().trim().min(2, 'Name is too short').max(80),
  description: optionalText(300),
  servingLabel: z.string().trim().min(1).max(40).default('1 portion'),
  priceCents: z.coerce.number().int('Price must be in cents').min(0).max(1_000_000),
  calories: macro,
  protein: macro,
  carbs: macro,
  fat: macro,
  maxQuantity: z.coerce.number().int().min(1).max(20).default(5),
  isActive: z.boolean().default(true),
  isAvailable: z.boolean().default(true),
  sortOrder: z.coerce.number().int().min(0).max(1000).default(0),
});
export type IngredientInput = z.input<typeof ingredientInputSchema>;

export const selectionLineSchema = z.object({
  ingredientId: uuidSchema,
  quantity: z.coerce.number().int().min(1).max(20),
});

export const selectionSchema = z
  .array(selectionLineSchema)
  .min(1, 'Add at least one ingredient')
  .max(20, 'Too many ingredients')
  .refine((lines) => new Set(lines.map((l) => l.ingredientId)).size === lines.length, {
    message: 'Each ingredient can only appear once',
  });

export const mealInputSchema = z.object({
  name: z.string().trim().min(2, 'Name is too short').max(100),
  description: optionalText(500),
  imageUrl: z
    .string()
    .trim()
    .max(500)
    .optional()
    .nullable()
    .transform((v) => (v ? v : null))
    .refine((v) => v === null || /^https:\/\/\S+$/.test(v), 'Image URL must start with https://'),
  isActive: z.boolean().default(true),
  isFeatured: z.boolean().default(false),
  sortOrder: z.coerce.number().int().min(0).max(1000).default(0),
  ingredients: selectionSchema,
});
export type MealInput = z.input<typeof mealInputSchema>;

export const quoteSchema = z.object({ ingredients: selectionSchema });

// ── DTOs ────────────────────────────────────────────────────────────────

export interface IngredientDTO {
  id: string;
  categoryId: string;
  name: string;
  slug: string;
  description: string | null;
  servingLabel: string;
  priceCents: number;
  calories: number;
  protein: number;
  carbs: number;
  fat: number;
  maxQuantity: number;
  isActive: boolean;
  isAvailable: boolean;
  /** Active, marked available, and in stock. */
  canOrder: boolean;
  /** Portions in stock, or null when stock isn't tracked. */
  stock: number | null;
  sortOrder: number;
}

export interface CategoryDTO {
  id: string;
  name: string;
  slug: string;
  description: string | null;
  sortOrder: number;
  minSelections: number;
  maxSelections: number | null;
  isActive: boolean;
}

export interface CategoryWithIngredientsDTO extends CategoryDTO {
  ingredients: IngredientDTO[];
}

export interface MealIngredientDTO {
  ingredient: IngredientDTO;
  quantity: number;
}

export interface MealDTO {
  id: string;
  name: string;
  slug: string;
  description: string | null;
  imageUrl: string | null;
  isActive: boolean;
  isFeatured: boolean;
  sortOrder: number;
  ingredients: MealIngredientDTO[];
  totals: MealTotals;
  /** False when an ingredient is unavailable right now. */
  canOrder: boolean;
}

export interface CatalogPayload {
  categories: CategoryWithIngredientsDTO[];
  currency: string;
}

export interface QuotePayload {
  totals: MealTotals;
  problems: string[];
  unavailable: string[];
}
