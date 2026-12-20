{{-- Language switcher: saves the choice in the session and on the account. --}}
@php($dark = $dark ?? false)
<div x-data="{ open: false }" class="relative">
    <button type="button" @click="open = !open" @click.outside="open = false" aria-haspopup="true" :aria-expanded="open"
            aria-label="{{ __('Language') }}"
            @class(['flex h-9 items-center gap-1 rounded-full px-3 text-xs font-semibold uppercase', 'bg-white/10 text-white' => $dark, 'bg-white text-stone-700 ring-1 ring-stone-200' => ! $dark])>
        <span aria-hidden="true">🌐</span> {{ app()->getLocale() }}
    </button>
    <div x-show="open" x-cloak x-transition class="absolute end-0 z-[1200] mt-2 w-40 overflow-hidden rounded-2xl bg-white py-1 text-sm text-ink shadow-xl ring-1 ring-stone-200">
        @foreach (config('foodtech.locales') as $code => $l)
            <form method="POST" action="{{ route('locale', $code) }}">
                @csrf
                <button lang="{{ $code }}" dir="{{ $l['dir'] }}" @class(['flex w-full items-center justify-between px-4 py-2 text-start hover:bg-stone-50', 'font-semibold text-brand-700' => app()->getLocale() === $code])>
                    {{ $l['native'] }} @if (app()->getLocale() === $code)<span aria-hidden="true">✓</span>@endif
                </button>
            </form>
        @endforeach
    </div>
</div>
