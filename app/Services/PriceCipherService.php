<?php

namespace App\Services;

use App\Models\Setting;

class PriceCipherService
{
    /**
     * Encode numeric price (in thousands) to 10-letter cipher (default: rudiyantox).
     * Digit mapping: 1..9 -> index 0..8, 0 -> index 9.
     * Example: 150000 -> 150 -> "ryx".
     */
    public function encode(int $priceRupiah, ?string $cipher = null): string
    {
        $cipherKey = strtolower(trim($cipher ?? (string) Setting::getValue('price_cipher', 'rudiyantox')));
        if (strlen($cipherKey) !== 10) {
            $cipherKey = 'rudiyantox';
        }

        $thousands = (string) max(0, (int) round($priceRupiah / 1000));
        $encoded = '';

        foreach (str_split($thousands) as $digit) {
            if (! ctype_digit($digit)) {
                continue;
            }
            $index = $digit === '0' ? 9 : ((int) $digit - 1);
            $encoded .= $cipherKey[$index];
        }

        return $encoded;
    }
}
