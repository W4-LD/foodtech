import { Navigate, Outlet, useLocation } from 'react-router-dom';
import { roleHasAccess } from '@foodtech/shared';
import { useAuth } from '../hooks/useAuth';
import type { Role } from '../types';
import { FullPageSpinner } from './Spinner';
import { ForbiddenView } from './ForbiddenView';

/**
 * Guards child routes. Without `roles`, any signed-in user may enter.
 * This is a UX convenience only — the API enforces the same rules.
 */
export function ProtectedRoute({ roles }: { roles?: Role[] }) {
  const { user, status, loggedOut } = useAuth();
  const location = useLocation();

  if (status === 'loading') return <FullPageSpinner label="Checking your session…" />;

  if (!user) {
    // Remember the page for deep links / expired sessions, not after a deliberate logout.
    return <Navigate to="/login" replace state={loggedOut ? null : { from: location.pathname + location.search }} />;
  }

  if (roles && !roleHasAccess(user.role, roles)) {
    return <ForbiddenView role={user.role} />;
  }

  return <Outlet />;
}
