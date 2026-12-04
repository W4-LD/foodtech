import type { Role } from '../types';

const STYLES: Record<Role, string> = {
  CUSTOMER: 'bg-herb-50 text-herb-800 ring-herb-100',
  CHEF: 'bg-tomato-50 text-tomato-700 ring-tomato-100',
  ADMIN: 'bg-stone-900 text-cream-50 ring-stone-900',
};

export function RoleBadge({ role, size = 'sm' }: { role: Role; size?: 'sm' | 'md' }) {
  return (
    <span
      className={`inline-flex items-center rounded-full font-semibold tracking-wide ring-1 ring-inset ${STYLES[role]} ${
        size === 'md' ? 'px-3 py-1 text-xs' : 'px-2 py-0.5 text-[11px]'
      }`}
    >
      {role}
    </span>
  );
}
