<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class PaymentLinkData
{
    public function __construct(
        public string $url,
        public array $rawResponse,
    ) {}
}
