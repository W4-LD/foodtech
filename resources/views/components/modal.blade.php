@props(['show', 'title' => null, 'width' => 'max-w-2xl'])
<div x-data="{ open: @entangle($show).live }" x-show="open" x-cloak class="fixed inset-0 z-[1500] overflow-y-auto" role="dialog" aria-modal="true" @keydown.escape.window="open = false">
    <div x-show="open" x-transition.opacity class="fixed inset-0 bg-ink/40" @click="open = false"></div>
    <div class="relative flex min-h-full items-end justify-center p-0 sm:items-center sm:p-6">
        <div x-show="open" x-transition class="relative w-full {{ $width }} rounded-t-3xl bg-white p-6 shadow-2xl sm:rounded-3xl">
            @if ($title)
                <div class="mb-4 flex items-center justify-between gap-4">
                    <h2 class="text-lg font-semibold">{{ $title }}</h2>
                    <button type="button" @click="open = false" class="grid size-8 place-items-center rounded-full hover:bg-stone-100" aria-label="{{ __('Close') }}">✕</button>
                </div>
            @endif
            {{ $slot }}
        </div>
    </div>
</div>
