import type { NutritionFacts } from '@foodtech/shared';

/** Compact "620 kcal · P 42g · C 55g · F 18g" line. */
export function MacroLine({ n, className = '' }: { n: NutritionFacts; className?: string }) {
  return (
    <p className={`text-xs text-stone-500 tabular-nums ${className}`}>
      <span className="font-semibold text-stone-700">{Math.round(n.calories)} kcal</span> · P {fmt(n.protein)}g · C {fmt(n.carbs)}g · F {fmt(n.fat)}g
    </p>
  );
}

const fmt = (g: number) => (Math.round(g * 10) / 10).toString();

/**
 * Macro breakdown for the builder summary. Grams are the data; each bar is
 * labelled with its macro name and value, so meaning never relies on color.
 */
export function MacroBars({ n }: { n: NutritionFacts }) {
  const rows = [
    { label: 'Protein', grams: n.protein, kcal: n.protein * 4 },
    { label: 'Carbs', grams: n.carbs, kcal: n.carbs * 4 },
    { label: 'Fat', grams: n.fat, kcal: n.fat * 9 },
  ];
  const total = rows.reduce((s, r) => s + r.kcal, 0);
  return (
    <div className="space-y-3">
      {rows.map((r) => {
        const pct = total > 0 ? Math.round((r.kcal / total) * 100) : 0;
        return (
          <div key={r.label}>
            <div className="mb-1 flex justify-between text-xs">
              <span className="font-medium text-stone-700">{r.label}</span>
              <span className="tabular-nums text-stone-600">
                {fmt(r.grams)} g <span className="text-stone-400">· {pct}% kcal</span>
              </span>
            </div>
            <div className="h-2 rounded-full bg-cream-200" role="img" aria-label={`${r.label} ${fmt(r.grams)} grams, ${pct}% of calories`}>
              <div className="h-full rounded-full bg-herb-600 transition-[width] duration-300" style={{ width: `${pct}%` }} />
            </div>
          </div>
        );
      })}
    </div>
  );
}
