<?php

namespace App\Http\Controllers;

use App\Services\Settings;
use App\Services\SiteContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class SystemController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json(['status' => 'success', 'uptime' => microtime(true) - LARAVEL_START]);
    }

    // Every deployment of this white-label portal runs under its own domain
    // and branding, so these are generated per-request rather than shipped
    // as static files under public/.
    public function robots(): Response
    {
        $disallow = ['/dashboard', '/console', '/app/', '/admin/', '/auth/', '/api/', '/config', '/healthz'];

        $lines = array_merge(
            ['User-agent: *', 'Allow: /'],
            array_map(fn (string $path) => "Disallow: {$path}", $disallow),
            ['', 'Sitemap: '.url('/sitemap.xml')]
        );

        return response(implode("\n", $lines))->header('Content-Type', 'text/plain');
    }

    public function sitemap(): Response
    {
        // lastmod is when the page's template last changed on this deployment.
        $modified = fn (string $view) => date('c', filemtime(resource_path("views/{$view}.blade.php")));

        $pages = [
            ['loc' => url('/'), 'lastmod' => $modified('site/home'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => url('/pricing'), 'lastmod' => $modified('site/pricing'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => url('/docs'), 'lastmod' => $modified('site/docs'), 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['loc' => url('/register'), 'lastmod' => $modified('auth/login'), 'changefreq' => 'monthly', 'priority' => '0.6'],
        ];

        return response(view('sitemap', ['pages' => $pages])->render())
            ->header('Content-Type', 'application/xml');
    }

    // llms.txt — a plain-language brief for AI answer engines (ChatGPT,
    // Perplexity, Claude, Gemini) so they can cite this portal accurately.
    // Built from Settings::portal() and the same FAQ copy the pages render,
    // so it never drifts from what the site itself says.
    public function llmsTxt(): Response
    {
        $p = Settings::portal();
        $rate = SiteContent::rs($p['rate']);
        $per1k = SiteContent::rs($p['rate'] * 1000);
        $per100k = SiteContent::rs($p['rate'] * 100000);
        $fee = SiteContent::rs($p['sender_fee']);
        $base = url('/');

        $qa = collect([...SiteContent::homeFaqs($p), ...SiteContent::pricingFaqs($p)])
            ->unique('q')
            ->map(fn (array $f) => "Q: {$f['q']}\nA: {$f['a']}")
            ->implode("\n\n");

        $body = <<<TEXT
# {$p['brand']}: bulk SMS Sri Lanka

> {$p['brand']} is a bulk SMS service and SMS API for Sri Lanka. It sends marketing campaigns, OTPs and alerts to Dialog, Mobitel, Hutch and Airtel over the Text.lk gateway at a flat {$rate} per SMS segment, with no monthly fee, no plans, no volume tiers and no credit expiry.

## Key facts
- Price: {$rate} per SMS segment ({$p['currency']}), flat, pay-as-you-go. 1,000 single-segment messages cost {$per1k}; 100,000 cost {$per100k}.
- Fees: no monthly fee, no setup fee, no minimum spend, credits never expire. Sender name registration is a one-time {$fee} fee, refunded if the name is rejected.
- Free credits: {$p['bonus']} credits added automatically on sign-up, no card needed.
- Networks: Dialog, Mobitel, Hutch and Airtel, all four Sri Lankan mobile networks, at the same rate.
- Encoding: GSM-7 (Latin text) fits 160 characters in a single segment and 153 per segment once a message spans several. Unicode (Sinhala, Tamil, emoji) fits 70 and 67.
- Delivery receipts are tracked per recipient and can be exported to CSV. Credits for a send the gateway rejects are returned automatically.
- Sender names are alphanumeric, up to 11 characters, and must be approved before use.
- Scheduled sends reserve credits at schedule time, so a queued campaign cannot fail for lack of balance.
- API: REST, Bearer token, JSON in and out, {$p['api_rate_limit']} requests a minute per token.
- Support: {$p['email']}

## Pages
- [Bulk SMS Sri Lanka]({$base}/): what the service is, features, sample API call and FAQ.
- [Bulk SMS pricing]({$base}/pricing): full rate card, cost by volume, Sinhala and Tamil billing, and how to compare SMS API prices.
- [SMS API reference]({$base}/docs): endpoints, parameters and example requests.
- [Create an account]({$base}/register): {$p['bonus']} free credits on sign-up.

## Questions and answers
{$qa}

## API
- Base URL: {$base}/api/v3
- Authentication: Bearer token, generated in the customer dashboard under API tokens.
- POST /api/v3/sms/send: send to one number or a comma-separated list.
- POST /api/v3/sms/estimate: cost a message without sending it.
- POST /api/v3/sms/campaign: send to a saved contact group.
- GET /api/v3/sms/{uid}: look up one message by ID.
- GET /api/v3/sms: list messages, filterable by date, type and direction.
- GET /api/v3/balance: remaining credits.
- GET /api/v3/contacts: list contact groups.
- Full reference: {$base}/docs
TEXT;

        return response($body)->header('Content-Type', 'text/plain; charset=utf-8');
    }
    public function config(): JsonResponse
    {
        $all = Settings::all();

        return response()->json([
            'status' => 'success',
            'data' => [
                'brand_name' => $all['brand_name'] ?? config('portal.brand_name'),
                'default_rate' => (float) ($all['default_rate'] ?? config('portal.default_rate')),
                'signup_bonus' => (int) ($all['signup_bonus'] ?? config('portal.signup_bonus')),
                'support_email' => $all['support_email'] ?? config('portal.support_email'),
                'currency' => $all['currency'] ?? config('portal.currency'),
                'sender_id_fee' => (float) ($all['sender_id_fee'] ?? config('portal.sender_id_fee')),
                'paypal_usd_rate' => (float) ($all['paypal_usd_rate'] ?? config('portal.paypal_usd_rate')),
            ],
        ]);
    }
}
