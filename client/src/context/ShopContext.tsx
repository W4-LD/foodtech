import { createContext, useCallback, useEffect, useMemo, useState, type ReactNode } from 'react';
import { roleHasAccess, type CartDTO, type NotificationDTO, type SettingsDTO } from '@foodtech/shared';
import { useAuth } from '../hooks/useAuth';
import { useSocketEvent } from '../hooks/useRealtime';
import { useToast } from '../hooks/useToast';
import { cartApi, catalogApi, notificationApi } from '../services/shopService';

export interface ShopValue {
  /** Restaurant settings (currency, tax, open/closed). */
  settings: SettingsDTO | null;
  /** The customer's cart (null for chefs / signed-out users). */
  cart: CartDTO | null;
  setCart: (c: CartDTO) => void;
  refreshCart: () => Promise<void>;
  notifications: NotificationDTO[];
  unreadCount: number;
  markRead: (id: string) => Promise<void>;
  markAllRead: () => Promise<void>;
}

export const ShopContext = createContext<ShopValue | null>(null);

/** Shared state behind the header badges: cart count and notifications. */
export function ShopProvider({ children }: { children: ReactNode }) {
  const { user } = useAuth();
  const toast = useToast();
  const [settings, setSettings] = useState<SettingsDTO | null>(null);
  const [cart, setCart] = useState<CartDTO | null>(null);
  const [notifications, setNotifications] = useState<NotificationDTO[]>([]);
  const [unreadCount, setUnread] = useState(0);
  const canShop = Boolean(user && roleHasAccess(user.role, ['CUSTOMER']));

  useEffect(() => {
    catalogApi.settings().then(setSettings).catch(() => undefined);
  }, []);

  const refreshCart = useCallback(async () => {
    if (!canShop) return setCart(null);
    try {
      setCart(await cartApi.get());
    } catch {
      setCart(null);
    }
  }, [canShop]);

  useEffect(() => {
    void refreshCart();
  }, [refreshCart, user?.id]);

  useEffect(() => {
    if (!user) {
      setNotifications([]);
      setUnread(0);
      return;
    }
    notificationApi
      .list()
      .then((r) => {
        setNotifications(r.items);
        setUnread(r.unreadCount);
      })
      .catch(() => undefined);
  }, [user?.id, user]);

  useSocketEvent('notification:new', (n) => {
    setNotifications((list) => [n, ...list].slice(0, 30));
    setUnread((c) => c + 1);
    toast.show(n.title, n.type === 'LOW_STOCK' ? 'error' : 'info');
  });

  // Stock changes can affect what's in the cart.
  useSocketEvent('inventory:updated', () => {
    if (canShop && cart?.items.length) void refreshCart();
  });

  const apply = (r: { items: NotificationDTO[]; unreadCount: number }) => {
    setNotifications(r.items);
    setUnread(r.unreadCount);
  };
  const markRead = useCallback(async (id: string) => apply(await notificationApi.read(id)), []);
  const markAllRead = useCallback(async () => apply(await notificationApi.readAll()), []);

  const value = useMemo(
    () => ({ settings, cart, setCart, refreshCart, notifications, unreadCount, markRead, markAllRead }),
    [settings, cart, refreshCart, notifications, unreadCount, markRead, markAllRead],
  );
  return <ShopContext.Provider value={value}>{children}</ShopContext.Provider>;
}
