import { useEffect, useMemo, useState } from 'react';
import { Link, useLocation, useNavigate, useSearchParams } from 'react-router-dom';
import {
  computeMealTotals,
  roleHasAccess,
  validateMealSelection,
  type IngredientDTO,
} from '@foodtech/shared';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { Stepper } from '../components/FormControls';
import { MacroBars, MacroLine } from '../components/Nutrition';
import { PageHeader } from '../components/PageBits';
import { FullPageSpinner } from '../components/Spinner';
import { TextField } from '../components/TextField';
import { useAuth } from '../hooks/useAuth';
import { useCatalog } from '../hooks/useCatalog';
import { useMoney, useShop } from '../hooks/useShop';
import { useToast } from '../hooks/useToast';
import { ApiError } from '../services/apiClient';
import { cartApi, catalogApi, savedMealApi } from '../services/shopService';

const STORAGE_KEY = 'foodtech:builder:v1';
type Selection = Record<string, number>;

interface Draft {
  selection: Selection;
  name: string;
  mealId: string | null;
}

function loadDraft(): Draft | null {
  try {
    const raw = sessionStorage.getItem(STORAGE_KEY);
    return raw ? (JSON.parse(raw) as Draft) : null;
  } catch {
    return null;
  }
}

/**
 * Phase 4 — Custom Meal Builder. Totals and rule checks run in the browser
 * with the same shared functions the server uses, so the numbers shown are
 * exactly what the cart and checkout will charge.
 */
export default function BuilderPage() {
  const { user } = useAuth();
  const { setCart } = useShop();
  const money = useMoney();
  const toast = useToast();
  const navigate = useNavigate();
  const location = useLocation();
  const [params] = useSearchParams();
  const { catalog, error } = useCatalog();

  const initial = useMemo(() => loadDraft(), []);
  const [selection, setSelection] = useState<Selection>(initial?.selection ?? {});
  const [name, setName] = useState(initial?.name ?? '');
  const [mealId, setMealId] = useState<string | null>(initial?.mealId ?? null);
  const [quantity, setQuantity] = useState(1);
  const [notes, setNotes] = useState('');
  const [busy, setBusy] = useState<'cart' | 'save' | null>(null);
  const [serverError, setServerError] = useState<string | null>(null);

  // Start from a menu meal (?meal=) or a saved meal (?saved=).
  useEffect(() => {
    const mealParam = params.get('meal');
    const savedParam = params.get('saved');
    if (mealParam) {
      catalogApi
        .meal(mealParam)
        .then((m) => {
          setSelection(Object.fromEntries(m.ingredients.map((x) => [x.ingredient.id, x.quantity])));
          setName(m.name);
          setMealId(m.id);
        })
        .catch(() => toast.show('That meal is no longer on the menu', 'error'));
    } else if (savedParam && user) {
      savedMealApi
        .list()
        .then((list) => {
          const m = list.find((x) => x.id === savedParam);
          if (!m) return;
          setSelection(Object.fromEntries(m.ingredients.map((x) => [x.ingredientId, x.quantity])));
          setName(m.name);
          setMealId(null);
        })
        .catch(() => undefined);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [params]);

  useEffect(() => {
    try {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify({ selection, name, mealId }));
    } catch {
      // storage unavailable: the draft just won't survive a reload
    }
  }, [selection, name, mealId]);

  const ingredients = useMemo(() => catalog?.categories.flatMap((c) => c.ingredients) ?? [], [catalog]);
  const byId = useMemo(() => new Map(ingredients.map((i) => [i.id, i])), [ingredients]);
  const lines = Object.entries(selection)
    .filter(([id, q]) => q > 0 && byId.has(id))
    .map(([id, q]) => ({ ingredient: byId.get(id)!, quantity: q }));

  const totals = computeMealTotals(lines.map((l) => ({ ...l.ingredient, quantity: l.quantity })));
  const problems = catalog
    ? validateMealSelection(
        lines.map((l) => ({ ingredientId: l.ingredient.id, quantity: l.quantity })),
        catalog.categories,
        ingredients,
      )
    : [];
  const unavailable = lines.filter((l) => !l.ingredient.canOrder || (l.ingredient.stock !== null && l.ingredient.stock < l.quantity * quantity));
  const canShop = !user || roleHasAccess(user.role, ['CUSTOMER']);
  const ready = lines.length > 0 && problems.length === 0 && unavailable.length === 0;

  function setQty(i: IngredientDTO, q: number) {
    setSelection((s) => ({ ...s, [i.id]: Math.max(0, Math.min(q, i.maxQuantity)) }));
    setMealId(null); // once edited, it's a custom meal
    setServerError(null);
  }

  function reset() {
    setSelection({});
    setName('');
    setMealId(null);
    setQuantity(1);
    setNotes('');
  }

  const payload = () => lines.map((l) => ({ ingredientId: l.ingredient.id, quantity: l.quantity }));

  async function addToCart() {
    if (!user) return navigate('/login', { state: { from: location.pathname + location.search } });
    setBusy('cart');
    setServerError(null);
    try {
      const cart = await cartApi.add({
        name: name.trim() || undefined,
        mealId,
        ingredients: payload(),
        quantity,
        notes: notes.trim() || null,
      });
      setCart(cart);
      toast.show('Added to your cart');
      reset();
      sessionStorage.removeItem(STORAGE_KEY);
      navigate('/cart');
    } catch (e) {
      setServerError(e instanceof ApiError ? e.message : 'Could not add to cart');
    } finally {
      setBusy(null);
    }
  }

  async function saveMeal() {
    if (!user) return navigate('/login', { state: { from: '/builder' } });
    const mealName = name.trim() || 'My custom meal';
    setBusy('save');
    try {
      await savedMealApi.create({ name: mealName, ingredients: payload() });
      setName(mealName);
      toast.show(`Saved “${mealName}”`);
    } catch (e) {
      setServerError(e instanceof ApiError ? e.message : 'Could not save');
    } finally {
      setBusy(null);
    }
  }

  if (error) return <Alert tone="error">{error}</Alert>;
  if (!catalog) return <FullPageSpinner label="Loading ingredients…" />;

  return (
    <>
      <PageHeader
        eyebrow="Custom Meal Builder"
        title="Build your meal"
        description="Choose ingredients and portions. Price, calories and macros update as you go."
        actions={
          lines.length > 0 ? (
            <Button variant="ghost" size="sm" onClick={reset}>
              Start over
            </Button>
          ) : undefined
        }
      />

      <div className="grid gap-8 pb-28 lg:grid-cols-[1fr_340px] lg:pb-0">
        <div className="space-y-8">
          {catalog.categories.map((cat) => {
            const chosen = cat.ingredients.filter((i) => (selection[i.id] ?? 0) > 0).length;
            const rule =
              cat.maxSelections === null
                ? cat.minSelections
                  ? `choose at least ${cat.minSelections}`
                  : 'optional'
                : cat.minSelections === cat.maxSelections
                  ? `choose ${cat.minSelections}`
                  : cat.minSelections
                    ? `choose ${cat.minSelections}–${cat.maxSelections}`
                    : `up to ${cat.maxSelections}`;
            return (
              <section key={cat.id} aria-labelledby={`cat-${cat.id}`}>
                <div className="mb-3 flex items-baseline justify-between gap-3">
                  <h2 id={`cat-${cat.id}`} className="text-lg font-semibold text-stone-900">
                    {cat.name}
                    <span className="ml-2 text-xs font-medium text-stone-500">{rule}</span>
                  </h2>
                  <span className="text-xs tabular-nums text-stone-500">
                    {chosen}
                    {cat.maxSelections !== null ? ` / ${cat.maxSelections}` : ''} selected
                  </span>
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                  {cat.ingredients.map((i) => {
                    const q = selection[i.id] ?? 0;
                    const categoryFull = cat.maxSelections !== null && chosen >= cat.maxSelections && q === 0;
                    const soldOut = !i.canOrder;
                    const maxQ = Math.min(i.maxQuantity, i.stock ?? i.maxQuantity);
                    return (
                      <article
                        key={i.id}
                        data-testid={`ingredient-${i.slug}`}
                        className={`flex items-start justify-between gap-3 rounded-2xl bg-white p-4 ring-1 transition ${
                          q > 0 ? 'ring-2 ring-herb-600' : 'ring-stone-200/70'
                        } ${soldOut ? 'opacity-60' : ''}`}
                      >
                        <div className="min-w-0">
                          <h3 className="font-semibold text-stone-900">{i.name}</h3>
                          <p className="text-xs text-stone-500">
                            {i.servingLabel} · <span className="font-semibold text-stone-700">{money(i.priceCents)}</span>
                          </p>
                          <MacroLine n={i} className="mt-1" />
                          {soldOut ? (
                            <p className="mt-1.5 text-xs font-semibold text-tomato-700">Sold out</p>
                          ) : i.stock !== null && i.stock <= 5 ? (
                            <p className="mt-1.5 text-xs font-medium text-amber-700">Only {i.stock} left</p>
                          ) : null}
                        </div>
                        <div className="shrink-0 pt-0.5">
                          {q === 0 ? (
                            <Button
                              size="sm"
                              variant="secondary"
                              onClick={() => setQty(i, 1)}
                              disabled={soldOut || categoryFull}
                              aria-label={`Add ${i.name}`}
                              title={categoryFull ? `You already chose ${cat.maxSelections} from ${cat.name}` : undefined}
                            >
                              Add
                            </Button>
                          ) : (
                            <Stepper size="sm" value={q} max={maxQ} onChange={(v) => setQty(i, v)} label={i.name} />
                          )}
                        </div>
                      </article>
                    );
                  })}
                </div>
              </section>
            );
          })}
        </div>

        {/* Summary */}
        <aside id="summary" className="lg:sticky lg:top-24 lg:self-start" aria-label="Your meal">
          <div className="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200/70">
            <div className="flex items-baseline justify-between">
              <h2 className="font-semibold text-stone-900">Your meal</h2>
              <span className="text-2xl font-bold tabular-nums text-herb-900" data-testid="builder-price">
                {money(totals.priceCents * quantity)}
              </span>
            </div>
            <p className="mt-1 text-sm text-stone-600">
              <span className="text-xl font-bold tabular-nums text-stone-900" data-testid="builder-kcal">
                {totals.calories}
              </span>{' '}
              kcal per meal{quantity > 1 ? ` · ×${quantity}` : ''}
            </p>
            <div className="mt-4">
              <MacroBars n={totals} />
            </div>

            {lines.length > 0 && (
              <ul className="mt-4 divide-y divide-stone-100 border-t border-stone-100 text-sm">
                {lines.map((l) => (
                  <li key={l.ingredient.id} className="flex justify-between gap-2 py-1.5">
                    <span className="truncate">
                      {l.quantity > 1 && <span className="font-semibold">{l.quantity}× </span>}
                      {l.ingredient.name}
                    </span>
                    <span className="tabular-nums text-stone-600">{money(l.ingredient.priceCents * l.quantity)}</span>
                  </li>
                ))}
              </ul>
            )}

            {problems.length > 0 && lines.length > 0 && (
              <ul className="mt-4 space-y-1 rounded-xl bg-cream-100 p-3 text-xs text-stone-700" data-testid="builder-problems">
                {problems.map((p) => (
                  <li key={p}>• {p}</li>
                ))}
              </ul>
            )}
            {unavailable.length > 0 && (
              <div className="mt-3">
                <Alert tone="error">Not enough stock: {unavailable.map((u) => u.ingredient.name).join(', ')}</Alert>
              </div>
            )}
            {serverError && (
              <div className="mt-3">
                <Alert tone="error">{serverError}</Alert>
              </div>
            )}

            {canShop ? (
              <div className="mt-5 space-y-3 border-t border-stone-100 pt-4">
                <TextField label="Name (optional)" value={name} onChange={(e) => setName(e.target.value)} placeholder="Custom meal" maxLength={100} />
                <TextField label="Notes for the kitchen" value={notes} onChange={(e) => setNotes(e.target.value)} placeholder="e.g. sauce on the side" maxLength={300} />
                <div className="flex items-center justify-between">
                  <span className="text-sm font-medium text-stone-700">Quantity</span>
                  <Stepper value={quantity} min={1} max={20} onChange={setQuantity} label="meal" />
                </div>
                <Button fullWidth size="lg" disabled={!ready} loading={busy === 'cart'} onClick={addToCart} data-testid="add-to-cart">
                  {user ? 'Add to cart' : 'Log in to order'}
                </Button>
                {user && (
                  <Button fullWidth variant="secondary" disabled={lines.length === 0 || problems.length > 0} loading={busy === 'save'} onClick={saveMeal}>
                    Save this meal
                  </Button>
                )}
              </div>
            ) : (
              <p className="mt-5 border-t border-stone-100 pt-4 text-xs text-stone-500">
                Ordering is for customer accounts. Staff can use the builder to preview meals.
              </p>
            )}
          </div>
          <p className="mt-3 text-center text-xs text-stone-500">
            Nutrition values are estimates per portion. <Link to="/menu" className="font-medium text-herb-700">Browse the menu</Link>
          </p>
        </aside>
      </div>

      {/* Mobile summary bar */}
      <div className="fixed inset-x-0 bottom-0 z-20 border-t border-stone-200 bg-white/95 px-4 py-3 backdrop-blur lg:hidden">
        <div className="mx-auto flex max-w-6xl items-center justify-between gap-3">
          <div className="leading-tight">
            <p className="text-lg font-bold tabular-nums text-herb-900">{money(totals.priceCents * quantity)}</p>
            <p className="text-xs tabular-nums text-stone-600">
              {totals.calories} kcal · P {totals.protein}g · C {totals.carbs}g · F {totals.fat}g
            </p>
          </div>
          <Button size="md" onClick={() => document.getElementById('summary')?.scrollIntoView({ behavior: 'smooth' })}>
            Review
          </Button>
        </div>
      </div>
    </>
  );
}
