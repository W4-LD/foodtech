import { useState } from 'react';
import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { MockStream } from '../components/MockStream';
import { PageHeader } from '../components/PageBits';
import { FullPageSpinner } from '../components/Spinner';
import { useApiQuery } from '../hooks/useApiQuery';
import { useToast } from '../hooks/useToast';
import { ApiError } from '../services/apiClient';
import { kitchenApi } from '../services/staffService';
import { formatDateTime } from '../utils/format';

/** Phase 10 — staff control of the kitchen camera session. */
export default function KitchenCameraPage() {
  const { data, error, loading, reload } = useApiQuery(kitchenApi.cameraSession);
  const [busy, setBusy] = useState(false);
  const toast = useToast();

  async function act(fn: () => Promise<unknown>) {
    setBusy(true);
    try {
      await fn();
      reload();
    } catch (e) {
      toast.show(e instanceof ApiError ? e.message : 'Something went wrong', 'error');
    } finally {
      setBusy(false);
    }
  }

  if (loading && data === null && !error) return <FullPageSpinner />;
  if (error) return <Alert tone="error">{error.message}</Alert>;

  return (
    <>
      <PageHeader
        eyebrow="Kitchen camera"
        title={data ? 'Camera is live' : 'Camera is off'}
        description="While live, customers whose order is accepted or being prepared can request a private viewing link that expires after a few minutes."
        actions={
          data ? (
            <Button variant="danger" loading={busy} onClick={() => act(() => kitchenApi.endCamera(data.id))}>
              End session
            </Button>
          ) : (
            <Button loading={busy} onClick={() => act(() => kitchenApi.startCamera('Kitchen live'))} data-testid="start-camera">
              Go live
            </Button>
          )
        }
      />
      {data ? (
        <div className="grid gap-6 lg:grid-cols-[1fr_280px]">
          <MockStream title={data.title} />
          <Card title="Session">
            <dl className="space-y-2 text-sm">
              <div><dt className="text-stone-500">Started</dt><dd className="font-medium">{formatDateTime(data.startedAt)}</dd></div>
              <div><dt className="text-stone-500">By</dt><dd className="font-medium">{data.startedBy?.name ?? '—'}</dd></div>
              <div><dt className="text-stone-500">Active viewer links</dt><dd className="text-2xl font-bold tabular-nums text-herb-900">{data.activeViewers}</dd></div>
            </dl>
            <Button variant="secondary" size="sm" className="mt-4" onClick={reload}>
              Refresh
            </Button>
          </Card>
        </div>
      ) : (
        <Alert>The stream is simulated for now. Ending a session immediately revokes every customer link.</Alert>
      )}
    </>
  );
}
