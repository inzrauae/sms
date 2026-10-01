<?php

namespace App\Services;

/**
 * The public site's copy and structured data, kept in one place.
 *
 * Every FAQ answer is written once here and read by the page (visible
 * markup), the FAQPage JSON-LD and llms.txt, so what a search engine or an
 * answer engine reads can never disagree with what a visitor sees. Numbers
 * come from Settings::portal(), never from literals.
 */
class SiteContent
{
    /** "Rs 990" for whole rupees, "Rs 0.99" otherwise. */
    public static function rs(float $amount): string
    {
        $amount = round($amount, 2);

        return 'Rs '.number_format($amount, floor($amount) == $amount ? 0 : 2);
    }

    /**
     * Most characters that fit in $segments segments. GSM-7 holds 160 in a
     * single segment and 153 per segment once it spans several; Unicode
     * (Sinhala, Tamil, emoji) holds 70 and 67. Read from the same table
     * billing uses, so the published numbers cannot drift from the charge.
     */
    public static function capacity(int $segments, bool $unicode): int
    {
        ['single' => $single, 'multi' => $multi] = Sms::LIMITS[$unicode ? 'unicode' : 'gsm'];

        return match (true) {
            $segments <= 0 => 0,
            $segments === 1 => $single,
            default => $multi * $segments,
        };
    }

    /** Segments a message of $length characters needs. */
    public static function segments(int $length, bool $unicode): int
    {
        $segments = 1;
        while ($length > self::capacity($segments, $unicode)) {
            $segments++;
        }

        return $segments;
    }

    /** @return list<array{q: string, a: string, more?: array{0: string, 1: string}}> */
    public static function homeFaqs(array $p): array
    {
        $rate = self::rs($p['rate']);

        return [
            [
                'q' => 'What is bulk SMS?',
                'a' => "Bulk SMS is sending the same text message to many phone numbers at once through a web dashboard or an API, instead of typing each one on a phone. Businesses use it for OTP codes, order and delivery updates, appointment reminders and promotions. With {$p['brand']} you paste or import numbers, or call the API, and each recipient is billed one credit per SMS segment.",
            ],
            [
                'q' => 'How much does bulk SMS cost in Sri Lanka?',
                'a' => "{$p['brand']} charges a flat {$rate} per SMS segment. A message of up to 160 characters is one segment, so 1,000 messages cost ".self::rs($p['rate'] * 1000).' and 100,000 cost '.self::rs($p['rate'] * 100000).'. There are no monthly fees, plans or volume tiers, and the rate is the same on Dialog, Mobitel, Hutch and Airtel.',
                'more' => ['/pricing', 'See full pricing'],
            ],
            [
                'q' => 'Which is the cheapest SMS API in Sri Lanka?',
                'a' => "Compare providers on the total cost of a delivered SMS: the rate per segment, monthly fees or minimums, whether credits expire, sender-name fees, and how Sinhala and Tamil messages are billed. {$p['brand']} charges a flat {$rate} per segment with no monthly fee and no credit expiry, plus a one-time ".self::rs($p['sender_fee']).' sender-name registration fee that is refunded if the name is rejected. It shows the exact cost before every send, so you can check it against any other rate card.',
                'more' => ['/pricing#compare', 'How to compare SMS prices'],
            ],
            [
                'q' => 'Is there a bulk SMS API for Sri Lanka?',
                'a' => "Yes. {$p['brand']} provides a REST API for Sri Lanka with Bearer token authentication and JSON requests and responses. You can send to one number or a comma-separated list, message a saved contact group, cost a message before sending it, and check delivery status by message ID. The limit is {$p['api_rate_limit']} requests a minute per token.",
                'more' => ['/docs', 'API reference'],
            ],
            [
                'q' => 'Do you support Sinhala and Tamil bulk SMS?',
                'a' => 'Yes. Unicode messages such as Sinhala or Tamil fit 70 characters in a single segment and 67 in each segment after that, instead of the 160 a Latin (GSM-7) message gets. The composer shows the segment count and cost as you type.',
            ],
            [
                'q' => 'How many free credits do I get when I sign up?',
                'a' => "{$p['bonus']} free credits are added automatically when you create an account, enough to send a real test message to your own phone and see the delivery receipt come back. No card is needed.",
            ],
            [
                'q' => 'Which networks can I send bulk SMS to?',
                'a' => 'All four Sri Lankan mobile networks, Dialog, Mobitel, Hutch and Airtel, at the same flat rate. Numbers can be entered as 0712345678 or 94712345678, and duplicates are removed so you are never billed twice for the same number in one send.',
            ],
            [
                'q' => 'Can messages show my brand name as the sender?',
                'a' => 'Yes. Register an alphanumeric sender name of up to 11 characters, such as your company name. It must be approved before you can send under it, and the '.self::rs($p['sender_fee']).' registration fee is refunded if it is rejected.',
            ],
        ];
    }

    /** @return list<array{q: string, a: string}> */
    public static function pricingFaqs(array $p): array
    {
        $rate = self::rs($p['rate']);

        return [
            [
                'q' => "How much does {$p['brand']} charge per SMS?",
                'a' => "{$rate} per SMS segment, flat. A message of up to 160 characters is one segment, so it costs {$rate} per recipient. The rate is the same on Dialog, Mobitel, Hutch and Airtel and does not change with volume.",
            ],
            [
                'q' => 'Are there monthly fees or a minimum spend?',
                'a' => 'No. There is no monthly fee, setup fee, plan or volume tier. You buy credits when you need them and pay only for the segments you send. The smallest credit top-up you can request is 100 credits ('.self::rs(100 * $p['rate']).').',
            ],
            [
                'q' => 'Do credits expire?',
                'a' => 'No. Credits stay on your account until you use them, and credits from a failed send are returned automatically.',
            ],
            [
                'q' => 'How is a Sinhala or Tamil SMS priced?',
                'a' => "Per segment, like any other message, but a Unicode segment holds only 70 characters (67 once a message spans several segments) against 160 (153) for Latin text. A 100-character Sinhala message is 2 segments, so it costs 2 x {$rate} = ".self::rs(2 * $p['rate']).' per recipient.',
            ],
            [
                'q' => 'What else can raise the cost of a bulk SMS campaign?',
                'a' => 'Three things: long messages that spill into extra segments, emoji or non-Latin characters that switch a whole message to Unicode, and the one-time '.self::rs($p['sender_fee']).' sender-name registration fee. The composer and the estimate endpoint show the segment count and cost before anything is sent.',
            ],
            [
                'q' => 'Is '.$p['brand'].' the cheapest SMS API in Sri Lanka?',
                'a' => "Prices change, so check the current rate card of any provider you are comparing rather than relying on a claim. To compare fairly, use the total cost per delivered segment, including monthly fees, minimum spend, credit expiry, sender-name fees and Unicode billing. {$p['brand']} publishes its full price on this page: {$rate} per segment, no monthly fee, no expiry.",
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function faqSchema(array $faqs): array
    {
        return [[
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $f) => [
                '@type' => 'Question',
                'name' => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
            ], $faqs),
        ]];
    }

    /**
     * Entities every public page refers back to, identified by @id so pages
     * can point at them instead of redeclaring them.
     *
     * @return list<array<string, mixed>>
     */
    public static function entities(array $p): array
    {
        $home = url('/');
        $country = ['@type' => 'Country', 'name' => 'Sri Lanka'];

        return [
            [
                '@type' => 'Organization',
                '@id' => $home.'#organization',
                'name' => $p['brand'],
                'url' => $home,
                'email' => $p['email'],
                'areaServed' => $country,
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer support',
                    'email' => $p['email'],
                    'areaServed' => 'LK',
                ],
                'knowsAbout' => ['Bulk SMS', 'SMS API', 'SMS gateway', 'OTP delivery', 'Sinhala SMS', 'Tamil SMS'],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $home.'#website',
                'name' => $p['brand'],
                'url' => $home,
                'inLanguage' => 'en',
                'publisher' => ['@id' => $home.'#organization'],
            ],
            [
                '@type' => 'Service',
                '@id' => $home.'#service',
                'name' => 'Bulk SMS service and SMS API in Sri Lanka',
                'serviceType' => 'Bulk SMS',
                'description' => 'Bulk SMS, OTP and campaign messaging to Dialog, Mobitel, Hutch and Airtel, sold pay-as-you-go at a flat '.self::rs($p['rate']).' per SMS segment, with a REST API and per-recipient delivery receipts.',
                'provider' => ['@id' => $home.'#organization'],
                'areaServed' => $country,
                'offers' => [
                    '@type' => 'Offer',
                    'url' => url('/pricing'),
                    'price' => number_format($p['rate'], 2, '.', ''),
                    'priceCurrency' => $p['currency'],
                    'priceSpecification' => [
                        '@type' => 'UnitPriceSpecification',
                        'price' => number_format($p['rate'], 2, '.', ''),
                        'priceCurrency' => $p['currency'],
                        'unitText' => 'SMS segment',
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  list<array{0: string, 1: string}>  $trail  [name, url] pairs after Home
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $trail): array
    {
        $items = [['Home', url('/')], ...$trail];

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item[0],
                'item' => $item[1],
            ], $items, array_keys($items)),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return array<string, mixed>
     */
    public static function graph(array $nodes): array
    {
        return ['@context' => 'https://schema.org', '@graph' => $nodes];
    }

    /** @return array<string, mixed> */
    public static function homeSchema(array $p, array $faqs): array
    {
        return self::graph([
            ...self::entities($p),
            [
                '@type' => 'WebPage',
                '@id' => url('/').'#webpage',
                'url' => url('/'),
                'name' => 'Bulk SMS Sri Lanka: cheap SMS API and OTP delivery',
                'description' => 'Bulk SMS in Sri Lanka from '.self::rs($p['rate']).' per message, with a REST API, OTP delivery and delivery receipts for Dialog, Mobitel, Hutch and Airtel.',
                'inLanguage' => 'en',
                'isPartOf' => ['@id' => url('/').'#website'],
                'about' => ['@id' => url('/').'#service'],
            ],
            ...self::faqSchema($faqs),
        ]);
    }

    /** @return array<string, mixed> */
    public static function docsSchema(array $p): array
    {
        return self::graph([
            ...self::entities($p),
            [
                '@type' => 'TechArticle',
                '@id' => url('/docs').'#article',
                'headline' => 'Bulk SMS API reference for Sri Lanka',
                'url' => url('/docs'),
                'about' => ['@id' => url('/').'#service'],
                'inLanguage' => 'en',
                'isPartOf' => ['@id' => url('/').'#website'],
                'author' => ['@id' => url('/').'#organization'],
                'publisher' => ['@id' => url('/').'#organization'],
                'breadcrumb' => ['@id' => url('/docs').'#breadcrumb'],
            ],
            ['@id' => url('/docs').'#breadcrumb'] + self::breadcrumbs([['API reference', url('/docs')]]),
            [
                '@type' => 'HowTo',
                'name' => "Send a bulk SMS in Sri Lanka with the {$p['brand']} API",
                'step' => [
                    ['@type' => 'HowToStep', 'name' => 'Generate a token', 'text' => 'Generate an API token in the dashboard under API tokens.'],
                    ['@type' => 'HowToStep', 'name' => 'Send the request', 'text' => 'POST to /api/v3/sms/send with a Bearer token, a recipient or comma-separated list of recipients, an approved sender_id and a message.'],
                    ['@type' => 'HowToStep', 'name' => 'Read the result', 'text' => 'The response returns the message uid, segment count, credits charged and queued status. A delivery receipt follows once the network confirms.'],
                ],
            ],
        ]);
    }
    /** @return array<string, mixed> */
    public static function pricingSchema(array $p, array $faqs): array
    {
        return self::graph([
            ...self::entities($p),
            [
                '@type' => 'WebPage',
                '@id' => url('/pricing').'#webpage',
                'url' => url('/pricing'),
                'name' => 'Bulk SMS rates in Sri Lanka',
                'description' => 'Flat '.self::rs($p['rate']).' per SMS segment, no monthly fee and no credit expiry. Cost per 1,000 messages, Sinhala and Tamil pricing, and how to compare SMS API prices.',
                'inLanguage' => 'en',
                'isPartOf' => ['@id' => url('/').'#website'],
                'about' => ['@id' => url('/').'#service'],
                'breadcrumb' => ['@id' => url('/pricing').'#breadcrumb'],
            ],
            ['@id' => url('/pricing').'#breadcrumb'] + self::breadcrumbs([['Pricing', url('/pricing')]]),
            ...self::faqSchema($faqs),
        ]);
    }
}
