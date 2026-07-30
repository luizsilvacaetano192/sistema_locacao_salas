<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

final class WebhookEvent extends Model
{
    use HasUlids;

    protected $fillable = ['provider', 'event_key', 'payload', 'status', 'processed_at', 'error_message'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'processed_at' => 'datetime'];
    }
}
