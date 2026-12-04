<?php

namespace Tests\Unit;

use App\Domain\Identity\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    public function test_totp_implementation_matches_rfc_6238_sha1_vector(): void
    {
        $totp = new Totp;
        self::assertSame('287082', $totp->code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1));
        self::assertTrue($totp->verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '287082', 59));
        self::assertFalse($totp->verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '287083', 59));
    }

    public function test_recovery_codes_are_random_unique_and_one_time_ready(): void
    {
        $codes = (new Totp)->recoveryCodes();
        self::assertCount(10, $codes);
        self::assertCount(10, array_unique($codes));
        foreach ($codes as $code) {
            self::assertMatchesRegularExpression('/^[A-F0-9]{10}$/', $code);
        }
    }
}
