@props(['title' => null])
@php($user = auth()->user())
@php($nav = $user->isAdmin() ? [
    ['admin.dashboard', 'Overview', '◎'], ['admin.orders', 'Orders', '▤'], ['kitchen.board', 'Kitchen board', '♨'], ['kitchen.schedule', 'Subscription prep', '☷'],
    ['admin.meals', 'Meals', '◐'], ['admin.ingredients', 'Ingredients & stock', '⬡'], ['admin.packages', 'Packages', '▣'], ['admin.daily-menu', 'Daily menu', '☰'],
    ['admin.subscriptions', 'Subscriptions', '↻'], ['admin.customers', 'Customers', '☺'], ['admin.drivers', 'Drivers & staff', '➜'], ['admin.reports', 'Reports', '▥'], ['admin.settings', 'Settings', '⚙'],
] : [
    ['kitchen.board', 'Kitchen board', '♨'], ['kitchen.schedule', 'Subscription prep', '☷'], ['kitchen.stock', 'Stock', '⬡'],
])
<x-layouts.base :title="$title" class="bg-stone-100">
    <div x-data="{ side: false }" class="flex min-h-screen">
        <aside :class="side ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full lg:translate-x-0 lg:rtl:translate-x-0'" class="fixed inset-y-0 start-0 z-[1100] flex w-64 flex-col bg-brand-900 text-brand-100 transition lg:sticky lg:top-0 lg:h-screen">
            <a href="{{ route($user->homeRoute()) }}" class="flex h-16 items-center gap-2 px-6 font-bold text-white">
                <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-citrus text-ink">F</span> {{ __('FoodTech') }} <span class="ms-1 rounded-full bg-white/10 px-2 py-0.5 text-[10px] uppercase tracking-wider">{{ __($user->roleName()?->label() ?? '') }}</span>
            </a>
            <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-2 text-sm">
                @foreach ($nav as [$r, $l, $i])
                    <a href="{{ route($r) }}" @class(['flex items-center gap-3 rounded-xl px-3 py-2 transition', 'bg-white/10 text-white' => request()->routeIs($r) || request()->routeIs($r.'.*'), 'hover:bg-white/5' => ! request()->routeIs($r)])>
                        <span class="w-4 text-center opacity-70">{{ $i }}</span>{{ __($l) }}
                    </a>
                @endforeach
            </nav>
            <div class="border-t border-white/10 p-4 text-sm">
                <p class="font-medium text-white">{{ $user->name }}</p>
                <p class="truncate text-xs text-brand-200">{{ $user->email }}</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="text-xs font-semibold text-citrus hover:underline">{{ __('Log out') }}</button></form>
            </div>
        </aside>
        <div x-show="side" x-cloak @click="side = false" class="fixed inset-0 z-[1050] bg-black/30 lg:hidden"></div>
        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-[1000] flex h-16 items-center gap-3 border-b border-stone-200 bg-stone-100/90 px-4 backdrop-blur sm:px-8">
                <button @click="side = true" class="grid size-9 place-items-center rounded-full bg-white ring-1 ring-stone-200 lg:hidden" aria-label="{{ __('Menu') }}">☰</button>
                <h1 class="text-lg font-semibold">{{ __($title) }}</h1>
                <div class="ms-auto flex items-center gap-2">{{ $actions ?? '' }}@include('partials.locale-switcher')<livewire:notification-bell /></div>
            </header>
            <main class="p-4 sm:p-8">{{ $slot }}</main>
        </div>
    </div>
</x-layouts.base>
