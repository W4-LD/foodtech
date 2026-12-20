<div wire:poll.{{ config('foodtech.notifications.poll_seconds') }}s="checkNew" x-data="{ open: false }" class="relative" @keydown.escape.window="open = false">
    <button type="button" @click="open = !open" @class(['relative grid size-9 place-items-center rounded-full ring-1', 'bg-white ring-stone-200 hover:bg-stone-100 text-ink' => ! $dark, 'bg-white/10 ring-white/20 text-white hover:bg-white/20' => $dark]) aria-label="{{ __('Notifications') }}">
        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4-5.7V5a2 2 0 1 0-4 0v.3A6 6 0 0 0 6 11v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"/></svg>
        @if ($unread)
            <span class="absolute -end-1 -top-1 grid min-w-5 place-items-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">{{ $unread > 99 ? '99+' : $unread }}</span>
        @endif
    </button>
    <div x-show="open" x-cloak x-transition @click.outside="open = false" class="absolute end-0 z-[1600] mt-2 w-80 max-w-[90vw] overflow-hidden rounded-2xl bg-white text-ink shadow-xl ring-1 ring-stone-200">
        <div class="flex items-center justify-between border-b border-stone-100 px-4 py-3">
            <p class="text-sm font-semibold">{{ __('Notifications') }}</p>
            @if ($unread)<button type="button" wire:click="markAllRead" class="text-xs font-semibold text-brand-700 hover:underline">{{ __('Mark all as read') }}</button>@endif
        </div>
        <ul class="max-h-96 divide-y divide-stone-100 overflow-y-auto">
            @forelse ($items as $n)
                <li wire:key="n-{{ $n['id'] }}">
                    <button type="button" wire:click="open('{{ $n['id'] }}')" @class(['flex w-full gap-3 px-4 py-3 text-start hover:bg-stone-50', 'bg-brand-50/40' => ! $n['read']])>
                        <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-stone-200' => $n['read'], 'bg-rose-500' => ! $n['read'] && $n['level'] === 'danger', 'bg-amber-500' => ! $n['read'] && $n['level'] === 'warning', 'bg-brand-600' => ! $n['read'] && in_array($n['level'], ['info', 'success'])])></span>
                        <span class="min-w-0 text-sm">
                            <span class="block font-semibold leading-snug">{{ $n['title'] }}</span>
                            @if ($n['body'])<span class="block text-stone-600">{{ $n['body'] }}</span>@endif
                            <span class="block text-xs text-stone-400">{{ $n['at']->diffForHumans() }}</span>
                        </span>
                    </button>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-stone-500">{{ __('No notifications yet.') }}</li>
            @endforelse
        </ul>
        @if ($allUrl)<a href="{{ $allUrl }}" class="block border-t border-stone-100 px-4 py-2.5 text-center text-sm font-semibold text-brand-700 hover:bg-stone-50">{{ __('See all') }}</a>@endif
    </div>
</div>
