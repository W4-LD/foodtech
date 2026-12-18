<div wire:poll.20s class="grid gap-6 xl:grid-cols-[1fr_380px]">
    <div class="space-y-6">
        <section class="card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-2xl font-bold">{{ $order->code }}</p>
                    <p class="text-sm text-stone-500">Placed {{ $order->created_at->format('D j M Y, H:i') }} · {{ $order->type === 'subscription' ? 'Subscription meal' : 'Order' }} · {{ $order->user ? 'Customer #'.$order->user_id : 'Guest' }}</p>
                </div>
                <x-status-badge :status="$order->status" class="px-3 py-1 text-sm" />
            </div>
            <div class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                <div><p class="font-semibold">{{ $order->customer_name }}</p><p>{{ $order->customer_phone }}</p><p class="text-stone-500">{{ $order->customer_email }}</p></div>
                <div><p>{{ $order->delivery_address }}</p>@if ($order->delivery_instructions)<p class="text-stone-500">“{{ $order->delivery_instructions }}”</p>@endif<p class="text-stone-500">{{ $order->preferred_delivery_at ? 'For '.$order->preferred_delivery_at->format('D j M H:i') : ($order->time_slot ? ucfirst($order->time_slot) : 'ASAP') }}</p></div>
            </div>
            @if ($order->cancel_reason)<p class="mt-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-800">Cancel reason: {{ $order->cancel_reason }}</p>@endif
            @if ($order->assignment?->problem_report)<p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Driver problem: {{ $order->assignment->problem_report }}</p>@endif
        </section>

        <section class="card overflow-hidden">
            <h2 class="p-5 pb-0 font-semibold">Plates (snapshot at order time)</h2>
            <table class="table-base mt-3">
                <thead><tr><th>Plate</th><th>Ingredients</th><th class="text-right">Nutrition / plate</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                    @foreach ($order->items as $i)
                        <tr>
                            <td class="font-semibold">{{ $i->quantity }} × {{ $i->name }}@if ($i->notes)<p class="text-xs font-normal text-amber-700">{{ $i->notes }}</p>@endif</td>
                            <td class="text-xs text-stone-600">{{ $i->ingredients->map(fn ($x) => $x->name.' '.grams($x->amount, $x->unit))->join(' · ') }}</td>
                            <td class="whitespace-nowrap text-right text-xs">{{ round($i->calories) }} kcal · P{{ round($i->protein) }} C{{ round($i->carbs) }} F{{ round($i->fat) }}</td>
                            <td class="text-right font-semibold">{{ money($i->line_total_cents) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="text-sm">
                    <tr><td colspan="3" class="text-right text-stone-500">Delivery</td><td class="text-right">{{ money($order->delivery_fee_cents) }}</td></tr>
                    <tr><td colspan="3" class="text-right font-semibold">Total · {{ number_format($order->total_calories) }} kcal</td><td class="text-right text-lg font-bold">{{ money($order->total_cents) }}</td></tr>
                </tfoot>
            </table>
        </section>

        <section class="card overflow-hidden p-2">
            <div wire:ignore x-data="trackingMap({ dest: @js($order->delivery_lat ? ['lat' => (float) $order->delivery_lat, 'lng' => (float) $order->delivery_lng] : null), driver: @js($live['driver']), channel: null, pollUrl: @js(route('admin.orders.live', $order)), staleAfter: {{ config('foodtech.delivery.stale_after') }} })">
                <div x-ref="map" class="h-72 w-full"></div>
                <p class="p-3 text-sm text-stone-600">Driver: <strong x-text="info?.name ?? '—'"></strong> · ETA <strong x-text="info?.eta_minutes != null ? info.eta_minutes + ' min' : '—'"></strong> · last GPS <strong x-text="lastSeen"></strong></p>
            </div>
        </section>
    </div>

    <aside class="space-y-4">
        <section class="card space-y-3 p-5">
            <h2 class="font-semibold">Change status</h2>
            @if ($next)
                <input wire:model="note" class="input" placeholder="Note (optional)">
                <div class="flex flex-wrap gap-2">
                    @foreach ($next as $s)
                        <button wire:click="setStatus('{{ $s->value }}')" @if ($s === \App\Enums\OrderStatus::Cancelled) wire:confirm="Cancel this order? Stock will be released." @endif @class(['btn-sm', 'btn-danger' => $s === \App\Enums\OrderStatus::Cancelled, 'btn-ghost' => $s !== \App\Enums\OrderStatus::Cancelled])>{{ $s === \App\Enums\OrderStatus::Cancelled ? 'Cancel order' : ($s === \App\Enums\OrderStatus::Ready && $order->status === \App\Enums\OrderStatus::AssignedToDriver ? 'Unassign driver' : $s->label()) }}</button>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-stone-500">This order is closed.</p>
            @endif
        </section>

        @if (in_array($order->status, [\App\Enums\OrderStatus::Ready, \App\Enums\OrderStatus::AssignedToDriver]))
            <section class="card space-y-3 p-5">
                <h2 class="font-semibold">{{ $order->assignment ? 'Reassign driver' : 'Assign a driver' }}</h2>
                <select wire:model="driverId" class="input">
                    <option value="">Choose…</option>
                    @foreach ($drivers as $d)
                        <option value="{{ $d->id }}">{{ $d->user->name }} — {{ $d->is_available ? 'on duty' : 'off duty' }}, {{ $d->active_assignments_count }} active</option>
                    @endforeach
                </select>
                @error('driverId')<p class="error">{{ $message }}</p>@enderror
                <button wire:click="assign" class="btn-primary w-full">Assign & notify</button>
            </section>
        @elseif ($order->assignment)
            <section class="card p-5 text-sm"><h2 class="font-semibold">Driver</h2><p class="mt-2">{{ $order->assignment->driver->user->name }} · {{ ucfirst($order->assignment->status) }}</p></section>
        @endif

        <section class="card p-5 text-sm">
            <h2 class="font-semibold">Payment</h2>
            @forelse ($order->payments as $p)
                <div class="mt-2 flex items-center justify-between"><span>{{ str_replace('_', ' ', $p->method) }} · {{ money($p->amount_cents) }}</span><span class="badge {{ $p->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-100 text-stone-700' }}">{{ ucfirst($p->status) }}</span></div>
                @if ($p->status === 'pending')<button wire:click="markPaid" class="btn-ghost btn-sm mt-2">Mark as paid</button>@endif
            @empty
                <p class="mt-2 text-stone-500">Prepaid via subscription.</p>
            @endforelse
        </section>

        <section class="card p-5">
            <h2 class="font-semibold">History</h2>
            <ol class="mt-3 space-y-3 text-sm">
                @foreach ($order->history->sortByDesc('id') as $h)
                    <li><p class="font-medium">{{ $h->from_status?->label() ? $h->from_status->label().' → ' : '' }}{{ $h->to_status->label() }}</p><p class="text-xs text-stone-500">{{ $h->created_at->format('j M H:i') }} · {{ $h->user?->name ?? 'Customer/System' }}{{ $h->note ? ' · '.$h->note : '' }}</p></li>
                @endforeach
            </ol>
        </section>
    </aside>
</div>
