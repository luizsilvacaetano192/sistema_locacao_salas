<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateDoorAccessCodeRequest;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class DoorAccessController extends Controller
{
    public function index(): Response
    {
        $rooms = Room::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Room $room): array => [
                'id' => $room->id,
                'slug' => $room->slug,
                'name' => $room->name,
                'is_active' => $room->is_active,
                'door_access_code' => $room->door_access_code ?? '',
                'door_access_instructions' => $room->door_access_instructions ?? '',
            ])
            ->values();

        return Inertia::render('admin/door-access/index', [
            'rooms' => $rooms,
        ]);
    }

    public function update(UpdateDoorAccessCodeRequest $request, Room $room): RedirectResponse
    {
        $room->update([
            'door_access_code' => trim((string) $request->validated('door_access_code')) ?: null,
            'door_access_instructions' => trim((string) $request->validated('door_access_instructions')) ?: null,
        ]);

        return back()->with('success', "Senha e instruções da porta da sala {$room->name} atualizadas com sucesso.");
    }
}
