<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Room;
use Inertia\Inertia;
use Inertia\Response;

final class RoomController extends Controller
{
    public function index(): Response
    {
        $rooms = Room::query()
            ->where('is_active', true)
            ->with(['photos' => fn ($query) => $query->orderByDesc('is_cover')->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Room $room): array => $this->serialize($room));

        return Inertia::render('rooms/index', ['rooms' => $rooms]);
    }

    public function show(Room $room): Response
    {
        abort_unless($room->is_active || auth()->user()?->isAdmin(), 404);
        $room->load(['photos', 'operatingHours']);

        return Inertia::render('rooms/show', ['room' => $this->serialize($room, true)]);
    }

    private function serialize(Room $room, bool $detailed = false): array
    {
        return [
            'id' => $room->id,
            'name' => $room->name,
            'slug' => $room->slug,
            'description' => $room->description,
            'capacity' => $room->capacity,
            'price_per_hour' => (float) $room->price_per_hour,
            'amenities' => $room->amenities ?? [],
            'is_active' => $room->is_active,
            'photos' => $room->photos->map(fn ($photo): array => [
                'id' => $photo->id,
                'url' => $photo->url,
                'alt_text' => $photo->alt_text,
                'is_cover' => $photo->is_cover,
            ])->values(),
            'operating_hours' => $detailed ? $room->operatingHours->map(fn ($hour): array => [
                'weekday' => $hour->weekday,
                'opens_at' => $hour->opens_at,
                'closes_at' => $hour->closes_at,
                'is_closed' => $hour->is_closed,
            ])->values() : [],
        ];
    }
}
