<?php

namespace Tests\Feature;

use App\Models\Quote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/** Behaviour that the design relies on: messages, empty pages and error pages. */
class DesignTest extends TestCase
{
    use RefreshDatabase;

    private function quote(): Quote
    {
        return Quote::create(['client_name' => 'Example Studio', 'title' => 'Office repaint']);
    }

    public function test_refused_input_is_listed_at_the_top_with_links_to_the_fields(): void
    {
        $quote = $this->quote();

        $this->from("/quotes/{$quote->id}")->followingRedirects()
            ->post("/quotes/{$quote->id}/items", ['description' => '', 'quantity' => 'x', 'unit' => 'h', 'unit_price' => '5', 'vat_rate_bps' => '2100'])
            ->assertSee('<title>Error: ', false)
            ->assertSeeInOrder(['Nothing was saved', 'href="#description"', 'href="#quantity"', 'id="description"', 'id="quantity"'], false)
            ->assertDontSee('href="#unit"', false);
    }

    public function test_hints_and_errors_are_both_announced_with_the_field(): void
    {
        $quote = $this->quote();
        $url = "/quotes/{$quote->id}";

        $this->get($url)->assertSee('aria-describedby="unit_price-hint"', false)->assertDontSee('role="alert"', false);
        $this->from($url)->followingRedirects()->post("{$url}/items", [])
            ->assertSee('aria-describedby="unit_price-hint unit_price-error"', false);
    }

    public function test_a_quote_without_lines_offers_nothing_to_send(): void
    {
        $quote = $this->quote();

        $this->get("/quotes/{$quote->id}")->assertSee('Add the first one below')
            ->assertDontSee('Download PDF')->assertDontSee('Create link')->assertDontSee('Total with VAT');
    }

    public function test_the_list_shows_the_state_of_each_link(): void
    {
        $this->travelTo('2026-12-21 10:00:00');
        $quote = $this->quote();
        $this->get('/quotes')->assertSee('No link');

        $quote->createLink();
        $this->get('/quotes')->assertSee('Open until 4 Jan 2027');

        $this->travelTo('2027-01-04 10:00:00');
        $this->get('/quotes')->assertSee('Link expired');
    }

    public function test_a_missing_page_leads_back_but_not_for_clients(): void
    {
        $this->get('/quotes/999999')->assertNotFound()->assertSee('Page not found')->assertSee('href="/quotes"', false);

        foreach (['/q', '/q/1', '/q/'.str_repeat('a', 40)] as $address) {
            $this->get($address)->assertNotFound()->assertSee('This link does not work')->assertDontSee('/quotes');
        }
    }

    public function test_a_failure_shows_a_plain_page_without_details(): void
    {
        config(['app.debug' => false, 'logging.default' => 'null']);
        Route::get('/broken', fn () => throw new RuntimeException('secret detail'));

        $this->get('/broken')->assertInternalServerError()
            ->assertSee('Something went wrong')->assertDontSee('secret detail');
    }

    public function test_an_outdated_form_says_that_nothing_was_saved(): void
    {
        Route::get('/outdated', fn () => abort(419));

        $this->get('/outdated')->assertStatus(419)->assertSee('Nothing was saved');
    }
}
