import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { Alert } from '../components/Alert';
import { Button, buttonClasses } from '../components/Button';
import { Stepper, TextAreaField } from '../components/FormControls';
import { MacroLine } from '../components/Nutrition';
import { EmptyState, PageHeader } from '../components/PageBits';
import { FullPageSpinner } from '../components/Spinner';
import { useMoney, useShop } from '../hooks/useShop';
import { useToast } from '../hooks/useToast';
import { ApiError } from '../services/apiClient';
import { cartApi, orderApi } from '../services/shopService';

/** Phase 5 — cart & checkout. Prices always come from the server. */
export default function CartPage() {
  const { cart, setCart, refreshCart } = useShop();
  const money = useMoney();
  const toast = useToast();
  const navigate = useNavigate();
  const [notes, setNotes] = useState('');
  const [busy, setBusy] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    void refreshCart();
  }, [refreshCart]);

  async function run(key: string, fn: () => Promise<void>) {
    setBusy(key);
    setError(null);
    try {
      await fn();
    } catch (e) {
      setError(e instanceof ApiError ? e.message : 'Something went wrong');
      void refreshCart();
    } finally {
      setBusy(null);
    }
  }

  const checkout = () =>
    run('checkout', async () => {
      const order = await orderApi.checkout(notes.trim() || null);
      await refreshCart();
      toast.show(`Order #${order.orderNumber} placed!`);
      navigate(`/orders/${order.id}`);
    });

  if (!cart) return <FullPageSpinner label="Loading your cart…" />;

  if (cart.items.length === 0) {
    return (
      <>
        <PageHeader eyebrow="Cart" title="Your cart" />
        <EmptyState
          title="Your cart is empty"
          body="Build a meal ingredient by ingredient, or pick one from the menu."
          action={
            <div className="flex gap-2">
              <Link to="/builder" className={buttonClasses('primary', 'md')}>
                Build a meal
              </Link>
              <Link to="/menu" className={buttonClasses('secondary', 'md')}>
                See the menu
              </Link>
            </div>
          }
        />
      </>
    );
  }

  return (
    <>
      <PageHeader eyebrow="Cart" title="Your cart" description={`${cart.itemCount} item${cart.itemCount === 1 ? '' : 's'}`} />
      <div className="grid gap-6 lg:grid-cols-[1fr_340px]">
        <ul className="space-y-3">
          {cart.items.map((item) => (
            <li key={item.id} className="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70 sm:p-5" data-testid="cart-item">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0">
                  <h2 className="font-semibold text-stone-900">{item.name}</h2>
                  <p className="mt-0.5 text-xs text-stone-500">
                    {item.ingredients.map((x) => (
                      <span key={x.ingredientId} className={x.canOrder ? '' : 'font-semibold text-tomato-700 line-through'}>
                        {x.quantity > 1 ? `${x.quantity}× ` : ''}
                        {x.name}
                        {' · '}
                      </span>
                    ))}
                  </p>
                  <MacroLine n={item.unit} className="mt-1" />
                  {item.notes && <p className="mt-1 text-xs italic text-stone-600">“{item.notes}”</p>}
                </div>
                <div className="text-right">
                  <p className="font-bold tabular-nums text-herb-900">{money(item.line.priceCents)}</p>
                  {item.quantity > 1 && <p className="text-xs tabular-nums text-stone-500">{money(item.unit.priceCents)} each</p>}
                </div>
              </div>
              {item.issues.length > 0 && (
                <div className="mt-3">
                  <Alert tone="error">{item.issues.join(' ')}</Alert>
                </div>
              )}
              <div className="mt-3 flex items-center justify-between border-t border-stone-100 pt-3">
                <Stepper
                  size="sm"
                  value={item.quantity}
                  min={1}
                  max={20}
                  label={item.name}
                  disabled={busy !== null}
                  onChange={(q) => run(`q-${item.id}`, async () => setCart(await cartApi.update(item.id, { quantity: q })))}
                />
                <div className="flex gap-1">
                  {!item.mealId && (
                    <Link to="/builder" className={buttonClasses('ghost', 'sm')} title="Build a new version in the builder">
                      Build another
                    </Link>
                  )}
                  <Button
                    variant="ghost"
                    size="sm"
                    loading={busy === `rm-${item.id}`}
                    onClick={() => run(`rm-${item.id}`, async () => setCart(await cartApi.remove(item.id)))}
                  >
                    Remove
                  </Button>
                </div>
              </div>
            </li>
          ))}
        </ul>

        <aside className="lg:sticky lg:top-24 lg:self-start">
          <div className="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200/70">
            <h2 className="font-semibold">Order summary</h2>
            <dl className="mt-4 space-y-2 text-sm">
              <div className="flex justify-between">
                <dt className="text-stone-600">Subtotal</dt>
                <dd className="tabular-nums">{money(cart.subtotalCents)}</dd>
              </div>
              <div className="flex justify-between">
                <dt className="text-stone-600">Tax ({cart.taxRateBps / 100}%)</dt>
                <dd className="tabular-nums">{money(cart.taxCents)}</dd>
              </div>
              <div className="flex justify-between border-t border-stone-100 pt-2 text-base font-bold">
                <dt>Total</dt>
                <dd className="tabular-nums text-herb-900" data-testid="cart-total">
                  {money(cart.totalCents)}
                </dd>
              </div>
            </dl>
            <MacroLine n={cart.nutrition} className="mt-3" />
            <div className="mt-4">
              <TextAreaField label="Notes for the order" value={notes} onChange={(e) => setNotes(e.target.value)} maxLength={500} placeholder="Pickup time, allergies…" />
            </div>
            {cart.blockers.map((b) => (
              <div key={b} className="mt-3">
                <Alert tone="error">{b}</Alert>
              </div>
            ))}
            {error && (
              <div className="mt-3">
                <Alert tone="error">{error}</Alert>
              </div>
            )}
            <Button fullWidth size="lg" className="mt-4" disabled={!cart.canCheckout} loading={busy === 'checkout'} onClick={checkout} data-testid="checkout">
              Place order · {money(cart.totalCents)}
            </Button>
            <p className="mt-2 text-center text-xs text-stone-500">Payment: pay when you pick up your order.</p>
            <Button
              fullWidth
              variant="ghost"
              size="sm"
              className="mt-2"
              onClick={() => run('clear', async () => setCart(await cartApi.clear()))}
            >
              Empty cart
            </Button>
          </div>
        </aside>
      </div>
    </>
  );
}
