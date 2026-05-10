<?php

namespace App\Services\Vin;

class VinValidator
{
    /**
     * Validate VIN format and ISO 3779 check digit (position 9).
     * Returns ['valid' => bool, 'reason' => ?string]
     */
    public static function validate(string $vin): array
    {
        $vin = strtoupper(trim($vin));

        if (strlen($vin) !== 17) {
            return ['valid' => false, 'reason' => 'VIN must be exactly 17 characters.'];
        }

        // I, O, Q are never used in modern VINs
        if (preg_match('/[IOQ]/', $vin)) {
            return ['valid' => false, 'reason' => 'VIN contains invalid characters (I, O, or Q are not used).'];
        }

        if (!preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $vin)) {
            return ['valid' => false, 'reason' => 'VIN contains invalid characters.'];
        }

        // Check digit validation (North American VINs). Non-NA VINs may not satisfy
        // this but NHTSA still decodes them, so we treat failure as a soft warning.
        if (!self::checkDigitMatches($vin)) {
            return ['valid' => true, 'reason' => 'Check digit mismatch (may be a non-North-American VIN).'];
        }

        return ['valid' => true, 'reason' => null];
    }

    private static function checkDigitMatches(string $vin): bool
    {
        $values = [
            'A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'E' => 5, 'F' => 6, 'G' => 7, 'H' => 8,
            'J' => 1, 'K' => 2, 'L' => 3, 'M' => 4, 'N' => 5, 'P' => 7, 'R' => 9,
            'S' => 2, 'T' => 3, 'U' => 4, 'V' => 5, 'W' => 6, 'X' => 7, 'Y' => 8, 'Z' => 9,
            '0' => 0, '1' => 1, '2' => 2, '3' => 3, '4' => 4,
            '5' => 5, '6' => 6, '7' => 7, '8' => 8, '9' => 9,
        ];
        $weights = [8, 7, 6, 5, 4, 3, 2, 10, 0, 9, 8, 7, 6, 5, 4, 3, 2];

        $sum = 0;
        for ($i = 0; $i < 17; $i++) {
            $c = $vin[$i];
            if (!isset($values[$c])) return false;
            $sum += $values[$c] * $weights[$i];
        }
        $check = $sum % 11;
        $expected = $check === 10 ? 'X' : (string) $check;
        return $vin[8] === $expected;
    }
}
