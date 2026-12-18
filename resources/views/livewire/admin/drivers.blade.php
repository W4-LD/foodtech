<div class="space-y-6" wire:poll.30s>
    <section class="card overflow-hidden p-2">
        <div wire:ignore x-data="fleetMap({ drivers: @js($fleet), center: @js($center), pollUrl: @js(route('admin.drivers.locations')) })">
            <div x-ref="map" class="h-96 w-full"></div>
        </div>
        <p class="px-3 py-2 text-xs text-stone-500">Last real GPS position reported by each driver's phone. Drivers share location only during an active delivery.</p>
    </section>

    <div class="flex items-center justify-between">
        <h2 class="text-lg font-semibold">Drivers</h2>
        <button wire:click="$set('showForm', true)" class="btn-primary">+ New staff account</button>
    </div>
    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Driver</th><th>Vehicle</th><th>Duty</th><th class="text-right">Active deliveries</th><th>Last GPS</th><th class="text-center">Account</th></tr></thead>
            <tbody>
                @forelse ($drivers as $u)
                    <tr wire:key="dr{{ $u->id }}" @class(['opacity-50' => ! $u->is_active])>
                        <td><p class="font-medium">{{ $u->name }}</p><p class="text-xs text-stone-500">{{ $u->phone }} · {{ $u->email }}</p></td>
                        <td>{{ ucfirst($u->driver?->vehicle_type ?? '—') }} <span class="text-xs text-stone-500">{{ $u->driver?->vehicle_plate }}</span></td>
                        <td><span class="badge {{ $u->driver?->is_available ? 'bg-brand-100 text-brand-800' : 'bg-stone-100 text-stone-600' }}">{{ $u->driver?->is_available ? 'On duty' : 'Off duty' }}</span></td>
                        <td class="text-right font-semibold">{{ $u->driver?->active_assignments_count ?? 0 }}</td>
                        <td class="text-stone-500">{{ $u->driver?->last_seen_at?->diffForHumans() ?? 'never' }}</td>
                        <td class="text-center"><button wire:click="toggleActive({{ $u->id }})" @class(['size-6 rounded-full text-xs font-bold', 'bg-brand-600 text-white' => $u->is_active, 'bg-stone-200 text-stone-400' => ! $u->is_active])>{{ $u->is_active ? '✓' : '–' }}</button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-stone-500">No drivers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="text-lg font-semibold">Kitchen & admin staff</h2>
    <div class="card overflow-x-auto">
        <table class="table-base"><tbody>
            @foreach ($others as $u)
                <tr wire:key="st{{ $u->id }}" @class(['opacity-50' => ! $u->is_active])>
                    <td class="font-medium">{{ $u->name }}</td><td>{{ $u->email }}</td><td><span class="badge bg-stone-100">{{ $u->role->label }}</span></td>
                    <td class="text-center">@if ($u->id !== auth()->id())<button wire:click="toggleActive({{ $u->id }})" @class(['size-6 rounded-full text-xs font-bold', 'bg-brand-600 text-white' => $u->is_active, 'bg-stone-200 text-stone-400' => ! $u->is_active])>{{ $u->is_active ? '✓' : '–' }}</button>@else<span class="text-xs text-stone-400">you</span>@endif</td>
                </tr>
            @endforeach
        </tbody></table>
    </div>

    <x-modal show="showForm" title="New staff account" width="max-w-lg">
        <form wire:submit="createStaff" class="space-y-4">
            <div class="flex gap-2">@foreach (['driver' => 'Driver', 'chef' => 'Chef', 'admin' => 'Admin'] as $k => $l)<label @class(['chip px-4 py-1.5', 'chip-on' => $role === $k])><input type="radio" wire:model.live="role" value="{{ $k }}" class="sr-only">{{ $l }}</label>@endforeach</div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="label">Name</label><input wire:model="name" class="input">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">Phone</label><input wire:model="phone" class="input">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">Email</label><input type="email" wire:model="email" class="input">@error('email')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">Temporary password</label><input type="text" wire:model="password" class="input" autocomplete="off">@error('password')<p class="error">{{ $message }}</p>@enderror</div>
                @if ($role === 'driver')
                    <div><label class="label">Vehicle</label><select wire:model="vehicleType" class="input"><option value="scooter">Scooter</option><option value="motorbike">Motorbike</option><option value="car">Car</option><option value="bicycle">Bicycle</option></select></div>
                    <div><label class="label">Plate</label><input wire:model="vehiclePlate" class="input"></div>
                @endif
            </div>
            <div class="flex justify-end gap-2"><button type="button" @click="open = false" class="btn-ghost">Cancel</button><button class="btn-primary">Create account</button></div>
        </form>
    </x-modal>
</div>
