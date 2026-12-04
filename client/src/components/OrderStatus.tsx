import { ORDER_STATUS_LABELS, type OrderDTO, type OrderStatus } from '@foodtech/shared';
import { formatDateTime } from '../utils/format';

const STYLE: Record<OrderStatus, { cls: string; icon: string }> = {
  PENDING: { cls: 'bg-amber-50 text-amber-800 ring-amber-200', icon: '◷' },
  ACCEPTED: { cls: 'bg-sky-50 text-sky-800 ring-sky-200', icon: '✓' },
  PREPARING: { cls: 'bg-tomato-50 text-tomato-700 ring-tomato-100', icon: '♨' },
  READY: { cls: 'bg-herb-50 text-herb-800 ring-herb-100', icon: '●' },
  COMPLETED: { cls: 'bg-stone-100 text-stone-700 ring-stone-200', icon: '✓' },
  CANCELLED: { cls: 'bg-stone-100 text-stone-500 ring-stone-200', icon: '✕' },
  REJECTED: { cls: 'bg-stone-100 text-stone-500 ring-stone-200', icon: '✕' },
};

/** Status chip: icon + text, never color alone. */
export function OrderStatusBadge({ status }: { status: OrderStatus }) {
  const s = STYLE[status];
  return (
    <span className={`inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ${s.cls}`}>
      <span aria-hidden="true">{s.icon}</span>
      {ORDER_STATUS_LABELS[status]}
    </span>
  );
}

const FLOW: OrderStatus[] = ['PENDING', 'ACCEPTED', 'PREPARING', 'READY', 'COMPLETED'];

/** Progress stepper for the customer's order page. */
export function OrderProgress({ order }: { order: OrderDTO }) {
  if (order.status === 'CANCELLED' || order.status === 'REJECTED') {
    return <OrderStatusBadge status={order.status} />;
  }
  const current = FLOW.indexOf(order.status);
  return (
    <ol className="grid grid-cols-5 gap-1.5" aria-label="Order progress">
      {FLOW.map((s, i) => {
        const at = order.history.find((h) => h.toStatus === s);
        const done = i <= current;
        return (
          <li key={s} className="min-w-0" aria-current={i === current ? 'step' : undefined}>
            <div className={`h-1.5 rounded-full ${done ? 'bg-herb-600' : 'bg-cream-200'}`} />
            <p className={`mt-2 truncate text-xs font-semibold ${done ? 'text-herb-900' : 'text-stone-400'}`}>{ORDER_STATUS_LABELS[s]}</p>
            <p className="text-[11px] text-stone-500">{at ? formatDateTime(at.createdAt) : ' '}</p>
          </li>
        );
      })}
    </ol>
  );
}

export function minutesAgo(iso: string): string {
  const m = Math.max(0, Math.round((Date.now() - Date.parse(iso)) / 60000));
  if (m < 1) return 'just now';
  if (m < 60) return `${m} min ago`;
  const h = Math.floor(m / 60);
  return `${h} h ${m % 60} min ago`;
}
