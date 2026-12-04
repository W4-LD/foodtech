import { Link } from 'react-router-dom';
import { APP_NAME } from '../utils/constants';

export function Logo({ to = '/', light = false }: { to?: string; light?: boolean }) {
  return (
    <Link to={to} className="flex items-center gap-2.5 font-bold tracking-tight">
      <svg viewBox="0 0 32 32" className="size-8 shrink-0" aria-hidden="true">
        <rect width="32" height="32" rx="8" fill={light ? '#fef3c7' : '#14532d'} />
        <circle cx="16" cy="16" r="8" fill="none" stroke={light ? '#14532d' : '#fef3c7'} strokeWidth="2.5" />
        <circle cx="16" cy="16" r="3" fill="#f2602b" />
      </svg>
      <span className={`text-lg ${light ? 'text-cream-50' : 'text-herb-900'}`}>{APP_NAME}</span>
    </Link>
  );
}
