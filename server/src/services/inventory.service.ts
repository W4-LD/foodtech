import type { InventoryRowDTO, inventoryUpdateSchema } from '@foodtech/shared';
import type { z } from 'zod';
import type { Prisma } from '../generated/prisma/client';
import { realtime } from '../realtime/emit';
import { AppError } from '../utils/AppError';
import { prisma } from '../utils/prisma';
import { canOrderIngredient, INGREDIENT_INCLUDE, stockOf } from '../utils/serializers';
import { notificationService } from './notification.service';

type UpdateData = z.output<typeof inventoryUpdateSchema>;
type Tx = Prisma.TransactionClient;

export const inventoryService = {
  async list(): Promise<InventoryRowDTO[]> {
    const rows = await prisma.ingredient.findMany({
      include: { ...INGREDIENT_INCLUDE, category: { select: { isActive: true, name: true, sortOrder: true } } },
      orderBy: [{ category: { sortOrder: 'asc' } }, { sortOrder: 'asc' }, { name: 'asc' }],
    });
    return rows.map((r) => {
      const inv = r.inventory;
      const track = Boolean(inv?.trackStock);
      const qty = inv?.quantityAvailable ?? 0;
      const threshold = inv?.lowStockThreshold ?? 10;
      return {
        ingredientId: r.id,
        name: r.name,
        categoryName: r.category.name,
        servingLabel: r.servingLabel,
        isActive: r.isActive,
        isAvailable: r.isAvailable,
        trackStock: track,
        quantityAvailable: qty,
        lowStockThreshold: threshold,
        isLowStock: track && qty <= threshold,
        canOrder: canOrderIngredient(r),
        updatedAt: inv?.updatedAt.toISOString() ?? null,
      };
    });
  },

  /** Set or adjust stock, threshold, tracking and the manual availability flag. */
  async update(ingredientId: string, data: UpdateData) {
    const ingredient = await prisma.ingredient.findUnique({ where: { id: ingredientId }, include: { inventory: true } });
    if (!ingredient) throw AppError.notFound('Ingredient not found');
    if (data.quantityAvailable !== undefined && data.adjustBy !== undefined) {
      throw AppError.badRequest('Use either quantityAvailable or adjustBy, not both');
    }

    const current = ingredient.inventory?.quantityAvailable ?? 0;
    const nextQty =
      data.quantityAvailable ?? (data.adjustBy !== undefined ? Math.max(0, current + data.adjustBy) : undefined);

    await prisma.$transaction(async (tx) => {
      if (nextQty !== undefined || data.lowStockThreshold !== undefined || data.trackStock !== undefined) {
        await tx.inventory.upsert({
          where: { ingredientId },
          update: {
            ...(nextQty !== undefined ? { quantityAvailable: nextQty } : {}),
            ...(data.lowStockThreshold !== undefined ? { lowStockThreshold: data.lowStockThreshold } : {}),
            ...(data.trackStock !== undefined ? { trackStock: data.trackStock } : {}),
          },
          create: {
            ingredientId,
            quantityAvailable: nextQty ?? 0,
            lowStockThreshold: data.lowStockThreshold ?? 10,
            trackStock: data.trackStock ?? true,
          },
        });
      }
      if (data.isAvailable !== undefined) {
        await tx.ingredient.update({ where: { id: ingredientId }, data: { isAvailable: data.isAvailable } });
      }
    });

    await this.broadcast([ingredientId]);
    return { before: { quantity: current, isAvailable: ingredient.isAvailable }, rows: await this.list() };
  },

  /**
   * Takes stock for an order inside its transaction. The conditional update
   * (quantity >= needed) makes concurrent checkouts safe: only one of two
   * orders racing for the last portion succeeds.
   */
  async reserve(tx: Tx, need: Map<string, number>, names: Map<string, string>) {
    const changes: { ingredientId: string; before: number; after: number; threshold: number }[] = [];
    for (const [ingredientId, qty] of need) {
      const inv = await tx.inventory.findUnique({ where: { ingredientId } });
      if (!inv || !inv.trackStock) continue;
      const { count } = await tx.inventory.updateMany({
        where: { ingredientId, trackStock: true, quantityAvailable: { gte: qty } },
        data: { quantityAvailable: { decrement: qty } },
      });
      if (!count) {
        throw AppError.conflict(`Not enough ${names.get(ingredientId) ?? 'stock'} left. Please update your cart.`);
      }
      changes.push({
        ingredientId,
        before: inv.quantityAvailable,
        after: inv.quantityAvailable - qty,
        threshold: inv.lowStockThreshold,
      });
    }
    return changes;
  },

  /** Puts stock back (rejected / cancelled orders). */
  async release(tx: Tx, need: Map<string, number>) {
    for (const [ingredientId, qty] of need) {
      await tx.inventory.updateMany({
        where: { ingredientId, trackStock: true },
        data: { quantityAvailable: { increment: qty } },
      });
    }
  },

  /** Alerts staff when an ingredient crosses its low-stock threshold. */
  async alertLowStock(changes: { ingredientId: string; before: number; after: number; threshold: number }[]) {
    const crossed = changes.filter((c) => c.before > c.threshold && c.after <= c.threshold);
    if (!crossed.length) return;
    const names = await prisma.ingredient.findMany({
      where: { id: { in: crossed.map((c) => c.ingredientId) } },
      select: { id: true, name: true },
    });
    for (const c of crossed) {
      const name = names.find((n) => n.id === c.ingredientId)?.name ?? 'An ingredient';
      await notificationService.notifyStaff({
        type: 'LOW_STOCK',
        title: c.after === 0 ? `${name} is sold out` : `Low stock: ${name}`,
        body: `${c.after} portion${c.after === 1 ? '' : 's'} left (threshold ${c.threshold}).`,
        data: { ingredientId: c.ingredientId, quantity: c.after },
      });
    }
  },

  /** Pushes fresh availability for the given ingredients to every client. */
  async broadcast(ingredientIds: string[]) {
    if (!ingredientIds.length) return;
    const rows = await prisma.ingredient.findMany({ where: { id: { in: ingredientIds } }, include: INGREDIENT_INCLUDE });
    for (const r of rows) realtime.inventory({ ingredientId: r.id, canOrder: canOrderIngredient(r), stock: stockOf(r) });
  },
};
