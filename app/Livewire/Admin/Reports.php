<?php

namespace App\Livewire\Admin;

use App\Services\Reports\ReportService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.staff')]
#[Title('Reports')]
class Reports extends Component
{
    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        $this->from = $this->from ?: today()->subDays(29)->toDateString();
        $this->to = $this->to ?: today()->toDateString();
    }

    public function preset(int $days): void
    {
        $this->from = today()->subDays($days - 1)->toDateString();
        $this->to = today()->toDateString();
    }

    public function render()
    {
        $from = Carbon::parse($this->from);
        $to = Carbon::parse($this->to);
        if ($to->lt($from) || $from->diffInDays($to) > 366) {
            $to = $from->copy()->addDays(29);
        }

        return view('livewire.admin.reports', ['r' => app(ReportService::class)->summary($from, $to)]);
    }
}
