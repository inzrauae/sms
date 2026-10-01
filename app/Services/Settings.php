<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Database\QueryException;

class Settings
{
    public static function get(string $key, ?string $fallback = null): ?string
    {
        $row = Setting::find($key);

        return $row ? $row->value : $fallback;
    }

    public static function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
    }

    /** @return array<string, string> */
    public static function all(): array
    {
        return Setting::pluck('value', 'key')->all();
    }

    /**
     * The facts the public site states about itself. The admin-console value
     * wins over the config default, so the marketing pages, their structured
     * data and llms.txt all move together when a reseller changes the rate.
     *
     * The marketing pages must stay up when the settings table cannot be read
     * (before the first migrate, or during a database outage), so a failed read
     * is reported and the config defaults are used instead of a 500.
     *
     * @return array{brand: string, rate: float, bonus: int, email: string, currency: string, sender_fee: float, usd_rate: float, api_rate_limit: int}
     */
    public static function portal(): array
    {
        try {
            $all = static::all();
        } catch (QueryException $e) {
            report($e);
            $all = [];
        }

        return [
            'brand' => (string) ($all['brand_name'] ?? config('portal.brand_name')),
            'rate' => (float) ($all['default_rate'] ?? config('portal.default_rate')),
            'bonus' => (int) ($all['signup_bonus'] ?? config('portal.signup_bonus')),
            'email' => (string) ($all['support_email'] ?? config('portal.support_email')),
            'currency' => (string) ($all['currency'] ?? config('portal.currency')),
            'sender_fee' => (float) ($all['sender_id_fee'] ?? config('portal.sender_id_fee')),
            'usd_rate' => (float) ($all['paypal_usd_rate'] ?? config('portal.paypal_usd_rate')),
            'api_rate_limit' => (int) config('portal.api_rate_limit'),
        ];
    }
}
