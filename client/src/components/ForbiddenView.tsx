import { Link } from 'react-router-dom';
import { ROLE_HOME_PATH } from '@foodtech/shared';
import type { Role } from '../types';
import { buttonClasses } from './Button';
import { RoleBadge } from './RoleBadge';

export function ForbiddenView({ role }: { role: Role }) {
  return (
    <div className="mx-auto flex max-w-md flex-col items-center py-20 text-center" data-testid="forbidden">
      <span className="grid size-14 place-items-center rounded-2xl bg-tomato-50 text-tomato-600 ring-1 ring-tomato-100">
        <svg viewBox="0 0 24 24" className="size-7" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
          <rect x="5" y="11" width="14" height="9" rx="2" />
          <path d="M8 11V8a4 4 0 1 1 8 0v3" />
        </svg>
      </span>
      <p className="mt-5 text-sm font-semibold text-tomato-600">403 — Access denied</p>
      <h1 className="mt-1 text-2xl font-bold text-herb-900">This area isn’t available to your role</h1>
      <p className="mt-3 flex items-center gap-2 text-sm text-stone-600">
        You’re signed in as <RoleBadge role={role} />
      </p>
      <Link to={ROLE_HOME_PATH[role]} className={buttonClasses('primary', 'md', 'mt-6')}>
        Go to my dashboard
      </Link>
    </div>
  );
}
