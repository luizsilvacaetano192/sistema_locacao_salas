<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('bookings:expire-pending')->everyMinute()->withoutOverlapping();
Schedule::command('bookings:process-reminders')->everyMinute()->withoutOverlapping();
