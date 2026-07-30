<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomRequest;
use App\Http\Requests\Admin\UpdateRoomRequest;
use App\Models\Room;
use App\Models\RoomPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class RoomController extends Controller
{
    public function index(): Response
    {
        $rooms = Room::query()->with('photos')->withCount('bookings')->orderBy('sort_order')->paginate(15);

        return Inertia::render('admin/rooms/index', [
            'rooms' => $rooms->through(fn (Room $room): array => $this->serialize($room)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/rooms/form', [
            'room' => null,
            'defaultOperatingHours' => $this->defaultOperatingHours(),
        ]);
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $room = DB::transaction(function () use ($request): Room {
            $validated = $request->safe()->except(['photos', 'cover_photo_index', 'operating_hours']);
            $room = Room::query()->create([
                ...$validated,
                'slug' => $this->uniqueSlug($validated['name']),
            ]);

            $this->syncOperatingHours($room, $request->validated('operating_hours'));
            $this->storePhotos($room, $request);

            return $room;
        });

        return redirect()->route('admin.rooms.index')->with(['success' => 'Sala cadastrada com sucesso.', 'room_saved' => ['name' => $room->name, 'action' => 'created']]);
    }

    public function edit(Room $room): Response
    {
        $room->load(['photos', 'operatingHours']);

        return Inertia::render('admin/rooms/form', [
            'room' => $this->serialize($room, true),
            'defaultOperatingHours' => $this->defaultOperatingHours(),
        ]);
    }

    public function update(UpdateRoomRequest $request, Room $room): RedirectResponse
    {
        DB::transaction(function () use ($request, $room): void {
            $validated = $request->safe()->except(['photos', 'cover_photo_index', 'operating_hours']);
            $room->update([
                ...$validated,
                'slug' => $room->name === $validated['name'] ? $room->slug : $this->uniqueSlug($validated['name'], $room->id),
            ]);
            $this->syncOperatingHours($room, $request->validated('operating_hours'));
            $this->storePhotos($room, $request);
        });

        return redirect()->route('admin.rooms.index')->with(['success' => 'Sala atualizada com sucesso.', 'room_saved' => ['name' => $room->name, 'action' => 'updated']]);
    }

    public function destroy(Room $room): RedirectResponse
    {
        $room->delete();

        return redirect()->route('admin.rooms.index')->with('success', 'Sala removida com sucesso.');
    }

    public function destroyPhoto(Room $room, RoomPhoto $photo): RedirectResponse
    {
        abort_unless($photo->room_id === $room->id, 404);
        $wasCover = $photo->is_cover;

        DB::transaction(function () use ($room, $photo, $wasCover): void {
            Storage::disk('public')->delete($photo->path);
            $photo->delete();

            if ($wasCover) {
                $room->photos()->orderBy('sort_order')->first()?->update(['is_cover' => true]);
            }
        });

        return back()->with('success', 'Foto removida com sucesso.');
    }

    public function setCover(Room $room, RoomPhoto $photo): RedirectResponse
    {
        abort_unless($photo->room_id === $room->id, 404);
        DB::transaction(function () use ($room, $photo): void {
            $room->photos()->update(['is_cover' => false]);
            $photo->update(['is_cover' => true]);
        });

        return back()->with('success', 'Foto de capa atualizada.');
    }

    private function syncOperatingHours(Room $room, array $hours): void
    {
        foreach ($hours as $item) {
            $room->operatingHours()->updateOrCreate(
                ['weekday' => $item['weekday']],
                [
                    'opens_at' => $item['is_closed'] ? null : $item['opens_at'],
                    'closes_at' => $item['is_closed'] ? null : $item['closes_at'],
                    'is_closed' => $item['is_closed'],
                ],
            );
        }
    }

    private function storePhotos(Room $room, Request $request): void
    {
        $files = $request->file('photos', []);

        if ($files === []) {
            return;
        }

        $requestedCoverIndex = $request->integer('cover_photo_index');
        $hasRequestedCover = $request->filled('cover_photo_index')
            && array_key_exists($requestedCoverIndex, $files);
        $nextSortOrder = ((int) $room->photos()->max('sort_order')) + 1;
        $hasExistingCover = $room->photos()->where('is_cover', true)->exists();

        if ($hasRequestedCover) {
            $room->photos()->update(['is_cover' => false]);
        }

        foreach ($files as $index => $file) {
            $path = $file->store('rooms/'.$room->id, 'public');
            $isCover = $hasRequestedCover
                ? $index === $requestedCoverIndex
                : ! $hasExistingCover && $index === 0;

            $room->photos()->create([
                'path' => $path,
                'alt_text' => $room->name,
                'sort_order' => $nextSortOrder + $index,
                'is_cover' => $isCover,
            ]);
        }
    }

    private function uniqueSlug(string $name, ?string $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $suffix = 2;

        while (Room::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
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
            'sort_order' => $room->sort_order,
            'door_access_code' => $detailed ? $room->door_access_code : null,
            'door_access_instructions' => $detailed ? $room->door_access_instructions : null,
            'bookings_count' => $room->bookings_count ?? 0,
            'photos' => $room->photos->map(fn ($photo): array => [
                'id' => $photo->id,
                'url' => $photo->url,
                'alt_text' => $photo->alt_text,
                'is_cover' => $photo->is_cover,
            ])->values(),
            'operating_hours' => $detailed ? $room->operatingHours->map(fn ($hour): array => [
                'weekday' => $hour->weekday,
                'opens_at' => substr((string) $hour->opens_at, 0, 5),
                'closes_at' => substr((string) $hour->closes_at, 0, 5),
                'is_closed' => $hour->is_closed,
            ])->values() : [],
        ];
    }

    private function defaultOperatingHours(): array
    {
        return collect(range(1, 7))->map(fn (int $weekday): array => [
            'weekday' => $weekday,
            'opens_at' => '08:00',
            'closes_at' => '20:00',
            'is_closed' => $weekday === 7,
        ])->all();
    }
}
