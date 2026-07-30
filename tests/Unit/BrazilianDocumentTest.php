<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\BrazilianDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BrazilianDocumentTest extends TestCase
{
    #[DataProvider('validCpfs')]
    public function test_it_validates_cpf(string $cpf): void
    {
        self::assertTrue(BrazilianDocument::isValidCpf($cpf));
    }

    public function test_it_rejects_invalid_cpf(): void
    {
        self::assertFalse(BrazilianDocument::isValidCpf('111.111.111-11'));
        self::assertFalse(BrazilianDocument::isValidCpf('123'));
    }

    public static function validCpfs(): array
    {
        return [['529.982.247-25'], ['52998224725']];
    }
}
