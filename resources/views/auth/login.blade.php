<x-layouts.app title="{{ __('Log in') }}">
    <div class="mx-auto max-w-md">
        <div class="card p-8">
            <p class="eyebrow">{{ __('Welcome back') }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ __('Log in to FoodTech') }}</h1>
            <p class="mt-1 text-sm text-stone-500">{{ __('Customers, chefs, drivers and admins all log in here.') }}</p>
            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="label" for="email">{{ __('Email') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input">
                    @error('email')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="password">{{ __('Password') }}</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
                </div>
                <label class="flex items-center gap-2 text-sm text-stone-600"><input type="checkbox" name="remember" class="rounded accent-brand-700"> {{ __('Keep me signed in') }}</label>
                <button class="btn-primary w-full">{{ __('Log in') }}</button>
            </form>
            <p class="mt-6 text-center text-sm text-stone-500">{{ __('No account? You can') }} <a href="{{ route('menu') }}" class="font-semibold text-brand-700">{{ __('order as a guest') }}</a> {{ __('or') }} <a href="{{ route('register') }}" class="font-semibold text-brand-700">{{ __('create one') }}</a> {{ __('for meal plans.') }}</p>
        </div>
    </div>
</x-layouts.app>
