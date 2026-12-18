<?php

use Illuminate\Support\Facades\Schedule;

// Each morning, subscription meals for the day become kitchen orders.
Schedule::command('foodtech:subscription-orders')->dailyAt('05:00')->withoutOverlapping();
