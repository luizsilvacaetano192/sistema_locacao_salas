<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\SignatureInstructionsData;
use App\Models\Contract;

interface SignatureProvider
{
    public function instructions(Contract $contract): SignatureInstructionsData;
}
