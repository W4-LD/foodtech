import { useId, type ReactNode, type SelectHTMLAttributes, type TextareaHTMLAttributes } from 'react';

const fieldBase =
  'block w-full rounded-xl border bg-white px-3.5 text-sm text-stone-900 shadow-xs transition focus:outline-none focus:ring-4';
const fieldOk = 'border-stone-300 focus:border-herb-600 focus:ring-herb-100';
const fieldErr = 'border-tomato-500 focus:ring-tomato-100';

function FieldShell({ id, label, error, hint, children, className = '' }: { id: string; label: string; error?: string; hint?: string; children: ReactNode; className?: string }) {
  return (
    <div className={className}>
      <label htmlFor={id} className="mb-1.5 block text-sm font-medium text-stone-700">
        {label}
      </label>
      {children}
      {error ? (
        <p className="mt-1.5 text-xs font-medium text-tomato-700">{error}</p>
      ) : hint ? (
        <p className="mt-1.5 text-xs text-stone-500">{hint}</p>
      ) : null}
    </div>
  );
}

export function SelectField({
  label,
  error,
  hint,
  className,
  children,
  ...rest
}: SelectHTMLAttributes<HTMLSelectElement> & { label: string; error?: string; hint?: string }) {
  const id = useId();
  return (
    <FieldShell id={id} label={label} error={error} hint={hint} className={className}>
      <select id={id} className={`${fieldBase} h-11 ${error ? fieldErr : fieldOk}`} {...rest}>
        {children}
      </select>
    </FieldShell>
  );
}

export function TextAreaField({
  label,
  error,
  hint,
  className,
  ...rest
}: TextareaHTMLAttributes<HTMLTextAreaElement> & { label: string; error?: string; hint?: string }) {
  const id = useId();
  return (
    <FieldShell id={id} label={label} error={error} hint={hint} className={className}>
      <textarea id={id} rows={3} className={`${fieldBase} py-2.5 ${error ? fieldErr : fieldOk}`} {...rest} />
    </FieldShell>
  );
}

export function Toggle({ label, checked, onChange, description }: { label: string; checked: boolean; onChange: (v: boolean) => void; description?: string }) {
  const id = useId();
  return (
    <div className="flex items-start justify-between gap-4">
      <div>
        <label htmlFor={id} className="text-sm font-medium text-stone-800">
          {label}
        </label>
        {description && <p className="text-xs text-stone-500">{description}</p>}
      </div>
      <button
        id={id}
        type="button"
        role="switch"
        aria-checked={checked}
        onClick={() => onChange(!checked)}
        className={`relative h-6 w-11 shrink-0 rounded-full transition-colors ${checked ? 'bg-herb-600' : 'bg-stone-300'}`}
      >
        <span className={`absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow transition-transform ${checked ? 'translate-x-5' : ''}`} />
      </button>
    </div>
  );
}

/** − n + control with a visible count. */
export function Stepper({
  value,
  min = 0,
  max,
  onChange,
  label,
  disabled,
  size = 'md',
}: {
  value: number;
  min?: number;
  max: number;
  onChange: (v: number) => void;
  label: string;
  disabled?: boolean;
  size?: 'sm' | 'md';
}) {
  const btn = `grid place-items-center rounded-lg font-bold text-herb-900 ring-1 ring-inset ring-stone-300 transition hover:bg-cream-100 disabled:cursor-not-allowed disabled:opacity-40 ${
    size === 'sm' ? 'size-8 text-base' : 'size-9 text-lg'
  }`;
  return (
    <div className="flex items-center gap-2" role="group" aria-label={label}>
      <button type="button" className={btn} onClick={() => onChange(value - 1)} disabled={disabled || value <= min} aria-label={`Remove one ${label}`}>
        −
      </button>
      <span className="w-6 text-center text-sm font-semibold tabular-nums" aria-live="polite">
        {value}
      </span>
      <button type="button" className={btn} onClick={() => onChange(value + 1)} disabled={disabled || value >= max} aria-label={`Add one ${label}`}>
        +
      </button>
    </div>
  );
}
