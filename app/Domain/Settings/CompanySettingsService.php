<?php

namespace App\Domain\Settings;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class CompanySettingsService
{
    private const CACHE_KEY = 'company_settings.all';

    /**
     * Default settings used before database seeding or as fallbacks.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'company_name' => 'YUM IT SOLUTIONS LIMITED',
            'rc_number' => '8042677',
            'tagline' => 'Smart Solutions, Bold Innovations',
            'email' => 'yumitsolutions@gmail.com',
            'phone' => '+234 816 776 8410',
            'whatsapp_number' => '+2348167768410',
            'address' => 'No. 10 Dan Sarki Plaza, Opp. Mallam Yahaya Gusau, Federal Secretariat, Gusau, Zamfara State.',
            'website_url' => 'https://yumitsolutions.com',
            'logo_path' => 'branding/yum-logo.png',
            'default_currency' => 'NGN',
            'supported_currencies' => ['NGN', 'USD'],
            'default_tax_rate' => '7.50',
            'invoice_prefix' => 'YUM-INV',
            'quotation_prefix' => 'YUM-QTN',
            'quotation_validity_days' => '30',
            'invoice_payment_terms' => 'Payment due within 14 days of invoice issuance.',
            'bank_accounts' => [],
            'meta_title' => 'YUM IT SOLUTIONS LIMITED — Smart Solutions, Bold Innovations',
            'meta_description' => 'We design, engineer and support technology solutions that help businesses streamline operations, protect their digital assets and grow with confidence.',
        ];
    }

    /**
     * Retrieve all settings merged with defaults.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if (! Schema::hasTable('company_settings')) {
            return $this->defaults();
        }

        /** @var array<string, mixed> $stored */
        $stored = Cache::rememberForever(self::CACHE_KEY, function (): array {
            return CompanySetting::query()
                ->get()
                ->mapWithKeys(function (CompanySetting $setting): array {
                    $value = match ($setting->type) {
                        'json' => json_decode((string) $setting->value, true) ?? [],
                        'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
                        default => $setting->value,
                    };

                    return [$setting->key => $value];
                })
                ->all();
        });

        return array_merge($this->defaults(), $stored);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return $all[$key] ?? $default;
    }

    /**
     * Persist multiple settings and clear cache.
     *
     * @param  array<string, array{group: string, value: mixed, type?: string}>  $items
     */
    public function setMany(array $items): void
    {
        foreach ($items as $key => $item) {
            $type = $item['type'] ?? (is_array($item['value']) ? 'json' : (is_bool($item['value']) ? 'boolean' : 'string'));
            $rawValue = match ($type) {
                'json' => json_encode($item['value']),
                'boolean' => $item['value'] ? '1' : '0',
                default => $item['value'] === null ? null : (string) $item['value'],
            };

            CompanySetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'group' => $item['group'],
                    'value' => $rawValue,
                    'type' => $type,
                ],
            );
        }

        $this->clearCache();
    }

    /**
     * Insert default settings only if their keys do not already exist (safe for production).
     *
     * @param  array<string, array{group: string, value: mixed, type?: string}>  $items
     */
    public function seedMissing(array $items): void
    {
        foreach ($items as $key => $item) {
            $type = $item['type'] ?? (is_array($item['value']) ? 'json' : (is_bool($item['value']) ? 'boolean' : 'string'));
            $rawValue = match ($type) {
                'json' => json_encode($item['value']),
                'boolean' => $item['value'] ? '1' : '0',
                default => $item['value'] === null ? null : (string) $item['value'],
            };

            CompanySetting::query()->firstOrCreate(
                ['key' => $key],
                [
                    'group' => $item['group'],
                    'value' => $rawValue,
                    'type' => $type,
                ],
            );
        }

        $this->clearCache();
    }

    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Public-safe subset of company settings shared with the website.
     *
     * @return array<string, mixed>
     */
    public function publicProfile(): array
    {
        $all = $this->all();

        return [
            'company_name' => $all['company_name'],
            'rc_number' => $all['rc_number'],
            'tagline' => $all['tagline'],
            'email' => $all['email'],
            'phone' => $all['phone'],
            'whatsapp_number' => $all['whatsapp_number'],
            'address' => $all['address'],
            'website_url' => $all['website_url'],
            'logo_path' => $all['logo_path'],
            'meta_title' => $all['meta_title'],
            'meta_description' => $all['meta_description'],
        ];
    }
}
