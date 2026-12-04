import { useState } from 'react';
import {
  categoryInputSchema,
  ingredientInputSchema,
  type CategoryDTO,
  type IngredientDTO,
} from '@foodtech/shared';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { SelectField, Toggle } from '../components/FormControls';
import { Modal } from '../components/Modal';
import { MacroLine } from '../components/Nutrition';
import { PageHeader } from '../components/PageBits';
import { FullPageSpinner } from '../components/Spinner';
import { TextField } from '../components/TextField';
import { useApiQuery } from '../hooks/useApiQuery';
import { useMoney } from '../hooks/useShop';
import { useToast } from '../hooks/useToast';
import { ApiError } from '../services/apiClient';
import { adminApi } from '../services/staffService';
import type { FieldErrors } from '../types';
import { apiToFieldErrors, zodToFieldErrors } from '../utils/zodErrors';

/** Phase 2 — admin management of categories and ingredients. */
export default function AdminIngredientsPage() {
  const { data, error, loading, reload } = useApiQuery(adminApi.catalog);
  const money = useMoney();
  const toast = useToast();
  const [editCat, setEditCat] = useState<CategoryDTO | 'new' | null>(null);
  const [editIng, setEditIng] = useState<IngredientDTO | { categoryId: string } | null>(null);

  async function remove(kind: 'category' | 'ingredient', id: string, name: string) {
    if (!window.confirm(`Delete ${name}? This cannot be undone.`)) return;
    try {
      if (kind === 'category') await adminApi.deleteCategory(id);
      else await adminApi.deleteIngredient(id);
      toast.show(`${name} deleted`);
      reload();
    } catch (e) {
      toast.show(e instanceof ApiError ? e.message : 'Delete failed', 'error');
    }
  }

  if (loading && !data) return <FullPageSpinner />;
  if (error || !data) return <Alert tone="error">{error?.message ?? 'Could not load catalog'}</Alert>;

  return (
    <>
      <PageHeader
        eyebrow="Ingredients & nutrition"
        title="Ingredients"
        description="Prices and nutrition are per portion. Category rules control how many ingredients customers can pick in the builder."
        actions={<Button onClick={() => setEditCat('new')}>New category</Button>}
      />

      <div className="space-y-6">
        {data.categories.map((cat) => (
          <section key={cat.id} className="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70" data-testid={`admin-category-${cat.slug}`}>
            <header className="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 bg-cream-50 px-5 py-3">
              <div>
                <h2 className="font-semibold">
                  {cat.name} {!cat.isActive && <span className="ml-1 text-xs font-medium text-stone-500">(hidden)</span>}
                </h2>
                <p className="text-xs text-stone-500">
                  Min {cat.minSelections} · Max {cat.maxSelections ?? 'unlimited'} · {cat.ingredients.length} ingredients
                </p>
              </div>
              <div className="flex gap-1">
                <Button size="sm" variant="secondary" onClick={() => setEditIng({ categoryId: cat.id })}>
                  Add ingredient
                </Button>
                <Button size="sm" variant="ghost" onClick={() => setEditCat(cat)}>
                  Edit
                </Button>
                <Button size="sm" variant="ghost" onClick={() => remove('category', cat.id, cat.name)}>
                  Delete
                </Button>
              </div>
            </header>
            <ul className="divide-y divide-stone-100">
              {cat.ingredients.length === 0 && <li className="px-5 py-4 text-sm text-stone-500">No ingredients yet.</li>}
              {cat.ingredients.map((i) => (
                <li key={i.id} className="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                  <div className="min-w-0">
                    <p className="font-medium">
                      {i.name}
                      {!i.isActive && <span className="ml-2 rounded bg-stone-100 px-1.5 py-0.5 text-[11px] text-stone-600">hidden</span>}
                      {i.isActive && !i.canOrder && <span className="ml-2 rounded bg-tomato-50 px-1.5 py-0.5 text-[11px] text-tomato-700">not orderable</span>}
                    </p>
                    <MacroLine n={i} />
                  </div>
                  <div className="flex items-center gap-3">
                    <span className="text-sm tabular-nums text-stone-600">
                      {money(i.priceCents)} / {i.servingLabel}
                    </span>
                    <Button size="sm" variant="ghost" onClick={() => setEditIng(i)}>
                      Edit
                    </Button>
                    <Button size="sm" variant="ghost" onClick={() => remove('ingredient', i.id, i.name)}>
                      Delete
                    </Button>
                  </div>
                </li>
              ))}
            </ul>
          </section>
        ))}
      </div>

      {editCat && (
        <CategoryModal
          category={editCat === 'new' ? null : editCat}
          onClose={() => setEditCat(null)}
          onSaved={() => {
            setEditCat(null);
            reload();
          }}
        />
      )}
      {editIng && (
        <IngredientModal
          ingredient={'id' in editIng ? editIng : null}
          defaultCategoryId={editIng.categoryId}
          categories={data.categories}
          onClose={() => setEditIng(null)}
          onSaved={() => {
            setEditIng(null);
            reload();
          }}
        />
      )}
    </>
  );
}

function CategoryModal({ category, onClose, onSaved }: { category: CategoryDTO | null; onClose: () => void; onSaved: () => void }) {
  const [form, setForm] = useState({
    name: category?.name ?? '',
    description: category?.description ?? '',
    sortOrder: String(category?.sortOrder ?? 0),
    minSelections: String(category?.minSelections ?? 0),
    maxSelections: category?.maxSelections == null ? '' : String(category.maxSelections),
    isActive: category?.isActive ?? true,
  });
  const [errors, setErrors] = useState<FieldErrors>({});
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);

  async function save() {
    const parsed = categoryInputSchema.safeParse({ ...form, maxSelections: form.maxSelections === '' ? null : form.maxSelections });
    if (!parsed.success) return setErrors(zodToFieldErrors(parsed.error));
    setErrors({});
    setSaving(true);
    try {
      if (category) await adminApi.updateCategory(category.id, parsed.data);
      else await adminApi.createCategory(parsed.data);
      onSaved();
    } catch (e) {
      if (e instanceof ApiError) {
        setFormError(e.message);
        setErrors(apiToFieldErrors(e.errors));
      }
    } finally {
      setSaving(false);
    }
  }

  const set = (k: keyof typeof form) => (e: React.ChangeEvent<HTMLInputElement>) => setForm((f) => ({ ...f, [k]: e.target.value }));
  return (
    <Modal
      open
      title={category ? `Edit ${category.name}` : 'New category'}
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>Cancel</Button>
          <Button loading={saving} onClick={save}>Save</Button>
        </>
      }
    >
      <div className="space-y-4">
        {formError && <Alert tone="error">{formError}</Alert>}
        <TextField label="Name" value={form.name} onChange={set('name')} error={errors.name} />
        <TextField label="Description" value={form.description} onChange={set('description')} error={errors.description} />
        <div className="grid grid-cols-3 gap-3">
          <TextField label="Min picks" type="number" min={0} value={form.minSelections} onChange={set('minSelections')} error={errors.minSelections} />
          <TextField label="Max picks" type="number" min={1} value={form.maxSelections} onChange={set('maxSelections')} error={errors.maxSelections} hint="Empty = no limit" />
          <TextField label="Sort order" type="number" min={0} value={form.sortOrder} onChange={set('sortOrder')} />
        </div>
        <Toggle label="Visible to customers" checked={form.isActive} onChange={(v) => setForm((f) => ({ ...f, isActive: v }))} />
      </div>
    </Modal>
  );
}

function IngredientModal({
  ingredient,
  defaultCategoryId,
  categories,
  onClose,
  onSaved,
}: {
  ingredient: IngredientDTO | null;
  defaultCategoryId: string;
  categories: CategoryDTO[];
  onClose: () => void;
  onSaved: () => void;
}) {
  const [form, setForm] = useState({
    categoryId: ingredient?.categoryId ?? defaultCategoryId,
    name: ingredient?.name ?? '',
    description: ingredient?.description ?? '',
    servingLabel: ingredient?.servingLabel ?? '100 g',
    price: ingredient ? (ingredient.priceCents / 100).toFixed(2) : '',
    calories: String(ingredient?.calories ?? ''),
    protein: String(ingredient?.protein ?? ''),
    carbs: String(ingredient?.carbs ?? ''),
    fat: String(ingredient?.fat ?? ''),
    maxQuantity: String(ingredient?.maxQuantity ?? 3),
    sortOrder: String(ingredient?.sortOrder ?? 0),
    isActive: ingredient?.isActive ?? true,
    isAvailable: ingredient?.isAvailable ?? true,
  });
  const [errors, setErrors] = useState<FieldErrors>({});
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState<string | null>(null);

  async function save() {
    const priceCents = Math.round(Number(form.price.replace(',', '.')) * 100);
    const parsed = ingredientInputSchema.safeParse({ ...form, priceCents: form.price === '' ? NaN : priceCents });
    if (!parsed.success) {
      const errs = zodToFieldErrors(parsed.error);
      if (errs.priceCents) errs.price = 'Enter a valid price';
      return setErrors(errs);
    }
    setErrors({});
    setSaving(true);
    try {
      if (ingredient) await adminApi.updateIngredient(ingredient.id, parsed.data);
      else await adminApi.createIngredient(parsed.data);
      onSaved();
    } catch (e) {
      if (e instanceof ApiError) {
        setFormError(e.message);
        setErrors(apiToFieldErrors(e.errors));
      }
    } finally {
      setSaving(false);
    }
  }

  const set = (k: keyof typeof form) => (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => setForm((f) => ({ ...f, [k]: e.target.value }));
  return (
    <Modal
      open
      size="lg"
      title={ingredient ? `Edit ${ingredient.name}` : 'New ingredient'}
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>Cancel</Button>
          <Button loading={saving} onClick={save} data-testid="save-ingredient">Save</Button>
        </>
      }
    >
      <div className="grid gap-4 sm:grid-cols-2">
        {formError && <div className="sm:col-span-2"><Alert tone="error">{formError}</Alert></div>}
        <TextField label="Name" value={form.name} onChange={set('name')} error={errors.name} />
        <SelectField label="Category" value={form.categoryId} onChange={set('categoryId')} error={errors.categoryId}>
          {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
        </SelectField>
        <TextField label="Portion" value={form.servingLabel} onChange={set('servingLabel')} error={errors.servingLabel} hint="e.g. 120 g, 1 egg" />
        <TextField label="Price per portion" inputMode="decimal" value={form.price} onChange={set('price')} error={errors.price} placeholder="25.00" />
        <TextField label="Calories (kcal)" type="number" min={0} step="any" value={form.calories} onChange={set('calories')} error={errors.calories} />
        <TextField label="Protein (g)" type="number" min={0} step="any" value={form.protein} onChange={set('protein')} error={errors.protein} />
        <TextField label="Carbs (g)" type="number" min={0} step="any" value={form.carbs} onChange={set('carbs')} error={errors.carbs} />
        <TextField label="Fat (g)" type="number" min={0} step="any" value={form.fat} onChange={set('fat')} error={errors.fat} />
        <TextField label="Max portions per meal" type="number" min={1} max={20} value={form.maxQuantity} onChange={set('maxQuantity')} error={errors.maxQuantity} />
        <TextField label="Sort order" type="number" min={0} value={form.sortOrder} onChange={set('sortOrder')} />
        <TextField label="Description" className="sm:col-span-2" value={form.description} onChange={set('description')} />
        <Toggle label="Listed on the menu" checked={form.isActive} onChange={(v) => setForm((f) => ({ ...f, isActive: v }))} />
        <Toggle label="Available today" checked={form.isAvailable} onChange={(v) => setForm((f) => ({ ...f, isAvailable: v }))} />
      </div>
    </Modal>
  );
}
