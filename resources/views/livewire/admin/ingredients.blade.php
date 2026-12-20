<div>
    <div class="flex flex-wrap items-center gap-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search…') }}" class="input w-56">
        <select wire:model.live="category" class="input w-52"><option value="">{{ __('All categories') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
        <a href="{{ route('kitchen.stock') }}" class="btn-ghost ms-auto">{{ __('Stock movements') }}</a>
        <button wire:click="create" class="btn-primary">{{ __('+ New ingredient') }}</button>
    </div>
    <div class="card mt-4 overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>{{ __('Ingredient') }}</th><th>{{ __('Category') }}</th><th class="text-end">{{ __('Price') }}</th><th class="text-end">{{ __('kcal') }}</th><th class="text-end">{{ __('P / C / F') }}</th><th class="text-end">{{ __('Portion range') }}</th><th class="text-end">{{ __('Stock') }}</th><th class="text-center">{{ __('Active') }}</th><th></th></tr></thead>
            <tbody>
                @foreach ($ingredients as $i)
                    <tr wire:key="ai{{ $i->id }}" @class(['opacity-50' => ! $i->is_active])>
                        <td><div class="flex items-center gap-3"><x-food-thumb :src="$i->imageUrl()" :name="$i->localized('name')" size="size-9" /><span class="font-medium">{{ $i->name }}</span></div></td>
                        <td class="text-stone-500">{{ $i->category?->name }}</td>
                        <td class="whitespace-nowrap text-end">{{ money($i->price_cents) }}<span class="text-xs text-stone-400"> /{{ $i->baseLabel() }}</span></td>
                        <td class="text-end">{{ round($i->calories) }}</td>
                        <td class="whitespace-nowrap text-end text-xs">{{ round($i->protein, 1) }} / {{ round($i->carbs, 1) }} / {{ round($i->fat, 1) }}</td>
                        <td class="whitespace-nowrap text-end text-xs">{{ grams($i->min_amount, $i->unit) }}–{{ grams($i->max_amount, $i->unit) }}</td>
                        <td @class(['whitespace-nowrap text-end font-semibold', 'text-rose-600' => $i->stock?->isLow()])>{{ grams(round($i->stock?->quantity ?? 0), $i->unit) }}</td>
                        <td class="text-center"><button wire:click="toggle({{ $i->id }})" @class(['size-6 rounded-full text-xs font-bold', 'bg-brand-600 text-white' => $i->is_active, 'bg-stone-200 text-stone-400' => ! $i->is_active])>{{ $i->is_active ? '✓' : '–' }}</button></td>
                        <td class="text-end"><button wire:click="edit({{ $i->id }})" class="btn-ghost btn-sm">{{ __('Edit') }}</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-modal show="showForm" :title="$editingId ? __('Edit ingredient') : __('New ingredient')" width="max-w-3xl">
        <form wire:submit="save" class="max-h-[75vh] space-y-5 overflow-y-auto pe-1">
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label">{{ __('Name') }}</label><input wire:model="form.name" class="input">@error('form.name')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label">{{ __('Category') }}</label><select wire:model="form.ingredient_category_id" class="input">@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div><label class="label">{{ __('or new') }}</label><input wire:model="form.new_category" class="input"></div>
                </div>
                <div class="sm:col-span-2"><label class="label">{{ __('Description') }}</label><input wire:model="form.description" class="input"></div>
                @include('partials.translation-fields', ['path' => 'form.tr', 'fields' => ['name' => ['Name', 'input'], 'description' => ['Description', 'input']], 'class' => 'sm:col-span-2'])
                <div><label class="label">{{ __('Measured') }}</label><select wire:model.live="form.unit" class="input"><option value="g">{{ __('Per 100 g (by weight)') }}</option><option value="piece">{{ __('Per unit (pieces)') }}</option></select></div>
                @if (($form['unit'] ?? 'g') === 'piece')<div><label class="label">{{ __('Grams per piece') }}</label><input type="number" step="0.1" wire:model="form.grams_per_piece" class="input">@error('form.grams_per_piece')<p class="error">{{ $message }}</p>@enderror</div>@endif
            </div>
            @php($per = ($form['unit'] ?? 'g') === 'piece' ? 'per piece' : 'per 100 g')
            <div class="grid gap-4 sm:grid-cols-5">
                <div><label class="label">{{ __('Price (:currency :per)', ['currency' => __(config('foodtech.currency')), 'per' => $per]) }}</label><input type="number" step="0.01" wire:model="form.price" class="input">@error('form.price')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">kcal {{ $per }}</label><input type="number" step="0.1" wire:model="form.calories" class="input"></div>
                <div><label class="label">{{ __('Protein g') }}</label><input type="number" step="0.1" wire:model="form.protein" class="input">@error('form.protein')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">{{ __('Carbs g') }}</label><input type="number" step="0.1" wire:model="form.carbs" class="input"></div>
                <div><label class="label">{{ __('Fat g') }}</label><input type="number" step="0.1" wire:model="form.fat" class="input"></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-4">
                @foreach (['min_amount' => 'Minimum', 'default_amount' => 'Default', 'max_amount' => 'Maximum', 'step' => 'Step'] as $k => $l)
                    <div><label class="label">{{ __($l) }} ({{ ($form['unit'] ?? 'g') === 'piece' ? __('pcs') : __('g') }})</label><input type="number" step="0.01" wire:model="form.{{ $k }}" class="input">@error('form.'.$k)<p class="error">{{ $message }}</p>@enderror</div>
                @endforeach
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label class="label">{{ __('Quantity in stock') }}</label><input type="number" step="0.01" wire:model="form.stock" class="input"></div>
                <div><label class="label">{{ __('Low-stock alert at') }}</label><input type="number" step="0.01" wire:model="form.low_stock_threshold" class="input"></div>
                <div><label class="label">{{ __('Sort order') }}</label><input type="number" wire:model="form.sort_order" class="input"></div>
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="accent-brand-700"> {{ __('Available to customers') }}</label>
                <input type="file" wire:model="image" accept="image/*" class="text-sm">
                @if ($image)<img src="{{ $image->temporaryUrl() }}" class="size-12 rounded-xl object-cover">@endif
                @error('image')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-100 pt-4"><button type="button" @click="open = false" class="btn-ghost">{{ __('Cancel') }}</button><button class="btn-primary">{{ __('Save ingredient') }}</button></div>
        </form>
    </x-modal>
</div>
