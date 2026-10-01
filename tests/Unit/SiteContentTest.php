<?php

namespace Tests\Unit;

use App\Services\Sms;
use App\Services\SiteContent;
use PHPUnit\Framework\TestCase;

class SiteContentTest extends TestCase
{
    public function test_rs_drops_decimals_for_whole_rupees_only(): void
    {
        $this->assertSame('Rs 0.99', SiteContent::rs(0.99));
        $this->assertSame('Rs 990', SiteContent::rs(0.99 * 1000)); // 990.0000000000001 in floating point
        $this->assertSame('Rs 99,000', SiteContent::rs(0.99 * 100000));
        $this->assertSame('Rs 1.10', SiteContent::rs(1.1));
        $this->assertSame('Rs 0', SiteContent::rs(0));
    }

    public function test_capacity_matches_the_published_pricing_table(): void
    {
        $this->assertSame([160, 306, 459, 612], array_map(fn ($n) => SiteContent::capacity($n, false), [1, 2, 3, 4]));
        $this->assertSame([70, 134, 201, 268], array_map(fn ($n) => SiteContent::capacity($n, true), [1, 2, 3, 4]));
        $this->assertSame(0, SiteContent::capacity(0, false));
    }

    public function test_published_segment_counts_agree_with_what_billing_charges(): void
    {
        // The pricing page and FAQ quote these numbers; billing uses Sms::analyse.
        // Any length where the two disagree would mean the site misquotes a price.
        foreach ([false => 'a', true => 'ක'] as $unicode => $char) {
            $unicode = (bool) $unicode;
            foreach (range(1, 700) as $length) {
                $billed = Sms::analyse(str_repeat($char, $length))['segments'];
                $this->assertSame(
                    $billed,
                    SiteContent::segments($length, $unicode),
                    'length '.$length.($unicode ? ' (unicode)' : ' (gsm)')
                );
            }
        }
    }
}
