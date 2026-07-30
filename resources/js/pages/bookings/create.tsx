import { useForm } from '@inertiajs/react';
import {
    CalendarDays,
    CalendarRange,
    CheckCircle2,
    Clock3,
    Info,
    LoaderCircle,
    Repeat2,
    Sparkles,
} from 'lucide-react';
import { ChangeEvent, FormEvent, useEffect, useMemo, useState } from 'react';
import AppLayout from '../../layouts/app-layout';
import { Button, Input, Money, Select, Textarea } from '../../components/ui';

type OperatingHour = {
    weekday: number;
    opens_at: string | null;
    closes_at: string | null;
    is_closed: boolean;
};

type RoomOption = {
    id: string;
    slug: string;
    name: string;
    price_per_hour: number;
    capacity: number;
    photo_url?: string;
    operating_hours: OperatingHour[];
};

type BookingRules = {
    cancellation_hours: number;
    max_occurrences: number;
};

type BookingFormData = {
    room_id: string;
    type: 'one_time' | 'recurring';
    period_starts_on: string;
    period_ends_on: string;
    starts_at: string;
    ends_at: string;
    frequency: 'weekly' | 'daily';
    interval: number;
    weekdays: number[];
    notes: string;
};

type BusyInterval = {
    starts_at: string;
    ends_at: string;
    starts_on?: string;
    starts_time?: string;
    ends_on?: string;
    ends_time?: string;
};

type AvailabilityResponse = {
    operating_hours: OperatingHour[];
    busy: BusyInterval[];
    current_date: string;
    current_time: string;
};

type AvailabilityClock = {
    date: string;
    time: string;
};

type DateOption = {
    value: string;
    label: string;
    disabled: boolean;
    reason?: string;
};

type TimeOption = {
    value: string;
    disabled: boolean;
    reason?: string;
};

const SLOT_MINUTES = 30;
const DEFAULT_DURATION_MINUTES = 60;
const AVAILABILITY_HORIZON_DAYS = 365;

const weekdays = [
    { value: 1, short: 'Seg', label: 'Segunda-feira' },
    { value: 2, short: 'Ter', label: 'Terça-feira' },
    { value: 3, short: 'Qua', label: 'Quarta-feira' },
    { value: 4, short: 'Qui', label: 'Quinta-feira' },
    { value: 5, short: 'Sex', label: 'Sexta-feira' },
    { value: 6, short: 'Sáb', label: 'Sábado' },
    { value: 7, short: 'Dom', label: 'Domingo' },
];

const pad = (value: number): string => String(value).padStart(2, '0');

const toDateInput = (date: Date): string =>
    `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;

const parseDateInput = (value: string): Date => new Date(`${value}T12:00:00`);

const addDaysToInput = (value: string, amount: number): string => {
    const date = parseDateInput(value);
    date.setDate(date.getDate() + amount);

    return toDateInput(date);
};

const isoWeekday = (date: Date): number => {
    const weekday = date.getDay();

    return weekday === 0 ? 7 : weekday;
};

const normalizeTime = (value: string | null | undefined): string =>
    typeof value === 'string' ? value.slice(0, 5) : '';

const timeToMinutes = (value: string): number => {
    const [hours, minutes] = value.split(':').map(Number);

    if (!Number.isFinite(hours) || !Number.isFinite(minutes)) {
        return 0;
    }

    return hours * 60 + minutes;
};

const minutesToTime = (value: number): string => {
    const safeValue = Math.min(Math.max(value, 0), 24 * 60);
    const normalizedValue = safeValue === 24 * 60 ? 24 * 60 : safeValue;

    return `${pad(Math.floor(normalizedValue / 60))}:${pad(normalizedValue % 60)}`;
};

const addOneHour = (value: string): string =>
    minutesToTime(Math.min(timeToMinutes(value) + DEFAULT_DURATION_MINUTES, 24 * 60));

const roundCurrentTimeToSlot = (): string => {
    const now = new Date();
    const totalMinutes = now.getHours() * 60 + now.getMinutes();
    const rounded = Math.ceil(totalMinutes / SLOT_MINUTES) * SLOT_MINUTES;

    return minutesToTime(Math.min(rounded, 23 * 60 + 30));
};

const formatDate = (value: string): string => {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(parseDateInput(value));
};

const formatDateOption = (value: string, today: string): string => {
    const date = parseDateInput(value);
    const weekday = new Intl.DateTimeFormat('pt-BR', { weekday: 'short' })
        .format(date)
        .replace('.', '');
    const calendarDate = new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(date);

    return value === today
        ? `Hoje — ${weekday}, ${calendarDate}`
        : `${weekday}, ${calendarDate}`;
};

const formatDuration = (startsAt: string, endsAt: string): string => {
    const duration = Math.max(0, timeToMinutes(endsAt) - timeToMinutes(startsAt));
    const hours = Math.floor(duration / 60);
    const minutes = duration % 60;

    if (hours > 0 && minutes > 0) {
        return `${hours}h ${minutes}min`;
    }

    if (hours > 0) {
        return `${hours}h`;
    }

    return `${minutes}min`;
};

const startOfIsoWeek = (date: Date): Date => {
    const result = new Date(date);
    result.setDate(result.getDate() - (isoWeekday(result) - 1));
    result.setHours(12, 0, 0, 0);

    return result;
};

const calendarDaysBetween = (start: Date, end: Date): number => {
    const startUtc = Date.UTC(start.getFullYear(), start.getMonth(), start.getDate());
    const endUtc = Date.UTC(end.getFullYear(), end.getMonth(), end.getDate());

    return Math.round((endUtc - startUtc) / 86_400_000);
};

const generateOccurrenceDates = (data: BookingFormData): string[] => {
    if (!data.period_starts_on || !data.period_ends_on) {
        return [];
    }

    if (data.type === 'one_time') {
        return [data.period_starts_on];
    }

    const start = parseDateInput(data.period_starts_on);
    const end = parseDateInput(data.period_ends_on);

    if (end < start) {
        return [];
    }

    const selectedWeekdays = new Set(data.weekdays);
    const safeInterval = Math.max(1, data.interval || 1);
    const dates: string[] = [];

    if (data.frequency === 'daily') {
        const cursor = new Date(start);

        while (cursor <= end) {
            if (selectedWeekdays.size === 0 || selectedWeekdays.has(isoWeekday(cursor))) {
                dates.push(toDateInput(cursor));
            }

            cursor.setDate(cursor.getDate() + safeInterval);
        }

        return dates;
    }

    if (selectedWeekdays.size === 0) {
        return [];
    }

    const baseWeek = startOfIsoWeek(start);
    const cursor = new Date(start);

    while (cursor <= end) {
        const cursorWeek = startOfIsoWeek(cursor);
        const weekDifference = Math.floor(calendarDaysBetween(baseWeek, cursorWeek) / 7);

        if (weekDifference % safeInterval === 0 && selectedWeekdays.has(isoWeekday(cursor))) {
            dates.push(toDateInput(cursor));
        }

        cursor.setDate(cursor.getDate() + 1);
    }

    return dates;
};

const describeRecurrence = (data: BookingFormData): string => {
    if (data.type !== 'recurring') {
        return 'Não se repete';
    }

    const selectedDays = weekdays
        .filter((weekday) => data.weekdays.includes(weekday.value))
        .map((weekday) => weekday.short.toLowerCase());

    if (data.frequency === 'daily') {
        const intervalText = data.interval === 1 ? 'Todos os dias' : `A cada ${data.interval} dias`;

        return selectedDays.length > 0
            ? `${intervalText}, somente em ${selectedDays.join(', ')}`
            : intervalText;
    }

    const intervalText = data.interval === 1 ? 'Toda semana' : `A cada ${data.interval} semanas`;

    return selectedDays.length > 0
        ? `${intervalText}: ${selectedDays.join(', ')}`
        : `${intervalText}: selecione os dias`;
};

const operatingHourForDate = (
    dateValue: string,
    operatingHours: OperatingHour[],
): OperatingHour | undefined => {
    const weekday = isoWeekday(parseDateInput(dateValue));

    return operatingHours.find((hour) => hour.weekday === weekday);
};

const buildDateTime = (dateValue: string, timeValue: string): Date =>
    new Date(`${dateValue}T${timeValue}:00`);

const wallClockValue = (dateValue: string, timeValue: string): number => {
    const [year, month, day] = dateValue.split('-').map(Number);

    return Date.UTC(year, month - 1, day) + timeToMinutes(timeValue) * 60_000;
};

const intervalOverlapsBusy = (
    dateValue: string,
    startsAt: string,
    endsAt: string,
    busyIntervals: BusyInterval[],
): boolean => {
    const candidateStart = wallClockValue(dateValue, startsAt);
    const candidateEnd = wallClockValue(dateValue, endsAt);

    return busyIntervals.some((busy) => {
        if (busy.starts_on && busy.starts_time && busy.ends_on && busy.ends_time) {
            const busyStart = wallClockValue(busy.starts_on, busy.starts_time);
            const busyEnd = wallClockValue(busy.ends_on, busy.ends_time);

            return busyStart < candidateEnd && busyEnd > candidateStart;
        }

        const busyStart = new Date(busy.starts_at).getTime();
        const busyEnd = new Date(busy.ends_at).getTime();
        const fallbackStart = buildDateTime(dateValue, startsAt).getTime();
        const fallbackEnd = buildDateTime(dateValue, endsAt).getTime();

        return busyStart < fallbackEnd && busyEnd > fallbackStart;
    });
};

const intervalIsAvailable = (
    dateValue: string,
    startsAt: string,
    endsAt: string,
    operatingHours: OperatingHour[],
    busyIntervals: BusyInterval[],
    now: AvailabilityClock,
): boolean => {
    if (!dateValue || !startsAt || !endsAt) {
        return false;
    }

    const hours = operatingHourForDate(dateValue, operatingHours);

    if (hours === undefined || hours.is_closed || !hours.opens_at || !hours.closes_at) {
        return false;
    }

    const opening = timeToMinutes(normalizeTime(hours.opens_at));
    const closing = timeToMinutes(normalizeTime(hours.closes_at));
    const start = timeToMinutes(startsAt);
    const end = timeToMinutes(endsAt);

    if (end <= start || start < opening || end > closing) {
        return false;
    }

    if (wallClockValue(dateValue, startsAt) <= wallClockValue(now.date, now.time)) {
        return false;
    }

    return !intervalOverlapsBusy(dateValue, startsAt, endsAt, busyIntervals);
};

const startTimesForDates = (
    dates: string[],
    operatingHours: OperatingHour[],
    busyIntervals: BusyInterval[],
    now: AvailabilityClock,
): TimeOption[] => {
    if (dates.length === 0) {
        return [];
    }

    const validHours = dates
        .map((date) => operatingHourForDate(date, operatingHours))
        .filter(
            (hours): hours is OperatingHour =>
                hours !== undefined &&
                !hours.is_closed &&
                Boolean(hours.opens_at) &&
                Boolean(hours.closes_at),
        );

    if (validHours.length !== dates.length) {
        return [];
    }

    const earliestOpening = Math.min(
        ...validHours.map((hours) => timeToMinutes(normalizeTime(hours.opens_at))),
    );
    const latestPossibleStart = Math.max(
        ...validHours.map(
            (hours) => timeToMinutes(normalizeTime(hours.closes_at)) - DEFAULT_DURATION_MINUTES,
        ),
    );
    const options: TimeOption[] = [];

    for (let minute = earliestOpening; minute <= latestPossibleStart; minute += SLOT_MINUTES) {
        const startsAt = minutesToTime(minute);
        const endsAt = minutesToTime(minute + DEFAULT_DURATION_MINUTES);
        const available = dates.every((date) =>
            intervalIsAvailable(date, startsAt, endsAt, operatingHours, busyIntervals, now),
        );

        options.push({
            value: startsAt,
            disabled: !available,
            reason: available ? undefined : 'indisponível',
        });
    }

    return options;
};

const endTimesForDates = (
    dates: string[],
    startsAt: string,
    operatingHours: OperatingHour[],
    busyIntervals: BusyInterval[],
    now: AvailabilityClock,
): TimeOption[] => {
    if (dates.length === 0 || !startsAt) {
        return [];
    }

    const validHours = dates
        .map((date) => operatingHourForDate(date, operatingHours))
        .filter(
            (hours): hours is OperatingHour =>
                hours !== undefined &&
                !hours.is_closed &&
                Boolean(hours.opens_at) &&
                Boolean(hours.closes_at),
        );

    if (validHours.length !== dates.length) {
        return [];
    }

    const latestClosing = Math.max(
        ...validHours.map((hours) => timeToMinutes(normalizeTime(hours.closes_at))),
    );
    const startMinutes = timeToMinutes(startsAt);
    const options: TimeOption[] = [];

    for (let minute = startMinutes + SLOT_MINUTES; minute <= latestClosing; minute += SLOT_MINUTES) {
        const endsAt = minutesToTime(minute);
        const available = dates.every((date) =>
            intervalIsAvailable(date, startsAt, endsAt, operatingHours, busyIntervals, now),
        );

        options.push({
            value: endsAt,
            disabled: !available,
            reason: available ? undefined : 'indisponível',
        });
    }

    return options;
};

const dateAvailabilityReason = (
    dateValue: string,
    operatingHours: OperatingHour[],
    busyIntervals: BusyInterval[],
    now: AvailabilityClock,
): string | undefined => {
    const hours = operatingHourForDate(dateValue, operatingHours);

    if (hours === undefined || hours.is_closed || !hours.opens_at || !hours.closes_at) {
        return 'sala fechada';
    }

    const starts = startTimesForDates([dateValue], operatingHours, busyIntervals, now);

    return starts.some((slot) => !slot.disabled) ? undefined : 'sem horário de 1h disponível';
};

const firstEnabledValue = (options: Array<{ value: string; disabled: boolean }>): string =>
    options.find((option) => !option.disabled)?.value ?? '';

export default function BookingCreate({
    rooms,
    selectedRoomId,
    bookingRules,
}: {
    rooms: RoomOption[];
    selectedRoomId: string;
    bookingRules: BookingRules;
}) {
    const today = useMemo(() => toDateInput(new Date()), []);
    const initialStart = useMemo(roundCurrentTimeToSlot, []);
    const availabilityEndDate = useMemo(
        () => addDaysToInput(today, AVAILABILITY_HORIZON_DAYS),
        [today],
    );

    const form = useForm<BookingFormData>({
        room_id: selectedRoomId || rooms[0]?.id || '',
        type: 'one_time',
        period_starts_on: today,
        period_ends_on: today,
        starts_at: initialStart,
        ends_at: addOneHour(initialStart),
        frequency: 'weekly',
        interval: 1,
        weekdays: [],
        notes: '',
    });

    const [busyIntervals, setBusyIntervals] = useState<BusyInterval[]>([]);
    const [operatingHours, setOperatingHours] = useState<OperatingHour[]>([]);
    const [availabilityLoading, setAvailabilityLoading] = useState(false);
    const [availabilityError, setAvailabilityError] = useState('');
    const [availabilityLoadedRoomId, setAvailabilityLoadedRoomId] = useState('');
    const [availabilityClock, setAvailabilityClock] = useState<AvailabilityClock>({
        date: today,
        time: roundCurrentTimeToSlot(),
    });

    const selectedRoom = rooms.find((room) => room.id === form.data.room_id);

    useEffect(() => {
        if (!selectedRoom) {
            setBusyIntervals([]);
            setOperatingHours([]);
            setAvailabilityLoadedRoomId('');
            return;
        }

        const controller = new AbortController();
        setAvailabilityLoading(true);
        setAvailabilityError('');
        setAvailabilityLoadedRoomId('');
        setOperatingHours(selectedRoom.operating_hours ?? []);

        fetch(
            `/salas/${encodeURIComponent(selectedRoom.slug)}/disponibilidade?from=${today}&to=${availabilityEndDate}`,
            {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            },
        )
            .then(async (response) => {
                if (!response.ok) {
                    throw new Error('Não foi possível consultar a disponibilidade da sala.');
                }

                return (await response.json()) as AvailabilityResponse;
            })
            .then((payload) => {
                setBusyIntervals(Array.isArray(payload.busy) ? payload.busy : []);
                setAvailabilityClock({
                    date: payload.current_date || today,
                    time: payload.current_time || roundCurrentTimeToSlot(),
                });
                setOperatingHours(
                    Array.isArray(payload.operating_hours) && payload.operating_hours.length > 0
                        ? payload.operating_hours
                        : selectedRoom.operating_hours ?? [],
                );
                setAvailabilityLoadedRoomId(selectedRoom.id);
            })
            .catch((error: unknown) => {
                if (controller.signal.aborted) {
                    return;
                }

                setBusyIntervals([]);
                setAvailabilityError(
                    error instanceof Error
                        ? error.message
                        : 'Não foi possível consultar a disponibilidade da sala.',
                );
            })
            .finally(() => {
                if (!controller.signal.aborted) {
                    setAvailabilityLoading(false);
                }
            });

        return () => controller.abort();
    }, [availabilityEndDate, selectedRoom, today]);

    const dateOptions = useMemo<DateOption[]>(() => {
        if (!selectedRoom || operatingHours.length === 0) {
            return [];
        }

        const options: DateOption[] = [];
        const cursor = parseDateInput(today);
        const end = parseDateInput(availabilityEndDate);
        const calculationNow = availabilityClock;

        while (cursor <= end) {
            const value = toDateInput(cursor);
            const reason = dateAvailabilityReason(
                value,
                operatingHours,
                busyIntervals,
                calculationNow,
            );

            options.push({
                value,
                label: formatDateOption(value, today),
                disabled: Boolean(reason),
                reason,
            });
            cursor.setDate(cursor.getDate() + 1);
        }

        return options;
    }, [availabilityClock, availabilityEndDate, busyIntervals, operatingHours, selectedRoom, today]);

    const occurrenceDates = useMemo(
        () => generateOccurrenceDates(form.data),
        [
            form.data.frequency,
            form.data.interval,
            form.data.period_ends_on,
            form.data.period_starts_on,
            form.data.type,
            form.data.weekdays,
        ],
    );

    const startTimeOptions = useMemo(
        () =>
            startTimesForDates(
                occurrenceDates,
                operatingHours,
                busyIntervals,
                availabilityClock,
            ),
        [availabilityClock, busyIntervals, occurrenceDates, operatingHours],
    );

    const endTimeOptions = useMemo(
        () =>
            endTimesForDates(
                occurrenceDates,
                form.data.starts_at,
                operatingHours,
                busyIntervals,
                availabilityClock,
            ),
        [availabilityClock, busyIntervals, form.data.starts_at, occurrenceDates, operatingHours],
    );

    const occurrenceCount = occurrenceDates.length;
    const recurrenceLimitExceeded = occurrenceCount > bookingRules.max_occurrences;
    const recurringDaysMissing =
        form.data.type === 'recurring' &&
        form.data.frequency === 'weekly' &&
        form.data.weekdays.length === 0;
    const noRecurringOccurrences = form.data.type === 'recurring' && occurrenceCount === 0;
    const selectedIntervalAvailable =
        occurrenceDates.length > 0 &&
        occurrenceDates.every((date) =>
            intervalIsAvailable(
                date,
                form.data.starts_at,
                form.data.ends_at,
                operatingHours,
                busyIntervals,
                availabilityClock,
            ),
        );
    const isTimeRangeValid = timeToMinutes(form.data.ends_at) > timeToMinutes(form.data.starts_at);
    const durationInHours = Math.max(
        0,
        (timeToMinutes(form.data.ends_at) - timeToMinutes(form.data.starts_at)) / 60,
    );
    const valuePerOccurrence = selectedRoom
        ? durationInHours * selectedRoom.price_per_hour
        : 0;
    const estimatedTotal = valuePerOccurrence * occurrenceCount;
    const availabilityReady =
        Boolean(selectedRoom) &&
        availabilityLoadedRoomId === selectedRoom?.id &&
        !availabilityLoading &&
        !availabilityError;
    const hasCommonStartTime = startTimeOptions.some((option) => !option.disabled);
    const canSubmit =
        Boolean(form.data.room_id) &&
        availabilityReady &&
        isTimeRangeValid &&
        selectedIntervalAvailable &&
        !recurringDaysMissing &&
        !recurrenceLimitExceeded &&
        !noRecurringOccurrences;

    const nextAvailableDate = dateOptions.find((option) => !option.disabled)?.value ?? '';
    const nextAvailableStartOptions = nextAvailableDate
        ? startTimesForDates([nextAvailableDate], operatingHours, busyIntervals, availabilityClock)
        : [];
    const nextAvailableStart = firstEnabledValue(nextAvailableStartOptions);
    const nextAvailableEndOptions = nextAvailableStart
        ? endTimesForDates(
              [nextAvailableDate],
              nextAvailableStart,
              operatingHours,
              busyIntervals,
              availabilityClock,
          )
        : [];
    const nextAvailableEnd =
        nextAvailableEndOptions.find(
            (option) =>
                !option.disabled &&
                timeToMinutes(option.value) >=
                    timeToMinutes(nextAvailableStart) + DEFAULT_DURATION_MINUTES,
        )?.value ?? firstEnabledValue(nextAvailableEndOptions);

    useEffect(() => {
        if (!availabilityReady || dateOptions.length === 0) {
            return;
        }

        const selectedStartOption = dateOptions.find(
            (option) => option.value === form.data.period_starts_on,
        );
        const resolvedStart =
            selectedStartOption !== undefined && !selectedStartOption.disabled
                ? form.data.period_starts_on
                : firstEnabledValue(dateOptions);

        if (!resolvedStart) {
            return;
        }

        if (form.data.type === 'one_time') {
            if (
                resolvedStart !== form.data.period_starts_on ||
                form.data.period_ends_on !== resolvedStart
            ) {
                form.setData({
                    ...form.data,
                    period_starts_on: resolvedStart,
                    period_ends_on: resolvedStart,
                });
            }

            return;
        }

        const selectedEndOption = dateOptions.find(
            (option) => option.value === form.data.period_ends_on,
        );
        const endIsValid =
            selectedEndOption !== undefined &&
            !selectedEndOption.disabled &&
            form.data.period_ends_on >= resolvedStart;
        const endSearchTarget =
            form.data.period_ends_on >= resolvedStart
                ? form.data.period_ends_on
                : resolvedStart;
        const resolvedEnd = endIsValid
            ? form.data.period_ends_on
            : dateOptions.find(
                  (option) => option.value >= endSearchTarget && !option.disabled,
              )?.value ?? resolvedStart;

        if (
            resolvedStart !== form.data.period_starts_on ||
            resolvedEnd !== form.data.period_ends_on
        ) {
            form.setData({
                ...form.data,
                period_starts_on: resolvedStart,
                period_ends_on: resolvedEnd,
            });
        }
    }, [
        availabilityReady,
        dateOptions,
        form.data.period_ends_on,
        form.data.period_starts_on,
        form.data.type,
    ]);

    useEffect(() => {
        if (!availabilityReady || occurrenceDates.length === 0) {
            return;
        }

        const currentStart = startTimeOptions.find(
            (option) => option.value === form.data.starts_at,
        );

        if (currentStart?.disabled === false) {
            const currentEnd = endTimeOptions.find(
                (option) => option.value === form.data.ends_at,
            );

            if (currentEnd?.disabled === false) {
                return;
            }
        }

        const firstStart = firstEnabledValue(startTimeOptions);

        if (!firstStart) {
            return;
        }

        const availableEnds = endTimesForDates(
            occurrenceDates,
            firstStart,
            operatingHours,
            busyIntervals,
            availabilityClock,
        );
        const preferredEnd = availableEnds.find(
            (option) =>
                !option.disabled &&
                timeToMinutes(option.value) >=
                    timeToMinutes(firstStart) + DEFAULT_DURATION_MINUTES,
        )?.value;
        const firstEnd = preferredEnd ?? firstEnabledValue(availableEnds);

        if (firstEnd) {
            form.setData({
                ...form.data,
                starts_at: firstStart,
                ends_at: firstEnd,
            });
        }
    }, [
        availabilityReady,
        availabilityClock,
        busyIntervals,
        endTimeOptions,
        form.data.ends_at,
        form.data.starts_at,
        occurrenceDates,
        operatingHours,
        startTimeOptions,
    ]);

    const updateData = (patch: Partial<BookingFormData>) => {
        form.setData({ ...form.data, ...patch });
    };

    const weekdayIsClosed = (weekday: number): boolean => {
        const hours = operatingHours.find((item) => item.weekday === weekday);

        return hours === undefined || hours.is_closed || !hours.opens_at || !hours.closes_at;
    };

    const toggleWeekday = (day: number) => {
        if (weekdayIsClosed(day)) {
            return;
        }

        const weekdaysValue = form.data.weekdays.includes(day)
            ? form.data.weekdays.filter((item) => item !== day)
            : [...form.data.weekdays, day].sort((first, second) => first - second);

        updateData({ weekdays: weekdaysValue });
    };

    const nearestEnabledDateOnOrAfter = (target: string): string =>
        dateOptions.find((option) => option.value >= target && !option.disabled)?.value ?? '';

    const handleTypeChange = (type: BookingFormData['type']) => {
        if (type === 'one_time') {
            updateData({
                type,
                period_ends_on: form.data.period_starts_on,
            });

            return;
        }

        const startDay = isoWeekday(parseDateInput(form.data.period_starts_on));
        const targetEnd = addDaysToInput(form.data.period_starts_on, 28);
        const adjustedEnd = nearestEnabledDateOnOrAfter(targetEnd) || targetEnd;
        const defaultWeekday = weekdayIsClosed(startDay) ? [] : [startDay];

        updateData({
            type,
            frequency: 'weekly',
            interval: 1,
            period_ends_on:
                form.data.period_ends_on <= form.data.period_starts_on
                    ? adjustedEnd
                    : form.data.period_ends_on,
            weekdays: form.data.weekdays.length > 0 ? form.data.weekdays : defaultWeekday,
        });
    };

    const handleStartDateChange = (value: string) => {
        const patch: Partial<BookingFormData> = {
            period_starts_on: value,
        };

        if (form.data.type === 'one_time') {
            patch.period_ends_on = value;
        } else {
            if (form.data.period_ends_on < value) {
                const targetEnd = addDaysToInput(value, 28);
                patch.period_ends_on = nearestEnabledDateOnOrAfter(targetEnd) || value;
            }

            if (form.data.weekdays.length === 0) {
                const selectedWeekday = isoWeekday(parseDateInput(value));
                patch.weekdays = weekdayIsClosed(selectedWeekday) ? [] : [selectedWeekday];
            }
        }

        updateData(patch);
    };

    const handleEndDateChange = (value: string) => {
        updateData({ period_ends_on: value });
    };

    const handleStartTimeChange = (value: string) => {
        const availableEnds = endTimesForDates(
            occurrenceDates,
            value,
            operatingHours,
            busyIntervals,
            availabilityClock,
        );
        const preferredEnd = availableEnds.find(
            (option) =>
                !option.disabled &&
                timeToMinutes(option.value) >=
                    timeToMinutes(value) + DEFAULT_DURATION_MINUTES,
        )?.value;
        const firstEnd = preferredEnd ?? firstEnabledValue(availableEnds);

        updateData({
            starts_at: value,
            ends_at: firstEnd || addOneHour(value),
        });
    };

    const useNextAvailableTime = () => {
        if (!nextAvailableDate || !nextAvailableStart || !nextAvailableEnd) {
            return;
        }

        updateData({
            period_starts_on: nextAvailableDate,
            period_ends_on:
                form.data.type === 'one_time'
                    ? nextAvailableDate
                    : form.data.period_ends_on < nextAvailableDate
                      ? nearestEnabledDateOnOrAfter(addDaysToInput(nextAvailableDate, 28)) ||
                        nextAvailableDate
                      : form.data.period_ends_on,
            starts_at: nextAvailableStart,
            ends_at: nextAvailableEnd,
        });
    };

    const selectBusinessDays = () =>
        updateData({ weekdays: [1, 2, 3, 4, 5].filter((day) => !weekdayIsClosed(day)) });

    const selectStartWeekday = () => {
        const day = isoWeekday(parseDateInput(form.data.period_starts_on));
        updateData({ weekdays: weekdayIsClosed(day) ? [] : [day] });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (!availabilityReady) {
            form.setError('starts_at', 'Aguarde a consulta de disponibilidade da sala.');
            return;
        }

        if (!selectedIntervalAvailable) {
            form.setError(
                'starts_at',
                form.data.type === 'recurring'
                    ? 'Esse horário não está livre em todas as datas da recorrência.'
                    : 'Esse horário não está mais disponível.',
            );
            return;
        }

        if (!canSubmit) {
            return;
        }

        form.clearErrors('starts_at');
        form.post('/locacoes');
    };

    return (
        <AppLayout title="Nova locação">
            <div className="page-heading booking-page-heading">
                <span className="eyebrow">Nova locação</span>
                <h1>Escolha apenas datas e horários disponíveis</h1>
                <p>
                    A tela considera o funcionamento da sala e as locações já existentes. Ao escolher
                    o início, o término é sugerido exatamente 1 hora depois, por exemplo, das 20:00 às
                    21:00.
                </p>
            </div>

            <form onSubmit={submit} className="booking-layout booking-create-layout">
                <section className="card form-stack booking-create-form">
                    <div className="booking-section-heading">
                        <span>1</span>
                        <div>
                            <h2>Sala e modalidade</h2>
                            <p>Escolha a sala e informe se a reserva acontecerá uma vez ou se repetirá.</p>
                        </div>
                    </div>

                    <Select
                        label="Sala"
                        value={form.data.room_id}
                        onChange={(event: ChangeEvent<HTMLSelectElement>) => form.setData('room_id', event.target.value)}
                        error={form.errors.room_id}
                    >
                        {rooms.map((room) => (
                            <option key={room.id} value={room.id}>
                                {room.name} —{' '}
                                {new Intl.NumberFormat('pt-BR', {
                                    style: 'currency',
                                    currency: 'BRL',
                                }).format(room.price_per_hour)}
                                /h
                            </option>
                        ))}
                    </Select>

                    <div className="type-picker booking-type-picker">
                        <label className={form.data.type === 'one_time' ? 'selected' : ''}>
                            <input
                                type="radio"
                                value="one_time"
                                checked={form.data.type === 'one_time'}
                                onChange={() => handleTypeChange('one_time')}
                            />
                            <CalendarRange aria-hidden="true" />
                            <strong>Locação única</strong>
                            <span>Uma data específica com horário de início e término.</span>
                            {form.data.type === 'one_time' ? (
                                <small><CheckCircle2 size={14} />Selecionada</small>
                            ) : null}
                        </label>

                        <label className={form.data.type === 'recurring' ? 'selected' : ''}>
                            <input
                                type="radio"
                                value="recurring"
                                checked={form.data.type === 'recurring'}
                                onChange={() => handleTypeChange('recurring')}
                            />
                            <Repeat2 aria-hidden="true" />
                            <strong>Locação recorrente</strong>
                            <span>O mesmo horário repetido em vários dias dentro de um período.</span>
                            {form.data.type === 'recurring' ? (
                                <small><CheckCircle2 size={14} />Selecionada</small>
                            ) : null}
                        </label>
                    </div>

                    {form.data.type === 'recurring' ? (
                        <div className="booking-explanation booking-explanation--recurring">
                            <div className="booking-explanation__icon"><Info size={20} /></div>
                            <div>
                                <strong>Como funciona a locação recorrente?</strong>
                                <ol>
                                    <li>Defina a primeira e a última data do período.</li>
                                    <li>Escolha a frequência e os dias em que deseja usar a sala.</li>
                                    <li>Os horários exibidos como livres precisam estar disponíveis em todas as datas geradas.</li>
                                </ol>
                                <p>
                                    Exemplo: de 04/08 até 31/08, toda terça-feira, das 14:00 às 15:00.
                                    Se uma terça já estiver ocupada nesse horário, a opção fica indisponível.
                                </p>
                            </div>
                        </div>
                    ) : null}

                    <div className="booking-section-heading">
                        <span>2</span>
                        <div>
                            <h2>{form.data.type === 'recurring' ? 'Período da recorrência' : 'Data da locação'}</h2>
                            <p>
                                Datas fechadas ou sem pelo menos 1 hora livre aparecem desativadas.
                            </p>
                        </div>
                    </div>

                    {availabilityLoading ? (
                        <div className="booking-frequency-help booking-availability-status">
                            <LoaderCircle className="spin" size={18} />
                            Consultando funcionamento e horários ocupados...
                        </div>
                    ) : null}

                    {availabilityError ? (
                        <div className="booking-inline-error">
                            {availabilityError} Atualize a página antes de continuar.
                        </div>
                    ) : null}

                    <div className={`form-row booking-date-row ${form.data.type === 'one_time' ? 'booking-date-row--single' : ''}`}>
                        <Select
                            label={form.data.type === 'one_time' ? 'Data da locação' : 'Primeira data'}
                            value={form.data.period_starts_on}
                            onChange={(event: ChangeEvent<HTMLSelectElement>) => handleStartDateChange(event.target.value)}
                            error={form.errors.period_starts_on}
                            disabled={!availabilityReady}
                        >
                            {!availabilityReady ? <option value={form.data.period_starts_on}>Carregando datas...</option> : null}
                            {dateOptions.map((option) => (
                                <option key={option.value} value={option.value} disabled={option.disabled}>
                                    {option.label}{option.reason ? ` — ${option.reason}` : ''}
                                </option>
                            ))}
                        </Select>

                        {form.data.type === 'recurring' ? (
                            <Select
                                label="Última data"
                                value={form.data.period_ends_on}
                                onChange={(event: ChangeEvent<HTMLSelectElement>) => handleEndDateChange(event.target.value)}
                                error={form.errors.period_ends_on}
                                disabled={!availabilityReady}
                            >
                                {!availabilityReady ? <option value={form.data.period_ends_on}>Carregando datas...</option> : null}
                                {dateOptions.map((option) => {
                                    const beforeStart = option.value < form.data.period_starts_on;
                                    const disabled = option.disabled || beforeStart;
                                    const reason = beforeStart ? 'anterior à primeira data' : option.reason;

                                    return (
                                        <option key={option.value} value={option.value} disabled={disabled}>
                                            {option.label}{reason ? ` — ${reason}` : ''}
                                        </option>
                                    );
                                })}
                            </Select>
                        ) : null}
                    </div>

                    <div className="booking-section-heading">
                        <span>3</span>
                        <div>
                            <h2>Horário</h2>
                            <p>
                                São exibidos apenas intervalos dentro do funcionamento da sala. Horários já
                                locados ficam desativados.
                            </p>
                        </div>
                    </div>

                    <div className="booking-time-callout">
                        <Clock3 size={19} />
                        <div>
                            <strong>Próximo horário realmente disponível</strong>
                            <span>
                                {nextAvailableDate && nextAvailableStart && nextAvailableEnd
                                    ? `${nextAvailableDate === today ? 'Hoje' : formatDate(nextAvailableDate)}, das ${nextAvailableStart} às ${nextAvailableEnd}`
                                    : availabilityLoading
                                      ? 'Consultando disponibilidade...'
                                      : 'Nenhum horário de 1 hora encontrado no período consultado.'}
                            </span>
                        </div>
                        <button
                            type="button"
                            onClick={useNextAvailableTime}
                            disabled={!nextAvailableDate || !nextAvailableStart || !nextAvailableEnd}
                        >
                            Usar este horário
                        </button>
                    </div>

                    <div className="form-row booking-time-row">
                        <Select
                            label="Horário inicial"
                            value={form.data.starts_at}
                            onChange={(event: ChangeEvent<HTMLSelectElement>) => handleStartTimeChange(event.target.value)}
                            error={form.errors.starts_at}
                            disabled={!availabilityReady || occurrenceDates.length === 0}
                        >
                            {startTimeOptions.length === 0 ? (
                                <option value="">Nenhum início disponível</option>
                            ) : null}
                            {startTimeOptions.map((option) => (
                                <option key={option.value} value={option.value} disabled={option.disabled}>
                                    {option.value}{option.reason ? ` — ${option.reason}` : ''}
                                </option>
                            ))}
                        </Select>

                        <Select
                            label="Horário final"
                            value={form.data.ends_at}
                            onChange={(event: ChangeEvent<HTMLSelectElement>) => form.setData('ends_at', event.target.value)}
                            error={form.errors.ends_at}
                            disabled={!availabilityReady || !form.data.starts_at}
                        >
                            {endTimeOptions.length === 0 ? (
                                <option value="">Nenhum término disponível</option>
                            ) : null}
                            {endTimeOptions.map((option) => (
                                <option key={option.value} value={option.value} disabled={option.disabled}>
                                    {option.value}{option.reason ? ` — ${option.reason}` : ''}
                                </option>
                            ))}
                        </Select>
                    </div>

                    <div className={`booking-duration ${selectedIntervalAvailable ? '' : 'booking-duration--error'}`}>
                        <Clock3 size={18} />
                        {selectedIntervalAvailable ? (
                            <span>
                                Duração da locação: <strong>{formatDuration(form.data.starts_at, form.data.ends_at)}</strong>.
                                O término pode ser exatamente 1 hora depois, como 20:00–21:00.
                            </span>
                        ) : (
                            <span>
                                {form.data.type === 'recurring'
                                    ? 'Escolha um horário que esteja livre em todas as datas da recorrência.'
                                    : 'Escolha um dos horários disponíveis para essa data.'}
                            </span>
                        )}
                    </div>

                    {form.data.type === 'recurring' ? (
                        <div className="recurrence-box booking-recurrence-box">
                            <div className="booking-recurrence-heading">
                                <div>
                                    <h3><Repeat2 />Configuração da recorrência</h3>
                                    <p>O sistema usa a mesma faixa de horário em todas as datas geradas.</p>
                                </div>
                                <span className="booking-occurrence-counter">
                                    {occurrenceCount} {occurrenceCount === 1 ? 'horário' : 'horários'}
                                </span>
                            </div>

                            <div className="form-row">
                                <Select
                                    label="Frequência"
                                    value={form.data.frequency}
                                    onChange={(event: ChangeEvent<HTMLSelectElement>) => form.setData('frequency', event.target.value as BookingFormData['frequency'])}
                                    error={form.errors.frequency}
                                >
                                    <option value="weekly">Semanal — dias fixos da semana</option>
                                    <option value="daily">Intervalo em dias</option>
                                </Select>
                                <Input
                                    label={form.data.frequency === 'weekly' ? 'Repetir a cada (semanas)' : 'Repetir a cada (dias)'}
                                    type="number"
                                    min={1}
                                    max={12}
                                    value={form.data.interval}
                                    onChange={(event: ChangeEvent<HTMLInputElement>) => form.setData('interval', Number(event.target.value))}
                                    error={form.errors.interval}
                                />
                            </div>

                            <div className="booking-frequency-help">
                                <CalendarDays size={18} />
                                <span>
                                    {form.data.frequency === 'weekly'
                                        ? 'Com 1, repete toda semana. Com 2, repete semana sim, semana não.'
                                        : 'Com 1, considera todos os dias. Com 2, considera um dia sim e outro não.'}
                                </span>
                            </div>

                            <div className="booking-weekday-heading">
                                <div>
                                    <span className="field-label">
                                        {form.data.frequency === 'weekly'
                                            ? 'Em quais dias da semana?'
                                            : 'Filtrar por dias da semana (opcional)'}
                                    </span>
                                    <small>
                                        Dias em que a sala não funciona ficam desativados automaticamente.
                                    </small>
                                </div>
                                <div className="booking-weekday-actions">
                                    <button type="button" onClick={selectStartWeekday}>Mesmo dia da primeira data</button>
                                    <button type="button" onClick={selectBusinessDays}>Dias úteis</button>
                                    <button type="button" onClick={() => updateData({ weekdays: [] })}>Limpar</button>
                                </div>
                            </div>

                            <div className="weekday-picker booking-weekday-picker" role="group" aria-label="Dias da semana">
                                {weekdays.map((day) => {
                                    const selected = form.data.weekdays.includes(day.value);
                                    const closed = weekdayIsClosed(day.value);

                                    return (
                                        <button
                                            type="button"
                                            key={day.value}
                                            onClick={() => toggleWeekday(day.value)}
                                            className={selected ? 'selected' : ''}
                                            aria-pressed={selected}
                                            title={closed ? `${day.label}: sala fechada` : day.label}
                                            disabled={closed}
                                        >
                                            <strong>{day.short}</strong>
                                            <span>{closed ? 'Fechada' : day.label}</span>
                                        </button>
                                    );
                                })}
                            </div>

                            {form.errors.weekdays ? <small className="field-error">{form.errors.weekdays}</small> : null}

                            {recurringDaysMissing ? (
                                <div className="booking-inline-error">Selecione pelo menos um dia da semana em que a sala funcione.</div>
                            ) : null}

                            {noRecurringOccurrences && !recurringDaysMissing ? (
                                <div className="booking-inline-error">
                                    Nenhuma data foi gerada nesse período com a configuração escolhida.
                                </div>
                            ) : null}

                            {!noRecurringOccurrences && !hasCommonStartTime ? (
                                <div className="booking-inline-error">
                                    Não existe uma faixa de 1 hora livre em comum para todas as datas geradas.
                                    Ajuste o período, os dias ou a frequência.
                                </div>
                            ) : null}

                            {recurrenceLimitExceeded ? (
                                <div className="booking-inline-error">
                                    Esta configuração gera mais de {bookingRules.max_occurrences} horários. Reduza o período ou aumente o intervalo.
                                </div>
                            ) : (
                                <p className="hint booking-recurrence-result">
                                    <Sparkles size={17} />
                                    <span>
                                        {occurrenceCount > 0
                                            ? `Serão solicitados ${occurrenceCount} ${occurrenceCount === 1 ? 'horário' : 'horários'}. As opções de hora acima já consideram todas essas datas.`
                                            : 'A quantidade de horários aparecerá aqui conforme você configurar a recorrência.'}
                                        {' '}Limite de {bookingRules.max_occurrences} por locação.
                                    </span>
                                </p>
                            )}
                        </div>
                    ) : null}

                    <Textarea
                        label="Observações (opcional)"
                        rows={3}
                        value={form.data.notes}
                        onChange={(event: ChangeEvent<HTMLTextAreaElement>) => form.setData('notes', event.target.value)}
                        error={form.errors.notes}
                        placeholder="Ex.: preciso de alguns minutos antes para organizar materiais."
                    />
                </section>

                <aside className="card booking-summary booking-create-summary">
                    {selectedRoom?.photo_url ? (
                        <img src={selectedRoom.photo_url} alt="" aria-hidden="true" />
                    ) : null}

                    <div className="booking-summary-heading">
                        <span className="eyebrow">Confira antes de continuar</span>
                        <h2>Resumo da locação</h2>
                    </div>

                    <div>
                        <span>Sala</span>
                        <strong>{selectedRoom?.name ?? 'Selecione uma sala'}</strong>
                    </div>

                    {form.data.type === 'one_time' ? (
                        <div>
                            <span>Data</span>
                            <strong>{formatDate(form.data.period_starts_on)}</strong>
                        </div>
                    ) : (
                        <div>
                            <span>Período</span>
                            <strong>
                                {formatDate(form.data.period_starts_on)} até {formatDate(form.data.period_ends_on)}
                            </strong>
                        </div>
                    )}

                    <div>
                        <span>Horário</span>
                        <strong>{form.data.starts_at || '—'} – {form.data.ends_at || '—'}</strong>
                    </div>

                    <div>
                        <span>Duração</span>
                        <strong>{formatDuration(form.data.starts_at, form.data.ends_at)}</strong>
                    </div>

                    <div>
                        <span>Modalidade</span>
                        <strong>{form.data.type === 'recurring' ? 'Recorrente' : 'Única'}</strong>
                    </div>

                    {form.data.type === 'recurring' ? (
                        <>
                            <div>
                                <span>Repetição</span>
                                <strong>{describeRecurrence(form.data)}</strong>
                            </div>
                            <div>
                                <span>Quantidade estimada</span>
                                <strong>{occurrenceCount} {occurrenceCount === 1 ? 'horário' : 'horários'}</strong>
                            </div>
                        </>
                    ) : null}

                    <div>
                        <span>Valor por ocorrência</span>
                        <strong><Money value={valuePerOccurrence} /></strong>
                    </div>

                    <div className="summary-total">
                        <span>Total estimado</span>
                        <strong><Money value={estimatedTotal} /></strong>
                    </div>

                    <div className="booking-summary-note">
                        <Info size={17} />
                        <p>
                            {form.data.type === 'recurring'
                                ? 'Os horários mostrados como livres foram comparados entre todas as datas da recorrência.'
                                : 'A data, o funcionamento e as locações existentes já foram considerados.'}
                            {' '}O servidor faz uma última validação antes da cobrança. Cancelamento permitido até {bookingRules.cancellation_hours} horas antes.
                        </p>
                    </div>

                    <Button type="submit" disabled={form.processing || !canSubmit} className="button--full">
                        Continuar para pagamento
                    </Button>
                </aside>
            </form>
        </AppLayout>
    );
}
