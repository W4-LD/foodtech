<?php

namespace App\Livewire\Account;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Notifications')]
class Notifications extends Component
{
    public function mount(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        return <<<'BLADE'
            <div class="mx-auto max-w-2xl" wire:poll.30s>
                <p class="eyebrow">Account</p>
                <h1 class="mt-1 text-3xl font-bold">Notifications</h1>
                <div class="card mt-6 px-6 py-2">@include('partials.notifications', ['items' => auth()->user()->notifications()->take(50)->get()])</div>
            </div>
        BLADE;
    }
}
