import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { roleHasAccess, type MealDTO } from '@foodtech/shared';
import { Alert } from '../components/Alert';
import { Button, buttonClasses } from '../components/Button';
import { MacroLine } from '../components/Nutrition';
import { EmptyState, PageHeader } from '../components/PageBits';
import { FullPageSpinner } from '../components/Spinner';
import { useApiQuery } from '../hooks/useApiQuery';
import { useAuth } from '../hooks/useAuth';
import { useSocketEvent } from '../hooks/useRealtime';
import { useMoney, useShop } from '../hooks/useShop';
import { useToast } from '../hooks/useToast';
import { ApiError } from '../services/apiClient';
import { cartApi, catalogApi } from '../services/shopService';

/** Phase 3 — predefined meals. Each can be ordered as-is or customized. */
export default function MenuPage() {
  const { data, error, loading, reload } = useApiQuery(catalogApi.meals);
  useSocketEvent('inventory:updated', () => reload());

  if (loading && !data) return <FullPageSpinner label="Loading the menu…" />;
  if (error || !data) return <Alert tone="error">{error?.message ?? 'Could not load the menu.'}</Alert>;

  return (
    <>
      <PageHeader
        eyebrow="Menu"
        title="Chef’s meals"
        description="Order a signature meal as it is, or open it in the builder and make it yours."
        actions={
          <Link to="/builder" className={buttonClasses('primary', 'md')}>
            Build from scratch
          </Link>
        }
      />
      {data.length === 0 ? (
        <EmptyState title="The menu is empty" body="Meals added by the kitchen will appear here." />
      ) : (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {data.map((m) => (
            <MealCard key={m.id} meal={m} />
          ))}
        </div>
      )}
    </>
  );
}

function MealCard({ meal }: { meal: MealDTO }) {
  const { user } = useAuth();
  const { setCart } = useShop();
  const money = useMoney();
  const toast = useToast();
  const navigate = useNavigate();
  const [busy, setBusy] = useState(false);
  const canShop = !user || roleHasAccess(user.role, ['CUSTOMER']);

  async function quickAdd() {
    if (!user) return navigate('/login', { state: { from: '/menu' } });
    setBusy(true);
    try {
      setCart(
        await cartApi.add({
          mealId: meal.id,
          ingredients: meal.ingredients.map((x) => ({ ingredientId: x.ingredient.id, quantity: x.quantity })),
        }),
      );
      toast.show(`${meal.name} added to your cart`);
    } catch (e) {
      toast.show(e instanceof ApiError ? e.message : 'Could not add to cart', 'error');
    } finally {
      setBusy(false);
    }
  }

  return (
    <article className="flex flex-col rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200/70" data-testid="meal-card">
      {meal.imageUrl ? (
        <img src={meal.imageUrl} alt="" className="mb-4 aspect-[16/9] w-full rounded-xl object-cover" loading="lazy" />
      ) : (
        <div className="mb-4 grid aspect-[16/9] place-items-center rounded-xl bg-gradient-to-br from-herb-50 to-cream-100" aria-hidden="true">
          <span className="text-4xl">🥗</span>
        </div>
      )}
      <div className="flex items-start justify-between gap-3">
        <h2 className="font-semibold text-stone-900">{meal.name}</h2>
        <span className="font-bold tabular-nums text-herb-900">{money(meal.totals.priceCents)}</span>
      </div>
      {meal.isFeatured && <span className="mt-1 w-fit rounded-full bg-tomato-50 px-2 py-0.5 text-[11px] font-semibold text-tomato-700">Chef’s pick</span>}
      {meal.description && <p className="mt-2 text-sm text-stone-600">{meal.description}</p>}
      <MacroLine n={meal.totals} className="mt-3" />
      <p className="mt-2 text-xs text-stone-500">{meal.ingredients.map((x) => (x.quantity > 1 ? `${x.quantity}× ${x.ingredient.name}` : x.ingredient.name)).join(' · ')}</p>
      <div className="mt-auto flex gap-2 pt-4">
        {canShop && (
          <Button size="sm" onClick={quickAdd} loading={busy} disabled={!meal.canOrder} className="flex-1">
            {meal.canOrder ? 'Add to cart' : 'Unavailable'}
          </Button>
        )}
        <Link to={`/builder?meal=${meal.id}`} className={buttonClasses('secondary', 'sm', 'flex-1')}>
          Customize
        </Link>
      </div>
    </article>
  );
}
