<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.staff')]
#[Title('Settings')]
class Settings extends Component
{
    public bool $acceptingOrders = true;

    public float $deliveryFee = 0;

    public float $customPlateFee = 0;

    public string $currency = 'MAD';

    public function mount(): void
    {
        $this->acceptingOrders = (bool) Setting::get('accepting_orders', true);
        $this->deliveryFee = (int) Setting::get('delivery_fee_cents', 0) / 100;
        $this->customPlateFee = (int) Setting::get('custom_plate_fee_cents', 0) / 100;
        $this->currency = (string) Setting::get('currency', 'MAD');
    }

    public function save(): void
    {
        $this->validate(['deliveryFee' => 'required|numeric|min:0|max:1000', 'customPlateFee' => 'required|numeric|min:0|max:1000', 'currency' => 'required|string|size:3|alpha']);
        Setting::put('accepting_orders', $this->acceptingOrders);
        Setting::put('delivery_fee_cents', (int) round($this->deliveryFee * 100));
        Setting::put('custom_plate_fee_cents', (int) round($this->customPlateFee * 100));
        Setting::put('currency', mb_strtoupper($this->currency));
        $this->dispatch('toast', message: __('Settings saved.'));
    }

    public function render()
    {
        return <<<'BLADE'
            <form wire:submit="save" class="card max-w-2xl space-y-5 p-6">
                <label class="flex items-center justify-between gap-4 rounded-2xl bg-stone-50 p-4">
                    <span><span class="block font-semibold">Accepting orders</span><span class="text-sm text-stone-500">Turn off to pause new orders (e.g. kitchen closed). Subscriptions keep running.</span></span>
                    <input type="checkbox" wire:model="acceptingOrders" class="size-5 accent-brand-700">
                </label>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><label class="label">Delivery fee</label><input type="number" step="0.5" wire:model="deliveryFee" class="input">@error('deliveryFee')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label">Custom plate fee</label><input type="number" step="0.5" wire:model="customPlateFee" class="input"><p class="mt-1 text-xs text-stone-500">Added to plates built from scratch</p></div>
                    <div><label class="label">Currency</label><input wire:model="currency" maxlength="3" class="input uppercase">@error('currency')<p class="error">{{ $message }}</p>@enderror</div>
                </div>
                <p class="text-sm text-stone-500">Payments: cash on delivery is active. The payments table is ready for an online provider (CMI, Stripe) — see README.</p>
                <button class="btn-primary">Save settings</button>
            </form>
        BLADE;
    }
}
