<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;

/**
 * Lightweight Jalali formatter + conversion (no external package).
 */
class PersianDate
{
    private const MONTHS = [
        1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
        5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
        9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
    ];

    private const WEEKDAYS = [
        'Saturday' => 'شنبه',
        'Sunday' => 'یکشنبه',
        'Monday' => 'دوشنبه',
        'Tuesday' => 'سه‌شنبه',
        'Wednesday' => 'چهارشنبه',
        'Thursday' => 'پنجشنبه',
        'Friday' => 'جمعه',
    ];

    public static function format(CarbonInterface|DateTimeInterface|string|null $date, string $pattern = 'Y/m/d H:i', bool $persianDigits = true): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        if (is_string($date)) {
            $date = \Illuminate\Support\Carbon::parse($date);
        } elseif ($date instanceof DateTimeInterface && ! $date instanceof CarbonInterface) {
            $date = \Illuminate\Support\Carbon::instance($date);
        }

        [$jy, $jm, $jd] = self::gregorianToJalali((int) $date->year, (int) $date->month, (int) $date->day);

        $digit = static fn (string $value): string => $persianDigits ? self::persianDigits($value) : $value;

        $replacements = [
            'l' => self::WEEKDAYS[$date->format('l')] ?? $date->format('l'),
            'j' => $digit((string) $jd),
            'd' => $digit(str_pad((string) $jd, 2, '0', STR_PAD_LEFT)),
            'F' => self::MONTHS[$jm] ?? (string) $jm,
            'm' => $digit(str_pad((string) $jm, 2, '0', STR_PAD_LEFT)),
            'n' => $digit((string) $jm),
            'Y' => $digit((string) $jy),
            'y' => $digit(substr((string) $jy, -2)),
            'H' => $digit($date->format('H')),
            'i' => $digit($date->format('i')),
            's' => $digit($date->format('s')),
        ];

        return strtr($pattern, $replacements);
    }

    public static function formatInput(CarbonInterface|DateTimeInterface|string|null $date): ?string
    {
        if ($date === null || $date === '') {
            return null;
        }

        $formatted = self::format($date, 'Y/m/d H:i', persianDigits: false);

        return $formatted === '—' ? null : $formatted;
    }

    public static function relative(?CarbonInterface $date): string
    {
        if (! $date) {
            return '—';
        }

        $diff = $date->diffInMinutes(now(), false);
        if ($diff < 1) {
            return 'همین الان';
        }
        if ($diff < 60) {
            return self::persianDigits((string) (int) $diff).' دقیقه پیش';
        }
        $hours = (int) floor($diff / 60);
        if ($hours < 24) {
            return self::persianDigits((string) $hours).' ساعت پیش';
        }

        return self::format($date, 'j F Y');
    }

    public static function persianDigits(string $value): string
    {
        return strtr($value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }

    public static function latinDigits(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }

    /**
     * Parse a Jalali date string (Y/m/d or Y-m-d, optional H:i) to Gregorian Carbon.
     */
    public static function parseJalali(string $value): ?\Illuminate\Support\Carbon
    {
        $value = trim(self::latinDigits($value));
        if ($value === '') {
            return null;
        }

        if (! preg_match('/^(\d{3,4})[\/\-](\d{1,2})[\/\-](\d{1,2})(?:\s+(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?)?$/', $value, $m)) {
            return null;
        }

        [$gy, $gm, $gd] = self::jalaliToGregorian((int) $m[1], (int) $m[2], (int) $m[3]);
        $hour = isset($m[4]) ? (int) $m[4] : 0;
        $minute = isset($m[5]) ? (int) $m[5] : 0;
        $second = isset($m[6]) ? (int) $m[6] : 0;

        return \Illuminate\Support\Carbon::create($gy, $gm, $gd, $hour, $minute, $second);
    }

    /**
     * @return array{0:int,1:int,2:int}
     */
    public static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }

    /**
     * @return array{0:int,1:int,2:int}
     */
    public static function jalaliToGregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;
        $days = -355668 + (365 * $jy) + ((int) ($jy / 33) * 8) + (int) ((($jy % 33) + 3) / 4) + $jd
            + (($jm < 7) ? (($jm - 1) * 31) : ((($jm - 7) * 30) + 186));
        $gy = 400 * (int) ($days / 146097);
        $days %= 146097;
        if ($days > 36524) {
            $gy += 100 * (int) (--$days / 36524);
            $days %= 36524;
            if ($days >= 365) {
                $days++;
            }
        }
        $gy += 4 * (int) ($days / 1461);
        $days %= 1461;
        if ($days > 365) {
            $gy += (int) (($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        $gd = $days + 1;
        $sal_a = [0, 31, (($gy % 4 === 0 && $gy % 100 !== 0) || ($gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $gm = 0;
        for ($gm = 1; $gm <= 12 && $gd > $sal_a[$gm]; $gm++) {
            $gd -= $sal_a[$gm];
        }

        return [$gy, $gm, $gd];
    }
}
