import type {
  AnalyticsPayload,
  AuditLogDTO,
  CatalogPayload,
  CategoryDTO,
  CategoryInput,
  IngredientDTO,
  IngredientInput,
  InventoryRowDTO,
  KitchenSessionDTO,
  MealDTO,
  MealInput,
  OrderDTO,
  OrderStatus,
  Paginated,
  PublicUser,
  Role,
  SettingsDTO,
} from '@foodtech/shared';
import { apiRequest } from './apiClient';

/** Chef + admin: kitchen board, inventory, camera. */
export const kitchenApi = {
  board: (signal?: AbortSignal) => apiRequest<OrderDTO[]>('/kitchen/orders', { signal }),
  setStatus: (id: string, status: OrderStatus, note?: string) =>
    apiRequest<OrderDTO>(`/kitchen/orders/${id}/status`, { method: 'PATCH', body: { status, note } }),
  inventory: (signal?: AbortSignal) => apiRequest<InventoryRowDTO[]>('/kitchen/inventory', { signal }),
  updateInventory: (
    ingredientId: string,
    body: { quantityAvailable?: number; adjustBy?: number; lowStockThreshold?: number; trackStock?: boolean; isAvailable?: boolean },
  ) => apiRequest<InventoryRowDTO[]>(`/kitchen/inventory/${ingredientId}`, { method: 'PATCH', body }),
  cameraSession: (signal?: AbortSignal) => apiRequest<KitchenSessionDTO | null>('/kitchen/camera/session', { signal }),
  startCamera: (title?: string) => apiRequest<KitchenSessionDTO>('/kitchen/camera/sessions', { method: 'POST', body: { title } }),
  endCamera: (id: string) => apiRequest<KitchenSessionDTO>(`/kitchen/camera/sessions/${id}/end`, { method: 'POST' }),
};

/** Admin only. */
export const adminApi = {
  catalog: (signal?: AbortSignal) => apiRequest<CatalogPayload>('/admin/catalog', { signal }),
  createCategory: (body: CategoryInput) => apiRequest<CategoryDTO>('/admin/categories', { method: 'POST', body }),
  updateCategory: (id: string, body: CategoryInput) => apiRequest<CategoryDTO>(`/admin/categories/${id}`, { method: 'PUT', body }),
  deleteCategory: (id: string) => apiRequest<null>(`/admin/categories/${id}`, { method: 'DELETE' }),
  createIngredient: (body: IngredientInput) => apiRequest<IngredientDTO>('/admin/ingredients', { method: 'POST', body }),
  updateIngredient: (id: string, body: IngredientInput) =>
    apiRequest<IngredientDTO>(`/admin/ingredients/${id}`, { method: 'PUT', body }),
  deleteIngredient: (id: string) => apiRequest<null>(`/admin/ingredients/${id}`, { method: 'DELETE' }),

  meals: (signal?: AbortSignal) => apiRequest<MealDTO[]>('/admin/meals', { signal }),
  createMeal: (body: MealInput) => apiRequest<MealDTO>('/admin/meals', { method: 'POST', body }),
  updateMeal: (id: string, body: MealInput) => apiRequest<MealDTO>(`/admin/meals/${id}`, { method: 'PUT', body }),
  deleteMeal: (id: string) => apiRequest<null>(`/admin/meals/${id}`, { method: 'DELETE' }),

  users: (page: number, role?: Role, signal?: AbortSignal) =>
    apiRequest<{ total: number; page: number; pageSize: number; users: PublicUser[] }>(
      `/admin/users?page=${page}&pageSize=20${role ? `&role=${role}` : ''}`,
      { signal },
    ),
  setRole: (id: string, role: Role) => apiRequest<PublicUser>(`/admin/users/${id}/role`, { method: 'PATCH', body: { role } }),

  orders: (page: number, status?: OrderStatus, signal?: AbortSignal) =>
    apiRequest<Paginated<OrderDTO>>(`/admin/orders?page=${page}&pageSize=20${status ? `&status=${status}` : ''}`, { signal }),
  analytics: (days: number, signal?: AbortSignal) => apiRequest<AnalyticsPayload>(`/admin/analytics?days=${days}`, { signal }),
  audit: (page: number, filter: { action?: string; entityType?: string }, signal?: AbortSignal) => {
    const qs = new URLSearchParams({ page: String(page), pageSize: '25' });
    if (filter.action) qs.set('action', filter.action);
    if (filter.entityType) qs.set('entityType', filter.entityType);
    return apiRequest<Paginated<AuditLogDTO>>(`/admin/audit-logs?${qs}`, { signal });
  },
  settings: (signal?: AbortSignal) => apiRequest<SettingsDTO>('/admin/settings', { signal }),
  updateSettings: (body: SettingsDTO) => apiRequest<SettingsDTO>('/admin/settings', { method: 'PUT', body }),
};
