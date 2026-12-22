<?php

namespace App\Console\Commands;

use App\Models\Quote;
use App\Quotes\Discount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Made-up quotes for trying the app. Real quotes are never read, changed or removed. */
class CreateDemoQuotes extends Command
{
    protected $signature = 'quotedesk:demo {--replace : Remove the demo quotes first and create them again}';

    protected $description = 'Create demo quotes, marked as simulated';

    /**
     * Every client is invented. Days are counted back from today, so the
     * open and the expired link stay that way whenever the demo is created.
     * Lines: description, quantity, unit, unit price, VAT %, discount.
     */
    private const QUOTES = [
        [
            'client' => 'Example Bakery', 'title' => 'Shop repaint', 'days_ago' => 3, 'discount' => '5%', 'link' => 'open',
            'lines' => [
                ['Wall paint, matt white', '12.5', 'l', '19.99', 21, null],
                ['Labour', '32', 'h', '55.00', 21, null],
                ['Masking tape and covers', '1', 'set', '45.00', 21, null],
            ],
        ],
        [
            'client' => 'Example Dental Practice', 'title' => 'Plants for the waiting room', 'days_ago' => 20, 'discount' => null, 'link' => 'expired',
            'lines' => [
                ['Plants, 60 to 80 cm', '12', 'pcs', '38.50', 9, null],
                ['Planters, grey ceramic', '6', 'pcs', '74.95', 21, null],
                ['Delivery and planting', '4', 'h', '48.00', 21, '10%'],
            ],
        ],
        [
            'client' => 'Example Studio', 'title' => 'Website refresh', 'days_ago' => 9, 'discount' => '250.00', 'link' => null,
            'lines' => [
                ['Design of 6 pages', '24', 'h', '85.00', 21, null],
                ['Building and testing', '40', 'h', '80.00', 21, null],
                ['Hosting, first year', '12', 'months', '15.00', 21, '15.00'],
            ],
        ],
        [
            'client' => 'Example Architects', 'title' => 'Office cleaning in January', 'days_ago' => 1, 'discount' => null, 'link' => 'open',
            'lines' => [
                ['Office cleaning', '20', 'visits', '65.00', 21, null],
                ['Window cleaning, inside and out', '2', 'visits', '140.00', 21, null],
            ],
        ],
        [
            'client' => 'Example Café', 'title' => 'Coffee machine service', 'days_ago' => 5, 'discount' => null, 'link' => null,
            'lines' => [
                ['Yearly service', '1', 'pcs', '180.00', 21, null],
                ['Seals and filters', '3', 'pcs', '23.40', 21, '5.00'],
                ['Descaler', '2.5', 'l', '12.60', 21, null],
            ],
        ],
        // Left without lines, to show a quote that is just started.
        ['client' => 'Example Office Services', 'title' => 'Printer lease', 'days_ago' => 0, 'discount' => null, 'link' => null, 'lines' => []],
    ];

    public function handle(): int
    {
        $existing = Quote::where('is_simulated', true);

        if ($existing->exists() && ! $this->option('replace')) {
            $this->info('Demo quotes already exist. Use --replace to create them again.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($existing) {
            $existing->delete();

            foreach (self::QUOTES as $data) {
                $this->create($data);
            }
        });

        $this->info(count(self::QUOTES).' demo quotes created.');

        return self::SUCCESS;
    }

    private function create(array $data): void
    {
        $created = now()->subDays($data['days_ago'])->setTime(9, 30);

        $quote = new Quote(['client_name' => $data['client'], 'title' => $data['title']]);
        $quote->forceFill(['is_simulated' => true, 'created_at' => $created, 'updated_at' => $created]);
        $quote->discount = $data['discount'] ? Discount::parse($data['discount']) : null;
        $quote->save();

        foreach ($data['lines'] as [$description, $quantity, $unit, $price, $vat, $discount]) {
            $quote->items()->create([
                'description' => $description,
                'unit' => $unit,
                'quantity_milli' => (int) bcmul($quantity, '1000'),
                'unit_price_cents' => (int) bcmul($price, '100'),
                'vat_rate_bps' => $vat * 100,
                'discount' => $discount ? Discount::parse($discount) : null,
            ]);
        }

        if ($data['link']) {
            $quote->createLink();
        }
        if ($data['link'] === 'expired') {
            $quote->forceFill(['link_expires_at' => now()->subDays(6)])->save();
        }
    }
}
