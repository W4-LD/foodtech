import { Navigate, Outlet, useLocation } from 'react-router-dom';
import { useAuth } from '../hooks/useAuth';
import { postLoginPath } from '../utils/access';
import { FullPageSpinner } from './Spinner';

/** Login / register: signed-in users go back where they came from, or to their dashboard. */
export function GuestRoute() {
  const { user, status } = useAuth();
  const from = (useLocation().state as { from?: string } | null)?.from;
  if (status === 'loading') return <FullPageSpinner />;
  if (user) return <Navigate to={postLoginPath(from, user.role)} replace />;
  return <Outlet />;
}
