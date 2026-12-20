<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Enums\RoleName;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.staff')]
#[Title('Customers')]
class Customers extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public function toggle(int $id): void
    {
        $u = User::query()->whereHas('role', fn ($q) => $q->where('name', RoleName::Customer->value))->findOrFail($id);
        $u->update(['is_active' => ! $u->is_active]);
        $this->dispatch('toast', message: $u->is_active ? __('Account enabled.') : __('Account disabled.'));
    }

    public function render()
    {
        $customers = User::query()->whereHas('role', fn ($q) => $q->where('name', RoleName::Customer->value))->with('customer')
            ->withCount(['orders', 'subscriptions as active_subs' => fn ($q) => $q->where('status', 'active')])
            ->withSum(['orders as spent' => fn ($q) => $q->where('status', OrderStatus::Delivered->value)], 'total_cents')
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('email', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%")))
            ->latest()->paginate(25);

        return view('livewire.admin.customers', [
            'customers' => $customers,
            'guestOrders' => \App\Models\Order::query()->whereNull('user_id')->where('type', 'single')->count(),
        ]);
    }
}
