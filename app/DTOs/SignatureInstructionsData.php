<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class SignatureInstructionsData
{
    public function __construct(
        public string $portalUrl,
        public string $message,
    ) {}
}
