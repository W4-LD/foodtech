import { ORDER_STATUSES, REVENUE_ORDER_STATUSES, type AnalyticsPayload, type OrderStatus } from '@foodtech/shared';
import { prisma } from '../utils/prisma';
import { settingsService } from './settings.service';

const DAY = 24 * 60 * 60 * 1000;

/** UTC midnight `days - 1` days ago, so the range includes today. */
function rangeStart(days: number): Date {
  const now = new Date();
  const today = Date.UTC(now.getUTCFullYear(), now.getUTCMonth(), now.getUTCDate());
  return new Date(today - (days - 1) * DAY);
}

export const analyticsService = {
  async overview(days: number): Promise<AnalyticsPayload> {
    const since = rangeStart(days);
    const revenueWhere = { createdAt: { gte: since }, status: { in: REVENUE_ORDER_STATUSES } };

    const [settings, revenue, byStatus, newCustomers, daily, popularMeals, popularIngredients, customVsMenu] =
      await Promise.all([
        settingsService.get(),
        prisma.order.aggregate({ where: revenueWhere, _sum: { totalCents: true }, _count: { _all: true } }),
        prisma.order.groupBy({ by: ['status'], where: { createdAt: { gte: since } }, _count: { _all: true } }),
        prisma.user.count({ where: { role: 'CUSTOMER', createdAt: { gte: since } } }),
        // Parameterized raw SQL (tagged template) for per-day buckets.
        prisma.$queryRaw<{ day: Date; orders: bigint; revenue: bigint | null }[]>`
          SELECT date_trunc('day', created_at AT TIME ZONE 'UTC') AS day,
                 COUNT(*) AS orders,
                 SUM(total_cents) AS revenue
          FROM orders
          WHERE created_at >= ${since}
            AND status::text <> ALL (${['CANCELLED', 'REJECTED']}::text[])
          GROUP BY 1 ORDER BY 1`,
        prisma.orderItem.groupBy({
          by: ['mealId', 'name'],
          where: { mealId: { not: null }, order: revenueWhere },
          _sum: { quantity: true, lineTotalCents: true },
          orderBy: { _sum: { quantity: 'desc' } },
          take: 5,
        }),
        prisma.$queryRaw<{ ingredient_id: string | null; name: string; portions: bigint }[]>`
          SELECT oii.ingredient_id, oii.name, SUM(oii.quantity * oi.quantity) AS portions
          FROM order_item_ingredients oii
          JOIN order_items oi ON oi.id = oii.order_item_id
          JOIN orders o ON o.id = oi.order_id
          WHERE o.created_at >= ${since}
            AND o.status::text <> ALL (${['CANCELLED', 'REJECTED']}::text[])
          GROUP BY oii.ingredient_id, oii.name
          ORDER BY portions DESC
          LIMIT 8`,
        prisma.$queryRaw<{ custom: bigint | null; menu: bigint | null }[]>`
          SELECT SUM(CASE WHEN oi.meal_id IS NULL THEN oi.quantity ELSE 0 END) AS custom,
                 SUM(CASE WHEN oi.meal_id IS NOT NULL THEN oi.quantity ELSE 0 END) AS menu
          FROM order_items oi JOIN orders o ON o.id = oi.order_id
          WHERE o.created_at >= ${since}
            AND o.status::text <> ALL (${['CANCELLED', 'REJECTED']}::text[])`,
      ]);

    const ordersByStatus = Object.fromEntries(ORDER_STATUSES.map((s) => [s, 0])) as Record<OrderStatus, number>;
    for (const row of byStatus) ordersByStatus[row.status] = row._count._all;

    // Fill every day in the range, including days without orders.
    const byDay = new Map(daily.map((d) => [d.day.toISOString().slice(0, 10), d]));
    const series = Array.from({ length: days }, (_, i) => {
      const date = new Date(since.getTime() + i * DAY).toISOString().slice(0, 10);
      const hit = byDay.get(date);
      return { date, orders: Number(hit?.orders ?? 0), revenueCents: Number(hit?.revenue ?? 0) };
    });

    const revenueCents = revenue._sum.totalCents ?? 0;
    const orderCount = revenue._count._all;
    return {
      rangeDays: days,
      currency: settings.currency,
      revenueCents,
      orderCount,
      averageOrderCents: orderCount ? Math.round(revenueCents / orderCount) : 0,
      newCustomers,
      ordersByStatus,
      daily: series,
      popularMeals: popularMeals.map((m) => ({
        mealId: m.mealId!,
        name: m.name,
        quantity: m._sum.quantity ?? 0,
        revenueCents: m._sum.lineTotalCents ?? 0,
      })),
      popularIngredients: popularIngredients.map((r) => ({
        ingredientId: r.ingredient_id,
        name: r.name,
        portions: Number(r.portions),
      })),
      customVsMenu: { custom: Number(customVsMenu[0]?.custom ?? 0), menu: Number(customVsMenu[0]?.menu ?? 0) },
    };
  },
};
