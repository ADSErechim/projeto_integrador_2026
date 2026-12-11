<?php

namespace App\Support;

class PlateHelper
{
    private const CONVERSION_MAP = [
        '0' => 'A',
        '1' => 'B',
        '2' => 'C',
        '3' => 'D',
        '4' => 'E',
        '5' => 'F',
        '6' => 'G',
        '7' => 'H',
        '8' => 'I',
        '9' => 'J',
    ];

    /**
     * Retorna a placa limpa e sua versão equivalente (Mercosul <-> Antiga), se aplicável.
     *
     * @param string $plate
     * @return array<string>
     */
    public static function getVariations(string $plate): array
    {
        $sanitized = strtoupper(preg_replace('/[^A-Z0-9]/', '', $plate));
        $variations = [$sanitized];

        if (strlen($sanitized) !== 7) {
            return $variations;
        }

        // 1. Padrão Antigo: LLLNNNN (ex: IWE1080) -> Converte para Mercosul (IWE1A80)
        if (preg_match('/^[A-Z]{3}[0-9]([0-9])[0-9]{2}$/', $sanitized, $matches)) {
            $digit = $matches[1];
            $letter = self::CONVERSION_MAP[$digit];
            $mercosul = substr($sanitized, 0, 4) . $letter . substr($sanitized, 5, 2);
            $variations[] = $mercosul;
        }
        // 2. Padrão Mercosul: LLLNLNN (ex: IWE1A80) -> Converte para Antiga (IWE1080)
        elseif (preg_match('/^[A-Z]{3}[0-9]([A-J])[0-9]{2}$/', $sanitized, $matches)) {
            $letter = $matches[1];
            $reverseMap = array_flip(self::CONVERSION_MAP);
            $digit = $reverseMap[$letter];
            $oldPlate = substr($sanitized, 0, 4) . $digit . substr($sanitized, 5, 2);
            $variations[] = $oldPlate;
        }

        return array_values(array_unique($variations));
    }
}
