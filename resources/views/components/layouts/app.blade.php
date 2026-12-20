@props(['title' => null])
@php($user = auth()->user())
<x-layouts.base :title="$title">
    <header class="sticky top-0 z-[1000] border-b border-stone-200/70 bg-stone-50/85 backdrop-blur">
        <div x-data="{ open: false }" class="mx-auto flex h-16 max-w-7xl items-center gap-6 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold tracking-tight">
                <span class="grid size-8 place-items-center rounded-xl bg-brand-700 text-citrus">F</span>
                <span class="text-lg">{{ __('FoodTech') }}</span>
            </a>
            <nav class="hidden items-center gap-1 text-sm font-medium md:flex">
                @foreach ([['menu', 'Menu'], ['order.build', 'Build a plate'], ['plans', 'Meal plans'], ['assistant', 'Nutrition assistant'], ['track.lookup', 'Track order']] as [$r, $l])
                    <a href="{{ route($r) }}" @class(['rounded-full px-3 py-1.5 hover:bg-stone-200/60', 'bg-stone-200/70 text-ink' => request()->routeIs($r.'*'), 'text-stone-600' => ! request()->routeIs($r.'*')])>{{ __($l) }}</a>
                @endforeach
            </nav>
            <div class="ms-auto flex items-center gap-2">
                @include('partials.locale-switcher')
                <livewire:cart-badge />
                @auth
                    <livewire:notification-bell />
                    <div x-data="{ m: false }" class="relative">
                        <button @click="m = !m" @click.outside="m = false" class="flex items-center gap-2 rounded-full bg-white py-1 ps-1 pe-3 text-sm font-medium ring-1 ring-stone-200">
                            <span class="grid size-7 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <span class="hidden sm:inline">{{ \Illuminate\Support\Str::before($user->name, ' ') }}</span>
                        </button>
                        <div x-show="m" x-cloak x-transition class="absolute end-0 mt-2 w-56 overflow-hidden rounded-2xl bg-white py-1 text-sm shadow-xl ring-1 ring-stone-200">
                            @if ($user->hasRole('customer'))
                                <a class="block px-4 py-2 hover:bg-stone-50" href="{{ route('account.dashboard') }}">{{ __('My dashboard') }}</a>
                                <a class="block px-4 py-2 hover:bg-stone-50" href="{{ route('account.orders') }}">{{ __('My orders') }}</a>
                                <a class="block px-4 py-2 hover:bg-stone-50" href="{{ route('account.subscriptions') }}">{{ __('My subscriptions') }}</a>
                                <a class="block px-4 py-2 hover:bg-stone-50" href="{{ route('account.saved') }}">{{ __('Saved meals') }}</a>
                                <a class="block px-4 py-2 hover:bg-stone-50" href="{{ route('account.notifications') }}">{{ __('Notifications') }} @if($c = $user->unreadNotifications()->count())<span class="badge ms-1 bg-rose-100 text-rose-700">{{ $c }}</span>@endif</a>
                                <a class="block px-4 py-2 hover:bg-stone-50" href="{{ route('account.profile') }}">{{ __('Profile & goals') }}</a>
                            @else
                                <a class="block px-4 py-2 hover:bg-stone-50" href="{{ route($user->homeRoute()) }}">{{ __('My workspace') }}</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-stone-100">@csrf<button class="block w-full px-4 py-2 text-start hover:bg-stone-50">{{ __('Log out') }}</button></form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hidden text-sm font-medium text-stone-600 hover:text-ink sm:inline">{{ __('Log in') }}</a>
                    <a href="{{ route('register') }}" class="btn-primary btn-sm hidden sm:inline-flex">{{ __('Create account') }}</a>
                @endauth
                <button @click="open = !open" class="grid size-9 place-items-center rounded-full ring-1 ring-stone-200 md:hidden" aria-label="{{ __('Menu') }}">☰</button>
            </div>
            <div x-show="open" x-cloak @click.outside="open = false" class="absolute inset-x-0 top-16 border-b border-stone-200 bg-white p-4 md:hidden">
                @foreach ([['menu', 'Menu'], ['order.build', 'Build a plate'], ['plans', 'Meal plans'], ['assistant', 'Nutrition assistant'], ['track.lookup', 'Track order']] as [$r, $l])
                    <a href="{{ route($r) }}" class="block rounded-xl px-3 py-2 font-medium hover:bg-stone-100">{{ __($l) }}</a>
                @endforeach
                @guest<a href="{{ route('login') }}" class="block rounded-xl px-3 py-2 font-medium hover:bg-stone-100">{{ __('Log in') }}</a>@endguest
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10">
        {{ $slot }}
    </main>

    <footer class="border-t border-stone-200 py-10 text-sm text-stone-500">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 sm:flex-row sm:justify-between sm:px-6">
            <p>© {{ date('Y') }} FoodTech — {{ __('healthy meals, weighed to the gram.') }}</p>
            <p>{{ __('Cash on delivery') }} · {{ __('Tangier only') }}</p>
        </div>
    </footer>
</x-layouts.base>
