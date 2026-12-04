<?php

namespace Tests\Unit;

use App\Domain\Identity\IranianMobile;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IranianMobileTest extends TestCase
{
    #[DataProvider('validNumbers')]
    public function test_iranian_mobile_numbers_normalize_to_one_unique_format(string $input): void
    {
        self::assertSame('+989121234567', IranianMobile::normalize($input));
    }

    public static function validNumbers(): array
    {
        return [
            ['09121234567'],
            ['+989121234567'],
            ['00989121234567'],
            ['۰۹۱۲۱۲۳۴۵۶۷'],
            ['٠٩١٢١٢٣٤٥٦٧'],
            ['+98 (912) 123-4567'],
        ];
    }

    public function test_non_iranian_or_malformed_number_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        IranianMobile::normalize('+14155550123');
    }
}
