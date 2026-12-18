<div class="mx-auto max-w-4xl">
    <p class="eyebrow">Account</p>
    <h1 class="mt-1 text-3xl font-bold">Profile & goals</h1>
    <form wire:submit="save" class="mt-6 space-y-6">
        <section class="card grid gap-4 p-6 sm:grid-cols-3">
            <h2 class="font-semibold sm:col-span-3">Personal details</h2>
            <div><label class="label">Name</label><input wire:model="name" class="input">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label">Email</label><input type="email" wire:model="email" class="input">@error('email')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label">Phone</label><input type="tel" wire:model="phone" class="input">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
        </section>

        <section class="card space-y-4 p-6">
            <h2 class="font-semibold">Nutrition goals <span class="font-normal text-stone-500">(per day — the assistant and builder use them)</span></h2>
            <div class="grid gap-4 sm:grid-cols-4">
                @foreach ([['calorieGoal', 'Calories', 'kcal'], ['proteinGoal', 'Protein', 'g'], ['carbsGoal', 'Carbs', 'g'], ['fatGoal', 'Fat', 'g']] as [$f, $l, $u])
                    <div><label class="label">{{ $l }}</label><div class="relative"><input type="number" wire:model="{{ $f }}" class="input pr-12"><span class="absolute right-3 top-2.5 text-sm text-stone-400">{{ $u }}</span></div>@error($f)<p class="error">{{ $message }}</p>@enderror</div>
                @endforeach
            </div>
            <div>
                <p class="label">Preferred proteins</p>
                <div class="flex flex-wrap gap-2">
                    @foreach (['chicken', 'beef', 'fish', 'turkey', 'egg', 'tofu'] as $p)
                        <label @class(['chip px-4 py-1.5', 'chip-on' => in_array($p, $preferredProteins)])><input type="checkbox" wire:model.live="preferredProteins" value="{{ $p }}" class="sr-only">{{ ucfirst($p) }}</label>
                    @endforeach
                </div>
            </div>
            <div>
                <p class="label">Ingredients I never want <span class="font-normal text-stone-500">(allergies, dislikes)</span></p>
                <div class="flex max-h-40 flex-wrap gap-1.5 overflow-y-auto">
                    @foreach ($ingredients as $i)
                        <label @class(['chip', 'bg-rose-600 text-white ring-rose-600 hover:bg-rose-700' => in_array((string) $i->id, $excluded)])><input type="checkbox" wire:model.live="excluded" value="{{ $i->id }}" class="sr-only">{{ $i->name }}</label>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="card space-y-4 p-6">
            <h2 class="font-semibold">Default delivery address</h2>
            <input wire:model="address" class="input" placeholder="Address">
            <div wire:ignore x-data="mapPicker({ lat: @js($lat), lng: @js($lng), center: @js($center) })">
                <div class="mb-2 flex justify-end"><button type="button" @click="locate" class="btn-ghost btn-sm">◎ Use my location</button></div>
                <div x-ref="map" class="h-60 w-full bg-stone-100"></div>
            </div>
            <input wire:model="instructions" class="input" placeholder="Delivery instructions">
        </section>
        <div class="flex justify-end"><button class="btn-primary">Save profile</button></div>
    </form>

    <form wire:submit="changePassword" class="card mt-6 grid gap-4 p-6 sm:grid-cols-3">
        <h2 class="font-semibold sm:col-span-3">Change password</h2>
        <div><label class="label">Current password</label><input type="password" wire:model="currentPassword" class="input" autocomplete="current-password">@error('currentPassword')<p class="error">{{ $message }}</p>@enderror</div>
        <div><label class="label">New password</label><input type="password" wire:model="password" class="input" autocomplete="new-password">@error('password')<p class="error">{{ $message }}</p>@enderror</div>
        <div><label class="label">Confirm</label><input type="password" wire:model="password_confirmation" class="input" autocomplete="new-password"></div>
        <div class="sm:col-span-3"><button class="btn-ghost">Update password</button></div>
    </form>
</div>
