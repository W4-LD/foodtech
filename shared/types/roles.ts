/**
 * User roles. Must stay in sync with the `Role` enum in prisma/schema.prisma.
 */
export const ROLES = ['CUSTOMER', 'CHEF', 'ADMIN'] as const;

export type Role = (typeof ROLES)[number];

export const ROLE_LABELS: Record<Role, string> = {
  CUSTOMER: 'Customer',
  CHEF: 'Chef / Kitchen',
  ADMIN: 'Administrator',
};

/**
 * Where each role lands after login.
 */
export const ROLE_HOME_PATH: Record<Role, string> = {
  CUSTOMER: '/dashboard',
  CHEF: '/kitchen',
  ADMIN: '/admin',
};

/**
 * Access rule shared by backend middleware and frontend route guards:
 * ADMIN can access everything; any other role needs to be explicitly allowed.
 */
export function roleHasAccess(userRole: Role, allowed: readonly Role[]): boolean {
  return userRole === 'ADMIN' || allowed.includes(userRole);
}
