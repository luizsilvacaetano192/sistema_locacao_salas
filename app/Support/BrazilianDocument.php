<?php

declare(strict_types=1);

namespace App\Support;

final class BrazilianDocument
{
    public static function normalizeCpf(string $cpf): string
    {
        return preg_replace('/\D+/', '', $cpf) ?? '';
    }

    public static function isValidCpf(string $cpf): bool
    {
        $cpf = self::normalizeCpf($cpf);

        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }

        for ($digit = 9; $digit < 11; $digit++) {
            $sum = 0;
            for ($index = 0; $index < $digit; $index++) {
                $sum += (int) $cpf[$index] * (($digit + 1) - $index);
            }
            $check = ((10 * $sum) % 11) % 10;
            if ((int) $cpf[$digit] !== $check) {
                return false;
            }
        }

        return true;
    }

    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }
}
