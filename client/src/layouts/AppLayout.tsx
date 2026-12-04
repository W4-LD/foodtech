import { Outlet } from 'react-router-dom';
import { Header } from '../components/Header';
import { APP_NAME } from '../utils/constants';

export function AppLayout() {
  return (
    <div className="flex min-h-dvh flex-col">
      <Header />
      <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 sm:py-10">
        <Outlet />
      </main>
      <footer className="border-t border-stone-200/70 py-6 text-center text-xs text-stone-500">
        © {new Date().getFullYear()} {APP_NAME}
      </footer>
    </div>
  );
}
