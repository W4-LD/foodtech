import { lazy, Suspense } from 'react';
import { Route, Routes } from 'react-router-dom';
import { FullPageSpinner } from './components/Spinner';
import { GuestRoute } from './components/GuestRoute';
import { ProtectedRoute } from './components/ProtectedRoute';
import { AppLayout } from './layouts/AppLayout';
import { AuthLayout } from './layouts/AuthLayout';
import { AdminLayout, KitchenLayout } from './layouts/SectionLayouts';
import BuilderPage from './pages/BuilderPage';
import CameraViewPage from './pages/CameraViewPage';
import CartPage from './pages/CartPage';
import CustomerDashboardPage from './pages/CustomerDashboardPage';
import HomePage from './pages/HomePage';
import LoginPage from './pages/LoginPage';
import MenuPage from './pages/MenuPage';
import NotFoundPage from './pages/NotFoundPage';
import OrderDetailPage from './pages/OrderDetailPage';
import OrdersPage from './pages/OrdersPage';
import ProfilePage from './pages/ProfilePage';
import RegisterPage from './pages/RegisterPage';
import SavedMealsPage from './pages/SavedMealsPage';

// Staff areas are code-split so customers never download them.
const AdminDashboardPage = lazy(() => import('./pages/AdminDashboardPage'));
const AdminIngredientsPage = lazy(() => import('./pages/AdminIngredientsPage'));
const AdminMealsPage = lazy(() => import('./pages/AdminMealsPage'));
const KitchenCameraPage = lazy(() => import('./pages/KitchenCameraPage'));
const KitchenDashboardPage = lazy(() => import('./pages/KitchenDashboardPage'));
const KitchenInventoryPage = lazy(() => import('./pages/KitchenInventoryPage'));
const ops = () => import('./pages/AdminOpsPages');
const AdminAuditPage = lazy(() => ops().then((m) => ({ default: m.AdminAuditPage })));
const AdminOrdersPage = lazy(() => ops().then((m) => ({ default: m.AdminOrdersPage })));
const AdminSettingsPage = lazy(() => ops().then((m) => ({ default: m.AdminSettingsPage })));
const AdminUsersPage = lazy(() => ops().then((m) => ({ default: m.AdminUsersPage })));

/**
 * Route guards mirror the API's rules (ADMIN is always allowed); the API
 * enforces them regardless. Keep utils/access.ts in sync with this file.
 */
export default function App() {
  return (
    <Suspense fallback={<FullPageSpinner />}>
    <Routes>
      <Route element={<AppLayout />}>
        <Route index element={<HomePage />} />

        {/* Public browsing (Phases 3–4) */}
        <Route path="menu" element={<MenuPage />} />
        <Route path="builder" element={<BuilderPage />} />

        {/* Any signed-in user */}
        <Route element={<ProtectedRoute />}>
          <Route path="profile" element={<ProfilePage />} />
        </Route>

        {/* Customers */}
        <Route element={<ProtectedRoute roles={['CUSTOMER']} />}>
          <Route path="dashboard" element={<CustomerDashboardPage />} />
          <Route path="cart" element={<CartPage />} />
          <Route path="orders" element={<OrdersPage />} />
          <Route path="orders/:id" element={<OrderDetailPage />} />
          <Route path="saved-meals" element={<SavedMealsPage />} />
          <Route path="camera" element={<CameraViewPage />} />
        </Route>

        {/* Kitchen (Phases 6, 9, 10) */}
        <Route element={<ProtectedRoute roles={['CHEF']} />}>
          <Route path="kitchen" element={<KitchenLayout />}>
            <Route index element={<KitchenDashboardPage />} />
            <Route path="inventory" element={<KitchenInventoryPage />} />
            <Route path="camera" element={<KitchenCameraPage />} />
          </Route>
        </Route>

        {/* Admin (Phases 2, 3, 11) */}
        <Route element={<ProtectedRoute roles={['ADMIN']} />}>
          <Route path="admin" element={<AdminLayout />}>
            <Route index element={<AdminDashboardPage />} />
            <Route path="ingredients" element={<AdminIngredientsPage />} />
            <Route path="meals" element={<AdminMealsPage />} />
            <Route path="orders" element={<AdminOrdersPage />} />
            <Route path="users" element={<AdminUsersPage />} />
            <Route path="audit" element={<AdminAuditPage />} />
            <Route path="settings" element={<AdminSettingsPage />} />
          </Route>
        </Route>

        <Route path="*" element={<NotFoundPage />} />
      </Route>

      {/* Signed-out only */}
      <Route element={<GuestRoute />}>
        <Route element={<AuthLayout />}>
          <Route path="login" element={<LoginPage />} />
          <Route path="register" element={<RegisterPage />} />
        </Route>
      </Route>
    </Routes>
    </Suspense>
  );
}
