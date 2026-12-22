<?php

namespace Tests\Feature;

use App\Models\Quote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DemoQuotesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_quotes_marked_as_simulated(): void
    {
        $this->travelTo(Carbon::parse('2026-12-22 12:00:00'));

        $this->artisan('quotedesk:demo')->expectsOutput('6 demo quotes created.')->assertSuccessful();

        $this->assertSame(6, Quote::where('is_simulated', true)->count());
        $this->assertSame(0, Quote::where('is_simulated', false)->count());

        // 249.88 + 1,760.00 + 45.00 = 2,054.88, less 5% (102.74), plus 21% VAT (409.95).
        $bakery = Quote::firstWhere('client_name', 'Example Bakery');
        $this->assertSame(236209, $bakery->totals()->grossCents);
        $this->assertTrue($bakery->hasOpenLink());
        $this->assertSame('2026-12-19', $bakery->created_at->toDateString());

        $dental = Quote::firstWhere('client_name', 'Example Dental Practice');
        $this->assertNotNull($dental->link_token);
        $this->assertFalse($dental->hasOpenLink());

        $this->assertTrue(Quote::firstWhere('title', 'Printer lease')->items->isEmpty());
        $this->get('/quotes')->assertSee('Demo')->assertSee('EUR 2,362.09')->assertSee('Link expired');
    }

    public function test_every_demo_quote_opens(): void
    {
        $this->artisan('quotedesk:demo');

        foreach (Quote::all() as $quote) {
            $this->get("/quotes/{$quote->id}")->assertOk();
            if ($quote->items->isNotEmpty()) {
                $this->get("/quotes/{$quote->id}/pdf")->assertOk();
            }
            if ($quote->hasOpenLink()) {
                $this->get("/q/{$quote->link_token}")->assertOk()->assertDontSee('Demo');
            }
        }
    }

    public function test_a_second_run_changes_nothing(): void
    {
        $this->artisan('quotedesk:demo');
        $ids = Quote::pluck('id');

        $this->artisan('quotedesk:demo')->expectsOutputToContain('already exist')->assertSuccessful();

        $this->assertEquals($ids, Quote::pluck('id'));
    }

    public function test_replacing_keeps_real_quotes(): void
    {
        $real = Quote::create(['client_name' => 'Real client', 'title' => 'Real work']);
        $real->items()->create(['description' => 'Work', 'unit' => 'h', 'quantity_milli' => 1000, 'unit_price_cents' => 5000, 'vat_rate_bps' => 2100]);
        $this->artisan('quotedesk:demo');
        $old = Quote::where('is_simulated', true)->pluck('id');

        $this->artisan('quotedesk:demo', ['--replace' => true])->assertSuccessful();

        $this->assertSame(6, Quote::where('is_simulated', true)->count());
        $this->assertEmpty(Quote::whereIn('id', $old)->get());
        $this->assertSame(1, $real->items()->count());
        $this->assertFalse($real->fresh()->is_simulated);
        $this->get('/quotes')->assertSee('Real client');
    }
}
