<?php

namespace App\Livewire\Driver;

use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryAssignment;
use App\Services\Delivery\DeliveryService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.driver')]
#[Title('Delivery')]
class Delivery extends Component
{
    #[Locked]
    public int $assignmentId;

    public string $problem = '';

    public bool $showProblem = false;

    public function mount(DeliveryAssignment $assignment): void
    {
        $this->authorize('view', $assignment);
        abort_unless($assignment->driver?->user_id === auth()->id(), 403);
        $this->assignmentId = $assignment->id;
    }

    private function assignment(): DeliveryAssignment
    {
        return DeliveryAssignment::query()->with(['order.items.ingredients', 'driver'])->findOrFail($this->assignmentId);
    }

    public function acknowledge(DeliveryService $d): void
    {
        $this->run(fn () => $d->accept($this->assignment(), auth()->user()), 'Delivery acknowledged.');
    }

    public function start(DeliveryService $d): void
    {
        if ($this->run(fn () => $d->start($this->assignment(), auth()->user()), 'Delivery started — sharing your location.')) {
            $this->dispatch('gps-start');
        }
    }

    public function delivered(DeliveryService $d): void
    {
        if ($this->run(fn () => $d->complete($this->assignment(), auth()->user()), 'Marked as delivered. Location sharing stopped.')) {
            $this->dispatch('gps-stop');
        }
    }

    public function report(DeliveryService $d): void
    {
        $this->validate(['problem' => 'required|string|min:3|max:1000']);
        if ($this->run(fn () => $d->reportProblem($this->assignment(), auth()->user(), $this->problem), 'Problem reported to the admin.')) {
            $this->reset('problem');
            $this->showProblem = false;
        }
    }

    private function run(callable $fn, string $ok): bool
    {
        try {
            $fn();
            $this->dispatch('toast', message: __($ok));

            return true;
        } catch (BusinessRuleException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return false;
        }
    }

    public function render()
    {
        $a = $this->assignment();

        return view('livewire.driver.delivery', ['a' => $a, 'order' => $a->order]);
    }
}
