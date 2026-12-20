<x-layouts.app title="{{ __('Create account') }}">
    <div class="mx-auto max-w-md">
        <div class="card p-8">
            <p class="eyebrow">{{ __('Meal plans need an account') }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ __('Create your account') }}</h1>
            <p class="mt-1 text-sm text-stone-500">{{ __('Save your goals and favourite plates, follow your orders and manage subscriptions.') }}</p>
            <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
                @csrf
                @foreach ([['name', 'Full name', 'text', 'name'], ['email', 'Email', 'email', 'email'], ['phone', 'Phone', 'tel', 'tel']] as [$f, $l, $t, $ac])
                    <div>
                        <label class="label" for="{{ $f }}">{{ __($l) }}</label>
                        <input id="{{ $f }}" name="{{ $f }}" type="{{ $t }}" value="{{ old($f) }}" required autocomplete="{{ $ac }}" class="input" @if($f === 'phone') placeholder="06 12 34 56 78" @endif>
                        @error($f)<p class="error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="password">{{ __('Password') }}</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                    </div>
                    <div>
                        <label class="label" for="password_confirmation">{{ __('Confirm') }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
                    </div>
                </div>
                @error('password')<p class="error">{{ $message }}</p>@enderror
                <button class="btn-primary w-full">{{ __('Create account') }}</button>
            </form>
            <p class="mt-6 text-center text-sm text-stone-500">{{ __('Already registered?') }} <a href="{{ route('login') }}" class="font-semibold text-brand-700">{{ __('Log in') }}</a></p>
        </div>
    </div>
</x-layouts.app>
