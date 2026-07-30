<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Room> */
final class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        $name = 'Sala de Atendimento Psicológico '.fake()->unique()->numberBetween(10, 999);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(),
            'capacity' => 2,
            'price_per_hour' => 60,
            'amenities' => ['Ar-condicionado', 'Wi-Fi'],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
