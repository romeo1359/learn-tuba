<?php

namespace App\Domain\Identity;

use InvalidArgumentException;

final class IranianMobile
{
    public static function normalize(string $input): string
    {
        $digits = strtr($input, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $digits = preg_replace('/[\s()\-\.]/u', '', $digits) ?? '';
        $digits = preg_replace('/^\+/', '', $digits) ?? '';
        if (str_starts_with($digits, '0098')) {
            $digits = substr($digits, 2);
        }
        if (preg_match('/^0?9\d{9}$/', $digits) === 1) {
            $digits = '98'.ltrim($digits, '0');
        }
        if (preg_match('/^989\d{9}$/', $digits) !== 1) {
            throw new InvalidArgumentException('شمارهٔ همراه ایران معتبر نیست.');
        }

        return '+'.$digits;
    }
}
