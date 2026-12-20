@props(['title' => null])
<x-layouts.base :title="$title" class="bg-stone-100">
    <header class="sticky top-0 z-[1000] bg-brand-900 text-white" style="padding-top: env(safe-area-inset-top)">
        <div class="mx-auto flex h-14 max-w-lg items-center gap-3 px-4">
            <a href="{{ route('driver.home') }}" class="flex items-center gap-2 font-bold"><span class="grid size-7 place-items-center rounded-lg bg-citrus text-sm text-ink">F</span> {{ __('Driver') }}</a>
            <span class="ms-auto truncate text-sm text-brand-100">{{ auth()->user()->name }}</span>
            @include('partials.locale-switcher', ['dark' => true])
            <livewire:notification-bell :dark="true" />
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="rounded-full bg-white/10 px-3 py-1 text-xs font-semibold">{{ __('Log out') }}</button></form>
        </div>
    </header>
    <main class="mx-auto max-w-lg p-4 pb-24">{{ $slot }}</main>
</x-layouts.base>
