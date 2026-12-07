<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Serbian tax ID (PIB): exactly 9 digits, the last one being an
 * ISO 7064 MOD 11,10 check digit.
 */
class ValidPib implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! static::isValid((string) $value)) {
            $fail('PIB mora imati tačno 9 cifara i biti ispravan.');
        }
    }

    public static function isValid(string $pib): bool
    {
        if (! preg_match('/^\d{9}$/', $pib)) {
            return false;
        }

        $k = 10;
        for ($i = 0; $i < 8; $i++) {
            $s = ((int) $pib[$i] + $k) % 10;
            if ($s === 0) {
                $s = 10;
            }
            $k = ($s * 2) % 11;
        }

        return (11 - $k) % 10 === (int) $pib[8];
    }
}
