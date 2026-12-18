<?php

namespace App\Livewire;

use App\Services\Ordering\Cart;
use Livewire\Attributes\On;
use Livewire\Component;

class CartBadge extends Component
{
    #[On('cart-updated')]
    public function refresh(): void {}

    public function render()
    {
        return <<<'BLADE'
            <a href="{{ route('cart') }}" class="relative grid size-9 place-items-center rounded-full bg-white ring-1 ring-stone-200 hover:bg-stone-100" aria-label="Cart">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6h15l-1.5 9h-12z M6 6 5 3H2 M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2zm9 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                @if ($count = app(\App\Services\Ordering\Cart::class)->count())
                    <span class="absolute -right-1 -top-1 grid min-w-5 place-items-center rounded-full bg-brand-700 px-1 text-[10px] font-bold text-white">{{ $count }}</span>
                @endif
            </a>
        BLADE;
    }
}
