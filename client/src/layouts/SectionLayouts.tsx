import { Outlet } from 'react-router-dom';
import { SubNav } from '../components/PageBits';

export function KitchenLayout() {
  return (
    <>
      <SubNav
        items={[
          { to: '/kitchen', label: 'Order board', end: true },
          { to: '/kitchen/inventory', label: 'Inventory' },
          { to: '/kitchen/camera', label: 'Camera' },
        ]}
      />
      <Outlet />
    </>
  );
}

export function AdminLayout() {
  return (
    <>
      <SubNav
        items={[
          { to: '/admin', label: 'Overview', end: true },
          { to: '/admin/ingredients', label: 'Ingredients' },
          { to: '/admin/meals', label: 'Meals' },
          { to: '/admin/orders', label: 'Orders' },
          { to: '/admin/users', label: 'Users' },
          { to: '/admin/audit', label: 'Audit log' },
          { to: '/admin/settings', label: 'Settings' },
        ]}
      />
      <Outlet />
    </>
  );
}
