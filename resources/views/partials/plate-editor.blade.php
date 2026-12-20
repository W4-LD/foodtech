{{-- Gram-level ingredient editor. Requires the EditsPlate trait on the component. --}}
@php($ings = $this->lineIngredients)
<div class="space-y-3">
    @forelse ($lines as $i => $line)
        @php($ing = $ings[$line['ingredient_id']] ?? null)
        @continue(! $ing)
        @php($lt = app(\App\Services\Nutrition\NutritionCalculator::class)->line($ing, (float) $line['amount']))
        @php($out = ! $ing->isAvailable((float) $line['amount']))
        <div wire:key="line-{{ $ing->id }}" @class(['rounded-2xl bg-white p-4 ring-1', 'ring-stone-200' => ! $out, 'ring-rose-300' => $out])>
            <div class="flex items-start gap-3">
                <x-food-thumb :src="$ing->imageUrl()" :name="$ing->localized('name')" size="size-11" />
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold leading-tight">{{ $ing->localized('name') }}</p>
                            <p class="text-xs text-stone-500">{{ money($ing->price_cents) }} / {{ $ing->baseLabel() }} · {{ round($ing->calories) }} kcal / {{ $ing->baseLabel() }}</p>
                        </div>
                        <button type="button" wire:click="removeLine({{ $i }})" class="text-xs font-medium text-stone-400 hover:text-rose-600">{{ __('Remove') }}</button>
                    </div>
                    <div class="mt-3 flex items-center gap-3">
                        <button type="button" wire:click="bump({{ $i }}, -1)" class="grid size-8 shrink-0 place-items-center rounded-full bg-stone-100 font-bold hover:bg-stone-200" aria-label="{{ __('Less') }}">−</button>
                        <input type="range" class="range" min="{{ $ing->min_amount }}" max="{{ $ing->max_amount }}" step="{{ $ing->step }}" wire:model.live.debounce.200ms="lines.{{ $i }}.amount" aria-label="{{ __(':name amount', ['name' => $ing->localized('name')]) }}">
                        <button type="button" wire:click="bump({{ $i }}, 1)" class="grid size-8 shrink-0 place-items-center rounded-full bg-stone-100 font-bold hover:bg-stone-200" aria-label="{{ __('More') }}">+</button>
                        <div class="flex w-24 shrink-0 items-center rounded-xl ring-1 ring-stone-300 focus-within:ring-2 focus-within:ring-brand-500">
                            <input type="number" inputmode="decimal" min="{{ $ing->min_amount }}" max="{{ $ing->max_amount }}" step="{{ $ing->step }}" wire:model.live.debounce.500ms="lines.{{ $i }}.amount" class="w-full rounded-xl border-0 bg-transparent px-2 py-1.5 text-end text-sm font-semibold focus:outline-none">
                            <span class="pe-2 text-xs text-stone-500">{{ $ing->unitLabel() }}</span>
                        </div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-stone-500">
                        <span>{{ round($lt->calories) }} kcal</span><span>P {{ round($lt->protein, 1) }}g</span><span>C {{ round($lt->carbs, 1) }}g</span><span>F {{ round($lt->fat, 1) }}g</span>
                        <span class="font-medium text-stone-700">{{ money($lt->priceCents) }}</span>
                        <span class="text-stone-400">{{ __('range') }} {{ grams($ing->min_amount, $ing->unit) }}–{{ grams($ing->max_amount, $ing->unit) }}</span>
                        @if ($out)<span class="font-semibold text-rose-600">{{ __('Not enough in stock') }}</span>@endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="rounded-2xl border-2 border-dashed border-stone-300 p-8 text-center text-sm text-stone-500">{{ __('Your plate is empty. Add ingredients below.') }}</div>
    @endforelse

    <div>
        <button type="button" wire:click="$toggle('pickerOpen')" class="btn-ghost w-full">{{ $pickerOpen ? __('Close ingredient list') : __('+ Add an ingredient') }}</button>
        @if ($pickerOpen)
            <div class="mt-3 rounded-2xl bg-white p-4 ring-1 ring-stone-200">
                <input type="search" wire:model.live.debounce.250ms="ingredientSearch" placeholder="{{ __('Search ingredients…') }}" class="input">
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <button type="button" wire:click="$set('pickerCategory', null)" @class(['chip', 'chip-on' => ! $pickerCategory])>{{ __('All') }}</button>
                    @foreach ($this->pickerCategories as $cat)
                        <button type="button" wire:click="$set('pickerCategory', {{ $cat->id }})" @class(['chip', 'chip-on' => $pickerCategory === $cat->id])>{{ $cat->localized('name') }}</button>
                    @endforeach
                </div>
                <div class="mt-3 max-h-80 space-y-4 overflow-y-auto pe-1">
                    @forelse ($this->pickerGroups as $group)
                        <div>
                            <p class="eyebrow mb-2">{{ $group->name }}</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($group->ingredients as $ing)
                                    @php($avail = $ing->isAvailable((float) $ing->default_amount))
                                    <button type="button" wire:click="addIngredient({{ $ing->id }})" @disabled(! $avail) class="flex items-center gap-3 rounded-xl p-2 text-start ring-1 ring-stone-200 hover:bg-stone-50 disabled:opacity-40">
                                        <x-food-thumb :src="$ing->imageUrl()" :name="$ing->localized('name')" size="size-9" />
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-medium">{{ $ing->localized('name') }}</span>
                                            <span class="block text-xs text-stone-500">{{ round($ing->calories) }} kcal · P{{ round($ing->protein) }} C{{ round($ing->carbs) }} F{{ round($ing->fat) }} / {{ $ing->baseLabel() }}</span>
                                        </span>
                                        <span class="text-xs font-semibold text-brand-700">{{ $avail ? __('+ Add') : __('Out') }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-stone-500">{{ __('No more ingredients match.') }}</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</div>
