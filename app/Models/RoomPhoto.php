<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RoomPhoto extends Model
{
    use HasUlids;

    protected $fillable = ['room_id', 'path', 'alt_text', 'sort_order', 'is_cover'];

    protected $appends = ['url'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_cover' => 'boolean'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/'.$this->path);
    }
}
