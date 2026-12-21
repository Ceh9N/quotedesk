<?php

namespace Tests\Unit;

use App\Money\FixedPoint;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FixedPointTest extends TestCase
{
    #[DataProvider('numbers')]
    public function test_reads_plain_decimals(string $text, int $scale, int $expected): void
    {
        $this->assertSame($expected, FixedPoint::parse($text, $scale));
    }

    public static function numbers(): array
    {
        return [
            'whole' => ['12', 2, 1200],
            'one decimal' => ['12.5', 2, 1250],
            'all decimals' => ['12.05', 2, 1205],
            'cents that a float gets wrong' => ['1.15', 2, 115],
            'below one' => ['0.001', 3, 1],
            'leading zeros' => ['007.10', 2, 710],
            'largest' => ['999999999.99', 2, 99_999_999_999],
        ];
    }

    #[DataProvider('refused')]
    public function test_refuses_everything_else(string $text): void
    {
        $this->assertNull(FixedPoint::parse($text, 2));
    }

    public static function refused(): array
    {
        return array_map(fn (string $text) => [$text], [
            '', ' ', '.5', '5.', '1,50', '1,250.00', '1 250', '-1', '+1', '1e3', '0x1F',
            '1.234', '1.2.3', "1\n", '١٢', '1234567890',
        ]);
    }

    public function test_writes_decimals(): void
    {
        $this->assertSame('0.05', FixedPoint::format(5, 2));
        $this->assertSame('999.00', FixedPoint::format(99_900, 2, ','));
        $this->assertSame('1,234,567.89', FixedPoint::format(123_456_789, 2, ','));
        $this->assertSame('1.5', FixedPoint::formatShort(1500, 3));
        $this->assertSame('100', FixedPoint::formatShort(100_000, 3));
        $this->assertSame('0', FixedPoint::formatShort(0, 2));
    }

    public function test_rounds_half_a_unit_up(): void
    {
        $this->assertSame(1, FixedPoint::multiplyDivide(1, 499, 499));
        $this->assertSame(0, FixedPoint::multiplyDivide(1, 499, 1000));
        $this->assertSame(1, FixedPoint::multiplyDivide(1, 500, 1000));
        $this->assertSame(2, FixedPoint::multiplyDivide(3, 500, 1000));
        $this->assertSame(1, FixedPoint::multiplyDivide(1, 2, 3));
        $this->assertSame(0, FixedPoint::multiplyDivide(1, 1, 3));
    }

    public function test_stays_exact_where_the_plain_product_overflows(): void
    {
        // 9 * 10^18 * 2100 does not fit in 64 bits. The result does.
        $this->assertSame(1_890_000_000_000_000_000, FixedPoint::multiplyDivide(9_000_000_000_000_000_000, 2100, 10_000));
    }

    public function test_refuses_negative_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        FixedPoint::multiplyDivide(-1, 1, 1);
    }
}
