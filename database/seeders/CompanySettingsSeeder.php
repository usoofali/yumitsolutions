<?php

namespace Database\Seeders;

use App\Domain\Settings\CompanySettingsService;
use Illuminate\Database\Seeder;

class CompanySettingsSeeder extends Seeder
{
    public function run(CompanySettingsService $settingsService): void
    {
        $settingsService->setMany([
            'company_name' => ['group' => 'general', 'value' => 'YUM IT Solutions Ltd'],
            'tagline' => ['group' => 'general', 'value' => 'Engineering Technology. Empowering Businesses.'],
            'email' => ['group' => 'contact', 'value' => 'info@yumitsolutions.com'],
            'phone' => ['group' => 'contact', 'value' => '+2348167768410'],
            'whatsapp_number' => ['group' => 'contact', 'value' => '+2348167768410'],
            'address' => ['group' => 'contact', 'value' => 'Gusau, Zamfara State, Nigeria'],
            'website_url' => ['group' => 'general', 'value' => 'https://yumitsolutions.com'],
            'default_currency' => ['group' => 'finance', 'value' => 'NGN'],
            'supported_currencies' => ['group' => 'finance', 'value' => ['NGN', 'USD'], 'type' => 'json'],
            'default_tax_rate' => ['group' => 'finance', 'value' => '7.50'],
            'invoice_prefix' => ['group' => 'finance', 'value' => 'YUM-INV'],
            'quotation_prefix' => ['group' => 'finance', 'value' => 'YUM-QTN'],
            'quotation_validity_days' => ['group' => 'finance', 'value' => '30'],
            'invoice_payment_terms' => ['group' => 'finance', 'value' => 'Payment due within 14 days of invoice issuance.'],
            'bank_accounts' => ['group' => 'finance', 'value' => [], 'type' => 'json'],
            'meta_title' => ['group' => 'seo', 'value' => 'YUM IT Solutions Ltd — Engineering Technology. Empowering Businesses.'],
            'meta_description' => ['group' => 'seo', 'value' => 'We design, engineer and support technology solutions that help businesses streamline operations, protect their digital assets and grow with confidence.'],
        ]);
    }
}
