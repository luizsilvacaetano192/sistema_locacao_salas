<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Str;

final class BookingNumberGenerator
{
    public function generate(): string
    {
        return 'LOC-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }

    public function contractNumber(): string
    {
        return 'CTR-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }
}
