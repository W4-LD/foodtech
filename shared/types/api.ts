import type { PublicUser } from './auth';
import type { OrderDTO } from './orders';
import type { Role } from './roles';

/**
 * Every API response uses one of these two shapes.
 */
export interface ApiSuccess<T> {
  success: true;
  data: T;
  message?: string;
}

export interface ApiFieldError {
  field: string;
  message: string;
}

export interface ApiFailure {
  success: false;
  message: string;
  errors?: ApiFieldError[];
}

export type ApiResponse<T> = ApiSuccess<T> | ApiFailure;

// ---- Endpoint payloads -------------------------------------------------

export interface AuthUserPayload {
  user: PublicUser;
}

export interface CustomerDashboardPayload {
  user: PublicUser;
  memberSince: string;
  orderCount: number;
  savedMealCount: number;
  activeOrders: OrderDTO[];
}

export interface KitchenDashboardPayload {
  user: PublicUser;
  serverTime: string;
}

export interface AdminDashboardPayload {
  user: PublicUser;
  totals: {
    users: number;
    byRole: Record<Role, number>;
    activeSessions: number;
  };
  recentUsers: PublicUser[];
}
