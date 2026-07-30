<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\OccurrenceStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingOccurrence;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $todayOccurrences = BookingOccurrence::query()
            ->with(['booking.user', 'room'])
            ->whereBetween('starts_at', [$todayStart, $todayEnd])
            ->orderBy('starts_at')
            ->get();

        $monthlyRevenue = (float) Booking::query()
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::InProgress->value, BookingStatus::Completed->value])
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total');

        return Inertia::render('admin/dashboard', [
            'metrics' => [
                'bookings_today' => $todayOccurrences->count(),
                'rooms_occupied_now' => BookingOccurrence::query()
                    ->where('status', OccurrenceStatus::InProgress->value)
                    ->where('starts_at', '<=', now())
                    ->where('ends_at', '>', now())
                    ->distinct('room_id')
                    ->count('room_id'),
                'active_rooms' => Room::query()->where('is_active', true)->count(),
                'customers' => User::query()->where('role', 'customer')->count(),
                'monthly_revenue' => $monthlyRevenue,
            ],
            'todayOccurrences' => $todayOccurrences->map(fn (BookingOccurrence $occurrence): array => [
                'id' => $occurrence->id,
                'booking_id' => $occurrence->booking_id,
                'booking_number' => $occurrence->booking->booking_number,
                'customer_name' => $occurrence->booking->user->name,
                'room_name' => $occurrence->room->name,
                'starts_at' => $occurrence->starts_at->toIso8601String(),
                'ends_at' => $occurrence->ends_at->toIso8601String(),
                'status' => $occurrence->status->value,
            ]),
            'revenueByDay' => Booking::query()
                ->selectRaw('DATE(created_at) AS day, SUM(total) AS total')
                ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::InProgress->value, BookingStatus::Completed->value])
                ->where('created_at', '>=', now()->subDays(30)->startOfDay())
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('day')
                ->get()
                ->map(fn ($row): array => ['day' => $row->day, 'total' => (float) $row->total]),
        ]);
    }
}
