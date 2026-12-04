import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { CAMERA_ELIGIBLE_STATUSES, CUSTOMER_CANCELLABLE, type OrderDTO } from '@foodtech/shared';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { MacroLine } from '../components/Nutrition';
import { OrderProgress, OrderStatusBadge } from '../components/OrderStatus';
import { PageHeader } from '../components/PageBits';
import { FullPageSpinner } from '../components/Spinner';
import { useSocketEvent } from '../hooks/useRealtime';
import { useMoney, useShop } from '../hooks/useShop';
import { useToast } from '../hooks/useToast';
import { ApiError } from '../services/apiClient';
import { orderApi } from '../services/shopService';
import { formatDateTime } from '../utils/format';

/** Live order tracking (Phases 6–8, 10). */
export default function OrderDetailPage() {
  const { id = '' } = useParams();
  const [order, setOrder] = useState<OrderDTO | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState<string | null>(null);
  const { setCart } = useShop();
  const money = useMoney();
  const toast = useToast();
  const navigate = useNavigate();

  useEffect(() => {
    const ctl = new AbortController();
    orderApi
      .get(id, ctl.signal)
      .then(setOrder)
      .catch((e: Error) => e.name !== 'AbortError' && setError(e.message));
    return () => ctl.abort();
  }, [id]);

  // Status changes arrive live from the kitchen.
  useSocketEvent('order:updated', (o) => {
    if (o.id === id) setOrder(o);
  });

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

  if (error) return <Alert tone="error">{error}</Alert>;
  if (!order) return <FullPageSpinner />;

  const canCancel = CUSTOMER_CANCELLABLE.includes(order.status);
  const canWatch = CAMERA_ELIGIBLE_STATUSES.includes(order.status);

  return (
    <>
      <PageHeader
        eyebrow={formatDateTime(order.createdAt)}
        title={`Order #${order.orderNumber}`}
        actions={<OrderStatusBadge status={order.status} />}
      />

      <Card className="mb-6">
        <OrderProgress order={order} />
        {order.status === 'READY' && (
          <div className="mt-4">
            <Alert tone="success">Your order is ready — pick it up at the counter. Payment on pickup.</Alert>
          </div>
        )}
        <div className="mt-4 flex flex-wrap gap-2">
          {canWatch && (
            <Button
              loading={busy === 'cam'}
              data-testid="watch-kitchen"
              onClick={() =>
                act('cam', async () => {
                  const { token } = await orderApi.cameraToken(order.id);
                  // The token goes in the URL fragment, which browsers never send to servers.
                  navigate(`/camera#${token}`);
                })
              }
            >
              Watch the kitchen live
            </Button>
          )}
          {canCancel && (
            <Button
              variant="secondary"
              loading={busy === 'cancel'}
              onClick={() => act('cancel', async () => setOrder(await orderApi.cancel(order.id)))}
            >
              Cancel order
            </Button>
          )}
          <Button
            variant="secondary"
            loading={busy === 'reorder'}
            onClick={() =>
              act('reorder', async () => {
                const r = await orderApi.reorder(order.id);
                setCart(r.cart);
                if (r.skipped.length) toast.show(`Some items were skipped: ${r.skipped.join('; ')}`, 'error');
                if (r.added) navigate('/cart');
              })
            }
          >
            Order again
          </Button>
        </div>
      </Card>

      <div className="grid gap-6 lg:grid-cols-[1fr_320px]">
        <Card title="Items">
          <ul className="divide-y divide-stone-100">
            {order.items.map((it) => (
              <li key={it.id} className="py-3 first:pt-0 last:pb-0">
                <div className="flex justify-between gap-3">
                  <p className="font-medium">
                    {it.quantity}× {it.name}
                  </p>
                  <p className="tabular-nums">{money(it.lineTotalCents, order.currency)}</p>
                </div>
                <p className="text-xs text-stone-500">{it.ingredients.map((x) => (x.quantity > 1 ? `${x.quantity}× ${x.name}` : x.name)).join(' · ')}</p>
                <MacroLine n={it} className="mt-0.5" />
                {it.notes && <p className="mt-1 text-xs italic text-stone-600">“{it.notes}”</p>}
              </li>
            ))}
          </ul>
        </Card>
        <div className="space-y-6">
          <Card title="Total">
            <dl className="space-y-1.5 text-sm">
              <div className="flex justify-between"><dt className="text-stone-600">Subtotal</dt><dd className="tabular-nums">{money(order.subtotalCents, order.currency)}</dd></div>
              <div className="flex justify-between"><dt className="text-stone-600">Tax</dt><dd className="tabular-nums">{money(order.taxCents, order.currency)}</dd></div>
              <div className="flex justify-between border-t border-stone-100 pt-1.5 font-bold"><dt>Total</dt><dd className="tabular-nums text-herb-900">{money(order.totalCents, order.currency)}</dd></div>
            </dl>
            <MacroLine n={order.nutrition} className="mt-3" />
            <p className="mt-2 text-xs text-stone-500">Pay on pickup</p>
            {order.notes && <p className="mt-2 text-xs italic text-stone-600">Notes: “{order.notes}”</p>}
          </Card>
          <Card title="History">
            <ol className="space-y-2 text-sm">
              {order.history.map((h) => (
                <li key={h.id} className="flex justify-between gap-3">
                  <span>
                    <OrderStatusBadge status={h.toStatus} />
                    {h.note && <span className="mt-1 block text-xs text-stone-600">{h.note}</span>}
                  </span>
                  <span className="shrink-0 text-xs text-stone-500">{formatDateTime(h.createdAt)}</span>
                </li>
              ))}
            </ol>
          </Card>
        </div>
      </div>
      <p className="mt-6 text-sm">
        <Link to="/orders" className="font-medium text-herb-700 hover:text-herb-900">
          ← All orders
        </Link>
      </p>
    </>
  );
}
