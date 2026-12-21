<?php

namespace Tests\Feature;

use App\Models\Quote;
use App\Pdf\QuotePdf;
use App\Quotes\Discount;
use App\Quotes\QuoteSettings;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Smalot\PdfParser\Document;
use Smalot\PdfParser\Parser;
use Tests\TestCase;

class ClientLinkTest extends TestCase
{
    use RefreshDatabase;

    private function quote(string $title = 'Office repaint', int $lines = 1): Quote
    {
        $quote = Quote::create(['client_name' => 'Example Studio', 'title' => $title]);
        foreach (range(1, $lines) as $number) {
            $quote->items()->create([
                'description' => "Labour {$number}", 'unit' => 'h',
                'quantity_milli' => 2500, 'unit_price_cents' => 1999, 'vat_rate_bps' => 2100,
            ]);
        }

        return $quote;
    }

    private function open(Quote $quote): string
    {
        $this->post("/quotes/{$quote->id}/link")->assertRedirect("/quotes/{$quote->id}");

        return '/q/'.$quote->fresh()->link_token;
    }

    private function parse(string $pdf): Document
    {
        return (new Parser)->parseContent($pdf);
    }

    public function test_a_client_reads_the_quote_and_downloads_the_pdf(): void
    {
        $quote = $this->quote();
        $url = $this->open($quote);

        $this->get("/quotes/{$quote->id}")->assertSee($url)->assertSee('Turn off');
        $this->get($url)->assertOk()
            ->assertSeeInOrder(['Example Company', $quote->number(), 'Example Studio', 'Office repaint', '49.98', 'EUR 10.50', 'EUR 60.48', 'Download PDF'])
            ->assertDontSee('/quotes')
            ->assertCookieMissing(config('session.cookie'))
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get("{$url}/pdf")->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertDownload("{$quote->number()}.pdf");
    }

    public function test_an_expired_link_does_not_open(): void
    {
        $this->travelTo(Carbon::parse('2026-12-21 10:00:00'));
        $quote = $this->quote();
        $url = $this->open($quote);

        $this->travelTo(Carbon::parse('2027-01-04 09:59:59'));
        // Shown in Amsterdam time, one hour ahead of UTC in winter.
        $this->get($url)->assertOk()->assertSee('4 January 2027, 11:00 CET');

        $this->travelTo(Carbon::parse('2027-01-04 10:00:00'));
        foreach ([$url, "{$url}/pdf"] as $address) {
            $this->get($address)->assertStatus(410)
                ->assertSee('This link has expired')
                ->assertDontSee('Example Studio')
                ->assertHeader('Cache-Control', 'no-store, private');
        }
        $this->get("/quotes/{$quote->id}")->assertSee('The last link has expired.')->assertDontSee($url);
    }

    public function test_a_new_link_replaces_the_old_one_and_turning_off_removes_it(): void
    {
        $quote = $this->quote();
        $first = $this->open($quote);
        $second = $this->open($quote);

        $this->assertNotSame($first, $second);
        $this->get($first)->assertNotFound();
        $this->get($second)->assertOk();

        $this->delete("/quotes/{$quote->id}/link")->assertRedirect("/quotes/{$quote->id}");
        $this->get($second)->assertNotFound();
        $this->get("{$second}/pdf")->assertNotFound();
        $this->get("/quotes/{$quote->id}")->assertSee('There is no link yet.');
    }

    public function test_unknown_links_are_not_found(): void
    {
        $this->open($this->quote());

        $this->get('/q/'.str_repeat('a', 40))->assertNotFound();
        $this->get('/q/1')->assertNotFound();
        $this->get('/q/')->assertNotFound();
    }

    public function test_a_link_shows_only_its_own_quote(): void
    {
        $this->quote('Private kitchen');

        $this->get($this->open($this->quote()))->assertSee('Office repaint')->assertDontSee('Private kitchen');
    }

    public function test_the_database_refuses_a_link_without_an_end(): void
    {
        $quote = $this->quote();

        $this->expectException(QueryException::class);

        DB::table('quotes')->where('id', $quote->id)->update(['link_token' => str_repeat('a', 40)]);
    }

    #[DataProvider('unusableSettings')]
    public function test_unusable_settings_fail_loudly(string $key, mixed $value): void
    {
        config([$key => $value]);
        $this->expectException(InvalidArgumentException::class);

        QuoteSettings::linkDays();
        QuoteSettings::timezone();
    }

    public static function unusableSettings(): array
    {
        return [
            'no days' => ['quotedesk.link_days', '0'],
            'days in words' => ['quotedesk.link_days', 'two weeks'],
            'time zone' => ['quotedesk.timezone', 'Mars/Base'],
        ];
    }

    public function test_the_pdf_holds_the_same_figures_as_the_page(): void
    {
        config(['quotedesk.company_details' => 'Example Street 1, Utrecht']);
        $quote = $this->quote('Фарбування стін, façade €');
        $quote->update(['discount' => Discount::parse('10%')]);

        $response = $this->get("/quotes/{$quote->id}/pdf")->assertOk()->assertDownload("{$quote->number()}.pdf");
        $text = $this->parse($response->getContent())->getText();

        foreach (['Example Company', 'Example Street 1, Utrecht', $quote->number(), 'Example Studio', 'Фарбування стін, façade €', 'Labour 1', '2.5 h', '−EUR 5.00', 'EUR 44.98', 'VAT 21% on 44.98', 'EUR 9.45', 'EUR 54.43', 'Page 1 of 1'] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
    }

    public function test_a_long_pdf_repeats_the_header_and_numbers_its_pages(): void
    {
        $pages = $this->parse(QuotePdf::render($this->quote(lines: 60)))->getPages();

        $this->assertGreaterThan(1, count($pages));
        foreach ($pages as $index => $page) {
            $this->assertStringContainsString('Page '.($index + 1).' of '.count($pages), $page->getText());
        }
        $this->assertStringContainsString('Unit price', $pages[1]->getText());
        $this->assertStringContainsString('Total with VAT', end($pages)->getText());
    }

    public function test_the_pdf_treats_markup_as_text(): void
    {
        $quote = $this->quote('<img src="file:///etc/passwd"><b>x</b>');

        $this->assertStringContainsString('<b>x</b>', $this->parse(QuotePdf::render($quote))->getText());
    }
}
