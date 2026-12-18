<div wire:poll.20s class="space-y-5">
    <div class="card flex items-center justify-between p-4">
        <div>
            <p class="text-sm text-stone-500">Status</p>
            <p class="text-lg font-bold">{{ $driver->is_available ? 'On duty' : 'Off duty' }}</p>
        </div>
        <button wire:click="toggleAvailability" @class(['relative h-8 w-14 rounded-full transition', 'bg-brand-600' => $driver->is_available, 'bg-stone-300' => ! $driver->is_available]) role="switch" aria-checked="{{ $driver->is_available ? 'true' : 'false' }}">
            <span @class(['absolute top-1 size-6 rounded-full bg-white shadow transition-all', 'left-7' => $driver->is_available, 'left-1' => ! $driver->is_available])></span>
        </button>
    </div>

    <section>
        <h2 class="mb-2 px-1 text-sm font-semibold uppercase tracking-wide text-stone-500">Active ({{ $active->count() }})</h2>
        <div class="space-y-3">
            @forelse ($active as $a)
                <a wire:key="a{{ $a->id }}" href="{{ route('driver.delivery', $a) }}" class="card block p-4 active:scale-[.99]">
                    <div class="flex items-center justify-between">
                        <p class="text-lg font-bold">{{ $a->order->code }}</p>
                        <span @class(['badge', 'bg-amber-100 text-amber-800' => $a->status === 'assigned', 'bg-sky-100 text-sky-800' => $a->status === 'accepted', 'bg-brand-100 text-brand-800' => $a->status === 'started'])>
                            {{ ['assigned' => 'New — acknowledge', 'accepted' => 'Ready to start', 'started' => 'In progress'][$a->status] }}
                        </span>
                    </div>
                    <p class="mt-2 text-sm">{{ $a->order->delivery_address }}</p>
                    <p class="mt-1 text-xs text-stone-500">{{ $a->order->customer_name }} · {{ $a->order->plateCount() }} plate(s) · {{ $a->order->type === 'subscription' ? 'Prepaid' : 'Collect '.money($a->order->total_cents) }}</p>
                </a>
            @empty
                <div class="card p-8 text-center text-sm text-stone-500">No deliveries assigned. New assignments appear here automatically.</div>
            @endforelse
        </div>
    </section>

    @if ($notifications->isNotEmpty())
        <section class="card px-4 py-1">@include('partials.notifications', ['items' => $notifications])</section>
    @endif

    @if ($done->isNotEmpty())
        <section>
            <h2 class="mb-2 px-1 text-sm font-semibold uppercase tracking-wide text-stone-500">Completed today ({{ $done->count() }})</h2>
            <div class="card divide-y divide-stone-100">
                @foreach ($done as $a)
                    <div class="flex justify-between p-4 text-sm"><span class="font-semibold">{{ $a->order->code }}</span><span class="{{ $a->status === 'delivered' ? 'text-emerald-700' : 'text-rose-600' }}">{{ ucfirst($a->status) }} · {{ $a->updated_at->format('H:i') }}</span></div>
                @endforeach
            </div>
        </section>
    @endif
</div>
