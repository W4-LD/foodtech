import { useCallback, useEffect, useState } from 'react';
import type { CatalogPayload } from '@foodtech/shared';
import { catalogApi } from '../services/shopService';
import { useSocketEvent } from './useRealtime';

/** Public catalog with live availability updates (Phase 9 + 7). */
export function useCatalog() {
  const [catalog, setCatalog] = useState<CatalogPayload | null>(null);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    try {
      setCatalog(await catalogApi.catalog());
      setError(null);
    } catch (e) {
      setError((e as Error).message);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  useSocketEvent('inventory:updated', (change) => {
    setCatalog((c) =>
      c && {
        ...c,
        categories: c.categories.map((cat) => ({
          ...cat,
          ingredients: cat.ingredients.map((i) =>
            i.id === change.ingredientId ? { ...i, canOrder: change.canOrder, stock: change.stock } : i,
          ),
        })),
      },
    );
  });

  return { catalog, error, reload: load };
}
