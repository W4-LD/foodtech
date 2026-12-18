<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.staff')]
#[Title('Orders')]
class Orders extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    #[Url]
    public string $type = '';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $date = '';

    public function updating($field): void
    {
        if (in_array($field, ['status', 'type', 'search', 'date'], true)) {
            $this->resetPage();
        }
    }

    public function getListeners(): array
    {
        return ['echo-private:admin,.OrderPlaced' => '$refresh', 'echo-private:admin,.OrderStatusUpdated' => '$refresh'];
    }

    public function render()
    {
        $orders = Order::query()->with('assignment.driver.user')
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->date, fn ($q) => $q->whereDate('created_at', $this->date))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('code', 'like', "%{$this->search}%")
                ->orWhere('customer_name', 'like', "%{$this->search}%")->orWhere('customer_phone', 'like', "%{$this->search}%")))
            ->latest()->paginate(20);

        return view('livewire.admin.orders', ['orders' => $orders]);
    }
}
