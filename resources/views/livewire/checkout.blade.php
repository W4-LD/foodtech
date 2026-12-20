<div>
    <p class="eyebrow">{{ __('Step 4 · Delivery') }}</p>
    <h1 class="mt-1 text-3xl font-bold">{{ __('Where should we deliver?') }}</h1>
    @guest<p class="mt-1 text-stone-600">{{ __('No account needed.') }} <a href="{{ route('login') }}" class="font-semibold text-brand-700">{{ __('Log in') }}</a> {{ __('to use your saved address.') }}</p>@endguest

    @unless ($open)
        <div class="mt-6 rounded-2xl bg-amber-50 p-4 text-sm font-medium text-amber-800 ring-1 ring-amber-200">{{ __('The kitchen is not taking orders right now. Please try again later.') }}</div>
    @endunless

    <form wire:submit="placeOrder" class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <section class="card space-y-4 p-6">
                <h2 class="font-semibold">{{ __('Contact') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="name">{{ __('Full name') }}</label><input id="name" wire:model="name" autocomplete="name" class="input">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="phone">{{ __('Phone') }}</label><input id="phone" type="tel" wire:model="phone" autocomplete="tel" placeholder="06 12 34 56 78" class="input">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
                </div>
                <div><label class="label" for="email">{{ __('Email') }} <span class="font-normal text-stone-400">{{ __('(optional, for updates)') }}</span></label><input id="email" type="email" wire:model="email" autocomplete="email" class="input">@error('email')<p class="error">{{ $message }}</p>@enderror</div>
            </section>

            <section class="card space-y-4 p-6">
                <h2 class="font-semibold">{{ __('Address') }}</h2>
                <div><label class="label" for="address">{{ __('Street address') }}</label><input id="address" wire:model="address" autocomplete="street-address" placeholder="{{ __('Building, street, neighbourhood') }}" class="input">@error('address')<p class="error">{{ $message }}</p>@enderror</div>
                @include('partials.zone-notice')
                <div wire:ignore x-data="mapPicker({ lat: @js($lat), lng: @js($lng), center: @js($center), zone: @js($zone) })">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <p class="text-sm text-stone-600">{{ __('Tap the map to drop your pin, then drag it to your door.') }}</p>
                        <button type="button" @click="locate" class="btn-ghost btn-sm shrink-0" :disabled="locating"><span x-text="locating ? @js(__('Locating…')) : @js(__('◎ Use my location'))"></span></button>
                    </div>
                    <div x-ref="map" class="h-72 w-full bg-stone-100"></div>
                    <p x-show="geoError" x-text="geoError" class="error"></p>
                </div>
                @error('lat')<p class="error">{{ $message }}</p>@enderror
                <div><label class="label" for="instructions">{{ __('Delivery instructions') }}</label><textarea id="instructions" wire:model="instructions" rows="2" class="input" placeholder="{{ __('Floor, door code, landmark…') }}"></textarea></div>
                @auth<label class="flex items-center gap-2 text-sm text-stone-600"><input type="checkbox" wire:model="saveAddress" class="accent-brand-700"> {{ __('Save as my default address') }}</label>@endauth
            </section>

            <section class="card space-y-4 p-6">
                <h2 class="font-semibold">{{ __('Delivery time') }}</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label @class(['cursor-pointer rounded-2xl p-4 ring-2', 'ring-brand-600 bg-brand-50' => $when === 'asap', 'ring-stone-200' => $when !== 'asap'])><input type="radio" wire:model.live="when" value="asap" class="sr-only"><p class="font-semibold">{{ __('As soon as possible') }}</p><p class="text-sm text-stone-600">{{ __('Usually 45–60 minutes') }}</p></label>
                    <label @class(['cursor-pointer rounded-2xl p-4 ring-2', 'ring-brand-600 bg-brand-50' => $when === 'scheduled', 'ring-stone-200' => $when !== 'scheduled'])><input type="radio" wire:model.live="when" value="scheduled" class="sr-only"><p class="font-semibold">{{ __('Schedule') }}</p><p class="text-sm text-stone-600">{{ __('Choose a time up to 7 days ahead') }}</p></label>
                </div>
                @if ($when === 'scheduled')
                    <div><label class="label" for="deliveryAt">{{ __('Preferred time') }}</label><input id="deliveryAt" type="datetime-local" wire:model="deliveryAt" class="input sm:w-72">@error('deliveryAt')<p class="error">{{ $message }}</p>@enderror</div>
                @endif
                <div><label class="label" for="notes">{{ __('Note for the order (optional)') }}</label><textarea id="notes" wire:model="notes" rows="2" class="input"></textarea></div>
            </section>
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="card p-5">
                <p class="font-semibold">{{ __('Summary') }}</p>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($summary['items'] as $item)
                        <li class="flex justify-between gap-3"><span>{{ $item['quantity'] }} × {{ $item['name'] }}</span><span class="font-medium">{{ money($item['line']->priceCents) }}</span></li>
                    @endforeach
                </ul>
                <dl class="mt-4 space-y-1.5 border-t border-stone-100 pt-4 text-sm">
                    <div class="flex justify-between text-stone-600"><dt>{{ __('Delivery') }}</dt><dd>{{ $summary['delivery_fee_cents'] ? money($summary['delivery_fee_cents']) : __('Free') }}</dd></div>
                    <div class="flex justify-between text-lg font-bold"><dt>{{ __('Total') }}</dt><dd>{{ money($summary['total_cents']) }}</dd></div>
                </dl>
                <div class="mt-4 rounded-2xl bg-stone-50 p-3 text-sm"><p class="font-semibold">{{ __('Payment: cash on delivery') }}</p><p class="text-stone-500">{{ __('Pay the driver when your meals arrive.') }}</p></div>
                @error('order')<p class="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                <button type="submit" class="btn-primary mt-4 w-full py-3 text-base" wire:loading.attr="disabled" @disabled(! $open)>
                    <span wire:loading.remove wire:target="placeOrder">{{ __('Confirm order') }} · {{ money($summary['total_cents']) }}</span>
                    <span wire:loading wire:target="placeOrder">{{ __('Placing order…') }}</span>
                </button>
                <a href="{{ route('cart') }}" class="mt-2 block text-center text-sm font-medium text-stone-500 hover:text-ink">{{ __('← Back to my plates') }}</a>
            </div>
        </aside>
    </form>
</div>
