<?php

namespace Tests\Unit;

use App\Support\PersianDate;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PersianDateTest extends TestCase
{
    #[Test]
    public function it_converts_gregorian_to_jalali_and_back(): void
    {
        [$jy, $jm, $jd] = PersianDate::gregorianToJalali(2025, 12, 3);
        $this->assertSame([1404, 9, 12], [$jy, $jm, $jd]);

        [$gy, $gm, $gd] = PersianDate::jalaliToGregorian(1404, 9, 12);
        $this->assertSame([2025, 12, 3], [$gy, $gm, $gd]);
    }

    #[Test]
    public function it_parses_jalali_datetime_strings(): void
    {
        $parsed = PersianDate::parseJalali('1404/09/12 14:30');
        $this->assertInstanceOf(Carbon::class, $parsed);
        $this->assertSame('2025-12-03 14:30:00', $parsed->format('Y-m-d H:i:s'));

        $withPersianDigits = PersianDate::parseJalali('۱۴۰۴/۰۹/۱۲ ۰۸:۰۵');
        $this->assertSame('2025-12-03 08:05:00', $withPersianDigits?->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function it_formats_for_input_without_persian_digits(): void
    {
        $formatted = PersianDate::formatInput(Carbon::parse('2025-12-03 14:30:00'));
        $this->assertSame('1404/09/12 14:30', $formatted);
    }
}
