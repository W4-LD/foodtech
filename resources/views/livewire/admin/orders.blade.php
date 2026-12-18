<div wire:poll.30s>
    <div class="flex flex-wrap gap-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Code, name or phone" class="input w-60">
        <select wire:model.live="status" class="input w-48"><option value="">All statuses</option>@foreach (\App\Enums\OrderStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select>
        <select wire:model.live="type" class="input w-40"><option value="">All types</option><option value="single">Orders</option><option value="subscription">Plan meals</option></select>
        <input type="date" wire:model.live="date" class="input w-44">
    </div>
    <div class="card mt-4 overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th>Type</th><th>Status</th><th>Driver</th><th class="text-right">Total</th></tr></thead>
            <tbody>
                @forelse ($orders as $o)
                    <tr wire:key="ao{{ $o->id }}" class="hover:bg-stone-50">
                        <td class="font-semibold"><a href="{{ route('admin.orders.show', $o) }}" class="hover:text-brand-700">{{ $o->code }}</a></td>
                        <td><p>{{ $o->customer_name }}</p><p class="text-xs text-stone-500">{{ $o->customer_phone }}{{ $o->user_id ? '' : ' · guest' }}</p></td>
                        <td class="text-stone-500">{{ $o->created_at->format('j M H:i') }}</td>
                        <td>{{ $o->type === 'subscription' ? 'Plan' : 'Order' }}</td>
                        <td><x-status-badge :status="$o->status" /></td>
                        <td class="text-stone-600">{{ $o->assignment?->driver?->user?->name ?? '—' }}</td>
                        <td class="text-right font-semibold">{{ money($o->total_cents) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-stone-500">No orders match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</div>
