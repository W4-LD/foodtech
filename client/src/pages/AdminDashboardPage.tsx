import { useState } from 'react';
import { ORDER_STATUS_LABELS, ORDER_STATUSES } from '@foodtech/shared';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { Card, StatCard } from '../components/Card';
import { BarList, ColumnChart, DataTable } from '../components/Charts';
import { DashboardHeader } from '../components/DashboardHeader';
import { RoleBadge } from '../components/RoleBadge';
import { FullPageSpinner } from '../components/Spinner';
import { useApiQuery } from '../hooks/useApiQuery';
import { useSocketEvent } from '../hooks/useRealtime';
import { useMoney } from '../hooks/useShop';
import { dashboardService } from '../services/dashboardService';
import { adminApi } from '../services/staffService';
import { formatDate } from '../utils/format';

const RANGES = [7, 30, 90] as const;

/** Phase 1 overview + Phase 11 analytics. */
export default function AdminDashboardPage() {
  const [days, setDays] = useState<(typeof RANGES)[number]>(30);
  const overview = useApiQuery(dashboardService.admin);
  const analytics = useApiQuery((s) => adminApi.analytics(days, s), [days]);
  const money = useMoney();
  useSocketEvent('order:created', () => analytics.reload());
  useSocketEvent('order:updated', () => analytics.reload());

  if (overview.loading && !overview.data) return <FullPageSpinner />;
  if (overview.error || !overview.data) return <Alert tone="error">{overview.error?.message ?? 'Could not load dashboard.'}</Alert>;

  const { totals, recentUsers } = overview.data;
  const a = analytics.data;
  const shortDate = (iso: string) => new Date(`${iso}T00:00:00Z`).toLocaleDateString(undefined, { month: 'short', day: 'numeric', timeZone: 'UTC' });

  return (
    <>
      <DashboardHeader eyebrow={`Signed in as ${overview.data.user.name}`} title="Admin Dashboard" role={overview.data.user.role}>
        <div className="flex items-center gap-2">
          <div className="flex rounded-xl bg-cream-100 p-1 ring-1 ring-cream-200" role="group" aria-label="Date range">
            {RANGES.map((r) => (
              <button
                key={r}
                onClick={() => setDays(r)}
                aria-pressed={days === r}
                className={`rounded-lg px-3 py-1 text-sm font-medium ${days === r ? 'bg-white text-herb-900 shadow-sm' : 'text-stone-600'}`}
              >
                {r} days
              </button>
            ))}
          </div>
          <Button variant="secondary" size="sm" onClick={() => { overview.reload(); analytics.reload(); }} loading={overview.loading}>
            Refresh
          </Button>
        </div>
      </DashboardHeader>

      {analytics.error && <Alert tone="error">{analytics.error.message}</Alert>}
      {a && (
        <>
          <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <StatCard label={`Revenue · ${days}d`} value={money(a.revenueCents, a.currency)} hint="Excludes cancelled & rejected" />
            <StatCard label="Orders" value={a.orderCount} />
            <StatCard label="Average order" value={money(a.averageOrderCents, a.currency)} />
            <StatCard label="New customers" value={a.newCustomers} />
          </div>

          <div className="mt-6 grid gap-6 lg:grid-cols-3">
            <Card title="Revenue per day" description={`Last ${days} days, ${a.currency}`} className="lg:col-span-2">
              <ColumnChart
                ariaLabel="Revenue per day"
                formatValue={(v) => money(v, a.currency)}
                data={a.daily.map((d) => ({
                  key: d.date,
                  label: shortDate(d.date),
                  value: d.revenueCents,
                  tooltip: [money(d.revenueCents, a.currency), `${d.orders} order${d.orders === 1 ? '' : 's'}`],
                }))}
              />
              <DataTable columns={['Date', 'Orders', 'Revenue']} rows={a.daily.map((d) => [d.date, d.orders, money(d.revenueCents, a.currency)])} />
            </Card>
            <Card title="Orders by status" description={`Placed in the last ${days} days`}>
              <BarList
                data={ORDER_STATUSES.map((s) => ({ key: s, label: ORDER_STATUS_LABELS[s], value: a.ordersByStatus[s], display: String(a.ordersByStatus[s]) }))}
              />
            </Card>
          </div>

          <div className="mt-6 grid gap-6 lg:grid-cols-3">
            <Card title="Popular menu meals" description="Portions sold">
              <BarList empty="No menu meals sold yet" data={a.popularMeals.map((m) => ({ key: m.mealId, label: m.name, value: m.quantity, display: `${m.quantity}` }))} />
              <DataTable columns={['Meal', 'Sold', 'Revenue']} rows={a.popularMeals.map((m) => [m.name, m.quantity, money(m.revenueCents, a.currency)])} />
            </Card>
            <Card title="Popular ingredients" description="Portions used">
              <BarList
                empty="No orders yet"
                data={a.popularIngredients.map((p) => ({ key: p.ingredientId ?? p.name, label: p.name, value: p.portions, display: `${p.portions}` }))}
              />
            </Card>
            <Card title="Custom-built vs menu" description="Meals sold">
              <BarList
                data={[
                  { key: 'custom', label: 'Custom-built', value: a.customVsMenu.custom, display: String(a.customVsMenu.custom) },
                  { key: 'menu', label: 'From the menu', value: a.customVsMenu.menu, display: String(a.customVsMenu.menu) },
                ]}
              />
            </Card>
          </div>
        </>
      )}

      <h2 className="mt-10 mb-4 text-lg font-semibold text-stone-900">Accounts</h2>
      <div className="grid grid-cols-2 gap-4 lg:grid-cols-5">
        <StatCard label="Total users" value={totals.users} />
        <StatCard label="Customers" value={totals.byRole.CUSTOMER} />
        <StatCard label="Chefs" value={totals.byRole.CHEF} />
        <StatCard label="Admins" value={totals.byRole.ADMIN} />
        <StatCard label="Active sessions" value={totals.activeSessions} />
      </div>

      <Card title="Newest users" description="The 10 most recently created accounts" className="mt-6">
        <div className="-mx-5 overflow-x-auto sm:-mx-6">
          <table className="w-full min-w-[560px] text-left text-sm">
            <thead>
              <tr className="border-y border-stone-100 bg-cream-50 text-xs uppercase tracking-wider text-stone-500">
                <th className="px-5 py-2.5 font-semibold sm:px-6">Name</th>
                <th className="px-3 py-2.5 font-semibold">Email</th>
                <th className="px-3 py-2.5 font-semibold">Role</th>
                <th className="px-5 py-2.5 font-semibold sm:px-6">Joined</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-stone-100">
              {recentUsers.map((u) => (
                <tr key={u.id}>
                  <td className="px-5 py-3 font-medium text-stone-900 sm:px-6">{u.name}</td>
                  <td className="px-3 py-3 text-stone-600">{u.email}</td>
                  <td className="px-3 py-3"><RoleBadge role={u.role} /></td>
                  <td className="px-5 py-3 text-stone-600 sm:px-6">{formatDate(u.createdAt)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Card>
    </>
  );
}
