<?php

declare(strict_types=1);

namespace App\Services\Auth;

final class IranianMobile
{
    public static function digits(string $value): string
    {
        return strtr($value, array_combine(
            preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789')
        ));
    }

    public static function normalize(string $value): ?string
    {
        $phone = preg_replace('/[\s\-()]+/u', '', self::digits($value));
        if ($phone === null) {
            return null;
        }
        if (str_starts_with($phone, '+98')) {
            $phone = '0'.substr($phone, 3);
        } elseif (str_starts_with($phone, '0098')) {
            $phone = '0'.substr($phone, 4);
        }

        return preg_match('/^09[0-9]{9}$/D', $phone) ? $phone : null;
    }

    public static function variants(string $phone): array
    {
        return [$phone, '+98'.substr($phone, 1), '0098'.substr($phone, 1)];
    }
}
