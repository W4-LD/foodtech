<div>
    <p class="eyebrow">{{ __('Account') }}</p>
    <h1 class="mt-1 text-3xl font-bold">{{ __('Saved meals') }}</h1>
    <p class="mt-1 text-stone-600">{{ __('Plates you saved from the builder, your cart or the assistant.') }}</p>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($rows as $r)
            <article wire:key="s{{ $r['s']->id }}" class="card flex flex-col p-5">
                <p class="font-semibold">{{ $r['s']->name }}</p>
                @if ($r['t'])
                    <p class="text-lg font-bold">{{ money($r['t']->priceCents) }}</p>
                    <x-macros :t="$r['t']" size="sm" class="mt-2" />
                    <p class="mt-2 text-xs text-stone-500">{{ collect($r['t']->lines)->map(fn ($l) => $l->name.' '.grams($l->amount, $l->unit))->join(' · ') }}</p>
                @else
                    <p class="mt-2 text-sm text-rose-600">{{ __('Some ingredients are no longer available.') }}</p>
                @endif
                <div class="mt-auto flex flex-wrap gap-2 pt-4">
                    <button wire:click="addToOrder({{ $r['s']->id }})" class="btn-primary btn-sm">{{ __('Add to order') }}</button>
                    <button wire:click="edit({{ $r['s']->id }})" class="btn-ghost btn-sm">{{ __('Edit') }}</button>
                    <button wire:click="delete({{ $r['s']->id }})" wire:confirm="{{ __('Delete this saved meal?') }}" class="ms-auto text-xs font-semibold text-stone-400 hover:text-rose-600">{{ __('Delete') }}</button>
                </div>
            </article>
        @empty
            <div class="card p-10 text-center sm:col-span-2 lg:col-span-3"><p class="font-semibold">{{ __('No saved meals yet') }}</p><p class="mt-1 text-sm text-stone-500">{{ __('Tap ♡ Save while building a plate.') }}</p></div>
        @endforelse
    </div>
</div>
