/**
 * Price and nutrition math shared by the Custom Meal Builder (client, live
 * totals) and the server (authoritative totals at cart / checkout time).
 * Money is always integer cents.
 */

export interface NutritionFacts {
  calories: number;
  protein: number;
  carbs: number;
  fat: number;
}

export interface PricedPortion extends NutritionFacts {
  priceCents: number;
}

export interface PortionLine extends PricedPortion {
  quantity: number;
}

export interface MealTotals extends NutritionFacts {
  priceCents: number;
}

const round1 = (n: number) => Math.round(n * 10) / 10;

/** Totals for one unit of a meal made of the given ingredient portions. */
export function computeMealTotals(lines: PortionLine[]): MealTotals {
  const t = lines.reduce(
    (acc, l) => ({
      priceCents: acc.priceCents + l.priceCents * l.quantity,
      calories: acc.calories + l.calories * l.quantity,
      protein: acc.protein + l.protein * l.quantity,
      carbs: acc.carbs + l.carbs * l.quantity,
      fat: acc.fat + l.fat * l.quantity,
    }),
    { priceCents: 0, calories: 0, protein: 0, carbs: 0, fat: 0 },
  );
  return {
    priceCents: t.priceCents,
    calories: Math.round(t.calories),
    protein: round1(t.protein),
    carbs: round1(t.carbs),
    fat: round1(t.fat),
  };
}

/** Multiply per-unit totals by an item quantity. */
export function scaleTotals(t: MealTotals, quantity: number): MealTotals {
  return {
    priceCents: t.priceCents * quantity,
    calories: Math.round(t.calories * quantity),
    protein: round1(t.protein * quantity),
    carbs: round1(t.carbs * quantity),
    fat: round1(t.fat * quantity),
  };
}

export function sumTotals(list: MealTotals[]): MealTotals {
  return list.reduce(
    (a, t) => ({
      priceCents: a.priceCents + t.priceCents,
      calories: a.calories + t.calories,
      protein: round1(a.protein + t.protein),
      carbs: round1(a.carbs + t.carbs),
      fat: round1(a.fat + t.fat),
    }),
    { priceCents: 0, calories: 0, protein: 0, carbs: 0, fat: 0 },
  );
}

/** Tax in cents from basis points (1000 bps = 10%), rounded half-up. */
export function computeTax(subtotalCents: number, taxRateBps: number): number {
  return Math.round((subtotalCents * taxRateBps) / 10_000);
}

export function formatMoney(cents: number, currency = 'MAD'): string {
  try {
    return new Intl.NumberFormat(undefined, { style: 'currency', currency }).format(cents / 100);
  } catch {
    return `${(cents / 100).toFixed(2)} ${currency}`;
  }
}

/** Share of calories from each macro (protein & carbs 4 kcal/g, fat 9 kcal/g). */
export function macroSplit(n: NutritionFacts) {
  const p = n.protein * 4;
  const c = n.carbs * 4;
  const f = n.fat * 9;
  const total = p + c + f;
  if (total <= 0) return { protein: 0, carbs: 0, fat: 0 };
  return {
    protein: Math.round((p / total) * 100),
    carbs: Math.round((c / total) * 100),
    fat: Math.round((f / total) * 100),
  };
}

// ── Builder rules ────────────────────────────────────────────────────────

export interface RuleCategory {
  id: string;
  name: string;
  minSelections: number;
  maxSelections: number | null;
}

export interface RuleIngredient {
  id: string;
  name: string;
  categoryId: string;
  maxQuantity: number;
}

export interface SelectionLine {
  ingredientId: string;
  quantity: number;
}

export const MAX_INGREDIENTS_PER_MEAL = 20;

/**
 * Checks a meal against the category rules (min/max different ingredients)
 * and per-ingredient max quantity. Returns human-readable problems; empty
 * array = valid. Used identically by the builder UI and the API.
 */
export function validateMealSelection(
  selection: SelectionLine[],
  categories: RuleCategory[],
  ingredients: RuleIngredient[],
): string[] {
  const problems: string[] = [];
  const byId = new Map(ingredients.map((i) => [i.id, i]));
  const chosen = selection.filter((s) => s.quantity > 0);

  if (chosen.length === 0) problems.push('Add at least one ingredient.');
  if (chosen.length > MAX_INGREDIENTS_PER_MEAL) {
    problems.push(`A meal can contain at most ${MAX_INGREDIENTS_PER_MEAL} different ingredients.`);
  }

  const perCategory = new Map<string, number>();
  for (const s of chosen) {
    const ing = byId.get(s.ingredientId);
    if (!ing) {
      problems.push('One of the ingredients is no longer on the menu.');
      continue;
    }
    if (!Number.isInteger(s.quantity) || s.quantity > ing.maxQuantity) {
      problems.push(`${ing.name}: at most ${ing.maxQuantity} portion${ing.maxQuantity === 1 ? '' : 's'}.`);
    }
    perCategory.set(ing.categoryId, (perCategory.get(ing.categoryId) ?? 0) + 1);
  }

  for (const c of categories) {
    const n = perCategory.get(c.id) ?? 0;
    if (n < c.minSelections) {
      problems.push(
        c.minSelections === 1 ? `Choose a ${c.name.toLowerCase()}.` : `Choose at least ${c.minSelections} from ${c.name}.`,
      );
    }
    if (c.maxSelections !== null && n > c.maxSelections) {
      problems.push(`Choose at most ${c.maxSelections} from ${c.name}.`);
    }
  }
  return problems;
}
