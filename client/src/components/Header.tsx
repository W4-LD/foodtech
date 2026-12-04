import { useState } from 'react';
import { Link, NavLink, useNavigate } from 'react-router-dom';
import { useAuth } from '../hooks/useAuth';
import { useShop } from '../hooks/useShop';
import type { Role } from '../types';
import { initials } from '../utils/format';
import { Button, buttonClasses } from './Button';
import { Logo } from './Logo';
import { NotificationBell } from './NotificationBell';
import { RoleBadge } from './RoleBadge';

interface NavItem {
  to: string;
  label: string;
}

const PUBLIC_NAV: NavItem[] = [
  { to: '/menu', label: 'Menu' },
  { to: '/builder', label: 'Build a meal' },
];

/** Main navigation per role (route guards in App.tsx enforce access). */
const NAV_BY_ROLE: Record<Role, NavItem[]> = {
  CUSTOMER: [
    { to: '/dashboard', label: 'Dashboard' },
    { to: '/menu', label: 'Menu' },
    { to: '/builder', label: 'Build a meal' },
    { to: '/orders', label: 'Orders' },
    { to: '/saved-meals', label: 'Saved' },
  ],
  CHEF: [
    { to: '/kitchen', label: 'Kitchen' },
    { to: '/kitchen/inventory', label: 'Inventory' },
    { to: '/kitchen/camera', label: 'Camera' },
  ],
  ADMIN: [
    { to: '/admin', label: 'Admin' },
    { to: '/kitchen', label: 'Kitchen' },
    { to: '/menu', label: 'Menu' },
    { to: '/builder', label: 'Builder' },
  ],
};

const linkClass = ({ isActive }: { isActive: boolean }) =>
  `rounded-lg px-3 py-2 text-sm font-medium transition-colors ${
    isActive ? 'bg-herb-50 text-herb-800' : 'text-stone-600 hover:bg-cream-100 hover:text-stone-900'
  }`;

function CartLink({ onClick }: { onClick?: () => void }) {
  const { cart } = useShop();
  if (!cart) return null;
  return (
    <Link
      to="/cart"
      onClick={onClick}
      className="relative grid size-10 place-items-center rounded-lg text-stone-700 hover:bg-cream-100"
      aria-label={`Cart, ${cart.itemCount} item${cart.itemCount === 1 ? '' : 's'}`}
      data-testid="cart-link"
    >
      <svg viewBox="0 0 24 24" className="size-5" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
        <path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6" />
        <circle cx="10" cy="20" r="1.2" />
        <circle cx="17" cy="20" r="1.2" />
      </svg>
      {cart.itemCount > 0 && (
        <span className="absolute top-1 right-0.5 grid min-w-4 place-items-center rounded-full bg-herb-700 px-1 text-[10px] font-bold text-white" data-testid="cart-count">
          {cart.itemCount}
        </span>
      )}
    </Link>
  );
}

export function Header() {
  const { user, status, logout } = useAuth();
  const navigate = useNavigate();
  const [menuOpen, setMenuOpen] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);

  const items = user ? NAV_BY_ROLE[user.role] : PUBLIC_NAV;
  const isPrefixActive = (to: string) => to === '/kitchen' || to === '/admin';

  async function handleLogout() {
    setLoggingOut(true);
    try {
      await logout();
    } finally {
      setLoggingOut(false);
      setMenuOpen(false);
      navigate('/login', { replace: true });
    }
  }

  return (
    <header className="sticky top-0 z-30 border-b border-stone-200/70 bg-cream-50/85 backdrop-blur">
      <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
        <div className="flex min-w-0 items-center gap-5">
          <Logo />
          <nav className="hidden items-center gap-0.5 lg:flex" aria-label="Main">
            {items.map((i) => (
              <NavLink key={i.to} to={i.to} end={!isPrefixActive(i.to)} className={linkClass}>
                {i.label}
              </NavLink>
            ))}
          </nav>
        </div>

        <div className="flex items-center gap-1">
          {user && <NotificationBell />}
          <CartLink />
          <div className="ml-2 hidden items-center gap-3 lg:flex">
            {user ? (
              <>
                <Link to="/profile" className="flex items-center gap-2.5 rounded-lg p-1 pr-2 hover:bg-cream-100">
                  <span className="grid size-9 place-items-center rounded-full bg-herb-800 text-xs font-bold text-cream-50">{initials(user.name)}</span>
                  <span className="leading-tight">
                    <span className="block text-sm font-semibold text-stone-900">{user.name}</span>
                    <RoleBadge role={user.role} />
                  </span>
                </Link>
                <Button variant="secondary" size="sm" onClick={handleLogout} loading={loggingOut}>
                  Log out
                </Button>
              </>
            ) : status === 'unauthenticated' ? (
              <>
                <Link to="/login" className={buttonClasses('ghost', 'sm')}>
                  Log in
                </Link>
                <Link to="/register" className={buttonClasses('primary', 'sm')}>
                  Sign up
                </Link>
              </>
            ) : null}
          </div>

          <button
            type="button"
            className="grid size-10 place-items-center rounded-lg text-stone-700 hover:bg-cream-100 lg:hidden"
            aria-label={menuOpen ? 'Close menu' : 'Open menu'}
            aria-expanded={menuOpen}
            aria-controls="mobile-menu"
            onClick={() => setMenuOpen((o) => !o)}
          >
            <svg viewBox="0 0 24 24" className="size-6" fill="none" stroke="currentColor" strokeWidth="2" aria-hidden="true">
              {menuOpen ? <path d="M6 6l12 12M18 6L6 18" /> : <path d="M4 7h16M4 12h16M4 17h16" />}
            </svg>
          </button>
        </div>
      </div>

      {menuOpen && (
        <div id="mobile-menu" className="border-t border-stone-200/70 bg-cream-50 px-4 pb-4 pt-3 lg:hidden">
          {user && (
            <Link to="/profile" onClick={() => setMenuOpen(false)} className="mb-3 flex items-center gap-3 rounded-xl bg-white p-3 ring-1 ring-stone-200/70">
              <span className="grid size-10 place-items-center rounded-full bg-herb-800 text-sm font-bold text-cream-50">{initials(user.name)}</span>
              <div>
                <p className="text-sm font-semibold">{user.name}</p>
                <RoleBadge role={user.role} />
              </div>
            </Link>
          )}
          <nav className="flex flex-col gap-1" aria-label="Mobile">
            {items.map((i) => (
              <NavLink key={i.to} to={i.to} end={!isPrefixActive(i.to)} className={linkClass} onClick={() => setMenuOpen(false)}>
                {i.label}
              </NavLink>
            ))}
            {user && (
              <NavLink to="/profile" className={linkClass} onClick={() => setMenuOpen(false)}>
                Profile
              </NavLink>
            )}
          </nav>
          {user ? (
            <Button variant="secondary" fullWidth className="mt-3" onClick={handleLogout} loading={loggingOut}>
              Log out
            </Button>
          ) : (
            <div className="mt-3 flex flex-col gap-2">
              <Link to="/login" className={buttonClasses('secondary', 'md')} onClick={() => setMenuOpen(false)}>
                Log in
              </Link>
              <Link to="/register" className={buttonClasses('primary', 'md')} onClick={() => setMenuOpen(false)}>
                Sign up
              </Link>
            </div>
          )}
        </div>
      )}
    </header>
  );
}
