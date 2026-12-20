<?php

namespace App\Livewire;

use App\Exceptions\BusinessRuleException;
use App\Models\MealPackage;
use App\Services\Subscriptions\SubscriptionService;
use Carbon\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Subscribe')]
class Subscribe extends Component
{
    public MealPackage $package;

    public string $startDate = '';

    public array $weekdays = [1, 2, 3, 4, 5];

    public array $timeSlots = ['lunch'];

    public string $address = '';

    public ?float $lat = null;

    public ?float $lng = null;

    public string $instructions = '';

    public string $phone = '';

    public string $paymentMethod = 'cash_on_delivery';

    public bool $accept = false;

    public function mount(MealPackage $package): void
    {
        abort_unless($package->is_active, 404);
        $this->package = $package;
        $this->startDate = today()->addDays(2)->toDateString();
        $user = auth()->user();
        $this->phone = (string) $user->phone;
        if ($c = $user->customer) {
            $this->address = (string) $c->default_address;
            $this->lat = $c->default_lat !== null ? (float) $c->default_lat : null;
            $this->lng = $c->default_lng !== null ? (float) $c->default_lng : null;
            $this->instructions = (string) $c->delivery_instructions;
        }
    }

    /** @return array{ok: bool, message?: string, first?: string, last?: string, days?: int} */
    #[Computed]
    public function preview(): array
    {
        try {
            $plan = app(SubscriptionService::class)->planDates($this->package, Carbon::parse($this->startDate ?: today()->addDay()), array_map('intval', $this->weekdays), $this->timeSlots);

            return ['ok' => true, 'first' => $plan[0]['date'], 'last' => end($plan)['date'], 'days' => count(array_unique(array_column($plan, 'date')))];
        } catch (BusinessRuleException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (\Throwable) {
            return ['ok' => false, 'message' => 'Choose a valid start date.'];
        }
    }

    public function subscribe(SubscriptionService $subs)
    {
        $this->validate([
            'startDate' => 'required|date|after:today|before:'.today()->addDays(60)->toDateString(),
            'weekdays' => 'required|array|min:1',
            'weekdays.*' => 'integer|between:1,7',
            'timeSlots' => 'required|array|min:1',
            'timeSlots.*' => 'in:lunch,dinner',
            'address' => 'required|string|max:255',
            'lat' => ['required', 'numeric', 'between:-90,90', new \App\Rules\InDeliveryZone($this->lng)],
            'lng' => 'required|numeric|between:-180,180',
            'phone' => ['required', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'instructions' => 'nullable|string|max:500',
            'paymentMethod' => 'in:cash_on_delivery,bank_transfer',
            'accept' => 'accepted',
        ], ['lat.required' => 'Place your delivery pin on the map.', 'accept.accepted' => 'Please accept the plan conditions.']);

        try {
            $sub = $subs->purchase(auth()->user(), $this->package, [
                'start_date' => $this->startDate, 'weekdays' => array_map('intval', $this->weekdays), 'time_slots' => $this->timeSlots,
                'delivery_address' => $this->address, 'delivery_lat' => $this->lat, 'delivery_lng' => $this->lng,
                'delivery_instructions' => $this->instructions ?: null, 'phone' => $this->phone, 'payment_method' => $this->paymentMethod,
            ]);
        } catch (BusinessRuleException $e) {
            $this->addError('subscribe', $e->getMessage());

            return null;
        }
        session()->flash('success', __('Your plan is active! Now choose your meals.'));

        return $this->redirectRoute('account.subscriptions.show', $sub);
    }

    public function render()
    {
        return view('livewire.subscribe', ['center' => config('foodtech.delivery.map_center'), 'zone' => \App\Support\DeliveryZone::forMap()]);
    }
}
