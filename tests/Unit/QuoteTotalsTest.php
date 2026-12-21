<?php

namespace Tests\Unit;

use App\Quotes\QuoteLine;
use App\Quotes\QuoteTotals;
use App\Quotes\VatRounding;
use PHPUnit\Framework\TestCase;

class QuoteTotalsTest extends TestCase
{
    public function test_rounds_each_line_to_a_cent(): void
    {
        // 2.5 * 19.99 = 49.975 and 0.333 * 10.00 = 3.33
        $this->assertSame(4998, (new QuoteLine(2500, 1999, 2100))->netCents());
        $this->assertSame(333, (new QuoteLine(333, 1000, 2100))->netCents());
    }

    public function test_groups_vat_by_rate_with_the_highest_first(): void
    {
        $totals = QuoteTotals::of([
            new QuoteLine(1000, 5000, 900),
            new QuoteLine(8000, 7500, 2100),
            new QuoteLine(1000, 1000, 0),
            new QuoteLine(2500, 1999, 2100),
        ], VatRounding::PerRate);

        $this->assertSame([2100, 900, 0], array_column($totals->vat, 'rateBps'));
        $this->assertSame([64_998, 5000, 1000], array_column($totals->vat, 'netCents'));
        // 21% of 649.98 is 136.4958
        $this->assertSame([13_650, 450, 0], array_column($totals->vat, 'vatCents'));
        $this->assertSame(70_998, $totals->netCents);
        $this->assertSame(14_100, $totals->vatCents);
        $this->assertSame(85_098, $totals->grossCents);
    }

    public function test_the_two_ways_to_round_vat_differ_by_known_cents(): void
    {
        // 21% of 0.03 is 0.0063: a cent on every line, but two cents on the sum of 0.09.
        $lines = array_fill(0, 3, new QuoteLine(1000, 3, 2100));

        $this->assertSame(2, QuoteTotals::of($lines, VatRounding::PerRate)->vatCents);
        $this->assertSame(3, QuoteTotals::of($lines, VatRounding::PerLine)->vatCents);
    }

    public function test_an_empty_quote_is_zero(): void
    {
        $totals = QuoteTotals::of([], VatRounding::PerRate);

        $this->assertSame([], $totals->vat);
        $this->assertSame(0, $totals->grossCents);
    }

    public function test_the_largest_lines_stay_exact(): void
    {
        $totals = QuoteTotals::of(array_fill(0, 200, new QuoteLine(999_999_999, 99_999_999, 2100)), VatRounding::PerRate);

        // One line is 99,999,998,900,000.001 cents before rounding.
        $this->assertSame(200 * 99_999_998_900_000, $totals->netCents);
        $this->assertSame(4_199_999_953_800_000, $totals->vatCents);
    }
}
