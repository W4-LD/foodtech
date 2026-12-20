<div>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">{{ __('Step 3 · Review') }}</p>
            <h1 class="mt-1 text-3xl font-bold">{{ __('Your order') }}</h1>
        </div>
        <a href="{{ route('order.build') }}" class="btn-ghost">{{ __('+ Add plates') }}</a>
    </div>

    @if (empty($summary['items']))
        <div class="card mt-8 p-12 text-center">
            <p class="text-lg font-semibold">{{ __('Your order is empty') }}</p>
            <p class="mt-1 text-stone-500">{{ __('Pick a meal from the menu or build your own plate.') }}</p>
            <div class="mt-6 flex justify-center gap-3"><a href="{{ route('menu') }}" class="btn-primary">{{ __('See the menu') }}</a><a href="{{ route('assistant') }}" class="btn-ghost">{{ __('Ask the assistant') }}</a></div>
        </div>
    @else
        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
            <div class="space-y-4">
                @foreach ($summary['items'] as $item)
                    <article wire:key="item-{{ $item['id'] }}" @class(['card p-5', 'ring-rose-300' => $item['error']])>
                        <div class="flex flex-wrap items-start gap-4">
                            <x-food-thumb :name="$item['name']" />
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <h2 class="font-semibold">{{ $item['name'] }}</h2>
                                        <p class="text-sm text-stone-500">{{ __(':price per plate', ['price' => money($item['unit']->priceCents)]) }} · {{ grams(round($item['unit']->weightG)) }}</p>
                                    </div>
                                    <p class="text-lg font-bold">{{ money($item['line']->priceCents) }}</p>
                                </div>
                                <x-macros :t="$item['unit']" size="sm" class="mt-2" />
                                <p class="mt-2 text-sm text-stone-600">
                                    {{ collect($item['unit']->lines)->map(fn ($l) => $l->name.' '.grams($l->amount, $l->unit))->join(' · ') }}
                                </p>
                                @if ($item['notes'])<p class="mt-1 text-sm italic text-stone-500">“{{ $item['notes'] }}”</p>@endif
                                @if ($item['error'])<p class="mt-2 rounded-xl bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700">{{ $item['error'] }} — {{ __('please edit this plate.') }}</p>@endif
                                <div class="mt-4 flex flex-wrap items-center gap-2">
                                    <div class="flex items-center rounded-full ring-1 ring-stone-200">
                                        <button wire:click="setQuantity('{{ $item['id'] }}', {{ $item['quantity'] - 1 }})" class="grid size-8 place-items-center font-bold" aria-label="{{ __('Fewer') }}">−</button>
                                        <span class="w-8 text-center text-sm font-semibold">{{ $item['quantity'] }}</span>
                                        <button wire:click="setQuantity('{{ $item['id'] }}', {{ $item['quantity'] + 1 }})" class="grid size-8 place-items-center font-bold" aria-label="{{ __('More') }}">+</button>
                                    </div>
                                    <a href="{{ route('order.build', ['edit' => $item['id']]) }}" class="btn-ghost btn-sm">{{ __('Edit grams') }}</a>
                                    <button wire:click="duplicate('{{ $item['id'] }}')" class="btn-ghost btn-sm">{{ __('Duplicate & change') }}</button>
                                    @if (auth()->user()?->hasRole('customer'))<button wire:click="save('{{ $item['id'] }}')" class="btn-ghost btn-sm">{{ __('♡ Save') }}</button>@endif
                                    <button wire:click="remove('{{ $item['id'] }}')" class="ms-auto text-xs font-semibold text-stone-400 hover:text-rose-600">{{ __('Remove') }}</button>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
                <div class="card p-5">
                    <p class="font-semibold">{{ __('Order total') }}</p>
                    <x-macros :t="$summary['totals']" class="mt-3" />
                    <p class="mt-1 text-xs text-stone-500">{{ __('Nutrition for all :n plates combined.', ['n' => app(\App\Services\Ordering\Cart::class)->count()]) }}</p>
                    <dl class="mt-4 space-y-1.5 border-t border-stone-100 pt-4 text-sm">
                        <div class="flex justify-between text-stone-600"><dt>{{ __('Plates') }}</dt><dd>{{ money($summary['totals']->priceCents) }}</dd></div>
                        <div class="flex justify-between text-stone-600"><dt>{{ __('Delivery') }}</dt><dd>{{ $summary['delivery_fee_cents'] ? money($summary['delivery_fee_cents']) : __('Free') }}</dd></div>
                        <div class="flex justify-between pt-1 text-lg font-bold"><dt>{{ __('Total') }}</dt><dd>{{ money($summary['total_cents']) }}</dd></div>
                    </dl>
                    @if ($summary['problems'])
                        <p class="mt-3 text-sm font-medium text-rose-600">{{ __('Fix the highlighted plates before checkout.') }}</p>
                    @else
                        <a href="{{ route('checkout') }}" class="btn-primary mt-4 w-full py-3 text-base">{{ __('Continue to delivery') }}</a>
                    @endif
                </div>
                <p class="px-2 text-xs text-stone-500">{{ __('Prices and nutrition are recalculated from the current menu at checkout.') }}</p>
            </aside>
        </div>
    @endif
</div>
