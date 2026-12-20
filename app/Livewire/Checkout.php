<?php

namespace App\Livewire;

use App\Exceptions\BusinessRuleException;
use App\Models\Setting;
use App\Services\Ordering\Cart;
use App\Services\Ordering\OrderService;
use Carbon\Carbon;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Delivery details')]
class Checkout extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $address = '';

    public ?float $lat = null;

    public ?float $lng = null;

    public string $instructions = '';

    public string $when = 'asap';      // asap | scheduled

    public string $deliveryAt = '';

    public string $notes = '';

    public bool $saveAddress = true;

    public function mount(Cart $cart)
    {
        if ($cart->isEmpty()) {
            return $this->redirectRoute('cart');
        }
        if ($user = auth()->user()) {
            $this->name = $user->name;
            $this->phone = (string) $user->phone;
            $this->email = $user->email;
            if ($c = $user->customer) {
                $this->address = (string) $c->default_address;
                $this->lat = $c->default_lat !== null ? (float) $c->default_lat : null;
                $this->lng = $c->default_lng !== null ? (float) $c->default_lng : null;
                $this->instructions = (string) $c->delivery_instructions;
            }
        }
        $this->deliveryAt = now()->addHours(2)->startOfHour()->format('Y-m-d\TH:i');

        return null;
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'email' => 'nullable|email|max:150',
            'address' => 'required|string|max:255',
            'lat' => ['required', 'numeric', 'between:-90,90', new \App\Rules\InDeliveryZone($this->lng)],
            'lng' => 'required|numeric|between:-180,180',
            'instructions' => 'nullable|string|max:500',
            'when' => 'in:asap,scheduled',
            'deliveryAt' => 'required_if:when,scheduled|nullable|date|after:'.now()->addMinutes(45)->toDateTimeString().'|before:'.now()->addDays(7)->toDateTimeString(),
            'notes' => 'nullable|string|max:500',
        ];
    }

    protected function messages(): array
    {
        return [
            'lat.required' => __('Place the pin on the map so the driver finds you.'),
            'phone.regex' => __('Enter a valid phone number.'),
            'deliveryAt.after' => __('Choose a time at least 45 minutes from now.'),
            'deliveryAt.before' => __('You can schedule up to 7 days ahead.'),
        ];
    }

    public function placeOrder(Cart $cart, OrderService $orders)
    {
        $this->validate();
        if ($cart->isEmpty()) {
            return $this->redirectRoute('cart');
        }
        try {
            [$order, $token] = $orders->place(
                collect($cart->items())->map(fn ($i) => ['meal_id' => $i['meal_id'], 'name' => $i['name'], 'quantity' => $i['quantity'], 'ingredients' => $i['ingredients'], 'notes' => $i['notes']])->all(),
                [
                    'customer_name' => $this->name,
                    'customer_phone' => $this->phone,
                    'customer_email' => $this->email ?: null,
                    'delivery_address' => $this->address,
                    'delivery_lat' => $this->lat,
                    'delivery_lng' => $this->lng,
                    'delivery_instructions' => $this->instructions ?: null,
                    'preferred_delivery_at' => $this->when === 'scheduled' ? Carbon::parse($this->deliveryAt) : null,
                    'notes' => $this->notes ?: null,
                ],
                auth()->user()?->hasRole('customer') ? auth()->user() : null,
            );
        } catch (BusinessRuleException $e) {
            $this->addError('order', $e->getMessage());

            return null;
        }

        if ($this->saveAddress && ($c = auth()->user()?->customer)) {
            $c->update(['default_address' => $this->address, 'default_lat' => $this->lat, 'default_lng' => $this->lng, 'delivery_instructions' => $this->instructions ?: null]);
        }
        $cart->clear();
        session()->put('tracking_tokens.'.$order->code, $token);   // this browser can reopen the link
        $this->dispatch('cart-updated');

        return $this->redirectRoute('order.placed', $order->code);
    }

    public function render()
    {
        $cart = app(Cart::class);
        return view('livewire.checkout', ['summary' => $cart->summary(), 'center' => config('foodtech.delivery.map_center'), 'zone' => \App\Support\DeliveryZone::forMap(), 'open' => (bool) Setting::get('accepting_orders', true)]);
    }
}
