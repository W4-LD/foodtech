@php($st = $order->status)
@php($idx = array_search($st, $flow, true))
<div wire:poll.20s>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">{{ __('Order :code', ['code' => $order->code]) }}</p>
            <h1 class="mt-1 text-3xl font-bold">{{ $st->label() }}</h1>
            <p class="mt-1 text-stone-600">{{ $st->customerMessage() }}</p>
        </div>
        <div class="flex items-center gap-2">
            <x-status-badge :status="$st" class="px-3 py-1 text-sm" />
            @if ($access === 'account')<a href="{{ route('account.orders') }}" class="btn-ghost btn-sm">{{ __('All orders') }}</a>@endif
        </div>
    </div>

    {{-- Progress --}}
    @if ($st !== \App\Enums\OrderStatus::Cancelled)
        <ol class="mt-8 grid grid-cols-7 gap-1.5">
            @foreach ($flow as $i => $s)
                <li class="min-w-0">
                    <div @class(['h-1.5 rounded-full', 'bg-brand-600' => $i <= $idx, 'bg-stone-200' => $i > $idx, 'animate-pulse' => $i === $idx && $st->isActive()])></div>
                    <p @class(['mt-2 hidden truncate text-xs font-medium sm:block', 'text-ink' => $i <= $idx, 'text-stone-400' => $i > $idx])>{{ $s->label() }}</p>
                </li>
            @endforeach
        </ol>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_380px]">
        <div class="space-y-6">
            {{-- Live map (driver position only exists while out for delivery) --}}
            <section class="card overflow-hidden p-2">
                <div wire:ignore
                     x-data="trackingMap({ dest: @js($order->delivery_lat ? ['lat' => (float) $order->delivery_lat, 'lng' => (float) $order->delivery_lng] : null), driver: @js($live['driver']), channel: @js($order->trackingChannel()), pollUrl: @js($pollUrl), staleAfter: {{ config('foodtech.delivery.stale_after') }} })">
                    <div x-ref="map" class="h-80 w-full sm:h-[420px]"></div>
                    <div class="grid grid-cols-3 gap-2 p-3 text-center text-sm">
                        <div class="rounded-2xl bg-stone-50 p-3"><p class="text-xs text-stone-500">{{ __('Driver') }}</p><p class="font-semibold" x-text="info?.name ?? '—'"></p></div>
                        <div class="rounded-2xl bg-stone-50 p-3"><p class="text-xs text-stone-500">{{ __('Arrives in') }}</p><p class="font-semibold" x-text="info?.eta_minutes != null ? `~${info.eta_minutes} min` : '—'"></p></div>
                        <div class="rounded-2xl bg-stone-50 p-3"><p class="text-xs text-stone-500">{{ __('Last update') }}</p><p class="font-semibold" :class="stale && 'text-amber-600'" x-text="lastSeen"></p></div>
                    </div>
                    <p x-show="!info" class="px-3 pb-3 text-center text-sm text-stone-500">
                        {{ $st === \App\Enums\OrderStatus::Delivered ? __('This order has been delivered.') : __('The driver\'s live position appears here once they start the delivery.') }}
                    </p>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="font-semibold">{{ __('Timeline') }}</h2>
                <ol class="mt-4 space-y-4">
                    @foreach ($order->history->sortByDesc('id') as $h)
                        <li class="flex gap-3">
                            <span class="mt-1.5 size-2.5 shrink-0 rounded-full {{ $loop->first ? 'bg-brand-600 ring-4 ring-brand-100' : 'bg-stone-300' }}"></span>
                            <div>
                                <p class="text-sm font-semibold">{{ $h->to_status->label() }}</p>
                                <p class="text-xs text-stone-500">{{ $h->created_at->translatedFormat('D j M, H:i') }}@if ($h->note) · {{ $h->note }}@endif</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <aside class="space-y-4">
            @if ($courier)
                @include('partials.courier-card', ['courier' => $courier, 'orderCode' => $order->code])
            @endif
            <section class="card p-5">
                <h2 class="font-semibold">{{ __('Your plates') }}</h2>
                <ul class="mt-3 divide-y divide-stone-100">
                    @foreach ($order->items as $item)
                        <li class="py-3">
                            <div class="flex justify-between gap-3 text-sm"><span class="font-medium">{{ $item->quantity }} × {{ $item->displayName() }}</span><span>{{ money($item->line_total_cents) }}</span></div>
                            <p class="mt-1 text-xs text-stone-500">{{ $item->ingredients->map(fn ($i) => $i->displayName().' '.grams($i->amount, $i->unit))->join(' · ') }}</p>
                            <p class="mt-1 text-xs text-stone-500">{{ round($item->calories) }} kcal · P{{ round($item->protein) }} C{{ round($item->carbs) }} F{{ round($item->fat) }} {{ __('per plate') }}</p>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-2 space-y-1 border-t border-stone-100 pt-3 text-sm">
                    <div class="flex justify-between text-stone-600"><dt>{{ __('Delivery') }}</dt><dd>{{ money($order->delivery_fee_cents) }}</dd></div>
                    <div class="flex justify-between font-bold"><dt>{{ __('Total') }} ({{ $order->type === 'subscription' ? __('prepaid plan') : __('cash on delivery') }})</dt><dd>{{ money($order->total_cents) }}</dd></div>
                </dl>
            </section>
            <section class="card p-5 text-sm">
                <h2 class="font-semibold">{{ __('Delivery') }}</h2>
                <p class="mt-2">{{ $order->customer_name }} · {{ $order->customer_phone }}</p>
                <p class="text-stone-600">{{ $order->delivery_address }}</p>
                @if ($order->delivery_instructions)<p class="mt-1 text-stone-500">“{{ $order->delivery_instructions }}”</p>@endif
                <p class="mt-2 text-stone-500">{{ $order->preferred_delivery_at ? __('Scheduled for :when', ['when' => $order->preferred_delivery_at->translatedFormat('D j M, H:i')]) : ($order->time_slot ? __(':slot delivery', ['slot' => __(ucfirst($order->time_slot))]) : __('As soon as possible')) }}</p>
            </section>
            @if ($st->canTransitionTo(\App\Enums\OrderStatus::Cancelled, 'customer'))
                <button wire:click="$set('confirmCancel', true)" class="btn-ghost w-full text-rose-600">{{ __('Cancel order') }}</button>
                <x-modal show="confirmCancel" title="{{ __('Cancel this order?') }}" width="max-w-md">
                    <p class="text-sm text-stone-600">{{ __('You can cancel while the kitchen hasn\'t accepted the order yet.') }}</p>
                    <div class="mt-6 flex justify-end gap-2"><button @click="open = false" class="btn-ghost">{{ __('Keep it') }}</button><button wire:click="cancel" class="btn-danger">{{ __('Yes, cancel') }}</button></div>
                </x-modal>
            @endif
        </aside>
    </div>
</div>
