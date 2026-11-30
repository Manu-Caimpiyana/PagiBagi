<?php

namespace App\Services\Accounts;

class PasswordGeneratorService
{
    // Tanpa karakter ambigu: 0, O, 1, I, l
    private const UPPER = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const LOWER = 'abcdefghjkmnpqrstuvwxyz';

    private const DIGITS = '23456789';

    public function generate(int $length = 8): string
    {
        $length = max(8, $length);
        $pool = self::UPPER.self::LOWER.self::DIGITS;

        $chars = [
            self::UPPER[random_int(0, strlen(self::UPPER) - 1)],
            self::LOWER[random_int(0, strlen(self::LOWER) - 1)],
            self::DIGITS[random_int(0, strlen(self::DIGITS) - 1)],
        ];

        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $pool[random_int(0, strlen($pool) - 1)];
        }

        // Fisher-Yates shuffle berbasis random_int
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}
