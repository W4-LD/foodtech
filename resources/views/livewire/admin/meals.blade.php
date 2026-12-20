<div>
    <div class="flex flex-wrap items-center gap-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search meals…') }}" class="input w-64">
        <a href="{{ route('admin.meals.create') }}" class="btn-primary ms-auto">{{ __('+ New meal') }}</a>
    </div>
    <div class="card mt-4 overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>{{ __('Meal') }}</th><th>{{ __('Category') }}</th><th class="text-end">{{ __('Price') }}</th><th>{{ __('Nutrition') }}</th><th class="text-center">{{ __('Active') }}</th><th class="text-center">{{ __('Featured') }}</th><th class="text-center">{{ __('Daily plan') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($meals as $m)
                    @php($t = $m->totals())
                    <tr wire:key="am{{ $m->id }}">
                        <td><div class="flex items-center gap-3"><x-food-thumb :src="$m->imageUrl()" :name="$m->localized('name')" size="size-10" /><div><p class="font-semibold">{{ $m->name }}</p><p class="text-xs text-stone-500">{{ $m->ingredients_count }} ingredients · {{ grams(round($t->weightG)) }}</p></div></div></td>
                        <td>{{ $m->category?->name }}</td>
                        <td class="text-end font-semibold">{{ money($t->priceCents) }}</td>
                        <td class="text-xs">{{ round($t->calories) }} kcal · P{{ round($t->protein) }} C{{ round($t->carbs) }} F{{ round($t->fat) }}</td>
                        @foreach (['is_active', 'is_featured', 'in_standard_plan'] as $f)
                            <td class="text-center"><button wire:click="toggle({{ $m->id }}, '{{ $f }}')" @class(['size-6 rounded-full text-xs font-bold', 'bg-brand-600 text-white' => $m->{$f}, 'bg-stone-200 text-stone-400' => ! $m->{$f}])>{{ $m->{$f} ? '✓' : '–' }}</button></td>
                        @endforeach
                        <td class="text-end"><a href="{{ route('admin.meals.edit', $m) }}" class="btn-ghost btn-sm">{{ __('Edit') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
