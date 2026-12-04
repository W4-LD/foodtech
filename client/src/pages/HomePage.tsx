import { Link } from 'react-router-dom';
import { ROLE_HOME_PATH } from '@foodtech/shared';
import { buttonClasses } from '../components/Button';
import { useAuth } from '../hooks/useAuth';
import { APP_TAGLINE } from '../utils/constants';

const FEATURES = [
  {
    title: 'Custom meal builder',
    body: 'Choose each ingredient and quantity. Price, calories and macros update as you build.',
  },
  {
    title: 'Straight to the kitchen',
    body: 'Chefs see incoming orders and move them from accepted to preparing to ready.',
  },
  {
    title: 'Live order status',
    body: 'Follow your order in real time, then save it and reorder in one tap.',
  },
];

export default function HomePage() {
  const { user } = useAuth();

  return (
    <div className="py-6 sm:py-12">
      <section className="max-w-3xl">
        <span className="inline-flex items-center rounded-full bg-tomato-50 px-3 py-1 text-xs font-semibold text-tomato-700 ring-1 ring-inset ring-tomato-100">
          Fresh, customizable, transparent
        </span>
        <h1 className="mt-5 text-4xl font-bold leading-[1.1] tracking-tight text-herb-900 sm:text-6xl">
          {APP_TAGLINE}
        </h1>
        <p className="mt-5 max-w-xl text-lg text-stone-600">
          A food ordering platform where you control what’s on the plate — and know exactly what’s in it.
        </p>
        <div className="mt-8 flex flex-wrap gap-3">
          {user ? (
            <Link to={ROLE_HOME_PATH[user.role]} className={buttonClasses('primary', 'lg')}>
              Go to my dashboard
            </Link>
          ) : (
            <>
              <Link to="/builder" className={buttonClasses('primary', 'lg')}>
                Build your meal
              </Link>
              <Link to="/menu" className={buttonClasses('secondary', 'lg')}>
                See the menu
              </Link>
            </>
          )}
        </div>
      </section>

      <section className="mt-16 grid gap-4 sm:grid-cols-3">
        {FEATURES.map((f, i) => (
          <div key={f.title} className="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-200/70">
            <span className="grid size-9 place-items-center rounded-xl bg-herb-50 text-sm font-bold text-herb-800">
              {i + 1}
            </span>
            <h3 className="mt-4 font-semibold text-stone-900">{f.title}</h3>
            <p className="mt-1.5 text-sm text-stone-600">{f.body}</p>
          </div>
        ))}
      </section>
    </div>
  );
}
