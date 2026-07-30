<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Booking;
use App\Models\User;

interface WhatsAppClient
{
    /**
     * @param array<int, string> $bodyParameters
     */
    public function sendTemplate(
        string $recipient,
        string $templateName,
        array $bodyParameters,
        ?Booking $booking = null,
        ?User $user = null,
    ): void;
}
