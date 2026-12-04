import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Alert } from '../components/Alert';
import { Button, buttonClasses } from '../components/Button';
import { MacroLine } from '../components/Nutrition';
import { EmptyState, PageHeader } from '../components/PageBits';
import { FullPageSpinner } from '../components/Spinner';
import { useApiQuery } from '../hooks/useApiQuery';
import { useMoney, useShop } from '../hooks/useShop';
import { useToast } from '../hooks/useToast';
import { ApiError } from '../services/apiClient';
import { savedMealApi } from '../services/shopService';

/** Phase 8 — saved custom meals. */
export default function SavedMealsPage() {
  const { data, error, loading, reload } = useApiQuery(savedMealApi.list);
  const { setCart } = useShop();
  const money = useMoney();
  const toast = useToast();
  const [busy, setBusy] = useState<string | null>(null);

  async function act(key: string, fn: () => Promise<void>) {
    setBusy(key);
    try {
      await fn();
    } catch (e) {
      toast.show(e instanceof ApiError ? e.message : 'Something went wrong', 'error');
    } finally {
      setBusy(null);
    }
  }

  if (loading && !data) return <FullPageSpinner />;
  if (error || !data) return <Alert tone="error">{error?.message ?? 'Could not load saved meals'}</Alert>;

  return (
    <>
      <PageHeader eyebrow="Saved meals" title="Your favourites" description="Meals you saved from the builder. Reorder them in one tap." />
      {data.length === 0 ? (
        <EmptyState
          title="No saved meals yet"
          body="In the builder, use “Save this meal” to keep a recipe for later."
          action={
            <Link to="/builder" className={buttonClasses('primary', 'md')}>
              Open the builder
            </Link>
          }
        />
      ) : (
        <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {data.map((m) => (
            <li key={m.id} className="flex flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200/70" data-testid="saved-meal">
              <div className="flex items-start justify-between gap-2">
                <h2 className="font-semibold">{m.name}</h2>
                <span className="font-bold tabular-nums text-herb-900">{money(m.totals.priceCents)}</span>
              </div>
              <p className="mt-1 text-xs text-stone-500">
                {m.ingredients.map((x) => (
                  <span key={x.ingredientId} className={x.canOrder ? '' : 'font-semibold text-tomato-700'}>
                    {x.quantity > 1 ? `${x.quantity}× ` : ''}
                    {x.name}
                    {x.canOrder ? '' : ' (unavailable)'} ·{' '}
                  </span>
                ))}
              </p>
              <MacroLine n={m.totals} className="mt-2" />
              <div className="mt-auto flex flex-wrap gap-2 pt-4">
                <Button
                  size="sm"
                  disabled={!m.canOrder}
                  loading={busy === `cart-${m.id}`}
                  onClick={() =>
                    act(`cart-${m.id}`, async () => {
                      setCart(await savedMealApi.addToCart(m.id));
                      toast.show(`${m.name} added to your cart`);
                    })
                  }
                >
                  Add to cart
                </Button>
                <Link to={`/builder?saved=${m.id}`} className={buttonClasses('secondary', 'sm')}>
                  Edit
                </Link>
                <Button
                  size="sm"
                  variant="ghost"
                  loading={busy === `del-${m.id}`}
                  onClick={() =>
                    act(`del-${m.id}`, async () => {
                      await savedMealApi.remove(m.id);
                      reload();
                    })
                  }
                >
                  Delete
                </Button>
              </div>
            </li>
          ))}
        </ul>
      )}
    </>
  );
}
