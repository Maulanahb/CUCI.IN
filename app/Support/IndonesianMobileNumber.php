<?php

namespace App\Support;

final class IndonesianMobileNumber
{
    public const LocalPattern = '/^08[1-9][0-9]{7,11}\z/';

    public const Separators = [' ', "\t", '-', '.', '(', ')'];

    public static function normalize(string $phone): string
    {
        $compact = self::compact($phone);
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

        return self::localVariants($local);
    }

    /**
     * @return list<string>
     */
    public static function searchPatterns(string $search): array
    {
        $compact = self::compact($search);

        if (! preg_match('/^\+?[0-9]+\z/', $compact)) {
            return [];
        }

        $localPrefix = match (true) {
            str_starts_with($compact, '+628') => '0'.substr($compact, 3),
            str_starts_with($compact, '628') => '0'.substr($compact, 2),
            str_starts_with($compact, '08') => $compact,
            default => null,
        };

        $patterns = ["%{$compact}%"];
        if ($localPrefix !== null) {
            foreach (self::localVariants($localPrefix) as $prefix) {
                $patterns[] = "{$prefix}%";
            }
        }

        return $patterns;
    }

    private static function compact(string $phone): string
    {
        return str_replace(self::Separators, '', $phone);
    }

    /**
     * @return list<string>
     */
    private static function localVariants(string $local): array
    {
        $withoutZero = substr($local, 1);

        return [$local, '62'.$withoutZero, '+62'.$withoutZero, $withoutZero];
    }
}
