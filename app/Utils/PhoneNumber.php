<?php

namespace App\Utils;

class PhoneNumber
{
    private const BANGLA_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    /**
     * Convert a Bangladeshi mobile number to `+8801XXXXXXXXX`, or null if it is not valid.
     *
     * Accepts `01…`, `8801…` and `+8801…`, spaces, dashes and Bangla digits.
     */
    public static function normalize(mixed $input): ?string
    {
        if (! is_string($input)) {
            return null;
        }

        $cleaned = preg_replace('/[\s-]/', '', str_replace(self::BANGLA_DIGITS, range(0, 9), $input));

        return preg_match('/^(?:\+?88)?(01[3-9][0-9]{8})$/D', $cleaned, $matches) ? '+88'.$matches[1] : null;
    }
}
