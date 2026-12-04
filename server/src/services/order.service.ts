import {
  ACTIVE_ORDER_STATUSES,
  computeMealTotals,
  computeTax,
  CUSTOMER_CANCELLABLE,
  KITCHEN_TRANSITIONS,
  ORDER_STATUS_LABELS,
  scaleTotals,
  sumTotals,
  validateMealSelection,
  type OrderDTO,
  type OrderStatus,
  type Paginated,
  type ReorderPayload,
  type Role,
} from '@foodtech/shared';
import type { Prisma } from '../generated/prisma/client';
import { realtime } from '../realtime/emit';
import { AppError } from '../utils/AppError';
import { prisma } from '../utils/prisma';
import { canOrderIngredient, ORDER_INCLUDE, toOrderDTO } from '../utils/serializers';
import { auditService } from './audit.service';
import { cartService, portionsNeeded } from './cart.service';
import { catalogService } from './catalog.service';
import { inventoryService } from './inventory.service';
import { notificationService } from './notification.service';
import { settingsService } from './settings.service';

interface Actor {
  id: string;
  role: Role;
  ipAddress?: string | null;
}

async function loadOrder(id: string): Promise<OrderDTO> {
  const o = await prisma.order.findUnique({ where: { id }, include: ORDER_INCLUDE });
  if (!o) throw AppError.notFound('Order not found');
  return toOrderDTO(o);
}

/** Portions per ingredient an order used (for releasing stock). */
async function orderPortions(tx: Prisma.TransactionClient, orderId: string) {
  const items = await tx.orderItem.findMany({ where: { orderId }, include: { ingredients: true } });
  return portionsNeeded(
    items.map((it) => ({
      quantity: it.quantity,
      ingredients: it.ingredients
        .filter((x) => x.ingredientId)
        .map((x) => ({ ingredientId: x.ingredientId!, quantity: x.quantity })),
    })),
  );
}

export const orderService = {
  // ── Checkout (Phase 5) ───────────────────────────────────────────────

  async checkout(userId: string, notes: string | null, ipAddress?: string | null): Promise<OrderDTO> {
    const settings = await settingsService.get();
    if (!settings.isAcceptingOrders) throw AppError.conflict('The kitchen is not accepting orders right now');
    const ruleCategories = await catalogService.getRuleCategories();

    const { orderId, stockChanges } = await prisma.$transaction(async (tx) => {
      const cart = await tx.cart.findUnique({ where: { userId }, include: cartService.include });
      if (!cart || cart.items.length === 0) throw AppError.badRequest('Your cart is empty');

      // Re-validate everything against the live catalog.
      const names = new Map<string, string>();
      for (const it of cart.items) {
        if (!it.ingredients.length) throw AppError.conflict(`"${it.name}" has no ingredients left. Remove it from your cart.`);
        const rows = it.ingredients.map((ci) => ci.ingredient);
        const problems = validateMealSelection(
          it.ingredients.map((ci) => ({ ingredientId: ci.ingredientId, quantity: ci.quantity })),
          ruleCategories,
          rows.filter((r) => r.isActive && r.category.isActive),
        );
        if (problems.length) throw AppError.conflict(`"${it.name}": ${problems[0]}`);
        for (const r of rows) {
          names.set(r.id, r.name);
          if (!canOrderIngredient(r)) throw AppError.conflict(`${r.name} is not available right now. Please update your cart.`);
        }
      }

      const need = portionsNeeded(cart.items);
      const stockChanges = await inventoryService.reserve(tx, need, names);

      // Price + nutrition snapshot.
      const lines = cart.items.map((it) => {
        const unit = computeMealTotals(it.ingredients.map((ci) => ({ ...ci.ingredient, quantity: ci.quantity })));
        return { it, unit, line: scaleTotals(unit, it.quantity) };
      });
      const totals = sumTotals(lines.map((l) => l.line));
      const taxCents = computeTax(totals.priceCents, settings.taxRateBps);

      const order = await tx.order.create({
        data: {
          userId,
          currency: settings.currency,
          subtotalCents: totals.priceCents,
          taxCents,
          totalCents: totals.priceCents + taxCents,
          totalCalories: totals.calories,
          totalProtein: totals.protein,
          totalCarbs: totals.carbs,
          totalFat: totals.fat,
          notes,
          statusHistory: { create: { toStatus: 'PENDING', changedById: userId } },
          items: {
            create: lines.map(({ it, unit, line }) => ({
              mealId: it.mealId,
              name: it.name,
              quantity: it.quantity,
              unitPriceCents: unit.priceCents,
              lineTotalCents: line.priceCents,
              calories: unit.calories,
              protein: unit.protein,
              carbs: unit.carbs,
              fat: unit.fat,
              notes: it.notes,
              ingredients: {
                create: it.ingredients.map((ci) => ({
                  ingredientId: ci.ingredientId,
                  name: ci.ingredient.name,
                  quantity: ci.quantity,
                  unitPriceCents: ci.ingredient.priceCents,
                  calories: ci.ingredient.calories,
                  protein: ci.ingredient.protein,
                  carbs: ci.ingredient.carbs,
                  fat: ci.ingredient.fat,
                })),
              },
            })),
          },
        },
      });

      await tx.cartItem.deleteMany({ where: { cartId: cart.id } });
      return { orderId: order.id, stockChanges };
    });

    const order = await loadOrder(orderId);

    // Side effects after commit.
    realtime.orderCreated(order);
    await notificationService.notify(userId, {
      type: 'ORDER_PLACED',
      title: `Order #${order.orderNumber} placed`,
      body: 'The kitchen will confirm it shortly.',
      data: { orderId: order.id },
    });
    await notificationService.notifyStaff({
      type: 'NEW_ORDER',
      title: `New order #${order.orderNumber}`,
      body: `${order.customer.name} · ${order.items.reduce((n, i) => n + i.quantity, 0)} item(s)`,
      data: { orderId: order.id },
    });
    await auditService.log({
      actorId: userId,
      ipAddress,
      action: 'order.create',
      entityType: 'order',
      entityId: order.id,
      metadata: { orderNumber: order.orderNumber, totalCents: order.totalCents },
    });
    await inventoryService.alertLowStock(stockChanges);
    await inventoryService.broadcast(stockChanges.map((c) => c.ingredientId));
    return order;
  },

  // ── Reading ──────────────────────────────────────────────────────────

  async listForUser(userId: string, page: number, pageSize: number, status?: OrderStatus): Promise<Paginated<OrderDTO>> {
    const where = { userId, ...(status ? { status } : {}) };
    const [total, rows] = await Promise.all([
      prisma.order.count({ where }),
      prisma.order.findMany({
        where,
        include: ORDER_INCLUDE,
        orderBy: { createdAt: 'desc' },
        skip: (page - 1) * pageSize,
        take: pageSize,
      }),
    ]);
    return { items: rows.map(toOrderDTO), total, page, pageSize };
  },

  async listAll(page: number, pageSize: number, status?: OrderStatus): Promise<Paginated<OrderDTO>> {
    const where = status ? { status } : {};
    const [total, rows] = await Promise.all([
      prisma.order.count({ where }),
      prisma.order.findMany({ where, include: ORDER_INCLUDE, orderBy: { createdAt: 'desc' }, skip: (page - 1) * pageSize, take: pageSize }),
    ]);
    return { items: rows.map(toOrderDTO), total, page, pageSize };
  },

  /** Kitchen board: every open order plus orders closed in the last 12 hours. */
  async kitchenBoard(): Promise<OrderDTO[]> {
    const since = new Date(Date.now() - 12 * 60 * 60 * 1000);
    const rows = await prisma.order.findMany({
      where: { OR: [{ status: { in: ACTIVE_ORDER_STATUSES } }, { updatedAt: { gte: since } }] },
      include: ORDER_INCLUDE,
      orderBy: { createdAt: 'asc' },
      take: 200,
    });
    return rows.map(toOrderDTO);
  },

  /** Owners can read their orders; chefs and admins can read all. */
  async getForViewer(orderId: string, viewer: { id: string; role: Role }): Promise<OrderDTO> {
    const order = await loadOrder(orderId);
    if (viewer.role === 'CUSTOMER' && order.customer.id !== viewer.id) throw AppError.notFound('Order not found');
    return order;
  },

  // ── Status changes (Phase 6) ─────────────────────────────────────────

  async changeStatus(orderId: string, to: OrderStatus, actor: Actor, note?: string): Promise<OrderDTO> {
    const current = await prisma.order.findUnique({ where: { id: orderId }, select: { status: true, userId: true } });
    if (!current) throw AppError.notFound('Order not found');

    const isCustomer = actor.role === 'CUSTOMER';
    if (isCustomer) {
      if (current.userId !== actor.id) throw AppError.notFound('Order not found');
      if (to !== 'CANCELLED' || !CUSTOMER_CANCELLABLE.includes(current.status)) {
        throw AppError.conflict('This order can no longer be cancelled');
      }
    } else if (!KITCHEN_TRANSITIONS[current.status].includes(to)) {
      throw AppError.conflict(`Cannot move an order from ${current.status} to ${to}`);
    }

    await prisma.$transaction(async (tx) => {
      // Optimistic lock: fails if someone else changed the status meanwhile.
      const { count } = await tx.order.updateMany({ where: { id: orderId, status: current.status }, data: { status: to } });
      if (!count) throw AppError.conflict('The order was updated by someone else. Refresh and try again.');
      await tx.orderStatusHistory.create({
        data: { orderId, fromStatus: current.status, toStatus: to, changedById: actor.id, note: note || null },
      });
      if (to === 'CANCELLED' || to === 'REJECTED') {
        await inventoryService.release(tx, await orderPortions(tx, orderId));
      }
    });

    const order = await loadOrder(orderId);
    realtime.orderUpdated(order);
    if (!isCustomer) {
      await notificationService.notify(order.customer.id, {
        type: 'ORDER_STATUS',
        title: `Order #${order.orderNumber}: ${ORDER_STATUS_LABELS[to]}`,
        body: note ? note : statusMessage(to),
        data: { orderId: order.id, status: to },
      });
    }
    if (to === 'CANCELLED' || to === 'REJECTED') {
      await inventoryService.broadcast(
        order.items.flatMap((i) => i.ingredients.map((x) => x.ingredientId).filter((x): x is string => Boolean(x))),
      );
    }
    await auditService.log({
      actorId: actor.id,
      ipAddress: actor.ipAddress,
      action: isCustomer ? 'order.cancel' : 'order.status_change',
      entityType: 'order',
      entityId: orderId,
      metadata: { orderNumber: order.orderNumber, from: current.status, to, ...(note ? { note } : {}) },
    });
    return order;
  },

  // ── Reorder (Phase 8) ────────────────────────────────────────────────

  async reorder(orderId: string, userId: string): Promise<ReorderPayload> {
    const order = await this.getForViewer(orderId, { id: userId, role: 'CUSTOMER' });
    let added = 0;
    const skipped: string[] = [];
    for (const item of order.items) {
      const ingredients = item.ingredients
        .filter((x): x is typeof x & { ingredientId: string } => Boolean(x.ingredientId))
        .map((x) => ({ ingredientId: x.ingredientId, quantity: x.quantity }));
      if (ingredients.length !== item.ingredients.length || !ingredients.length) {
        skipped.push(`${item.name} (an ingredient was removed from the menu)`);
        continue;
      }
      try {
        await cartService.addItem(userId, {
          name: item.name,
          mealId: item.mealId ? await existingMealId(item.mealId) : null,
          ingredients,
          quantity: item.quantity,
          notes: item.notes,
        });
        added++;
      } catch (err) {
        skipped.push(`${item.name} (${err instanceof AppError ? err.message : 'unavailable'})`);
      }
    }
    return { cart: await cartService.get(userId), added, skipped };
  },
};

async function existingMealId(id: string): Promise<string | null> {
  const meal = await prisma.meal.findUnique({ where: { id }, select: { id: true, isActive: true } });
  return meal?.isActive ? meal.id : null;
}

function statusMessage(s: OrderStatus): string {
  switch (s) {
    case 'ACCEPTED':
      return 'The kitchen accepted your order.';
    case 'PREPARING':
      return 'Your meal is being prepared.';
    case 'READY':
      return 'Your order is ready for pickup!';
    case 'COMPLETED':
      return 'Enjoy your meal!';
    case 'REJECTED':
      return 'Sorry, the kitchen could not take this order.';
    case 'CANCELLED':
      return 'Your order was cancelled.';
    default:
      return ORDER_STATUS_LABELS[s];
  }
}
