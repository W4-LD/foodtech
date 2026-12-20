<?php

namespace App\Livewire\Admin;

use App\Models\Subscription;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.staff')]
#[Title('Subscriptions')]
class Subscriptions extends Component
{
    use WithPagination;

    #[Url]
    public string $status = 'active';

    #[Url(as: 'q')]
    public string $search = '';

    public function markPaid(int $id): void
    {
        Subscription::query()->findOrFail($id)->payments()->where('status', 'pending')->update(['status' => 'paid', 'paid_at' => now()]);
        $this->dispatch('toast', message: __('Payment recorded.'));
    }

    public function render()
    {
        $subs = Subscription::query()->with(['user', 'package', 'payments'])
            ->withCount(['meals as delivered_count' => fn ($q) => $q->where('status', 'delivered'), 'meals as unchosen_count' => fn ($q) => $q->where('status', 'scheduled')->whereNull('name')])
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->search !== '', fn ($q) => $q->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('email', 'like', "%{$this->search}%")))
            ->latest()->paginate(20);

        return view('livewire.admin.subscriptions', ['subs' => $subs]);
    }
}
