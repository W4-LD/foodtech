import type { ReactNode } from 'react';
import type { Role } from '../types';
import { RoleBadge } from './RoleBadge';

interface DashboardHeaderProps {
  eyebrow: string;
  title: string;
  role: Role;
  children?: ReactNode;
}

/** Page heading used by every dashboard; always shows the current role. */
export function DashboardHeader({ eyebrow, title, role, children }: DashboardHeaderProps) {
  return (
    <div className="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p className="text-sm font-semibold text-tomato-600">{eyebrow}</p>
        <h1 className="mt-1 text-3xl font-bold tracking-tight text-herb-900 sm:text-4xl">{title}</h1>
        <p className="mt-3 flex items-center gap-2 text-sm text-stone-600" data-testid="current-role">
          Role: <RoleBadge role={role} size="md" />
        </p>
      </div>
      {children}
    </div>
  );
}
