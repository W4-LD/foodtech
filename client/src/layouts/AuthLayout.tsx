import { Outlet } from 'react-router-dom';
import { Logo } from '../components/Logo';
import { APP_TAGLINE } from '../utils/constants';

const MACROS = [
  { label: 'Protein', value: '42g', bar: 'w-[70%] bg-herb-500' },
  { label: 'Carbs', value: '55g', bar: 'w-[85%] bg-tomato-500' },
  { label: 'Fat', value: '18g', bar: 'w-[35%] bg-amber-400' },
];

/** Split screen: brand panel on the left (desktop), form on the right. */
export function AuthLayout() {
  return (
    <div className="grid min-h-dvh lg:grid-cols-2">
      <aside className="relative hidden overflow-hidden bg-herb-900 p-12 text-cream-50 lg:flex lg:flex-col lg:justify-between">
        <Logo light />
        <div className="relative z-10 max-w-md">
          <h2 className="text-4xl font-bold leading-tight tracking-tight">{APP_TAGLINE}</h2>
          <p className="mt-4 text-herb-100/80">
            Pick every ingredient, watch the price and macros update as you go, and send it straight to the kitchen.
          </p>
          {/* Decorative preview of the meal builder (illustration only) */}
          <div className="mt-10 rounded-2xl bg-white/5 p-5 ring-1 ring-white/10" aria-hidden="true">
            <div className="flex items-baseline justify-between">
              <span className="text-sm text-herb-100/70">Your bowl</span>
              <span className="text-2xl font-bold">620 kcal</span>
            </div>
            <div className="mt-4 space-y-3">
              {MACROS.map((m) => (
                <div key={m.label}>
                  <div className="mb-1 flex justify-between text-xs text-herb-100/70">
                    <span>{m.label}</span>
                    <span>{m.value}</span>
                  </div>
                  <div className="h-1.5 rounded-full bg-white/10">
                    <div className={`h-full rounded-full ${m.bar}`} />
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
        <p className="text-xs text-herb-100/50">Illustration of the meal builder.</p>
        <div className="pointer-events-none absolute -right-24 -top-24 size-96 rounded-full bg-herb-700/40 blur-3xl" />
        <div className="pointer-events-none absolute -bottom-32 left-10 size-80 rounded-full bg-tomato-500/20 blur-3xl" />
      </aside>

      <main className="flex flex-col px-4 py-8 sm:px-8">
        <div className="lg:hidden">
          <Logo />
        </div>
        <div className="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center py-10">
          <Outlet />
        </div>
      </main>
    </div>
  );
}
