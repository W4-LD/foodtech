import { ROLE_LABELS } from '@foodtech/shared';
import { Card } from '../components/Card';
import { RoleBadge } from '../components/RoleBadge';
import { useAuth } from '../hooks/useAuth';
import { formatDate, initials } from '../utils/format';

export default function ProfilePage() {
  const { user } = useAuth();
  if (!user) return null; // ProtectedRoute guarantees a user

  const rows: [string, React.ReactNode][] = [
    ['Name', user.name],
    ['Email', user.email],
    ['Phone', user.phone ?? 'Not set'],
    ['Role', <span className="flex items-center gap-2"><RoleBadge role={user.role} /> {ROLE_LABELS[user.role]}</span>],
    ['Member since', formatDate(user.createdAt)],
  ];

  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8 flex items-center gap-4">
        <span className="grid size-16 place-items-center rounded-2xl bg-herb-800 text-xl font-bold text-cream-50">
          {initials(user.name)}
        </span>
        <div>
          <h1 className="text-2xl font-bold text-herb-900">{user.name}</h1>
          <p className="text-sm text-stone-600">{user.email}</p>
        </div>
      </div>

      <Card title="Profile" description="Your account details">
        <dl className="divide-y divide-stone-100">
          {rows.map(([label, value]) => (
            <div key={label} className="grid grid-cols-3 gap-4 py-3 text-sm">
              <dt className="text-stone-500">{label}</dt>
              <dd className="col-span-2 font-medium text-stone-900 break-all">{value}</dd>
            </div>
          ))}
        </dl>
      </Card>
    </div>
  );
}
