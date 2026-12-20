<div>
    <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="eyebrow">{{ __('Menu') }}</p>
            <h1 class="mt-1 text-3xl font-bold sm:text-4xl">{{ __('Today\'s meals') }}</h1>
            <p class="mt-2 max-w-xl text-stone-600">{{ __('Every meal shows its exact grams and nutrition. Add it as is, or customize the portions.') }}</p>
        </div>
        <a href="{{ route('order.build') }}" class="btn-primary">{{ __('Build a plate from scratch') }}</a>
    </div>

    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search meals…') }}" class="input sm:max-w-xs">
        <div class="flex flex-wrap gap-1.5">
            <button wire:click="$set('category', null)" @class(['chip', 'chip-on' => ! $category])>{{ __('All') }}</button>
            @foreach ($categories as $c)
                <button wire:click="$set('category', {{ $c->id }})" @class(['chip', 'chip-on' => $category === $c->id])>{{ $c->localized('name') }}</button>
            @endforeach
        </div>
        <select wire:model.live="sort" class="input sm:ms-auto sm:w-48">
            <option value="featured">{{ __('Featured first') }}</option>
            <option value="protein">{{ __('Most protein') }}</option>
            <option value="calories">{{ __('Fewest calories') }}</option>
            <option value="price">{{ __('Lowest price') }}</option>
        </select>
    </div>

    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($meals as $row)
            @php($meal = $row['meal'])
            @php($t = $row['t'])
            <article wire:key="meal-{{ $meal->id }}" class="card flex flex-col p-5">
                <div class="flex gap-4">
                    <x-food-thumb :src="$meal->imageUrl()" :name="$meal->localized('name')" size="size-20" />
                    <div class="min-w-0">
                        <div class="flex flex-wrap gap-1.5">
                            <span class="badge bg-stone-100 text-stone-600">{{ $meal->category?->name }}</span>
                            @if ($meal->is_featured)<span class="badge bg-citrus text-ink">{{ __('Popular') }}</span>@endif
                        </div>
                        <h2 class="mt-1.5 font-semibold leading-snug">{{ $meal->localized('name') }}</h2>
                        <p class="text-lg font-bold">{{ money($t->priceCents) }}</p>
                    </div>
                </div>
                <p class="mt-3 text-sm text-stone-600">{{ $meal->localized('description') }}</p>
                <x-macros :t="$t" size="sm" class="mt-3" />
                <details class="mt-3 text-sm">
                    <summary class="cursor-pointer font-medium text-brand-700">{{ __('What\'s inside') }} ({{ grams(round($t->weightG)) }})</summary>
                    <ul class="mt-2 space-y-1 text-stone-600">
                        @foreach ($t->lines as $l)
                            <li class="flex justify-between"><span>{{ $l->name }}</span><span class="font-medium">{{ grams($l->amount, $l->unit) }}</span></li>
                        @endforeach
                    </ul>
                </details>
                <div class="mt-auto flex gap-2 pt-5">
                    @if ($row['available'])
                        <button wire:click="quickAdd({{ $meal->id }})" class="btn-primary flex-1">{{ __('Add') }}</button>
                        <a href="{{ route('order.build', ['meal' => $meal->id]) }}" class="btn-ghost flex-1">{{ __('Customize') }}</a>
                    @else
                        <span class="btn-ghost w-full cursor-default text-stone-400">{{ __('Sold out today') }}</span>
                    @endif
                </div>
            </article>
        @empty
            <p class="text-stone-500">{{ __('No meals match your search.') }}</p>
        @endforelse
    </div>
</div>
