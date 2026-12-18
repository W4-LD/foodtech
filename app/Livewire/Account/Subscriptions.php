<?php

namespace App\Livewire\Account;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('My subscriptions')]
class Subscriptions extends Component
{
    public function render()
    {
        return view('livewire.account.subscriptions', ['subs' => auth()->user()->subscriptions()->with('package')->withCount(['meals as delivered_count' => fn ($q) => $q->where('status', 'delivered')])->latest()->get()]);
    }
}
