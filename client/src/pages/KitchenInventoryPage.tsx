import { useState } from 'react';
import type { InventoryRowDTO } from '@foodtech/shared';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { Toggle } from '../components/FormControls';
import { PageHeader } from '../components/PageBits';
import { FullPageSpinner } from '../components/Spinner';
import { useApiQuery } from '../hooks/useApiQuery';
import { useSocketEvent } from '../hooks/useRealtime';
import { useToast } from '../hooks/useToast';
import { ApiError } from '../services/apiClient';
import { kitchenApi } from '../services/staffService';

/** Phase 9 — stock and availability, for chefs and admins. */
export default function KitchenInventoryPage() {
  const { data: list, error, loading, reload } = useApiQuery(kitchenApi.inventory);
  const [filter, setFilter] = useState<'all' | 'low' | 'off'>('all');
  const toast = useToast();
  useSocketEvent('inventory:updated', () => reload());

  async function update(row: InventoryRowDTO, body: Parameters<typeof kitchenApi.updateInventory>[1]) {
    try {
      await kitchenApi.updateInventory(row.ingredientId, body);
      reload();
    } catch (e) {
      toast.show(e instanceof ApiError ? e.message : 'Update failed', 'error');
    }
  }

  if (loading && !list) return <FullPageSpinner />;
  if (error || !list) return <Alert tone="error">{error?.message ?? 'Could not load inventory'}</Alert>;

  const low = list.filter((r) => r.isLowStock).length;
  const off = list.filter((r) => !r.canOrder).length;
  const visible = list.filter((r) => (filter === 'low' ? r.isLowStock : filter === 'off' ? !r.canOrder : true));

  return (
    <>
      <PageHeader
        eyebrow="Inventory"
        title="Stock & availability"
        description="Stock is counted in portions and taken automatically when an order is placed. Cancelled or rejected orders put it back."
      />
      <div className="mb-4 flex flex-wrap gap-2">
        {([
          ['all', `All (${list.length})`],
          ['low', `Low stock (${low})`],
          ['off', `Not orderable (${off})`],
        ] as const).map(([key, label]) => (
          <button
            key={key}
            onClick={() => setFilter(key)}
            className={`rounded-full px-3 py-1.5 text-sm font-medium ring-1 ring-inset ${filter === key ? 'bg-herb-800 text-cream-50 ring-herb-800' : 'bg-white text-stone-700 ring-stone-300 hover:bg-cream-100'}`}
          >
            {label}
          </button>
        ))}
      </div>
      <div className="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
        <table className="w-full min-w-[720px] text-left text-sm">
          <thead>
            <tr className="border-b border-stone-100 bg-cream-50 text-xs uppercase tracking-wider text-stone-500">
              <th className="px-4 py-2.5 font-semibold">Ingredient</th>
              <th className="px-3 py-2.5 font-semibold">In stock (portions)</th>
              <th className="px-3 py-2.5 font-semibold">Alert at</th>
              <th className="px-3 py-2.5 font-semibold">Serving today</th>
              <th className="px-4 py-2.5 font-semibold">Status</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-stone-100">
            {visible.map((r) => (
              <InventoryRow key={`${r.ingredientId}:${r.quantityAvailable}:${r.lowStockThreshold}`} row={r} onUpdate={update} />
            ))}
          </tbody>
        </table>
      </div>
    </>
  );
}

function InventoryRow({ row, onUpdate }: { row: InventoryRowDTO; onUpdate: (r: InventoryRowDTO, b: Parameters<typeof kitchenApi.updateInventory>[1]) => Promise<void> }) {
  const [qty, setQty] = useState(String(row.quantityAvailable));
  const [threshold, setThreshold] = useState(String(row.lowStockThreshold));
  const [saving, setSaving] = useState(false);
  const dirty = qty !== String(row.quantityAvailable) || threshold !== String(row.lowStockThreshold);
  const input = 'h-9 w-20 rounded-lg border border-stone-300 px-2 text-sm tabular-nums focus:border-herb-600 focus:outline-none focus:ring-4 focus:ring-herb-100';

  async function save(body: Parameters<typeof kitchenApi.updateInventory>[1]) {
    setSaving(true);
    await onUpdate(row, body);
    setSaving(false);
  }

  return (
    <tr data-testid={`inventory-${row.name}`}>
      <td className="px-4 py-3">
        <p className="font-medium text-stone-900">{row.name}</p>
        <p className="text-xs text-stone-500">
          {row.categoryName} · {row.servingLabel}
          {!row.isActive && ' · hidden from menu'}
        </p>
      </td>
      <td className="px-3 py-3">
        <div className="flex items-center gap-1.5">
          <input className={input} type="number" min={0} value={qty} onChange={(e) => setQty(e.target.value)} aria-label={`Stock for ${row.name}`} disabled={!row.trackStock} />
          <button className="rounded-md px-2 py-1 text-xs font-semibold ring-1 ring-stone-300 hover:bg-cream-100" onClick={() => save({ adjustBy: 10 })} disabled={saving || !row.trackStock} aria-label={`Add 10 portions of ${row.name}`}>
            +10
          </button>
        </div>
      </td>
      <td className="px-3 py-3">
        <input className={input} type="number" min={0} value={threshold} onChange={(e) => setThreshold(e.target.value)} aria-label={`Low-stock alert level for ${row.name}`} />
      </td>
      <td className="px-3 py-3">
        <Toggle label={row.isAvailable ? 'Yes' : 'Off'} checked={row.isAvailable} onChange={(v) => save({ isAvailable: v })} />
      </td>
      <td className="px-4 py-3">
        <div className="flex items-center gap-2">
          {!row.canOrder ? (
            <span className="rounded-full bg-tomato-50 px-2 py-0.5 text-xs font-semibold text-tomato-700 ring-1 ring-tomato-100">✕ Not orderable</span>
          ) : row.isLowStock ? (
            <span className="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-amber-200">! Low</span>
          ) : (
            <span className="rounded-full bg-herb-50 px-2 py-0.5 text-xs font-semibold text-herb-800 ring-1 ring-herb-100">✓ OK</span>
          )}
          {dirty && (
            <Button size="sm" loading={saving} onClick={() => save({ quantityAvailable: Number(qty), lowStockThreshold: Number(threshold) })}>
              Save
            </Button>
          )}
        </div>
      </td>
    </tr>
  );
}
