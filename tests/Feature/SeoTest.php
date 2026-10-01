<?php

namespace Tests\Feature;

use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<array<string, mixed>> every decoded application/ld+json block on the page */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(function (string $json) {
            $data = json_decode($json, true);
            $this->assertSame(JSON_ERROR_NONE, json_last_error(), 'JSON-LD must be valid JSON: '.json_last_error_msg());

            return $data;
        }, $m[1]);
    }

    /** @return array<string, array<string, mixed>> graph nodes keyed by @type */
    private function nodes(string $html): array
    {
        $nodes = [];
        foreach ($this->jsonLd($html) as $block) {
            foreach ($block['@graph'] as $node) {
                $nodes[$node['@type']] = $node;
            }
        }

        return $nodes;
    }

    public function test_home_targets_bulk_sms_as_the_primary_keyword(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match('#<title>(.*?)</title>#s', $html, $title);
        $this->assertStringStartsWith('Bulk SMS Sri Lanka', html_entity_decode($title[1]));

        preg_match('#name="description" content="(.*?)"#s', $html, $description);
        $this->assertStringContainsString('Bulk SMS in Sri Lanka', html_entity_decode($description[1]));
        $this->assertStringContainsString('cheap SMS API', html_entity_decode($description[1]));

        $this->assertSame(1, preg_match_all('#<h1[ >]#', $html), 'exactly one h1');
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*Bulk SMS in Sri Lanka#', $html);
        $this->assertStringContainsString('rel="canonical"', $html);
        $this->assertStringContainsString('max-snippet:-1', $html);
    }

    public function test_home_faq_markup_and_faq_schema_are_the_same_questions(): void
    {
        $html = $this->get('/')->getContent();

        preg_match_all('#<summary>(.*?)</summary>#s', $html, $visible);
        $visible = array_map(fn ($q) => html_entity_decode($q), $visible[1]);

        $schema = array_column($this->nodes($html)['FAQPage']['mainEntity'], 'name');

        $this->assertSame($visible, $schema);
        $this->assertContains('Which is the cheapest SMS API in Sri Lanka?', $schema);
        $this->assertContains('How much does bulk SMS cost in Sri Lanka?', $schema);
    }

    public function test_the_rate_an_admin_sets_reaches_every_public_surface(): void
    {
        Settings::set('default_rate', '1.50');
        Settings::set('signup_bonus', '25');

        $home = $this->get('/')->assertOk()->getContent();
        $pricing = $this->get('/pricing')->assertOk()->getContent();
        $llms = $this->get('/llms.txt')->assertOk()->getContent();

        foreach ([$home, $pricing, $llms] as $page) {
            $this->assertStringContainsString('Rs 1.50', $page);
            $this->assertStringNotContainsString('0.99', $page, 'a stale default rate is still on the page');
        }

        $this->assertStringContainsString('25 free credits', $home);
        $this->assertStringContainsString('Rs 1,500', $pricing); // 1,000 messages
        $this->assertSame('1.50', $this->nodes($home)['Service']['offers']['price']);
        $this->assertSame('1.50', $this->nodes($pricing)['Service']['offers']['priceSpecification']['price']);
    }

    public function test_pricing_page_states_the_costs_it_promises(): void
    {
        $html = $this->get('/pricing')->assertOk()->getContent();

        preg_match('#<title>(.*?)</title>#s', $html, $title);
        $this->assertStringStartsWith('Bulk SMS Rates Sri Lanka', html_entity_decode($title[1]));
        $this->assertSame(1, preg_match_all('#<h1[ >]#', $html));

        $this->assertStringContainsString('Rs 990', $html);    // 1,000 messages
        $this->assertStringContainsString('Rs 9,900', $html);  // 10,000 messages
        $this->assertStringContainsString('161–306', $html);   // GSM-7, 2 segments
        $this->assertStringContainsString('71–134', $html);    // Unicode, 2 segments
        $this->assertStringContainsString('id="compare"', $html);
        $this->assertStringContainsString('Is e-SMS the cheapest SMS API in Sri Lanka?', $html);

        $nodes = $this->nodes($html);
        $this->assertArrayHasKey('BreadcrumbList', $nodes);
        $this->assertArrayHasKey('FAQPage', $nodes);
    }

    public function test_pricing_page_does_not_claim_to_be_the_cheapest_as_fact(): void
    {
        $html = strtolower(strip_tags($this->get('/pricing')->getContent()));

        foreach (['the cheapest sms api in sri lanka.', 'cheapest in sri lanka', 'lowest price guaranteed', 'best price'] as $claim) {
            $this->assertStringNotContainsString($claim, $html);
        }
    }

    public function test_structured_data_survives_a_hostile_brand_name(): void
    {
        Settings::set('brand_name', 'Acme "Quotes" </script><b>SMS</b> & Co');

        $brand = 'Acme "Quotes" </script><b>SMS</b> & Co';

        foreach (['/', '/pricing', '/docs'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $nodes = $this->nodes($html);

            $this->assertSame($brand, $nodes['Organization']['name'], $path);
            $this->assertStringNotContainsString('</script><b>SMS', $html, "$path let the brand break out of a script tag");
        }
    }

    public function test_a_rebrand_in_the_admin_console_reaches_server_rendered_html(): void
    {
        // Crawlers that do not run JavaScript never see the /config brand swap,
        // so the HTML itself must already carry the new name everywhere.
        Settings::set('brand_name', 'Lanka Blast');
        Settings::set('support_email', 'help@lankablast.lk');

        foreach (['/', '/pricing', '/docs', '/register', '/login'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();

            $this->assertStringContainsString('content="Lanka Blast"', $html, "$path og:site_name");
            $this->assertMatchesRegularExpression('#<title>[^<]*Lanka Blast[^<]*</title>#', $html, "$path title");
            $this->assertStringNotContainsString('data-brand>e-SMS<', $html, "$path still renders the config brand");
            $this->assertStringNotContainsString('e-SMS', strip_tags($html), "$path still says e-SMS in visible text");
        }

        $this->assertStringContainsString('help@lankablast.lk', $this->get('/')->getContent());
    }

    public function test_every_page_defines_the_shared_entities_once_by_id(): void
    {
        foreach (['/', '/pricing', '/docs'] as $path) {
            $ids = [];
            foreach ($this->jsonLd($this->get($path)->getContent()) as $block) {
                foreach ($block['@graph'] as $node) {
                    if (isset($node['@id'])) {
                        $ids[] = $node['@id'];
                    }
                }
            }

            $this->assertSame($ids, array_values(array_unique($ids)), "$path repeats an @id");
            $this->assertContains(url('/').'#organization', $ids);
        }
    }

    public function test_sitemap_lists_indexable_pages_only(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        foreach (['/', '/pricing', '/docs', '/register'] as $path) {
            $this->assertStringContainsString('<loc>'.rtrim(url($path), '/').'</loc>', $xml);
        }
        $this->assertStringContainsString('<lastmod>', $xml);
        $this->assertStringNotContainsString('/login', $xml, 'a noindex page does not belong in the sitemap');
        $this->assertNotFalse(simplexml_load_string($xml), 'sitemap must be well-formed XML');
    }

    public function test_sign_in_is_noindex_but_register_is_indexable(): void
    {
        $this->get('/login')->assertOk()->assertSee('content="noindex, follow"', false);

        $register = $this->get('/register')->assertOk()->getContent();
        $this->assertStringContainsString('content="index, follow, max-snippet:-1', $register);
        $this->assertStringContainsString('Create a free bulk SMS account', $register);
    }

    public function test_llms_txt_leads_with_bulk_sms_and_links_every_marketing_page(): void
    {
        $body = $this->get('/llms.txt')->assertOk()->getContent();

        $this->assertStringStartsWith('# e-SMS: bulk SMS Sri Lanka', $body);
        $this->assertStringContainsString('Which is the cheapest SMS API in Sri Lanka?', $body);
        foreach (['/pricing', '/docs', '/register'] as $path) {
            $this->assertStringContainsString('('.url($path).')', $body);
        }
        $this->assertSame(1, substr_count($body, 'Q: How much does bulk SMS cost in Sri Lanka?'), 'no duplicated Q&A');
    }

    public function test_marketing_pages_stay_up_when_the_settings_table_is_unreadable(): void
    {
        // A crawler that hits a 500 on the home page drops it from the index.
        Schema::drop('settings');

        foreach (['/docs', '/register', '/login'] as $path) {
            $this->get($path)->assertOk();
        }

        // Pages that quote the price fall back to the configured default.
        foreach (['/', '/pricing', '/llms.txt'] as $path) {
            $this->get($path)->assertOk()->assertSee('Rs 0.99');
        }
    }

    public function test_og_image_referenced_by_the_pages_exists(): void
    {
        $html = $this->get('/')->getContent();
        preg_match('#property="og:image" content="([^"]+)"#', $html, $m);

        $this->assertStringEndsWith('/images/og-cover.png', $m[1]);
        $this->assertFileExists(public_path('images/og-cover.png'));
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('images/og-cover.png')), 0, 2));
    }
}
