import { useEffect, useState } from 'react';
import {
  ORDER_STATUS_LABELS,
  ORDER_STATUSES,
  ROLES,
  settingsInputSchema,
  type OrderStatus,
  type Role,
  type SettingsDTO,
} from '@foodtech/shared';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { SelectField, Toggle } from '../components/FormControls';
import { OrderStatusBadge } from '../components/OrderStatus';
import { EmptyState, PageHeader, Pagination } from '../components/PageBits';
import { RoleBadge } from '../components/RoleBadge';
import { FullPageSpinner } from '../components/Spinner';
import { TextField } from '../components/TextField';
import { useApiQuery } from '../hooks/useApiQuery';
import { useAuth } from '../hooks/useAuth';
import { useMoney } from '../hooks/useShop';
import { useToast } from '../hooks/useToast';
import { ApiError } from '../services/apiClient';
import { adminApi } from '../services/staffService';
import type { FieldErrors } from '../types';
import { formatDate, formatDateTime } from '../utils/format';
import { zodToFieldErrors } from '../utils/zodErrors';

const th = 'px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-stone-500';
const td = 'px-4 py-3';

// ── Orders ──────────────────────────────────────────────────────────────

export function AdminOrdersPage() {
  const [page, setPage] = useState(1);
  const [status, setStatus] = useState<OrderStatus | ''>('');
  const { data, error, loading } = useApiQuery((s) => adminApi.orders(page, status || undefined, s), [page, status]);
  const money = useMoney();

  return (
    <>
      <PageHeader
        eyebrow="Orders"
        title="All orders"
        actions={
          <SelectField label="Status" value={status} onChange={(e) => { setStatus(e.target.value as OrderStatus | ''); setPage(1); }}>
            <option value="">All statuses</option>
            {ORDER_STATUSES.map((s) => <option key={s} value={s}>{ORDER_STATUS_LABELS[s]}</option>)}
          </SelectField>
        }
      />
      {error && <Alert tone="error">{error.message}</Alert>}
      {loading && !data ? (
        <FullPageSpinner />
      ) : data && data.items.length === 0 ? (
        <EmptyState title="No orders" />
      ) : data ? (
        <>
          <div className="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
            <table className="w-full min-w-[720px] text-left text-sm">
              <thead className="border-b border-stone-100 bg-cream-50">
                <tr><th className={th}>Order</th><th className={th}>Customer</th><th className={th}>Items</th><th className={th}>Status</th><th className={`${th} text-right`}>Total</th></tr>
              </thead>
              <tbody className="divide-y divide-stone-100">
                {data.items.map((o) => (
                  <tr key={o.id}>
                    <td className={td}><span className="font-semibold">#{o.orderNumber}</span><span className="block text-xs text-stone-500">{formatDateTime(o.createdAt)}</span></td>
                    <td className={td}>{o.customer.name}</td>
                    <td className={`${td} text-xs text-stone-600`}>{o.items.map((i) => `${i.quantity}× ${i.name}`).join(', ')}</td>
                    <td className={td}><OrderStatusBadge status={o.status} /></td>
                    <td className={`${td} text-right font-semibold tabular-nums`}>{money(o.totalCents, o.currency)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <Pagination page={data.page} pageSize={data.pageSize} total={data.total} onPage={setPage} />
        </>
      ) : null}
    </>
  );
}

// ── Users ───────────────────────────────────────────────────────────────

export function AdminUsersPage() {
  const [page, setPage] = useState(1);
  const [role, setRole] = useState<Role | ''>('');
  const { data, error, loading, reload } = useApiQuery((s) => adminApi.users(page, role || undefined, s), [page, role]);
  const { user: me } = useAuth();
  const toast = useToast();

  async function changeRole(id: string, name: string, next: Role) {
    if (!window.confirm(`Make ${name} a ${next}?`)) return;
    try {
      await adminApi.setRole(id, next);
      toast.show(`${name} is now ${next}`);
      reload();
    } catch (e) {
      toast.show(e instanceof ApiError ? e.message : 'Could not change role', 'error');
    }
  }

  return (
    <>
      <PageHeader
        eyebrow="Users"
        title="Accounts & roles"
        description="New sign-ups are customers. Promote kitchen staff to CHEF here; the change applies immediately."
        actions={
          <SelectField label="Role" value={role} onChange={(e) => { setRole(e.target.value as Role | ''); setPage(1); }}>
            <option value="">All roles</option>
            {ROLES.map((r) => <option key={r} value={r}>{r}</option>)}
          </SelectField>
        }
      />
      {error && <Alert tone="error">{error.message}</Alert>}
      {loading && !data ? (
        <FullPageSpinner />
      ) : data ? (
        <>
          <div className="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
            <table className="w-full min-w-[640px] text-left text-sm">
              <thead className="border-b border-stone-100 bg-cream-50">
                <tr><th className={th}>Name</th><th className={th}>Email</th><th className={th}>Joined</th><th className={th}>Role</th></tr>
              </thead>
              <tbody className="divide-y divide-stone-100">
                {data.users.map((u) => (
                  <tr key={u.id}>
                    <td className={`${td} font-medium`}>{u.name}</td>
                    <td className={`${td} text-stone-600`}>{u.email}</td>
                    <td className={`${td} text-stone-600`}>{formatDate(u.createdAt)}</td>
                    <td className={td}>
                      {u.id === me?.id ? (
                        <RoleBadge role={u.role} />
                      ) : (
                        <select
                          aria-label={`Role for ${u.name}`}
                          className="h-9 rounded-lg border border-stone-300 bg-white px-2 text-sm"
                          value={u.role}
                          onChange={(e) => changeRole(u.id, u.name, e.target.value as Role)}
                        >
                          {ROLES.map((r) => <option key={r} value={r}>{r}</option>)}
                        </select>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <Pagination page={data.page} pageSize={data.pageSize} total={data.total} onPage={setPage} />
        </>
      ) : null}
    </>
  );
}

// ── Audit log ───────────────────────────────────────────────────────────

const ENTITY_TYPES = ['', 'order', 'ingredient', 'ingredient_category', 'meal', 'user', 'restaurant_settings', 'kitchen_session'];

export function AdminAuditPage() {
  const [page, setPage] = useState(1);
  const [entityType, setEntityType] = useState('');
  const [action, setAction] = useState('');
  const [applied, setApplied] = useState('');
  const { data, error, loading } = useApiQuery((s) => adminApi.audit(page, { entityType: entityType || undefined, action: applied || undefined }, s), [page, entityType, applied]);

  return (
    <>
      <PageHeader eyebrow="Audit log" title="Who did what, when" description="Append-only record of sign-ins, catalog edits, order changes, stock updates, camera sessions and settings." />
      <form
        className="mb-4 flex flex-wrap items-end gap-3"
        onSubmit={(e) => {
          e.preventDefault();
          setApplied(action.trim());
          setPage(1);
        }}
      >
        <SelectField label="Entity" value={entityType} onChange={(e) => { setEntityType(e.target.value); setPage(1); }}>
          {ENTITY_TYPES.map((t) => <option key={t} value={t}>{t || 'All entities'}</option>)}
        </SelectField>
        <TextField label="Action starts with" value={action} onChange={(e) => setAction(e.target.value)} placeholder="e.g. order. or auth.login" />
        <Button type="submit" variant="secondary">Filter</Button>
      </form>
      {error && <Alert tone="error">{error.message}</Alert>}
      {loading && !data ? (
        <FullPageSpinner />
      ) : data && data.items.length === 0 ? (
        <EmptyState title="No matching entries" />
      ) : data ? (
        <>
          <div className="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
            <table className="w-full min-w-[820px] text-left text-sm">
              <thead className="border-b border-stone-100 bg-cream-50">
                <tr><th className={th}>When</th><th className={th}>Who</th><th className={th}>Action</th><th className={th}>Target</th><th className={th}>Details</th></tr>
              </thead>
              <tbody className="divide-y divide-stone-100 align-top">
                {data.items.map((l) => (
                  <tr key={l.id}>
                    <td className={`${td} whitespace-nowrap text-xs text-stone-600`}>{formatDateTime(l.createdAt)}</td>
                    <td className={td}>
                      {l.actor ? (<><span className="font-medium">{l.actor.name}</span> <RoleBadge role={l.actor.role} /></>) : <span className="text-stone-500">anonymous</span>}
                      {l.ipAddress && <span className="block text-[11px] text-stone-400">{l.ipAddress}</span>}
                    </td>
                    <td className={`${td} font-mono text-xs`}>{l.action}</td>
                    <td className={`${td} text-xs text-stone-600`}>{l.entityType}{l.entityId ? <span className="block font-mono text-[10px] text-stone-400">{l.entityId.slice(0, 8)}…</span> : null}</td>
                    <td className={`${td} max-w-xs`}>
                      {l.metadata && <code className="block truncate text-[11px] text-stone-600" title={JSON.stringify(l.metadata)}>{JSON.stringify(l.metadata)}</code>}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <Pagination page={data.page} pageSize={data.pageSize} total={data.total} onPage={setPage} />
        </>
      ) : null}
    </>
  );
}

// ── Settings ────────────────────────────────────────────────────────────

export function AdminSettingsPage() {
  const { data, error, loading } = useApiQuery(adminApi.settings);
  const [form, setForm] = useState<{ restaurantName: string; currency: string; taxPercent: string; isAcceptingOrders: boolean } | null>(null);
  const [errors, setErrors] = useState<FieldErrors>({});
  const [saving, setSaving] = useState(false);
  const toast = useToast();

  useEffect(() => {
    if (data) setForm({ restaurantName: data.restaurantName, currency: data.currency, taxPercent: String(data.taxRateBps / 100), isAcceptingOrders: data.isAcceptingOrders });
  }, [data]);

  async function save() {
    if (!form) return;
    const parsed = settingsInputSchema.safeParse({
      restaurantName: form.restaurantName,
      currency: form.currency,
      taxRateBps: Math.round(Number(form.taxPercent) * 100),
      isAcceptingOrders: form.isAcceptingOrders,
    });
    if (!parsed.success) return setErrors(zodToFieldErrors(parsed.error));
    setErrors({});
    setSaving(true);
    try {
      await adminApi.updateSettings(parsed.data as SettingsDTO);
      toast.show('Settings saved. Reload to apply the currency everywhere.');
    } catch (e) {
      toast.show(e instanceof ApiError ? e.message : 'Save failed', 'error');
    } finally {
      setSaving(false);
    }
  }

  if (loading || !form) return error ? <Alert tone="error">{error.message}</Alert> : <FullPageSpinner />;
  const set = (k: 'restaurantName' | 'currency' | 'taxPercent') => (e: React.ChangeEvent<HTMLInputElement>) => setForm((f) => f && { ...f, [k]: e.target.value });

  return (
    <>
      <PageHeader eyebrow="Settings" title="Restaurant settings" />
      <Card className="max-w-xl">
        <div className="space-y-4">
          <TextField label="Restaurant name" value={form.restaurantName} onChange={set('restaurantName')} error={errors.restaurantName} />
          <div className="grid grid-cols-2 gap-3">
            <TextField label="Currency (ISO code)" value={form.currency} onChange={set('currency')} error={errors.currency} maxLength={3} hint="e.g. MAD, EUR, USD" />
            <TextField label="Tax rate (%)" type="number" min={0} max={50} step="0.01" value={form.taxPercent} onChange={set('taxPercent')} error={errors.taxRateBps} />
          </div>
          <Toggle
            label="Accepting orders"
            description="Turn off to pause checkout (e.g. closing time). Browsing stays open."
            checked={form.isAcceptingOrders}
            onChange={(v) => setForm((f) => f && { ...f, isAcceptingOrders: v })}
          />
          <p className="text-xs text-stone-500">Changing the currency doesn’t convert prices. Past orders keep the currency they were placed in.</p>
          <Button loading={saving} onClick={save}>Save settings</Button>
        </div>
      </Card>
    </>
  );
}
