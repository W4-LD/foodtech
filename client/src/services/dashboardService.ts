import type {
  AdminDashboardPayload,
  CustomerDashboardPayload,
  KitchenDashboardPayload,
} from '../types';
import { apiRequest } from './apiClient';

export const dashboardService = {
  customer: (signal?: AbortSignal) =>
    apiRequest<CustomerDashboardPayload>('/customer/dashboard', { signal }),
  kitchen: (signal?: AbortSignal) =>
    apiRequest<KitchenDashboardPayload>('/kitchen/dashboard', { signal }),
  admin: (signal?: AbortSignal) => apiRequest<AdminDashboardPayload>('/admin/dashboard', { signal }),
};
