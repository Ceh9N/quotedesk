<?php

namespace Tests\Feature;

use App\Models\Quote;
use App\Quotes\VatRounding;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuoteTest extends TestCase
{
    use RefreshDatabase;

    private const LINE = [
        'description' => 'Wall paint',
        'quantity' => '2.5',
        'unit' => 'l',
        'unit_price' => '19.99',
        'vat_rate_bps' => '2100',
    ];

    private function quote(): Quote
    {
        return Quote::create(['client_name' => 'Example Studio', 'title' => 'Office repaint']);
    }

    public function test_home_leads_to_an_empty_list(): void
    {
        $this->get('/')->assertRedirect('/quotes');
        $this->get('/quotes')->assertOk()->assertSee('No quotes yet.');
    }

    public function test_creates_a_quote_and_shows_exact_totals(): void
    {
        $this->get('/quotes/create')->assertOk();
        $this->post('/quotes', ['client_name' => ' Example Studio ', 'title' => 'Office repaint'])->assertRedirect();

        $quote = Quote::sole();
        $this->assertSame('Example Studio', $quote->client_name);
        $this->get("/quotes/{$quote->id}")->assertOk()->assertSee('This quote has no lines yet.');

        $this->post("/quotes/{$quote->id}/items", self::LINE)->assertRedirect("/quotes/{$quote->id}");
        $this->post("/quotes/{$quote->id}/items", [...self::LINE, 'description' => 'Labour', 'quantity' => '40', 'unit' => 'h', 'unit_price' => '55'])->assertRedirect();
        $this->post("/quotes/{$quote->id}/items", [...self::LINE, 'description' => 'Plants', 'quantity' => '1', 'unit_price' => '50.00', 'vat_rate_bps' => '900'])->assertRedirect();

        // 49.98 + 2200.00 + 50.00, VAT 472.50 (21% of 2249.98 is 472.4958) + 4.50
        $this->get("/quotes/{$quote->id}")->assertOk()->assertSeeInOrder([
            '2.5 l', '49.98', '2,200.00',
            'EUR 2,299.98',
            'VAT 21% on 2,249.98', 'EUR 472.50',
            'VAT 9% on 50.00', 'EUR 4.50',
            'EUR 2,776.98',
        ]);
        $this->get('/quotes')->assertSeeInOrder([$quote->number(), 'Example Studio', 'EUR 2,776.98']);
    }

    public function test_edits_a_quote(): void
    {
        $quote = $this->quote();

        $this->get("/quotes/{$quote->id}/edit")->assertOk()->assertSee('Office repaint');
        $this->put("/quotes/{$quote->id}", ['client_name' => 'Example Studio', 'title' => 'Hall'])->assertRedirect("/quotes/{$quote->id}");

        $this->assertSame('Hall', $quote->fresh()->title);
    }

    public function test_edits_and_removes_a_line(): void
    {
        $quote = $this->quote();
        $this->post("/quotes/{$quote->id}/items", self::LINE);
        $item = $quote->items()->sole();
        $url = "/quotes/{$quote->id}/items/{$item->id}";

        $this->get("{$url}/edit")->assertOk()->assertSee('value="2.5"', false)->assertSee('value="19.99"', false);
        $this->put($url, [...self::LINE, 'quantity' => '0.125'])->assertRedirect("/quotes/{$quote->id}");
        $this->assertSame(125, $item->fresh()->quantity_milli);

        $this->delete($url)->assertRedirect("/quotes/{$quote->id}");
        $this->assertSame(0, $quote->items()->count());
    }

    public function test_a_line_is_reachable_only_through_its_own_quote(): void
    {
        $owner = $this->quote();
        $other = $this->quote();
        $this->post("/quotes/{$owner->id}/items", self::LINE);
        $item = $owner->items()->sole();
        $url = "/quotes/{$other->id}/items/{$item->id}";

        $this->get("{$url}/edit")->assertNotFound();
        $this->put($url, [...self::LINE, 'quantity' => '9'])->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->assertSame(2500, $item->fresh()->quantity_milli);
    }

    #[DataProvider('invalidLines')]
    public function test_refuses_an_invalid_line(string $field, mixed $value): void
    {
        $quote = $this->quote();

        // Following the redirect also proves the page can show the refused input.
        $this->from("/quotes/{$quote->id}")->followingRedirects()
            ->post("/quotes/{$quote->id}/items", [...self::LINE, $field => $value])
            ->assertOk()
            ->assertSee("id=\"{$field}-error\"", false);

        $this->assertSame(0, $quote->items()->count());
    }

    public static function invalidLines(): array
    {
        return [
            'no description' => ['description', ''],
            'long description' => ['description', str_repeat('a', 201)],
            'NUL byte' => ['description', "a\0b"],
            'broken UTF-8' => ['description', "a\xFFb"],
            'array' => ['description', ['a']],
            'zero quantity' => ['quantity', '0'],
            'negative quantity' => ['quantity', '-1'],
            'four decimals' => ['quantity', '1.0001'],
            'too many' => ['quantity', '1000000'],
            'comma' => ['unit_price', '1,250'],
            'half a cent' => ['unit_price', '0.005'],
            'too expensive' => ['unit_price', '1000000'],
            'price as array' => ['unit_price', ['1']],
            'unknown rate' => ['vat_rate_bps', '2000'],
            'rate as array' => ['vat_rate_bps', ['2100']],
        ];
    }

    public function test_accepts_the_limits_and_a_free_line(): void
    {
        $quote = $this->quote();

        $this->post("/quotes/{$quote->id}/items", [...self::LINE, 'quantity' => '999999.999', 'unit_price' => '999999.99'])->assertSessionHasNoErrors();
        $this->post("/quotes/{$quote->id}/items", [...self::LINE, 'quantity' => '0.001', 'unit_price' => '0'])->assertSessionHasNoErrors();

        $this->assertSame(2, $quote->items()->count());
    }

    #[DataProvider('invalidRows')]
    public function test_the_database_refuses_what_the_form_refuses(array $row): void
    {
        $this->expectException(QueryException::class);

        $this->quote()->items()->create([
            'description' => 'Paint', 'unit' => 'l', 'quantity_milli' => 1000, 'unit_price_cents' => 100, 'vat_rate_bps' => 2100,
            ...$row,
        ]);
    }

    public static function invalidRows(): array
    {
        return [
            'zero quantity' => [['quantity_milli' => 0]],
            'negative price' => [['unit_price_cents' => -1]],
            'VAT over 100%' => [['vat_rate_bps' => 10_001]],
        ];
    }

    public function test_configuration_changes_do_not_touch_existing_quotes(): void
    {
        $old = $this->quote();
        foreach (range(1, 3) as $ignored) {
            $this->post("/quotes/{$old->id}/items", [...self::LINE, 'quantity' => '1', 'unit_price' => '0.03']);
        }

        config(['quotedesk.vat_rounding' => 'per_line', 'quotedesk.currency' => 'USD', 'quotedesk.vat_rates' => '20']);

        $this->assertSame(2, $old->fresh()->totals()->vatCents);
        $this->assertSame('EUR', $old->fresh()->currency);
        $this->assertSame(VatRounding::PerLine, $this->quote()->vat_rounding);

        // The old rate can be kept on its own line but not used on a new one.
        $item = $old->items()->first();
        $this->put("/quotes/{$old->id}/items/{$item->id}", [...self::LINE, 'quantity' => '5'])->assertSessionHasNoErrors();
        $this->post("/quotes/{$old->id}/items", self::LINE)->assertSessionHasErrors('vat_rate_bps');
    }

    public function test_an_unusable_configuration_fails_loudly(): void
    {
        config(['quotedesk.vat_rounding' => 'per_quote']);

        $this->expectException(InvalidArgumentException::class);

        $this->quote();
    }

    public function test_text_is_escaped(): void
    {
        $quote = Quote::create(['client_name' => '<script>alert(1)</script>', 'title' => 'x']);

        $this->get("/quotes/{$quote->id}")->assertDontSee('<script>', false);
    }

    public function test_unknown_quotes_are_not_found(): void
    {
        $this->get('/quotes/999999')->assertNotFound();
        $this->get('/quotes/99999999999999999999999')->assertNotFound();
        $this->get('/quotes/abc')->assertNotFound();
    }

    public function test_older_quotes_move_to_the_next_page(): void
    {
        $first = $this->quote();
        foreach (range(1, 25) as $ignored) {
            $this->quote();
        }

        $this->get('/quotes')->assertDontSee($first->number())->assertSee('Older');
        $this->get('/quotes?page=2')->assertSee($first->number())->assertSee('Newer');
    }

    public function test_health_checks_answer(): void
    {
        $this->get('/up')->assertOk();
        $this->get('/ready')->assertOk();
    }
}
