<?php

declare(strict_types=1);

namespace App\Services\Integrations;

use App\Contracts\SignatureProvider;
use App\DTOs\SignatureInstructionsData;
use App\Models\Contract;

final class GovBrPortalSignatureProvider implements SignatureProvider
{
    public function instructions(Contract $contract): SignatureInstructionsData
    {
        return new SignatureInstructionsData(
            portalUrl: (string) config('services.govbr.portal_url'),
            message: 'Baixe o contrato em PDF, assine no Portal de Assinatura Eletrônica Gov.br e envie o PDF assinado nesta tela.',
        );
    }
}
