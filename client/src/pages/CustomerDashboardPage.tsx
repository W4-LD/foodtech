import { Link } from 'react-router-dom';
import { Alert } from '../components/Alert';
import { buttonClasses } from '../components/Button';
import { Card, StatCard } from '../components/Card';
import { DashboardHeader } from '../components/DashboardHeader';
import { OrderStatusBadge } from '../components/OrderStatus';
import { FullPageSpinner } from '../components/Spinner';
import { useApiQuery } from '../hooks/useApiQuery';
import { useAuth } from '../hooks/useAuth';
import { useSocketEvent } from '../hooks/useRealtime';
import { useMoney } from '../hooks/useShop';
import { dashboardService } from '../services/dashboardService';
import { firstName, formatDate, formatDateTime } from '../utils/format';

export default function CustomerDashboardPage() {
  const { user } = useAuth();
  const { data, error, loading, reload } = useApiQuery(dashboardService.customer);
  const money = useMoney();
  useSocketEvent('order:updated', () => reload());
  useSocketEvent('order:created', () => reload());

  if (loading && !data) return <FullPageSpinner />;
  if (error || !data) return <Alert tone="error">{error?.message ?? 'Could not load dashboard.'}</Alert>;

  return (
    <>
      <DashboardHeader eyebrow="Customer Dashboard" title={`Welcome back, ${firstName(data.user.name)}`} role={data.user.role}>
        <div className="flex gap-2">
          <Link to="/builder" className={buttonClasses('primary', 'md')}>
            Build a meal
          </Link>
          <Link to="/menu" className={buttonClasses('secondary', 'md')}>
            Menu
          </Link>
        </div>
      </DashboardHeader>

      {user?.role === 'ADMIN' && (
        <div className="mb-6">
          <Alert>You’re viewing the customer dashboard with admin access.</Alert>
        </div>
      )}

      <div className="grid gap-4 sm:grid-cols-3">
        <StatCard label="Member since" value={formatDate(data.memberSince)} />
        <StatCard label="Orders" value={data.orderCount} />
        <StatCard label="Saved meals" value={data.savedMealCount} />
      </div>

      <div className="mt-6 grid gap-6 lg:grid-cols-3">
        <Card
          title="Active orders"
          description="Live status from the kitchen"
          className="lg:col-span-2"
          action={
            <Link to="/orders" className="text-sm font-semibold text-herb-700 hover:text-herb-900">
              All orders
            </Link>
          }
        >
          {data.activeOrders.length === 0 ? (
            <p className="text-sm text-stone-500">No orders in progress. Hungry?</p>
          ) : (
            <ul className="divide-y divide-stone-100">
              {data.activeOrders.map((o) => (
                <li key={o.id}>
                  <Link to={`/orders/${o.id}`} className="flex flex-wrap items-center justify-between gap-2 py-3 hover:text-herb-800">
                    <span>
                      <span className="font-semibold">Order #{o.orderNumber}</span>
                      <span className="block text-xs text-stone-500">{formatDateTime(o.createdAt)}</span>
                    </span>
                    <span className="flex items-center gap-3">
                      <OrderStatusBadge status={o.status} />
                      <span className="font-semibold tabular-nums">{money(o.totalCents, o.currency)}</span>
                    </span>
                  </Link>
                </li>
              ))}
            </ul>
          )}
        </Card>
        <Card title="Your account">
          <dl className="space-y-3 text-sm">
            <div>
              <dt className="text-stone-500">Name</dt>
              <dd className="font-medium">{data.user.name}</dd>
            </div>
            <div>
              <dt className="text-stone-500">Email</dt>
              <dd className="font-medium break-all">{data.user.email}</dd>
            </div>
            <div>
              <dt className="text-stone-500">Phone</dt>
              <dd className="font-medium">{data.user.phone ?? 'Not set'}</dd>
            </div>
          </dl>
          <Link to="/saved-meals" className={buttonClasses('secondary', 'sm', 'mt-4 w-full')}>
            Saved meals
          </Link>
        </Card>
      </div>
    </>
  );
}
