<div class="mx-auto max-w-md">
    <div class="card p-8">
        <p class="eyebrow">{{ __('Order tracking') }}</p>
        <h1 class="mt-1 text-2xl font-bold">{{ __('Where\'s my food?') }}</h1>
        <p class="mt-1 text-sm text-stone-500">{{ __('Use the link from your confirmation page, or enter your order code and phone number.') }}</p>
        <form wire:submit="find" class="mt-6 space-y-4">
            <div><label class="label" for="code">{{ __('Order code') }}</label><input id="code" wire:model="code" placeholder="FT-XXXXXX" class="input uppercase">@error('code')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="phone">{{ __('Phone used for the order') }}</label><input id="phone" type="tel" wire:model="phone" class="input">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
            <button class="btn-primary w-full">{{ __('Track') }}</button>
        </form>
        @if ($recent->isNotEmpty())
            <div class="mt-6 border-t border-stone-100 pt-4">
                <p class="text-sm font-semibold">{{ __('Orders from this device') }}</p>
                <ul class="mt-2 space-y-1">@foreach ($recent as $code => $token)<li><a class="text-sm font-medium text-brand-700" href="{{ route('track.show', $token) }}">{{ $code }} →</a></li>@endforeach</ul>
            </div>
        @endif
        @auth<p class="mt-6 text-sm text-stone-500">{{ __('Signed in? See') }} <a class="font-semibold text-brand-700" href="{{ route('account.orders') }}">{{ __('your orders') }}</a>.</p>@endauth
    </div>
</div>
