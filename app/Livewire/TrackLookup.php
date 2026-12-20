<?php

namespace App\Livewire;

use App\Models\Order;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Track an order')]
class TrackLookup extends Component
{
    public string $code = '';

    public string $phone = '';

    public function find()
    {
        $this->validate(['code' => 'required|string|max:20', 'phone' => 'required|string|max:20']);
        $key = 'track-lookup:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->addError('code', __('Too many attempts. Try again in :n seconds.', ['n' => RateLimiter::availableIn($key)]));

            return null;
        }
        RateLimiter::hit($key, 60);

        $digits = fn ($v) => substr(preg_replace('/\D/', '', $v), -9);   // compare the last 9 digits (06… / +2126…)
        $order = Order::query()->where('code', mb_strtoupper(trim($this->code)))->first();
        if (! $order || $digits($order->customer_phone) !== $digits($this->phone)) {
            $this->addError('code', __('We could not find an order with this code and phone number.'));

            return null;
        }
        RateLimiter::clear($key);
        session()->push('tracking.allowed', $order->id);

        return $this->redirectRoute('track.code', $order->code);
    }

    public function render()
    {
        $recent = collect(session('tracking_tokens', []))->take(-5)->reverse();

        return view('livewire.track-lookup', ['recent' => $recent]);
    }
}
