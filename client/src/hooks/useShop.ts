import { useContext } from 'react';
import { formatMoney } from '@foodtech/shared';
import { ShopContext, type ShopValue } from '../context/ShopContext';

export function useShop(): ShopValue {
  const ctx = useContext(ShopContext);
  if (!ctx) throw new Error('useShop must be used inside <ShopProvider>');
  return ctx;
}

/** Formats cents in the restaurant's currency. */
export function useMoney() {
  const { settings } = useShop();
  const currency = settings?.currency ?? 'MAD';
  return (cents: number, override?: string) => formatMoney(cents, override ?? currency);
}
