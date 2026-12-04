import { z } from 'zod';
import type { Role } from './roles';
import type { MealTotals, NutritionFacts } from '../utils/mealMath';
import { selectionSchema, uuidSchema } from './catalog';

// ── Order status workflow ───────────────────────────────────────────────

export const ORDER_STATUSES = [
  'PENDING',
  'ACCEPTED',
  'PREPARING',
  'READY',
  'COMPLETED',
  'CANCELLED',
  'REJECTED',
] as const;
export type OrderStatus = (typeof ORDER_STATUSES)[number];

export const ACTIVE_ORDER_STATUSES: OrderStatus[] = ['PENDING', 'ACCEPTED', 'PREPARING', 'READY'];
export const CLOSED_ORDER_STATUSES: OrderStatus[] = ['COMPLETED', 'CANCELLED', 'REJECTED'];
/** Statuses that count towards revenue / popularity. */
export const REVENUE_ORDER_STATUSES: OrderStatus[] = ['PENDING', 'ACCEPTED', 'PREPARING', 'READY', 'COMPLETED'];

/** Allowed next statuses for kitchen staff. */
export const KITCHEN_TRANSITIONS: Record<OrderStatus, OrderStatus[]> = {
  PENDING: ['ACCEPTED', 'REJECTED'],
  ACCEPTED: ['PREPARING', 'CANCELLED'],
  PREPARING: ['READY'],
  READY: ['COMPLETED'],
  COMPLETED: [],
  CANCELLED: [],
  REJECTED: [],
};

/** Customers may cancel only before the kitchen accepts. */
export const CUSTOMER_CANCELLABLE: OrderStatus[] = ['PENDING'];

export const ORDER_STATUS_LABELS: Record<OrderStatus, string> = {
  PENDING: 'Waiting for kitchen',
  ACCEPTED: 'Accepted',
  PREPARING: 'Preparing',
  READY: 'Ready for pickup',
  COMPLETED: 'Completed',
  CANCELLED: 'Cancelled',
  REJECTED: 'Rejected',
};

/** Statuses during which a customer may watch the kitchen camera. */
export const CAMERA_ELIGIBLE_STATUSES: OrderStatus[] = ['ACCEPTED', 'PREPARING'];

// ── Validation ──────────────────────────────────────────────────────────

const notes = z
  .string()
  .trim()
  .max(300, 'Notes are too long')
  .optional()
  .nullable()
  .transform((v) => (v ? v : null));

export const addCartItemSchema = z.object({
  name: z.string().trim().min(1).max(100).optional(),
  mealId: uuidSchema.optional().nullable(),
  ingredients: selectionSchema,
  quantity: z.coerce.number().int().min(1).max(20).default(1),
  notes,
});
export type AddCartItemInput = z.input<typeof addCartItemSchema>;

export const updateCartItemSchema = z.object({
  quantity: z.coerce.number().int().min(1).max(20).optional(),
  notes,
});

export const checkoutSchema = z.object({
  notes: z
    .string()
    .trim()
    .max(500)
    .optional()
    .nullable()
    .transform((v) => (v ? v : null)),
});

export const updateOrderStatusSchema = z.object({
  status: z.enum(ORDER_STATUSES),
  note: z.string().trim().max(300).optional(),
});

export const orderListQuerySchema = z.object({
  page: z.coerce.number().int().min(1).default(1),
  pageSize: z.coerce.number().int().min(1).max(50).default(10),
  status: z.enum(ORDER_STATUSES).optional(),
});

// ── DTOs ────────────────────────────────────────────────────────────────

export interface CartLineIngredientDTO {
  ingredientId: string;
  name: string;
  quantity: number;
  priceCents: number;
  canOrder: boolean;
}

export interface CartItemDTO {
  id: string;
  mealId: string | null;
  name: string;
  quantity: number;
  notes: string | null;
  ingredients: CartLineIngredientDTO[];
  unit: MealTotals;
  line: MealTotals;
  /** Problems that block checkout (unavailable ingredient, broken rules). */
  issues: string[];
}

export interface CartDTO {
  id: string;
  items: CartItemDTO[];
  itemCount: number;
  currency: string;
  subtotalCents: number;
  taxCents: number;
  taxRateBps: number;
  totalCents: number;
  nutrition: NutritionFacts;
  canCheckout: boolean;
  blockers: string[];
}

export interface OrderItemIngredientDTO {
  ingredientId: string | null;
  name: string;
  quantity: number;
  unitPriceCents: number;
}

export interface OrderItemDTO {
  id: string;
  mealId: string | null;
  name: string;
  quantity: number;
  unitPriceCents: number;
  lineTotalCents: number;
  calories: number;
  protein: number;
  carbs: number;
  fat: number;
  notes: string | null;
  ingredients: OrderItemIngredientDTO[];
}

export interface OrderStatusEventDTO {
  id: string;
  fromStatus: OrderStatus | null;
  toStatus: OrderStatus;
  note: string | null;
  createdAt: string;
  changedBy: { id: string; name: string; role: Role } | null;
}

export interface OrderDTO {
  id: string;
  orderNumber: number;
  status: OrderStatus;
  paymentMethod: 'PAY_ON_PICKUP';
  currency: string;
  subtotalCents: number;
  taxCents: number;
  totalCents: number;
  nutrition: NutritionFacts;
  notes: string | null;
  createdAt: string;
  updatedAt: string;
  customer: { id: string; name: string };
  items: OrderItemDTO[];
  history: OrderStatusEventDTO[];
}

export interface Paginated<T> {
  items: T[];
  total: number;
  page: number;
  pageSize: number;
}

export interface ReorderPayload {
  cart: CartDTO;
  added: number;
  skipped: string[];
}
