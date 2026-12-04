import { useMemo, useState } from 'react';
import {
  computeMealTotals,
  mealInputSchema,
  validateMealSelection,
  type CatalogPayload,
  type MealDTO,
} from '@foodtech/shared';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { Stepper, Toggle } from '../components/FormControls';
import { Modal } from '../components/Modal';
import { MacroLine } from '../components/Nutrition';
import { EmptyState, PageHeader } from '../components/PageBits';
import { FullPageSpinner } from '../components/Spinner';
import { TextField } from '../components/TextField';
import { useApiQuery } from '../hooks/useApiQuery';
import { useMoney } from '../hooks/useShop';
import { useToast } from '../hooks/useToast';
import { ApiError } from '../services/apiClient';
import { adminApi } from '../services/staffService';

/** Phase 3 — admin management of predefined meals. */
export default function AdminMealsPage() {
  const meals = useApiQuery(adminApi.meals);
  const catalog = useApiQuery(adminApi.catalog);
  const money = useMoney();
  const toast = useToast();
  const [editing, setEditing] = useState<MealDTO | 'new' | null>(null);

  async function remove(m: MealDTO) {
    if (!window.confirm(`Delete “${m.name}”? Past orders keep their copy.`)) return;
    try {
      await adminApi.deleteMeal(m.id);
      toast.show(`${m.name} deleted`);
      meals.reload();
    } catch (e) {
      toast.show(e instanceof ApiError ? e.message : 'Delete failed', 'error');
    }
  }

  if ((meals.loading && !meals.data) || (catalog.loading && !catalog.data)) return <FullPageSpinner />;
  if (meals.error || catalog.error || !meals.data || !catalog.data) return <Alert tone="error">{(meals.error ?? catalog.error)?.message ?? 'Could not load meals'}</Alert>;

  return (
    <>
      <PageHeader
        eyebrow="Menu"
        title="Meals"
        description="Predefined meals are built from ingredients, so their price and nutrition always follow the catalog."
        actions={<Button onClick={() => setEditing('new')}>New meal</Button>}
      />
      {meals.data.length === 0 ? (
        <EmptyState title="No meals yet" action={<Button onClick={() => setEditing('new')}>Create the first meal</Button>} />
      ) : (
        <ul className="divide-y divide-stone-100 rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
          {meals.data.map((m) => (
            <li key={m.id} className="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
              <div className="min-w-0">
                <p className="font-semibold">
                  {m.name}
                  {m.isFeatured && <span className="ml-2 rounded bg-tomato-50 px-1.5 py-0.5 text-[11px] font-semibold text-tomato-700">featured</span>}
                  {!m.isActive && <span className="ml-2 rounded bg-stone-100 px-1.5 py-0.5 text-[11px] text-stone-600">hidden</span>}
                  {m.isActive && !m.canOrder && <span className="ml-2 rounded bg-amber-50 px-1.5 py-0.5 text-[11px] text-amber-800">ingredient unavailable</span>}
                </p>
                <p className="text-xs text-stone-500">{m.ingredients.map((x) => (x.quantity > 1 ? `${x.quantity}× ${x.ingredient.name}` : x.ingredient.name)).join(' · ')}</p>
                <MacroLine n={m.totals} />
              </div>
              <div className="flex items-center gap-2">
                <span className="font-bold tabular-nums text-herb-900">{money(m.totals.priceCents)}</span>
                <Button size="sm" variant="ghost" onClick={() => setEditing(m)}>Edit</Button>
                <Button size="sm" variant="ghost" onClick={() => remove(m)}>Delete</Button>
              </div>
            </li>
          ))}
        </ul>
      )}
      {editing && (
        <MealModal
          meal={editing === 'new' ? null : editing}
          catalog={catalog.data}
          onClose={() => setEditing(null)}
          onSaved={() => {
            setEditing(null);
            meals.reload();
          }}
        />
      )}
    </>
  );
}

function MealModal({ meal, catalog, onClose, onSaved }: { meal: MealDTO | null; catalog: CatalogPayload; onClose: () => void; onSaved: () => void }) {
  const money = useMoney();
  const [name, setName] = useState(meal?.name ?? '');
  const [description, setDescription] = useState(meal?.description ?? '');
  const [imageUrl, setImageUrl] = useState(meal?.imageUrl ?? '');
  const [isActive, setActive] = useState(meal?.isActive ?? true);
  const [isFeatured, setFeatured] = useState(meal?.isFeatured ?? false);
  const [sel, setSel] = useState<Record<string, number>>(Object.fromEntries(meal?.ingredients.map((x) => [x.ingredient.id, x.quantity]) ?? []));
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);

  const all = useMemo(() => catalog.categories.flatMap((c) => c.ingredients), [catalog]);
  const lines = all.filter((i) => (sel[i.id] ?? 0) > 0).map((i) => ({ ...i, quantity: sel[i.id]! }));
  const totals = computeMealTotals(lines);
  const problems = validateMealSelection(
    lines.map((l) => ({ ingredientId: l.id, quantity: l.quantity })),
    catalog.categories.filter((c) => c.isActive),
    all.filter((i) => i.isActive),
  );

  async function save() {
    const parsed = mealInputSchema.safeParse({
      name,
      description,
      imageUrl,
      isActive,
      isFeatured,
      ingredients: lines.map((l) => ({ ingredientId: l.id, quantity: l.quantity })),
    });
    if (!parsed.success) return setError(parsed.error.issues[0]?.message ?? 'Invalid meal');
    setSaving(true);
    setError(null);
    try {
      if (meal) await adminApi.updateMeal(meal.id, parsed.data);
      else await adminApi.createMeal(parsed.data);
      onSaved();
    } catch (e) {
      setError(e instanceof ApiError ? [e.message, ...(e.errors?.map((x) => x.message) ?? [])].join(' ') : 'Save failed');
    } finally {
      setSaving(false);
    }
  }

  return (
    <Modal
      open
      size="lg"
      title={meal ? `Edit ${meal.name}` : 'New meal'}
      onClose={onClose}
      footer={
        <>
          <span className="mr-auto self-center text-sm font-semibold tabular-nums text-herb-900">
            {money(totals.priceCents)} · {totals.calories} kcal
          </span>
          <Button variant="secondary" onClick={onClose}>Cancel</Button>
          <Button loading={saving} onClick={save} disabled={problems.length > 0}>Save meal</Button>
        </>
      }
    >
      <div className="space-y-4">
        {error && <Alert tone="error">{error}</Alert>}
        <div className="grid gap-4 sm:grid-cols-2">
          <TextField label="Name" value={name} onChange={(e) => setName(e.target.value)} />
          <TextField label="Image URL (https, optional)" value={imageUrl} onChange={(e) => setImageUrl(e.target.value)} />
          <TextField label="Description" className="sm:col-span-2" value={description} onChange={(e) => setDescription(e.target.value)} />
          <Toggle label="On the menu" checked={isActive} onChange={setActive} />
          <Toggle label="Featured" checked={isFeatured} onChange={setFeatured} />
        </div>
        <MacroLine n={totals} />
        {problems.length > 0 && (
          <ul className="rounded-xl bg-cream-100 p-3 text-xs text-stone-700">
            {problems.map((p) => <li key={p}>• {p}</li>)}
          </ul>
        )}
        <div className="space-y-4">
          {catalog.categories.map((c) => (
            <fieldset key={c.id}>
              <legend className="mb-2 text-sm font-semibold text-stone-800">{c.name}</legend>
              <div className="grid gap-2 sm:grid-cols-2">
                {c.ingredients.filter((i) => i.isActive).map((i) => (
                  <div key={i.id} className={`flex items-center justify-between gap-2 rounded-xl px-3 py-2 ring-1 ${sel[i.id] ? 'ring-herb-600' : 'ring-stone-200'}`}>
                    <span className="min-w-0 text-sm">
                      <span className="block truncate font-medium">{i.name}</span>
                      <span className="text-xs text-stone-500">{money(i.priceCents)} · {Math.round(i.calories)} kcal</span>
                    </span>
                    <Stepper size="sm" value={sel[i.id] ?? 0} max={i.maxQuantity} label={i.name} onChange={(v) => setSel((s) => ({ ...s, [i.id]: v }))} />
                  </div>
                ))}
              </div>
            </fieldset>
          ))}
        </div>
      </div>
    </Modal>
  );
}
