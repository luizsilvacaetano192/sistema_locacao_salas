<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\PaymentLinkData;
use App\Models\Booking;

interface PaymentGateway
{
    public function createCheckout(Booking $booking): PaymentLinkData;

    public function verifyPayment(array $payload): array;
}
