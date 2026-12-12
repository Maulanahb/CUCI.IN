<?php

namespace App\Support;

final class IndonesianMobileNumber
{
    public const LocalPattern = '/^08[1-9][0-9]{7,11}\z/';

    public static function normalize(string $phone): string
    {
        $phone = trim($phone);

        if (! preg_match('/^\+?[0-9(][0-9() .\t-]*\z/', $phone)) {
            return $phone;
        }

        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($digits, '628')) {
            $digits = '0'.substr($digits, 2);
        } elseif (! str_starts_with($phone, '+') && str_starts_with($digits, '8')) {
            $digits = '0'.$digits;
        } elseif (str_starts_with($phone, '+')) {
            return $phone;
        }

        return preg_match(self::LocalPattern, $digits) ? $digits : $phone;
    }

    /**
     * @return list<string>
     */
    public static function variants(string $phone): array
    {
        $local = self::normalize($phone);

        if (! preg_match(self::LocalPattern, $local)) {
            return [];
        }

        $withoutZero = substr($local, 1);

        return [$local, '62'.$withoutZero, '+62'.$withoutZero, $withoutZero];
    }
}
