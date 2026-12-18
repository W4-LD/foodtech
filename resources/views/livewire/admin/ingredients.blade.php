<div>
    <div class="flex flex-wrap items-center gap-3">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search…" class="input w-56">
        <select wire:model.live="category" class="input w-52"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
        <a href="{{ route('kitchen.stock') }}" class="btn-ghost ml-auto">Stock movements</a>
        <button wire:click="create" class="btn-primary">+ New ingredient</button>
    </div>
    <div class="card mt-4 overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Ingredient</th><th>Category</th><th class="text-right">Price</th><th class="text-right">kcal</th><th class="text-right">P / C / F</th><th class="text-right">Portion range</th><th class="text-right">Stock</th><th class="text-center">Active</th><th></th></tr></thead>
            <tbody>
                @foreach ($ingredients as $i)
                    <tr wire:key="ai{{ $i->id }}" @class(['opacity-50' => ! $i->is_active])>
                        <td><div class="flex items-center gap-3"><x-food-thumb :src="$i->imageUrl()" :name="$i->name" size="size-9" /><span class="font-medium">{{ $i->name }}</span></div></td>
                        <td class="text-stone-500">{{ $i->category?->name }}</td>
                        <td class="whitespace-nowrap text-right">{{ money($i->price_cents) }}<span class="text-xs text-stone-400"> /{{ $i->baseLabel() }}</span></td>
                        <td class="text-right">{{ round($i->calories) }}</td>
                        <td class="whitespace-nowrap text-right text-xs">{{ round($i->protein, 1) }} / {{ round($i->carbs, 1) }} / {{ round($i->fat, 1) }}</td>
                        <td class="whitespace-nowrap text-right text-xs">{{ grams($i->min_amount, $i->unit) }}–{{ grams($i->max_amount, $i->unit) }}</td>
                        <td @class(['whitespace-nowrap text-right font-semibold', 'text-rose-600' => $i->stock?->isLow()])>{{ grams(round($i->stock?->quantity ?? 0), $i->unit) }}</td>
                        <td class="text-center"><button wire:click="toggle({{ $i->id }})" @class(['size-6 rounded-full text-xs font-bold', 'bg-brand-600 text-white' => $i->is_active, 'bg-stone-200 text-stone-400' => ! $i->is_active])>{{ $i->is_active ? '✓' : '–' }}</button></td>
                        <td class="text-right"><button wire:click="edit({{ $i->id }})" class="btn-ghost btn-sm">Edit</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-modal show="showForm" :title="$editingId ? 'Edit ingredient' : 'New ingredient'" width="max-w-3xl">
        <form wire:submit="save" class="max-h-[75vh] space-y-5 overflow-y-auto pr-1">
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label">Name</label><input wire:model="form.name" class="input">@error('form.name')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label">Category</label><select wire:model="form.ingredient_category_id" class="input">@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div><label class="label">or new</label><input wire:model="form.new_category" class="input"></div>
                </div>
                <div class="sm:col-span-2"><label class="label">Description</label><input wire:model="form.description" class="input"></div>
                <div><label class="label">Measured</label><select wire:model.live="form.unit" class="input"><option value="g">Per 100 g (by weight)</option><option value="piece">Per unit (pieces)</option></select></div>
                @if (($form['unit'] ?? 'g') === 'piece')<div><label class="label">Grams per piece</label><input type="number" step="0.1" wire:model="form.grams_per_piece" class="input">@error('form.grams_per_piece')<p class="error">{{ $message }}</p>@enderror</div>@endif
            </div>
            @php($per = ($form['unit'] ?? 'g') === 'piece' ? 'per piece' : 'per 100 g')
            <div class="grid gap-4 sm:grid-cols-5">
                <div><label class="label">Price (MAD {{ $per }})</label><input type="number" step="0.01" wire:model="form.price" class="input">@error('form.price')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">kcal {{ $per }}</label><input type="number" step="0.1" wire:model="form.calories" class="input"></div>
                <div><label class="label">Protein g</label><input type="number" step="0.1" wire:model="form.protein" class="input">@error('form.protein')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">Carbs g</label><input type="number" step="0.1" wire:model="form.carbs" class="input"></div>
                <div><label class="label">Fat g</label><input type="number" step="0.1" wire:model="form.fat" class="input"></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-4">
                @foreach (['min_amount' => 'Minimum', 'default_amount' => 'Default', 'max_amount' => 'Maximum', 'step' => 'Step'] as $k => $l)
                    <div><label class="label">{{ $l }} ({{ ($form['unit'] ?? 'g') === 'piece' ? 'pcs' : 'g' }})</label><input type="number" step="0.01" wire:model="form.{{ $k }}" class="input">@error('form.'.$k)<p class="error">{{ $message }}</p>@enderror</div>
                @endforeach
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label class="label">Quantity in stock</label><input type="number" step="0.01" wire:model="form.stock" class="input"></div>
                <div><label class="label">Low-stock alert at</label><input type="number" step="0.01" wire:model="form.low_stock_threshold" class="input"></div>
                <div><label class="label">Sort order</label><input type="number" wire:model="form.sort_order" class="input"></div>
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="accent-brand-700"> Available to customers</label>
                <input type="file" wire:model="image" accept="image/*" class="text-sm">
                @if ($image)<img src="{{ $image->temporaryUrl() }}" class="size-12 rounded-xl object-cover">@endif
                @error('image')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="flex justify-end gap-2 border-t border-stone-100 pt-4"><button type="button" @click="open = false" class="btn-ghost">Cancel</button><button class="btn-primary">Save ingredient</button></div>
        </form>
    </x-modal>
</div>
