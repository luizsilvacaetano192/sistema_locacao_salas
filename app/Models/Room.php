<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Room extends Model
{
    use HasFactory;
    use HasUlids;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'capacity',
        'price_per_hour',
        'amenities',
        'is_active',
        'sort_order',
        'door_access_code',
        'door_access_instructions',
    ];

    protected function casts(): array
    {
        return [
            'price_per_hour' => 'decimal:2',
            'amenities' => 'array',
            'is_active' => 'boolean',
            'capacity' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(RoomPhoto::class)->orderByDesc('is_cover')->orderBy('sort_order');
    }

    public function operatingHours(): HasMany
    {
        return $this->hasMany(RoomOperatingHour::class)->orderBy('weekday');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
