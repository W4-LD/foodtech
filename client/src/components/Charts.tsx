import { useState } from 'react';

/**
 * Small, dependency-free charts for the admin dashboard.
 * Specs: one hue (single series, so no legend — the card title names it),
 * columns ≤ 24px with a 4px rounded data end, hairline recessive gridlines,
 * hover/focus tooltip per mark, and a table view for every chart.
 */

function niceMax(v: number): number {
  if (v <= 0) return 1;
  const pow = 10 ** Math.floor(Math.log10(v));
  const n = v / pow;
  const step = n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10;
  return step * pow;
}

function compact(v: number): string {
  return v >= 10_000 ? `${Math.round(v / 1000)}K` : v.toLocaleString();
}

export interface ColumnDatum {
  key: string;
  label: string; // axis label (short)
  value: number;
  tooltip: string[]; // lines shown on hover
}

export function ColumnChart({ data, formatValue, ariaLabel }: { data: ColumnDatum[]; formatValue: (v: number) => string; ariaLabel: string }) {
  const [active, setActive] = useState<number | null>(null);
  const max = niceMax(Math.max(0, ...data.map((d) => d.value)));
  const ticks = [0, max / 2, max];
  const peak = data.reduce((best, d, i) => (d.value > (data[best]?.value ?? -1) ? i : best), 0);
  const labelEvery = Math.ceil(data.length / 6);

  return (
    <div>
      <div className="relative h-56 pl-12" role="group" aria-label={ariaLabel}>
        {/* gridlines + y ticks */}
        {ticks.map((t) => (
          <div key={t} className="pointer-events-none absolute right-0 left-12 border-t border-stone-100" style={{ bottom: `${(t / max) * 100}%` }}>
            <span className="absolute -top-2 -left-12 w-10 text-right text-[11px] tabular-nums text-stone-400">{compact(t / 100)}</span>
          </div>
        ))}
        <div className="relative flex h-full items-end gap-[2px]">
          {data.map((d, i) => {
            const h = (d.value / max) * 100;
            return (
              <button
                key={d.key}
                type="button"
                className="group relative flex h-full flex-1 items-end justify-center focus:outline-none"
                onMouseEnter={() => setActive(i)}
                onMouseLeave={() => setActive(null)}
                onFocus={() => setActive(i)}
                onBlur={() => setActive(null)}
                aria-label={`${d.label}: ${d.tooltip.join(', ')}`}
              >
                <span
                  className={`block w-full max-w-6 rounded-t-[4px] transition-colors ${active === i ? 'bg-herb-800' : 'bg-herb-600'} ${d.value === 0 ? 'opacity-0' : ''}`}
                  style={{ height: `${Math.max(h, d.value > 0 ? 1 : 0)}%` }}
                />
                {i === peak && d.value > 0 && (
                  <span
                    className={`absolute -translate-y-1 whitespace-nowrap text-[11px] font-semibold tabular-nums text-stone-700 ${
                      i > data.length * 0.75 ? 'right-0' : i < data.length * 0.25 ? 'left-0' : ''
                    }`}
                    style={{ bottom: `${h}%` }}
                  >
                    {formatValue(d.value)}
                  </span>
                )}
                {active === i && (
                  <span className={`absolute bottom-full z-10 mb-2 w-max max-w-48 ${i > data.length * 0.75 ? 'right-0' : i < data.length * 0.25 ? 'left-0' : ''}`}>
                  <span className="block rounded-lg bg-stone-900 px-2.5 py-1.5 text-left text-xs text-white shadow-lg">
                    <span className="block font-semibold">{d.label}</span>
                    {d.tooltip.map((t) => (
                      <span key={t} className="block tabular-nums">
                        {t}
                      </span>
                    ))}
                  </span>
                  </span>
                )}
              </button>
            );
          })}
        </div>
      </div>
      <div className="mt-1.5 flex gap-[2px] pl-12">
        {data.map((d, i) => (
          <span key={d.key} className="flex-1 overflow-visible whitespace-nowrap text-center text-[10px] text-stone-400">
            {i % labelEvery === 0 ? d.label : ''}
          </span>
        ))}
      </div>
    </div>
  );
}

export interface BarDatum {
  key: string;
  label: string;
  value: number;
  display: string;
}

/** Horizontal ranked bars, value at the tip. */
export function BarList({ data, empty = 'No data yet' }: { data: BarDatum[]; empty?: string }) {
  if (data.length === 0) return <p className="py-6 text-center text-sm text-stone-500">{empty}</p>;
  const max = Math.max(...data.map((d) => d.value), 1);
  return (
    <ul className="space-y-2.5">
      {data.map((d) => (
        <li key={d.key} className="grid grid-cols-[minmax(0,9rem)_1fr] items-center gap-3 text-sm" title={`${d.label}: ${d.display}`}>
          <span className="truncate text-stone-700">{d.label}</span>
          <span className="flex items-center gap-2">
            <span className="h-3 rounded-r-[4px] bg-herb-600" style={{ width: `${(d.value / max) * 85}%`, minWidth: d.value > 0 ? 3 : 0 }} />
            <span className="shrink-0 text-xs font-semibold tabular-nums text-stone-700">{d.display}</span>
          </span>
        </li>
      ))}
    </ul>
  );
}

/** Collapsible table view (accessibility + exact values). */
export function DataTable({ columns, rows }: { columns: string[]; rows: (string | number)[][] }) {
  return (
    <details className="mt-3 text-sm">
      <summary className="cursor-pointer text-xs font-semibold text-herb-700">Show as table</summary>
      <div className="mt-2 max-h-64 overflow-auto rounded-lg ring-1 ring-stone-100">
        <table className="w-full text-left text-xs">
          <thead className="bg-cream-50 text-stone-500">
            <tr>{columns.map((c) => <th key={c} className="px-3 py-1.5 font-semibold">{c}</th>)}</tr>
          </thead>
          <tbody className="divide-y divide-stone-100">
            {rows.map((r, i) => (
              <tr key={i}>{r.map((c, j) => <td key={j} className="px-3 py-1.5 tabular-nums">{c}</td>)}</tr>
            ))}
          </tbody>
        </table>
      </div>
    </details>
  );
}
