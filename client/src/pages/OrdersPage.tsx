import { useState } from 'react';
import { Link } from 'react-router-dom';
import type { OrderDTO } from '@foodtech/shared';
import { Alert } from '../components/Alert';
import { buttonClasses } from '../components/Button';
import { OrderStatusBadge } from '../components/OrderStatus';
import { EmptyState, PageHeader, Pagination } from '../components/PageBits';
import { FullPageSpinner } from '../components/Spinner';
import { useApiQuery } from '../hooks/useApiQuery';
import { useSocketEvent } from '../hooks/useRealtime';
import { useMoney } from '../hooks/useShop';
import { orderApi } from '../services/shopService';
import { formatDateTime } from '../utils/format';

/** Phase 8 — order history (live-updating). */
export default function OrdersPage() {
  const [page, setPage] = useState(1);
  const { data, error, loading, reload } = useApiQuery((signal) => orderApi.list(page, 10, signal), [page]);
  const money = useMoney();
  const [live, setLive] = useState<Record<string, OrderDTO>>({});

  useSocketEvent('order:updated', (o) => setLive((m) => ({ ...m, [o.id]: o })));
  useSocketEvent('order:created', () => reload());

  if (loading && !data) return <FullPageSpinner />;
  if (error || !data) return <Alert tone="error">{error?.message ?? 'Could not load orders'}</Alert>;

  return (
    <>
      <PageHeader eyebrow="Orders" title="Your orders" />
      {data.items.length === 0 ? (
        <EmptyState
          title="No orders yet"
          body="Your orders will show up here with their live status."
          action={
            <Link to="/builder" className={buttonClasses('primary', 'md')}>
              Build your first meal
            </Link>
          }
        />
      ) : (
        <>
          <ul className="space-y-3">
            {data.items.map((o0) => {
              const o = live[o0.id] ?? o0;
              return (
                <li key={o.id}>
                  <Link
                    to={`/orders/${o.id}`}
                    className="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-stone-200/70 transition hover:ring-herb-600 sm:p-5"
                    data-testid="order-row"
                  >
                    <div>
                      <p className="font-semibold text-stone-900">Order #{o.orderNumber}</p>
                      <p className="text-xs text-stone-500">
                        {formatDateTime(o.createdAt)} · {o.items.map((i) => `${i.quantity}× ${i.name}`).join(', ')}
                      </p>
                    </div>
                    <div className="flex items-center gap-3">
                      <OrderStatusBadge status={o.status} />
                      <span className="font-bold tabular-nums text-herb-900">{money(o.totalCents, o.currency)}</span>
                    </div>
                  </Link>
                </li>
              );
            })}
          </ul>
          <Pagination page={data.page} pageSize={data.pageSize} total={data.total} onPage={setPage} />
        </>
      )}
    </>
  );
}
