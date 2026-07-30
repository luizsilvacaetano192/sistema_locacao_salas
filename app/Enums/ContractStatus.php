<?php

declare(strict_types=1);

namespace App\Enums;

enum ContractStatus: string
{
    case Generated = 'generated';
    case AwaitingSignature = 'awaiting_signature';
    case SignedUploaded = 'signed_uploaded';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
