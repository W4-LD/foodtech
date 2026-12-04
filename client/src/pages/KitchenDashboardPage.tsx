import { useCallback, useEffect, useState } from 'react';
import { KITCHEN_TRANSITIONS, type OrderDTO, type OrderStatus } from '@foodtech/shared';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { TextAreaField } from '../components/FormControls';
import { Modal } from '../components/Modal';
import { DashboardHeader } from '../components/DashboardHeader';
import { minutesAgo, OrderStatusBadge } from '../components/OrderStatus';
import { FullPageSpinner } from '../components/Spinner';
import { useAuth } from '../hooks/useAuth';
import { useRealtime, useSocketEvent } from '../hooks/useRealtime';
import { useMoney } from '../hooks/useShop';
import { useToast } from '../hooks/useToast';
import { ApiError } from '../services/apiClient';
import { kitchenApi } from '../services/staffService';

const COLUMNS: { status: OrderStatus; title: string }[] = [
  { status: 'PENDING', title: 'Incoming' },
  { status: 'ACCEPTED', title: 'Accepted' },
  { status: 'PREPARING', title: 'Preparing' },
  { status: 'READY', title: 'Ready' },
];

const ACTION_LABEL: Partial<Record<OrderStatus, string>> = {
  ACCEPTED: 'Accept',
  REJECTED: 'Reject',
  PREPARING: 'Start preparing',
  READY: 'Mark ready',
  COMPLETED: 'Picked up',
  CANCELLED: 'Cancel',
};

/** Phase 6 + 7 — live kitchen order board. */
export default function KitchenDashboardPage() {
  const { user } = useAuth();
  const { connected } = useRealtime();
  const toast = useToast();
  const [orders, setOrders] = useState<OrderDTO[] | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [fresh, setFresh] = useState<Set<string>>(new Set());
  const [, tick] = useState(0);
  const [closing, setClosing] = useState<{ order: OrderDTO; to: OrderStatus } | null>(null);
  const [reason, setReason] = useState('');

  const load = useCallback(() => {
    kitchenApi.board().then(setOrders).catch((e: Error) => setError(e.message));
  }, []);

  useEffect(() => {
    load();
    const id = setInterval(() => tick((n) => n + 1), 30_000); // refresh "x min ago"
    return () => clearInterval(id);
  }, [load]);

  // Reload after a reconnect in case events were missed.
  useEffect(() => {
    if (connected) load();
  }, [connected, load]);

  const upsert = (o: OrderDTO) => setOrders((list) => (list ? [...list.filter((x) => x.id !== o.id), o] : [o]));
  useSocketEvent('order:created', (o) => {
    upsert(o);
    setFresh((s) => new Set(s).add(o.id));
    setTimeout(() => setFresh((s) => { const n = new Set(s); n.delete(o.id); return n; }), 8000);
  });
  useSocketEvent('order:updated', upsert);

  async function move(o: OrderDTO, to: OrderStatus, note?: string) {
    // Rejecting / cancelling asks for a reason first.
    if ((to === 'REJECTED' || to === 'CANCELLED') && note === undefined) {
      setReason('');
      setClosing({ order: o, to });
      return;
    }
    try {
      upsert(await kitchenApi.setStatus(o.id, to, note || undefined));
    } catch (e) {
      toast.show(e instanceof ApiError ? e.message : 'Update failed', 'error');
      load();
    }
  }

  if (error) return <Alert tone="error">{error}</Alert>;
  if (!orders) return <FullPageSpinner label="Loading orders…" />;

  const sorted = [...orders].sort((a, b) => Date.parse(a.createdAt) - Date.parse(b.createdAt));
  const closed = sorted.filter((o) => ['COMPLETED', 'CANCELLED', 'REJECTED'].includes(o.status)).reverse();

  return (
    <>
      <DashboardHeader eyebrow={`Chef ${user?.name ?? ''}`} title="Kitchen Dashboard" role={user!.role}>
        <span className="flex items-center gap-2 text-xs text-stone-600" data-testid="live-indicator">
          <span className={`size-2 rounded-full ${connected ? 'bg-herb-500' : 'bg-stone-400'}`} aria-hidden="true" />
          {connected ? 'Live — new orders appear automatically' : 'Reconnecting…'}
        </span>
      </DashboardHeader>

      <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        {COLUMNS.map((col) => {
          const list = sorted.filter((o) => o.status === col.status);
          return (
            <section key={col.status} className="rounded-2xl bg-cream-100/70 p-3 ring-1 ring-cream-200" aria-labelledby={`col-${col.status}`} data-testid={`column-${col.status}`}>
              <div className="mb-3 flex items-center justify-between px-1">
                <h2 id={`col-${col.status}`} className="text-sm font-semibold text-stone-700">
                  {col.title}
                </h2>
                <span className="rounded-md bg-white px-2 py-0.5 text-xs font-bold tabular-nums text-stone-600 ring-1 ring-stone-200">{list.length}</span>
              </div>
              <div className="space-y-3">
                {list.length === 0 && <p className="py-6 text-center text-xs text-stone-400">No orders</p>}
                {list.map((o) => (
                  <OrderTicket key={o.id} order={o} fresh={fresh.has(o.id)} onMove={move} />
                ))}
              </div>
            </section>
          );
        })}
      </div>

      <Modal
        open={closing !== null}
        title={closing ? `${closing.to === 'REJECTED' ? 'Reject' : 'Cancel'} order #${closing.order.orderNumber}?` : ''}
        onClose={() => setClosing(null)}
        footer={
          <>
            <Button variant="secondary" onClick={() => setClosing(null)}>
              Keep order
            </Button>
            <Button
              variant="danger"
              data-testid="confirm-close-order"
              onClick={async () => {
                const c = closing!;
                setClosing(null);
                await move(c.order, c.to, reason.trim());
              }}
            >
              {closing?.to === 'REJECTED' ? 'Reject order' : 'Cancel order'}
            </Button>
          </>
        }
      >
        <p className="mb-3 text-sm text-stone-600">The customer is notified right away and the stock is put back.</p>
        <TextAreaField label="Reason for the customer (optional)" value={reason} onChange={(e) => setReason(e.target.value)} maxLength={300} placeholder="e.g. We ran out of salmon" />
      </Modal>

      {closed.length > 0 && (
        <section className="mt-8">
          <h2 className="mb-3 text-sm font-semibold text-stone-700">Closed in the last 12 hours</h2>
          <ul className="divide-y divide-stone-100 rounded-2xl bg-white ring-1 ring-stone-200/70">
            {closed.map((o) => (
              <li key={o.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-sm">
                <span>
                  <span className="font-semibold">#{o.orderNumber}</span> · {o.customer.name}
                </span>
                <OrderStatusBadge status={o.status} />
              </li>
            ))}
          </ul>
        </section>
      )}
    </>
  );
}

function OrderTicket({ order, fresh, onMove }: { order: OrderDTO; fresh: boolean; onMove: (o: OrderDTO, to: OrderStatus, note?: string) => Promise<void> }) {
  const money = useMoney();
  const [busy, setBusy] = useState<OrderStatus | null>(null);
  const next = KITCHEN_TRANSITIONS[order.status];

  return (
    <article
      className={`rounded-xl bg-white p-3.5 shadow-sm ring-1 transition ${fresh ? 'ring-2 ring-tomato-500' : 'ring-stone-200/70'}`}
      data-testid="order-ticket"
      data-order-number={order.orderNumber}
    >
      <div className="flex items-start justify-between gap-2">
        <div>
          <p className="font-bold text-stone-900">
            #{order.orderNumber} {fresh && <span className="ml-1 rounded bg-tomato-600 px-1.5 py-0.5 text-[10px] font-bold text-white">NEW</span>}
          </p>
          <p className="text-xs text-stone-500">
            {order.customer.name} · {minutesAgo(order.createdAt)}
          </p>
        </div>
        <span className="text-sm font-semibold tabular-nums">{money(order.totalCents, order.currency)}</span>
      </div>
      <ul className="mt-2 space-y-1.5 text-sm">
        {order.items.map((it) => (
          <li key={it.id}>
            <p className="font-medium">
              {it.quantity}× {it.name}
            </p>
            <p className="text-xs leading-snug text-stone-600">{it.ingredients.map((x) => (x.quantity > 1 ? `${x.quantity}× ${x.name}` : x.name)).join(', ')}</p>
            {it.notes && <p className="text-xs font-medium text-tomato-700">Note: {it.notes}</p>}
          </li>
        ))}
      </ul>
      {order.notes && <p className="mt-2 rounded-md bg-amber-50 px-2 py-1 text-xs text-amber-900">Order note: {order.notes}</p>}
      {next.length > 0 && (
        <div className="mt-3 flex flex-wrap gap-1.5">
          {next.map((to) => (
            <Button
              key={to}
              size="sm"
              variant={to === 'REJECTED' || to === 'CANCELLED' ? 'ghost' : 'primary'}
              loading={busy === to}
              disabled={busy !== null}
              onClick={async () => {
                setBusy(to);
                await onMove(order, to);
                setBusy(null);
              }}
            >
              {ACTION_LABEL[to]}
            </Button>
          ))}
        </div>
      )}
    </article>
  );
}
