import type {
  AddCartItemInput,
  CartDTO,
  CatalogPayload,
  MealDTO,
  OrderDTO,
  Paginated,
  QuotePayload,
  ReorderPayload,
  SavedMealDTO,
  SavedMealInput,
  SettingsDTO,
  CameraTokenPayload,
  CameraViewPayload,
  NotificationListPayload,
} from '@foodtech/shared';
import { apiRequest } from './apiClient';

type Line = { ingredientId: string; quantity: number };

/** Menu, builder, cart, orders, saved meals, notifications, camera. */
export const catalogApi = {
  catalog: (signal?: AbortSignal) => apiRequest<CatalogPayload>('/catalog', { signal }),
  meals: (signal?: AbortSignal) => apiRequest<MealDTO[]>('/meals', { signal }),
  meal: (id: string, signal?: AbortSignal) => apiRequest<MealDTO>(`/meals/${id}`, { signal }),
  quote: (ingredients: Line[]) => apiRequest<QuotePayload>('/builder/quote', { method: 'POST', body: { ingredients } }),
  settings: (signal?: AbortSignal) => apiRequest<SettingsDTO>('/settings', { signal }),
};

export const cartApi = {
  get: (signal?: AbortSignal) => apiRequest<CartDTO>('/cart', { signal }),
  add: (item: AddCartItemInput) => apiRequest<CartDTO>('/cart/items', { method: 'POST', body: item }),
  update: (id: string, body: { quantity?: number; notes?: string | null }) =>
    apiRequest<CartDTO>(`/cart/items/${id}`, { method: 'PATCH', body }),
  remove: (id: string) => apiRequest<CartDTO>(`/cart/items/${id}`, { method: 'DELETE' }),
  clear: () => apiRequest<CartDTO>('/cart', { method: 'DELETE' }),
};

export const orderApi = {
  checkout: (notes: string | null) => apiRequest<OrderDTO>('/orders', { method: 'POST', body: { notes } }),
  list: (page = 1, pageSize = 10, signal?: AbortSignal) =>
    apiRequest<Paginated<OrderDTO>>(`/orders?page=${page}&pageSize=${pageSize}`, { signal }),
  get: (id: string, signal?: AbortSignal) => apiRequest<OrderDTO>(`/orders/${id}`, { signal }),
  cancel: (id: string) => apiRequest<OrderDTO>(`/orders/${id}/cancel`, { method: 'POST' }),
  reorder: (id: string) => apiRequest<ReorderPayload>(`/orders/${id}/reorder`, { method: 'POST' }),
  cameraToken: (orderId: string) =>
    apiRequest<CameraTokenPayload>('/camera/tokens', { method: 'POST', body: { orderId } }),
  cameraView: (token: string, signal?: AbortSignal) =>
    apiRequest<CameraViewPayload>('/camera/view', { signal, headers: { 'X-Camera-Token': token } }),
};

export const savedMealApi = {
  list: (signal?: AbortSignal) => apiRequest<SavedMealDTO[]>('/saved-meals', { signal }),
  create: (input: SavedMealInput) => apiRequest<SavedMealDTO>('/saved-meals', { method: 'POST', body: input }),
  remove: (id: string) => apiRequest<null>(`/saved-meals/${id}`, { method: 'DELETE' }),
  addToCart: (id: string, quantity = 1) =>
    apiRequest<CartDTO>(`/saved-meals/${id}/add-to-cart`, { method: 'POST', body: { quantity } }),
};

export const notificationApi = {
  list: (signal?: AbortSignal) => apiRequest<NotificationListPayload>('/notifications', { signal }),
  read: (id: string) => apiRequest<NotificationListPayload>(`/notifications/${id}/read`, { method: 'POST' }),
  readAll: () => apiRequest<NotificationListPayload>('/notifications/read-all', { method: 'POST' }),
};
