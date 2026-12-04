import { Link } from 'react-router-dom';
import { buttonClasses } from '../components/Button';

export default function NotFoundPage() {
  return (
    <div className="mx-auto max-w-md py-20 text-center">
      <p className="text-sm font-semibold text-tomato-600">404</p>
      <h1 className="mt-1 text-2xl font-bold text-herb-900">Page not found</h1>
      <p className="mt-3 text-sm text-stone-600">That page isn’t on the menu.</p>
      <Link to="/" className={buttonClasses('primary', 'md', 'mt-6')}>
        Back home
      </Link>
    </div>
  );
}
