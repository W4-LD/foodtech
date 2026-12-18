@php($dest = $order->delivery_lat ? $order->delivery_lat.','.$order->delivery_lng : urlencode($order->delivery_address))
<div class="space-y-4" wire:poll.30s>
    <a href="{{ route('driver.home') }}" class="text-sm font-medium text-stone-500">← My deliveries</a>
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">{{ $order->code }}</h1>
        <x-status-badge :status="$order->status" />
    </div>

    <div class="card overflow-hidden p-1.5">
        <div wire:ignore x-data="pointMap({ lat: @js($order->delivery_lat ? (float) $order->delivery_lat : null), lng: @js($order->delivery_lng ? (float) $order->delivery_lng : null) })"><div x-ref="map" class="h-56 w-full bg-stone-100"></div></div>
        <div class="grid grid-cols-2 gap-1.5 p-1.5">
            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $dest }}&travelmode=driving" target="_blank" rel="noopener" class="btn-ghost">Google Maps</a>
            <a href="https://waze.com/ul?{{ $order->delivery_lat ? 'll='.$dest : 'q='.$dest }}&navigate=yes" target="_blank" rel="noopener" class="btn-ghost">Waze</a>
        </div>
    </div>

    <div class="card space-y-2 p-4 text-sm">
        <p class="text-base font-semibold">{{ $order->customer_name }}</p>
        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->customer_phone) }}" class="btn-ghost w-full">📞 Call {{ $order->customer_phone }}</a>
        <p>{{ $order->delivery_address }}</p>
        @if ($order->delivery_instructions)<p class="rounded-xl bg-amber-50 p-3 text-amber-900">“{{ $order->delivery_instructions }}”</p>@endif
        <p class="text-stone-500">{{ $order->preferred_delivery_at ? 'Requested for '.$order->preferred_delivery_at->format('D H:i') : 'As soon as possible' }}</p>
        <p class="font-semibold">{{ $order->type === 'subscription' ? 'Prepaid — nothing to collect' : 'Collect in cash: '.money($order->total_cents) }}</p>
    </div>

    <div class="card p-4 text-sm">
        <p class="font-semibold">{{ $order->plateCount() }} plate(s)</p>
        <ul class="mt-2 space-y-1 text-stone-600">@foreach ($order->items as $i)<li>{{ $i->quantity }} × {{ $i->name }}</li>@endforeach</ul>
    </div>

    {{-- GPS sharing: only while the delivery is in progress, with the device's real position --}}
    <div wire:ignore x-data="driverGps({ url: @js(route('driver.location', $a)), active: @js($a->status === 'started') })" class="card p-4">
        <div class="flex items-center gap-3">
            <span class="relative flex size-3">
                <span x-show="watchId !== null" class="absolute inline-flex h-full w-full animate-ping rounded-full bg-brand-500 opacity-60"></span>
                <span class="relative inline-flex size-3 rounded-full" :class="watchId !== null ? 'bg-brand-600' : 'bg-stone-300'"></span>
            </span>
            <p class="text-sm font-semibold" x-text="watchId !== null ? 'Sharing your live location' : 'Location not shared'"></p>
        </div>
        <p class="mt-1 text-xs text-stone-500" x-show="lastSent" x-text="lastSent ? `Last sent ${lastSent.toLocaleTimeString()} · accuracy ±${accuracy ?? '?'} m` : ''"></p>
        <p class="mt-1 text-xs font-medium text-rose-600" x-show="error" x-text="error"></p>
        <button type="button" x-show="active && watchId === null" @click="start()" class="btn-ghost btn-sm mt-3">Resume sharing</button>
    </div>

    <div class="fixed inset-x-0 bottom-0 z-[1000] border-t border-stone-200 bg-white/95 p-4 backdrop-blur" style="padding-bottom: max(1rem, env(safe-area-inset-bottom))">
        <div class="mx-auto flex max-w-lg gap-2">
            @if ($a->status === 'assigned')
                <button wire:click="acknowledge" class="btn-primary flex-1 py-3.5 text-base">Acknowledge</button>
            @elseif ($a->status === 'accepted')
                <button wire:click="start" class="btn-primary flex-1 py-3.5 text-base">Start delivery</button>
            @elseif ($a->status === 'started')
                <button wire:click="delivered" wire:confirm="Confirm the meals were handed over{{ $order->type === 'subscription' ? '' : ' and '.money($order->total_cents).' collected' }}?" class="btn-citrus flex-1 py-3.5 text-base">Mark delivered</button>
            @else
                <p class="flex-1 py-3 text-center font-semibold text-stone-500">Delivery {{ $a->status }}</p>
            @endif
            @if (in_array($a->status, ['assigned', 'accepted', 'started']))
                <button wire:click="$set('showProblem', true)" class="btn-ghost py-3.5">Problem</button>
            @endif
        </div>
    </div>

    <x-modal show="showProblem" title="Report a problem" width="max-w-md">
        <form wire:submit="report" class="space-y-3">
            <div class="flex flex-wrap gap-1.5">
                @foreach (['Customer not answering', 'Wrong address', 'Vehicle problem', 'Order damaged'] as $p)
                    <button type="button" wire:click="$set('problem', @js($p))" class="chip">{{ $p }}</button>
                @endforeach
            </div>
            <textarea wire:model="problem" rows="3" class="input" placeholder="Describe the problem"></textarea>
            @error('problem')<p class="error">{{ $message }}</p>@enderror
            <button class="btn-primary w-full">Send to admin</button>
        </form>
    </x-modal>
</div>
