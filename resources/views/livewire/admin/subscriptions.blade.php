<div>
    <div class="flex flex-wrap gap-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Customer name or email" class="input w-64">
        <select wire:model.live="status" class="input w-44"><option value="">All</option><option value="active">Active</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select>
    </div>
    <div class="card mt-4 overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Customer</th><th>Package</th><th>Period</th><th>Progress</th><th>Not chosen</th><th>Payment</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($subs as $s)
                    @php($pay = $s->payments->first())
                    <tr wire:key="as{{ $s->id }}">
                        <td><p class="font-medium">{{ $s->user->name }}</p><p class="text-xs text-stone-500">{{ $s->phone }}</p></td>
                        <td>{{ $s->package->name }}<p class="text-xs text-stone-500">{{ money($s->price_cents) }}</p></td>
                        <td class="whitespace-nowrap text-stone-600">{{ $s->starts_on->format('j M') }} – {{ $s->ends_on->format('j M') }}</td>
                        <td class="w-40"><div class="h-2 overflow-hidden rounded-full bg-stone-100"><div class="h-full bg-brand-600" style="width: {{ round($s->delivered_count / max(1, $s->meals_total) * 100) }}%"></div></div><p class="mt-1 text-xs text-stone-500">{{ $s->delivered_count }}/{{ $s->meals_total }} delivered</p></td>
                        <td>{{ $s->unchosen_count }}</td>
                        <td>@if ($pay)<span class="badge {{ $pay->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ ucfirst($pay->status) }}</span>@if ($pay->status === 'pending')<button wire:click="markPaid({{ $s->id }})" class="ml-1 text-xs font-semibold text-brand-700">Mark paid</button>@endif @endif</td>
                        <td><span class="badge bg-stone-100 text-stone-700">{{ ucfirst($s->status) }}</span></td>
                        <td class="text-right"><a href="{{ route('admin.subscriptions.show', $s) }}" class="btn-ghost btn-sm">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-10 text-center text-stone-500">No subscriptions.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $subs->links() }}</div>
</div>
