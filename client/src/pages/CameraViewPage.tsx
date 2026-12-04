import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import type { CameraViewPayload } from '@foodtech/shared';
import { Alert } from '../components/Alert';
import { buttonClasses } from '../components/Button';
import { MockStream } from '../components/MockStream';
import { PageHeader } from '../components/PageBits';
import { FullPageSpinner } from '../components/Spinner';
import { useSocketEvent } from '../hooks/useRealtime';
import { orderApi } from '../services/shopService';

const RECHECK_MS = 15_000;

/**
 * Phase 10 — customer view of the kitchen camera. The access token lives in
 * the URL fragment (#…), is sent only as a request header, and is
 * re-validated every 15 s so access stops as soon as it expires or is revoked.
 */
export default function CameraViewPage() {
  const [token] = useState(() => window.location.hash.slice(1));
  const [view, setView] = useState<CameraViewPayload | null>(null);
  const [denied, setDenied] = useState<string | null>(token ? null : 'This camera link is missing its access token.');
  const [now, setNow] = useState(Date.now());

  useEffect(() => {
    if (!token) return;
    let stopped = false;
    const check = () =>
      orderApi
        .cameraView(token)
        .then((v) => !stopped && setView(v))
        .catch((e: Error) => {
          if (stopped) return;
          setView(null);
          setDenied(e.message);
        });
    void check();
    const id = setInterval(check, RECHECK_MS);
    const tick = setInterval(() => setNow(Date.now()), 1000);
    return () => {
      stopped = true;
      clearInterval(id);
      clearInterval(tick);
    };
  }, [token]);

  useSocketEvent('camera:session', (s) => {
    if (s.status === 'ENDED' && view?.session.id === s.sessionId) {
      setView(null);
      setDenied('The kitchen camera was switched off.');
    }
  });
  useSocketEvent('order:updated', (o) => {
    if (view?.order?.id === o.id && !['ACCEPTED', 'PREPARING'].includes(o.status)) {
      setView(null);
      setDenied('Camera access ended because your order moved on.');
    }
  });

  const remaining = view ? Math.max(0, Date.parse(view.expiresAt) - now) : 0;
  useEffect(() => {
    if (view && remaining === 0) {
      setView(null);
      setDenied('Your camera access has expired.');
    }
  }, [view, remaining]);

  if (denied) {
    return (
      <div className="mx-auto max-w-lg py-12 text-center">
        <PageHeader title="Kitchen camera" />
        <Alert tone="error">{denied}</Alert>
        <Link to="/orders" className={buttonClasses('primary', 'md', 'mt-6')}>
          Back to my orders
        </Link>
      </div>
    );
  }
  if (!view) return <FullPageSpinner label="Connecting to the kitchen…" />;

  const mm = Math.floor(remaining / 60000);
  const ss = Math.floor((remaining % 60000) / 1000).toString().padStart(2, '0');

  return (
    <div className="mx-auto max-w-3xl">
      <PageHeader
        eyebrow={view.order ? `Order #${view.order.orderNumber}` : 'Kitchen'}
        title="Watch your meal being made"
        actions={
          <span className="rounded-full bg-cream-100 px-3 py-1 text-sm font-semibold tabular-nums text-stone-700 ring-1 ring-cream-200" data-testid="camera-expiry">
            Access ends in {mm}:{ss}
          </span>
        }
      />
      <MockStream title={view.session.title} />
      <p className="mt-3 text-xs text-stone-500">
        This link is private to your account and expires automatically. It stops working when your order is ready.
      </p>
      {view.order && (
        <Link to={`/orders/${view.order.id}`} className={buttonClasses('secondary', 'md', 'mt-4')}>
          Back to order
        </Link>
      )}
    </div>
  );
}
