<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\BookingOccurrenceData;
use App\DTOs\CreateBookingData;
use App\Enums\BookingType;
use App\Enums\RecurrenceFrequency;
use Carbon\CarbonImmutable;
use DomainException;

final class RecurrenceGenerator
{
    /**
     * @return array<int, BookingOccurrenceData>
     */
    public function generate(CreateBookingData $data): array
    {
        $dates = $data->type === BookingType::OneTime
            ? [$data->periodStartsOn]
            : $this->recurringDates($data);

        $occurrences = array_map(function (CarbonImmutable $date) use ($data): BookingOccurrenceData {
            $startsAt = CarbonImmutable::parse($date->format('Y-m-d').' '.$data->startsAt, config('app.timezone'));
            $endsAt = CarbonImmutable::parse($date->format('Y-m-d').' '.$data->endsAt, config('app.timezone'));

            if ($endsAt->lessThanOrEqualTo($startsAt)) {
                throw new DomainException('O horário final deve ser posterior ao horário inicial.');
            }

            return new BookingOccurrenceData($startsAt, $endsAt);
        }, $dates);

        if ($occurrences === []) {
            throw new DomainException('Nenhuma data foi gerada para a recorrência informada.');
        }

        if (count($occurrences) > (int) config('booking.max_occurrences')) {
            throw new DomainException('A recorrência ultrapassa o limite máximo de datas permitido.');
        }

        return $occurrences;
    }

    /**
     * @return array<int, CarbonImmutable>
     */
    private function recurringDates(CreateBookingData $data): array
    {
        if ($data->frequency === null) {
            throw new DomainException('A frequência é obrigatória para locações recorrentes.');
        }

        if ($data->periodEndsOn->lessThan($data->periodStartsOn)) {
            throw new DomainException('A data final do período deve ser igual ou posterior à data inicial.');
        }

        return match ($data->frequency) {
            RecurrenceFrequency::Daily => $this->dailyDates($data),
            RecurrenceFrequency::Weekly => $this->weeklyDates($data),
        };
    }

    /**
     * @return array<int, CarbonImmutable>
     */
    private function dailyDates(CreateBookingData $data): array
    {
        $dates = [];
        $cursor = $data->periodStartsOn;

        while ($cursor->lessThanOrEqualTo($data->periodEndsOn)) {
            if ($data->weekdays === [] || in_array($cursor->dayOfWeekIso, $data->weekdays, true)) {
                $dates[] = $cursor;
            }

            $cursor = $cursor->addDays(max(1, $data->interval));
        }

        return $dates;
    }

    /**
     * @return array<int, CarbonImmutable>
     */
    private function weeklyDates(CreateBookingData $data): array
    {
        if ($data->weekdays === []) {
            throw new DomainException('Selecione ao menos um dia da semana.');
        }

        $dates = [];
        $cursor = $data->periodStartsOn;
        $baseWeek = $data->periodStartsOn->startOfWeek(CarbonImmutable::MONDAY);

        while ($cursor->lessThanOrEqualTo($data->periodEndsOn)) {
            $weekDifference = (int) $baseWeek->diffInWeeks($cursor->startOfWeek(CarbonImmutable::MONDAY));
            $matchesInterval = $weekDifference % max(1, $data->interval) === 0;

            if ($matchesInterval && in_array($cursor->dayOfWeekIso, $data->weekdays, true)) {
                $dates[] = $cursor;
            }

            $cursor = $cursor->addDay();
        }

        return $dates;
    }
}
