<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\OccurrenceStatus;
use App\Jobs\SendWhatsAppTemplateJob;
use App\Models\BookingOccurrence;
use Illuminate\Console\Command;

final class ProcessBookingReminders extends Command
{
    protected $signature = 'bookings:process-reminders';
    protected $description = 'Dispatch WhatsApp reminders and update booking occurrence lifecycle.';

    public function handle(): int
    {
        $this->sendDayReminders();
        $this->sendThirtyMinuteReminders();
        $this->sendStartedMessages();
        $this->sendFinishedMessages();

        return self::SUCCESS;
    }

    private function sendDayReminders(): void
    {
        BookingOccurrence::query()
            ->with('booking.user', 'booking.room', 'booking.occurrences')
            ->where('status', OccurrenceStatus::Confirmed->value)
            ->whereNull('reminder_day_sent_at')
            ->whereBetween('starts_at', [now()->addHours(23)->startOfMinute(), now()->addHours(25)->endOfMinute()])
            ->chunkById(100, function ($occurrences): void {
                foreach ($occurrences as $occurrence) {
                    SendWhatsAppTemplateJob::dispatchReminder($occurrence, 'day');
                    $occurrence->update(['reminder_day_sent_at' => now()]);
                }
            });
    }

    private function sendThirtyMinuteReminders(): void
    {
        BookingOccurrence::query()
            ->with('booking.user', 'booking.room', 'booking.occurrences')
            ->where('status', OccurrenceStatus::Confirmed->value)
            ->whereNull('reminder_30_minutes_sent_at')
            ->whereBetween('starts_at', [now()->addMinutes(25), now()->addMinutes(35)])
            ->chunkById(100, function ($occurrences): void {
                foreach ($occurrences as $occurrence) {
                    SendWhatsAppTemplateJob::dispatchReminder($occurrence, '30_minutes');
                    $occurrence->update(['reminder_30_minutes_sent_at' => now()]);
                }
            });
    }

    private function sendStartedMessages(): void
    {
        BookingOccurrence::query()
            ->with('booking.user', 'booking.room', 'booking.occurrences')
            ->where('status', OccurrenceStatus::Confirmed->value)
            ->whereNull('started_message_sent_at')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->chunkById(100, function ($occurrences): void {
                foreach ($occurrences as $occurrence) {
                    $occurrence->update(['status' => OccurrenceStatus::InProgress, 'started_message_sent_at' => now()]);
                    SendWhatsAppTemplateJob::dispatchReminder($occurrence, 'started');
                }
            });
    }

    private function sendFinishedMessages(): void
    {
        BookingOccurrence::query()
            ->with('booking.user', 'booking.room', 'booking.occurrences')
            ->whereIn('status', [OccurrenceStatus::Confirmed->value, OccurrenceStatus::InProgress->value])
            ->whereNull('finished_message_sent_at')
            ->where('ends_at', '<=', now())
            ->chunkById(100, function ($occurrences): void {
                foreach ($occurrences as $occurrence) {
                    $occurrence->update(['status' => OccurrenceStatus::Completed, 'finished_message_sent_at' => now()]);
                    SendWhatsAppTemplateJob::dispatchReminder($occurrence, 'finished');
                }
            });
    }
}
