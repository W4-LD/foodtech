<?php

namespace App\Console\Commands;

use App\Services\Subscriptions\SubscriptionService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateSubscriptionOrders extends Command
{
    protected $signature = 'foodtech:subscription-orders {date? : Y-m-d, defaults to today}';

    protected $description = "Turn the day's scheduled subscription meals into kitchen orders";

    public function handle(SubscriptionService $subs): int
    {
        $date = $this->argument('date') ? Carbon::parse($this->argument('date')) : today()->addDays((int) config('foodtech.subscriptions.generate_days_ahead'));
        $r = $subs->generateOrders($date);
        $this->info("{$r['created']} order(s) created for {$date->toDateString()}.");
        foreach ($r['failed'] as $f) {
            $this->warn($f);
        }

        return $r['failed'] ? self::FAILURE : self::SUCCESS;
    }
}
