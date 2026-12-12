<?php

namespace App\Support;

final class IndonesianMobileNumber
{
    public const LocalPattern = '/^08[1-9][0-9]{7,11}\z/';

    public const Separators = [' ', "\t", '-', '.', '(', ')'];

    public static function normalize(string $phone): string
    {
        $compact = str_replace(self::Separators, '', $phone);
        $local = match (true) {
            str_starts_with($compact, '+628') => '0'.substr($compact, 3),
            str_starts_with($compact, '628') => '0'.substr($compact, 2),
            str_starts_with($compact, '8') => '0'.$compact,
            default => $compact,
        };

        return preg_match(self::LocalPattern, $local) ? $local : $phone;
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
