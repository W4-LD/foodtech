import { roleHasAccess, ROLE_HOME_PATH, type Role } from '@foodtech/shared';

/** Same rules as the <ProtectedRoute roles> in App.tsx. */
const RULES: [prefix: string, roles: Role[] | 'any'][] = [
  ['/admin', ['ADMIN']],
  ['/kitchen', ['CHEF']],
  ['/dashboard', ['CUSTOMER']],
  ['/cart', ['CUSTOMER']],
  ['/orders', ['CUSTOMER']],
  ['/saved-meals', ['CUSTOMER']],
  ['/camera', ['CUSTOMER']],
  ['/profile', 'any'],
  ['/builder', 'any'],
  ['/menu', 'any'],
];

export function canVisit(path: string, role: Role): boolean {
  const rule = RULES.find(([prefix]) => path === prefix || path.startsWith(`${prefix}/`));
  if (!rule) return false;
  return rule[1] === 'any' || roleHasAccess(role, rule[1]);
}

/** Where to go after login: back to where the user was, if allowed. */
export function postLoginPath(from: unknown, role: Role): string {
  return typeof from === 'string' && from.startsWith('/') && canVisit(from, role) ? from : ROLE_HOME_PATH[role];
}
