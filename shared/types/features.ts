import { z } from 'zod';
import type { OrderStatus, OrderDTO } from './orders';
import type { Role } from './roles';
import type { NutritionFacts } from '../utils/mealMath';
import { ROLES } from './roles';
import { selectionSchema } from './catalog';

// ── Phase 7: notifications ─────────────────────────────────────────────

export type NotificationType = 'ORDER_PLACED' | 'ORDER_STATUS' | 'NEW_ORDER' | 'LOW_STOCK';

export interface NotificationDTO {
  id: string;
  type: NotificationType;
  title: string;
  body: string;
  data: Record<string, unknown> | null;
  readAt: string | null;
  createdAt: string;
}

export interface NotificationListPayload {
  items: NotificationDTO[];
  unreadCount: number;
}

// ── Phase 8: saved meals ───────────────────────────────────────────────

export const savedMealInputSchema = z.object({
  name: z.string().trim().min(1, 'Give your meal a name').max(100),
  ingredients: selectionSchema,
});
export type SavedMealInput = z.input<typeof savedMealInputSchema>;

export interface SavedMealDTO {
  id: string;
  name: string;
  createdAt: string;
  ingredients: { ingredientId: string; name: string; quantity: number; canOrder: boolean }[];
  totals: NutritionFacts & { priceCents: number };
  canOrder: boolean;
}

// ── Phase 9: inventory ─────────────────────────────────────────────────

export const inventoryUpdateSchema = z.object({
  quantityAvailable: z.coerce.number().int().min(0).max(1_000_000).optional(),
  adjustBy: z.coerce.number().int().min(-1_000_000).max(1_000_000).optional(),
  lowStockThreshold: z.coerce.number().int().min(0).max(100_000).optional(),
  trackStock: z.boolean().optional(),
  isAvailable: z.boolean().optional(),
});

export interface InventoryRowDTO {
  ingredientId: string;
  name: string;
  categoryName: string;
  servingLabel: string;
  isActive: boolean;
  isAvailable: boolean;
  trackStock: boolean;
  quantityAvailable: number;
  lowStockThreshold: number;
  isLowStock: boolean;
  canOrder: boolean;
  updatedAt: string | null;
}

// ── Phase 10: kitchen camera ───────────────────────────────────────────

export const cameraTokenRequestSchema = z.object({ orderId: z.uuid() });
export const startCameraSessionSchema = z.object({
  title: z.string().trim().min(1).max(100).optional(),
});

export interface KitchenSessionDTO {
  id: string;
  title: string;
  status: 'LIVE' | 'ENDED';
  startedAt: string;
  endedAt: string | null;
  startedBy: { id: string; name: string } | null;
  activeViewers: number;
}

export interface CameraTokenPayload {
  token: string;
  expiresAt: string;
}

export interface CameraViewPayload {
  session: { id: string; title: string; startedAt: string };
  expiresAt: string;
  order: { id: string; orderNumber: number; status: OrderStatus } | null;
  stream: { kind: 'mock' };
}

// ── Phase 11: analytics & audit ────────────────────────────────────────

export const analyticsQuerySchema = z.object({
  days: z.coerce.number().int().refine((d) => [7, 30, 90].includes(d), 'days must be 7, 30 or 90').default(30),
});

export interface AnalyticsPayload {
  rangeDays: number;
  currency: string;
  revenueCents: number;
  orderCount: number;
  averageOrderCents: number;
  newCustomers: number;
  ordersByStatus: Record<OrderStatus, number>;
  daily: { date: string; orders: number; revenueCents: number }[];
  popularMeals: { mealId: string; name: string; quantity: number; revenueCents: number }[];
  popularIngredients: { ingredientId: string | null; name: string; portions: number }[];
  customVsMenu: { custom: number; menu: number };
}

export const auditQuerySchema = z.object({
  page: z.coerce.number().int().min(1).default(1),
  pageSize: z.coerce.number().int().min(1).max(100).default(25),
  action: z.string().trim().max(80).optional(),
  entityType: z.string().trim().max(50).optional(),
});

export interface AuditLogDTO {
  id: string;
  action: string;
  entityType: string;
  entityId: string | null;
  metadata: Record<string, unknown> | null;
  ipAddress: string | null;
  createdAt: string;
  actor: { id: string; name: string; email: string; role: Role } | null;
}

// ── Settings & users ───────────────────────────────────────────────────

export const settingsInputSchema = z.object({
  restaurantName: z.string().trim().min(2).max(100),
  currency: z
    .string()
    .trim()
    .toUpperCase()
    .regex(/^[A-Z]{3}$/, 'Use a 3-letter ISO currency code'),
  taxRateBps: z.coerce.number().int().min(0).max(5000),
  isAcceptingOrders: z.boolean(),
});

export interface SettingsDTO {
  restaurantName: string;
  currency: string;
  taxRateBps: number;
  isAcceptingOrders: boolean;
}

export const updateUserRoleSchema = z.object({ role: z.enum(ROLES) });

// ── Phase 7: Socket.IO events ──────────────────────────────────────────

export interface ServerToClientEvents {
  'order:created': (order: OrderDTO) => void;
  'order:updated': (order: OrderDTO) => void;
  'notification:new': (n: NotificationDTO) => void;
  'inventory:updated': (change: { ingredientId: string; canOrder: boolean; stock: number | null }) => void;
  'camera:session': (s: { status: 'LIVE' | 'ENDED'; sessionId: string }) => void;
}

export interface ClientToServerEvents {
  ping: (cb: (pong: string) => void) => void;
}
