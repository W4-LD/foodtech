<?php

namespace App\Livewire\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\TrackingController;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.staff')]
#[Title('Drivers & staff')]
class Drivers extends Component
{
    public bool $showForm = false;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $role = 'driver';

    public string $password = '';

    public string $vehicleType = 'scooter';

    public string $vehiclePlate = '';

    public function createStaff(): void
    {
        $this->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'phone' => ['required', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'role' => 'required|in:driver,chef,admin',
            'password' => ['required', Password::min(8)],
            'vehicleType' => 'required_if:role,driver|nullable|in:scooter,motorbike,car,bicycle',
            'vehiclePlate' => 'nullable|string|max:30',
        ]);
        DB::transaction(function () {
            $user = User::create([
                'name' => $this->name, 'email' => mb_strtolower($this->email), 'phone' => $this->phone,
                'password' => Hash::make($this->password), 'role_id' => Role::idFor(RoleName::from($this->role)), 'is_active' => true,
            ]);
            if ($this->role === 'driver') {
                $user->driver()->create(['vehicle_type' => $this->vehicleType, 'vehicle_plate' => $this->vehiclePlate ?: null, 'is_available' => true]);
            }
        });
        $this->reset('name', 'email', 'phone', 'password', 'vehiclePlate');
        $this->showForm = false;
        $this->dispatch('toast', message: __('Account created. Share the login details with them securely.'));
    }

    public function toggleActive(int $id): void
    {
        abort_if($id === auth()->id(), 422, 'You cannot disable your own account.');
        $u = User::query()->whereHas('role', fn ($q) => $q->whereIn('name', ['driver', 'chef', 'admin']))->findOrFail($id);
        $u->update(['is_active' => ! $u->is_active]);
    }

    public function render()
    {
        $staff = User::query()->with(['role', 'driver' => fn ($q) => $q->withCount('activeAssignments')])
            ->whereHas('role', fn ($q) => $q->whereIn('name', ['driver', 'chef', 'admin']))->orderBy('role_id')->orderBy('name')->get();

        return view('livewire.admin.drivers', [
            'drivers' => $staff->filter(fn ($u) => $u->hasRole('driver')),
            'others' => $staff->reject(fn ($u) => $u->hasRole('driver')),
            'fleet' => TrackingController::fleetData(),
            'center' => config('foodtech.delivery.map_center'),
        ]);
    }
}
