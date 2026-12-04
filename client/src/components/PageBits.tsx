import type { ReactNode } from 'react';
import { NavLink } from 'react-router-dom';

export function PageHeader({ eyebrow, title, description, actions }: { eyebrow?: string; title: string; description?: string; actions?: ReactNode }) {
  return (
    <div className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        {eyebrow && <p className="text-sm font-semibold text-tomato-600">{eyebrow}</p>}
        <h1 className="mt-1 text-2xl font-bold tracking-tight text-herb-900 sm:text-3xl">{title}</h1>
        {description && <p className="mt-1.5 max-w-2xl text-sm text-stone-600">{description}</p>}
      </div>
      {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
    </div>
  );
}

export function EmptyState({ title, body, action }: { title: string; body?: string; action?: ReactNode }) {
  return (
    <div className="rounded-2xl border border-dashed border-stone-300 bg-white/60 px-6 py-12 text-center">
      <p className="font-semibold text-stone-800">{title}</p>
      {body && <p className="mx-auto mt-1 max-w-sm text-sm text-stone-500">{body}</p>}
      {action && <div className="mt-5 flex justify-center">{action}</div>}
    </div>
  );
}

/** Horizontal tab bar for sections (kitchen, admin). Scrolls on mobile. */
export function SubNav({ items }: { items: { to: string; label: string; end?: boolean }[] }) {
  return (
    <nav className="-mx-4 mb-6 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="Section">
      <div className="flex w-max gap-1 rounded-xl bg-cream-100 p-1 ring-1 ring-cream-200">
        {items.map((i) => (
          <NavLink
            key={i.to}
            to={i.to}
            end={i.end}
            className={({ isActive }) =>
              `whitespace-nowrap rounded-lg px-3.5 py-1.5 text-sm font-medium transition-colors ${
                isActive ? 'bg-white text-herb-900 shadow-sm' : 'text-stone-600 hover:text-stone-900'
              }`
            }
          >
            {i.label}
          </NavLink>
        ))}
      </div>
    </nav>
  );
}

export function Pagination({ page, pageSize, total, onPage }: { page: number; pageSize: number; total: number; onPage: (p: number) => void }) {
  const pages = Math.max(1, Math.ceil(total / pageSize));
  if (pages <= 1) return null;
  const btn = 'rounded-lg px-3 py-1.5 text-sm font-medium ring-1 ring-inset ring-stone-300 hover:bg-cream-100 disabled:opacity-40';
  return (
    <div className="mt-4 flex items-center justify-between text-sm text-stone-600">
      <span>
        Page {page} of {pages} · {total} total
      </span>
      <div className="flex gap-2">
        <button className={btn} disabled={page <= 1} onClick={() => onPage(page - 1)}>
          Previous
        </button>
        <button className={btn} disabled={page >= pages} onClick={() => onPage(page + 1)}>
          Next
        </button>
      </div>
    </div>
  );
}
