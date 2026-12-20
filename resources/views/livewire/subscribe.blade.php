<div>
    <a href="{{ route('plans') }}" class="text-sm font-medium text-stone-500 hover:text-ink">{{ __('← All plans') }}</a>
    <h1 class="mt-2 text-3xl font-bold">{{ $package->localized('name') }}</h1>
    <p class="mt-1 text-stone-600">{{ __(':n meals', ['n' => $package->meals_count]) }} · {{ money($package->price_cents) }} ({{ __(':price per meal', ['price' => money($package->pricePerMealCents())]) }}) · {{ __('use within :n days', ['n' => $package->duration_days]) }}</p>

    <form wire:submit="subscribe" class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
        <div class="space-y-6">
            <section class="card space-y-5 p-6">
                <h2 class="font-semibold">{{ __('Schedule') }}</h2>
                <div><label class="label" for="start">{{ __('First delivery') }}</label><input id="start" type="date" wire:model.live="startDate" min="{{ today()->addDay()->toDateString() }}" class="input sm:w-56">@error('startDate')<p class="error">{{ $message }}</p>@enderror</div>
                <div>
                    <p class="label">{{ __('Delivery days') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $d => $l)
                            <label @class(['chip px-4 py-2', 'chip-on' => in_array($d, array_map('intval', $weekdays))])><input type="checkbox" wire:model.live="weekdays" value="{{ $d }}" class="sr-only">{{ __($l) }}</label>
                        @endforeach
                    </div>
                    @error('weekdays')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <p class="label">{{ __('Meals per delivery day') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach (config('foodtech.time_slots') as $k => $s)
                            <label @class(['chip px-4 py-2', 'chip-on' => in_array($k, $timeSlots)])><input type="checkbox" wire:model.live="timeSlots" value="{{ $k }}" class="sr-only">{{ __($s['label']) }} · {{ $s['window'] }}</label>
                        @endforeach
                    </div>
                    @error('timeSlots')<p class="error">{{ $message }}</p>@enderror
                </div>
                @php($pv = $this->preview)
                <div @class(['rounded-2xl p-4 text-sm', 'bg-brand-50 text-brand-900' => $pv['ok'], 'bg-amber-50 text-amber-900' => ! $pv['ok']])>
                    @if ($pv['ok'])
                        {{ __(':n meals over :days delivery days, from', ['n' => $package->meals_count, 'days' => $pv['days']]) }} <strong>{{ \Carbon\Carbon::parse($pv['first'])->isoFormat('ddd D MMM') }}</strong> {{ __('to') }} <strong>{{ \Carbon\Carbon::parse($pv['last'])->isoFormat('ddd D MMM YYYY') }}</strong>.
                    @else {{ $pv['message'] }} @endif
                </div>
            </section>

            <section class="card space-y-4 p-6">
                <h2 class="font-semibold">{{ __('Delivery address') }}</h2>
                <div><label class="label" for="address">{{ __('Address') }}</label><input id="address" wire:model="address" class="input">@error('address')<p class="error">{{ $message }}</p>@enderror</div>
                @include('partials.zone-notice')
                <div wire:ignore x-data="mapPicker({ lat: @js($lat), lng: @js($lng), center: @js($center), zone: @js($zone) })">
                    <div class="mb-2 flex items-center justify-between gap-2"><p class="text-sm text-stone-600">{{ __('Tap to drop your pin.') }}</p><button type="button" @click="locate" class="btn-ghost btn-sm">{{ __('◎ Use my location') }}</button></div>
                    <div x-ref="map" class="h-64 w-full bg-stone-100"></div>
                    <p x-show="geoError" x-text="geoError" class="error"></p>
                </div>
                @error('lat')<p class="error">{{ $message }}</p>@enderror
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="phone">{{ __('Phone') }}</label><input id="phone" type="tel" wire:model="phone" class="input">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="instr">{{ __('Instructions') }}</label><input id="instr" wire:model="instructions" class="input" placeholder="{{ __('Floor, door code…') }}"></div>
                </div>
            </section>
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="card p-5">
                <p class="font-semibold">{{ $package->localized('name') }}</p>
                <ul class="mt-3 space-y-1.5 text-sm text-stone-600">@foreach ($package->localized('features') ?? [] as $f)<li>✓ {{ $f }}</li>@endforeach</ul>
                <div class="mt-4 space-y-2 text-sm">
                    <p class="label">{{ __('Payment') }}</p>
                    <label class="flex items-center gap-2"><input type="radio" wire:model="paymentMethod" value="cash_on_delivery" class="accent-brand-700"> {{ __('Cash on first delivery') }}</label>
                    <label class="flex items-center gap-2"><input type="radio" wire:model="paymentMethod" value="bank_transfer" class="accent-brand-700"> {{ __('Bank transfer') }}</label>
                </div>
                <div class="mt-4 flex justify-between border-t border-stone-100 pt-4 text-lg font-bold"><span>{{ __('Total') }}</span><span>{{ money($package->price_cents) }}</span></div>
                <label class="mt-4 flex items-start gap-2 text-xs text-stone-600"><input type="checkbox" wire:model="accept" class="mt-0.5 accent-brand-700"> <span>{{ $package->delivery_conditions }}</span></label>
                @error('accept')<p class="error">{{ $message }}</p>@enderror
                @error('subscribe')<p class="mt-3 rounded-xl bg-rose-50 px-3 py-2 text-sm font-medium text-rose-700">{{ $message }}</p>@enderror
                <button class="btn-primary mt-4 w-full py-3" wire:loading.attr="disabled" @disabled(! $this->preview['ok'])>{{ __('Start my plan') }}</button>
            </div>
        </aside>
    </form>
</div>
