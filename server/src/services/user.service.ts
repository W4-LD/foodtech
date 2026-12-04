import type { Role } from '@foodtech/shared';
import { ACTIVE_ORDER_STATUSES, ROLES } from '@foodtech/shared';
import { AppError } from '../utils/AppError';
import { prisma } from '../utils/prisma';
import { ORDER_INCLUDE, toOrderDTO } from '../utils/serializers';
import { toPublicUser } from '../utils/serializeUser';

export const userService = {
  async findById(id: string) {
    return prisma.user.findUnique({ where: { id } });
  },

  /** Real figures from the database for the admin dashboard. */
  async getAdminOverview() {
    const [grouped, activeSessions, recent] = await Promise.all([
      prisma.user.groupBy({ by: ['role'], _count: { _all: true } }),
      prisma.session.count({ where: { expiresAt: { gt: new Date() } } }),
      prisma.user.findMany({ orderBy: { createdAt: 'desc' }, take: 10 }),
    ]);

    const byRole = Object.fromEntries(ROLES.map((r) => [r, 0])) as Record<Role, number>;
    for (const row of grouped) byRole[row.role] = row._count._all;
    const users = Object.values(byRole).reduce((a, b) => a + b, 0);

    return {
      totals: { users, byRole, activeSessions },
      recentUsers: recent.map(toPublicUser),
    };
  },

  async updateRole(id: string, role: Role) {
    const existing = await prisma.user.findUnique({ where: { id } });
    if (!existing) throw AppError.notFound('User not found');
    const user = await prisma.user.update({ where: { id }, data: { role } });
    return { before: existing.role, user: toPublicUser(user) };
  },

  /** Real figures for the customer dashboard. */
  async getCustomerOverview(userId: string) {
    const [orderCount, savedMealCount, activeOrders] = await Promise.all([
      prisma.order.count({ where: { userId } }),
      prisma.savedMeal.count({ where: { userId } }),
      prisma.order.findMany({
        where: { userId, status: { in: ACTIVE_ORDER_STATUSES } },
        include: ORDER_INCLUDE,
        orderBy: { createdAt: 'desc' },
        take: 5,
      }),
    ]);
    return { orderCount, savedMealCount, activeOrders: activeOrders.map(toOrderDTO) };
  },

  async listUsers(params: { page: number; pageSize: number; role?: Role }) {
    const where = params.role ? { role: params.role } : {};
    const [total, users] = await Promise.all([
      prisma.user.count({ where }),
      prisma.user.findMany({
        where,
        orderBy: { createdAt: 'desc' },
        skip: (params.page - 1) * params.pageSize,
        take: params.pageSize,
      }),
    ]);
    return { total, page: params.page, pageSize: params.pageSize, users: users.map(toPublicUser) };
  },
};
