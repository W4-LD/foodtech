<?php

namespace App\Livewire\Driver;

use App\Models\DeliveryAssignment;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.driver')]
#[Title('My deliveries')]
class Home extends Component
{
    public function getListeners(): array
    {
        $id = auth()->user()->driver?->id;

        return $id ? ["echo-private:driver.{$id},.OrderStatusUpdated" => '$refresh'] : [];
    }

    public function toggleAvailability(): void
    {
        $d = auth()->user()->driver;
        $d->update(['is_available' => ! $d->is_available]);
    }

    public function render()
    {
        $driver = auth()->user()->driver()->firstOrCreate([], ['vehicle_type' => 'scooter']);
        // Drivers only ever see their own deliveries.
        $active = DeliveryAssignment::query()->where('driver_id', $driver->id)->whereIn('status', ['assigned', 'accepted', 'started'])->with('order.items')->oldest()->get();
        $done = DeliveryAssignment::query()->where('driver_id', $driver->id)->whereIn('status', ['delivered', 'failed'])->whereDate('updated_at', today())->with('order')->latest()->get();

        return view('livewire.driver.home', compact('driver', 'active', 'done') + ['notifications' => auth()->user()->unreadNotifications()->take(5)->get()]);
    }
}
