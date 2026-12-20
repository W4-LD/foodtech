<form wire:submit="save" class="grid gap-6 xl:grid-cols-[1fr_360px]">
    <div class="space-y-6">
        <section class="card grid gap-4 p-6 sm:grid-cols-2">
            <div class="sm:col-span-2"><label class="label">{{ __('Name') }}</label><input wire:model="name" class="input">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="label">{{ __('Description') }}</label><textarea wire:model="description" rows="3" class="input"></textarea></div>
            @include('partials.translation-fields', ['path' => 'tr', 'fields' => ['name' => ['Name', 'input'], 'description' => ['Description', 'textarea']], 'class' => 'sm:col-span-2'])
            <div><label class="label">{{ __('Category') }}</label><select wire:model="categoryId" class="input">@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div><label class="label">{{ __('…or new category') }}</label><input wire:model="newCategory" class="input" placeholder="{{ __('e.g. Breakfast') }}"></div>
            <div><label class="label">{{ __('Preparation fee (MAD)') }}</label><input type="number" step="0.5" wire:model.live.debounce.400ms="prepFee" class="input">@error('prepFee')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label">{{ __('Sort order') }}</label><input type="number" wire:model="sortOrder" class="input"></div>
            <div class="flex flex-wrap gap-4 sm:col-span-2 text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="isActive" class="accent-brand-700"> {{ __('On the menu') }}</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="isFeatured" class="accent-brand-700"> {{ __('Featured') }}</label>
                <label class="flex items-center gap-2"><input type="checkbox" wire:model="inStandardPlan" class="accent-brand-700"> {{ __('Eligible for Chef\'s Daily Choice') }}</label>
            </div>
            <div class="sm:col-span-2">
                <label class="label">{{ __('Photo') }}</label>
                <div class="flex items-center gap-4">
                    @if ($image)<img src="{{ $image->temporaryUrl() }}" class="size-20 rounded-2xl object-cover">@elseif ($imagePath)<x-food-thumb :src="str_starts_with($imagePath, 'http') ? $imagePath : \Illuminate\Support\Facades\Storage::disk('public')->url($imagePath)" :name="$name" size="size-20" />@endif
                    <input type="file" wire:model="image" accept="image/*" class="text-sm">
                </div>
                @error('image')<p class="error">{{ $message }}</p>@enderror
            </div>
        </section>
        <section>
            <h2 class="mb-3 font-semibold">{{ __('Recipe (grams per plate)') }}</h2>
            @include('partials.plate-editor')
            @error('lines')<p class="error">{{ $message }}</p>@enderror
        </section>
    </div>
    <aside class="space-y-4 xl:sticky xl:top-24 xl:self-start">
        @include('partials.plate-totals', ['t' => $this->plate['totals'], 'error' => $this->plate['error'], 'adjustment' => $this->plateAdjustmentCents()])
        <p class="px-1 text-xs text-stone-500">{{ __('Price = sum of ingredient prices + preparation fee. It updates automatically when ingredient prices change; past orders keep their snapshot.') }}</p>
        <button class="btn-primary w-full">{{ __('Save meal') }}</button>
        <a href="{{ route('admin.meals') }}" class="btn-ghost w-full">{{ __('Cancel') }}</a>
        @if ($mealId)<button type="button" wire:click="delete" wire:confirm="{{ __('Delete this meal? Existing orders are not affected.') }}" class="w-full text-sm font-semibold text-rose-600">{{ __('Delete meal') }}</button>@endif
    </aside>
</form>
