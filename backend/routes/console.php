<?php

use App\Actions\ExpireStalePayments;
use App\Actions\QueueDueReminders;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('payments:expire', function (ExpireStalePayments $expire): void {
    $this->info("Expired {$expire->handle()} payment(s).");
})->purpose('Expire unpaid Pix charges and release their slots');

Artisan::command('bookings:remind', function (QueueDueReminders $reminders): void {
    $this->info("Queued {$reminders->handle()} reminder(s).");
})->purpose('Queue reminders for confirmed bookings in the next 24 hours');

Schedule::command('payments:expire')->everyMinute()->withoutOverlapping();
Schedule::command('bookings:remind')->everyFifteenMinutes()->withoutOverlapping();
