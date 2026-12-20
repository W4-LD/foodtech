<div class="grid gap-6 xl:grid-cols-3">
    @foreach ($packages as $id => $p)
        <form wire:key="pk{{ $id }}" wire:submit="save({{ $id }})" class="card space-y-3 p-5">
            <div class="flex items-center justify-between"><span class="badge bg-brand-100 text-brand-800">{{ $p['type'] }}</span><label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="packages.{{ $id }}.is_active" class="accent-brand-700"> {{ __('Active') }}</label></div>
            <div><label class="label">{{ __('Name') }}</label><input wire:model="packages.{{ $id }}.name" class="input">@error("packages.$id.name")<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label">{{ __('Tagline') }}</label><input wire:model="packages.{{ $id }}.tagline" class="input"></div>
            <div class="grid grid-cols-3 gap-2">
                <div><label class="label">{{ __('Meals') }}</label><input type="number" wire:model="packages.{{ $id }}.meals_count" class="input">@error("packages.$id.meals_count")<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">{{ __('Price MAD') }}</label><input type="number" step="1" wire:model.live.debounce.400ms="packages.{{ $id }}.price" class="input">@error("packages.$id.price")<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">{{ __('Days') }}</label><input type="number" wire:model="packages.{{ $id }}.duration_days" class="input">@error("packages.$id.duration_days")<p class="error">{{ $message }}</p>@enderror</div>
            </div>
            <p class="text-xs text-stone-500">= {{ __(':price per meal', ['price' => money((int) round(((float) $p['price']) * 100 / max(1, (int) $p['meals_count'])))]) }}</p>
            <div><label class="label">{{ __('Description') }}</label><textarea wire:model="packages.{{ $id }}.description" rows="3" class="input"></textarea></div>
            <div><label class="label">{{ __('Features (one per line)') }}</label><textarea wire:model="packages.{{ $id }}.features" rows="5" class="input"></textarea></div>
            <div><label class="label">{{ __('Customization rules') }}</label><textarea wire:model="packages.{{ $id }}.customization" rows="2" class="input"></textarea></div>
            <div><label class="label">{{ __('Delivery conditions') }}</label><textarea wire:model="packages.{{ $id }}.delivery_conditions" rows="3" class="input"></textarea></div>
            @include('partials.translation-fields', ['path' => "packages.$id.tr", 'fields' => ['name' => ['Name', 'input'], 'tagline' => ['Tagline', 'input'], 'description' => ['Description', 'textarea'], 'features' => ['Features (one per line)', 'textarea'], 'customization' => ['Customization rules', 'textarea'], 'delivery_conditions' => ['Delivery conditions', 'textarea']]])
            <div class="flex items-center gap-2"><label class="label mb-0">{{ __('Order') }}</label><input type="number" wire:model="packages.{{ $id }}.sort_order" class="input w-20"><button class="btn-primary ms-auto">{{ __('Save') }}</button></div>
        </form>
    @endforeach
</div>
