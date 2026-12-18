<?php

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\SaasProduct;
use App\Models\SaasSubscription;
use App\Models\User;
use App\Notifications\SaasRenewalNoticeNotification;
use Database\Seeders\CompanySettingsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SaasProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolesAndPermissionsSeeder::class,
        CompanySettingsSeeder::class,
        SaasProductSeeder::class,
    ]);

    $this->admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
});

function makeSaasClient(string $email = 'registrar@example.edu.ng'): Client
{
    return Client::query()->create([
        'client_code' => 'YUM-CL-'.fake()->unique()->numerify('####'),
        'type' => 'organization',
        'name' => 'Example College of Health',
        'email' => $email,
        'status' => 'active',
        'country' => 'Nigeria',
    ]);
}

it('seeds both SaaS systems idempotently without overwriting edits', function (): void {
    expect(SaasProduct::query()->count())->toBe(2);

    $college = SaasProduct::query()->where('slug', 'advanced-college-management-system')->firstOrFail();
    $college->update(['default_annual_fee' => 999999]);

    $this->seed(SaasProductSeeder::class);

    expect(SaasProduct::query()->count())->toBe(2);
    expect((float) $college->fresh()->default_annual_fee)->toBe(999999.0);
});

it('allows creating a SaaS subscription and viewing it in admin', function (): void {
    $client = makeSaasClient();
    $product = SaasProduct::query()->where('slug', 'advanced-school-management-system')->firstOrFail();

    $response = $this->actingAs($this->admin)->post('/admin/saas-subscriptions', [
        'client_id' => $client->id,
        'saas_product_id' => $product->id,
        'instance_domain' => 'portal.brightfuture.edu.ng',
        'billing_cycle' => 'termly',
        'currency' => 'NGN',
        'setup_fee' => 250000,
        'subscription_fee' => 150000,
        'hosting_fee' => 120000,
        'domain_fee' => 25000,
        'ssl_fee' => 30000,
        'maintenance_fee' => 100000,
        'start_date' => now()->toDateString(),
        'current_period_end' => now()->addMonths(4)->toDateString(),
        'next_billing_date' => now()->addMonths(4)->toDateString(),
        'domain_expiry_date' => now()->addYear()->toDateString(),
        'ssl_expiry_date' => now()->addYear()->toDateString(),
        'status' => 'active',
        'notes' => 'Primary & Secondary deployment',
    ]);

    $sub = SaasSubscription::query()->firstOrFail();
    $response->assertRedirect(route('admin.saas-subscriptions.show', $sub));
    expect($sub->subscription_code)->toStartWith('YUM-SAAS-');
    expect($sub->instance_domain)->toBe('portal.brightfuture.edu.ng');

    $this->actingAs($this->admin)
        ->get(route('admin.saas-subscriptions.show', $sub))
        ->assertOk();
});

it('generates an onboarding quotation bundling setup and recurring infrastructure fees', function (): void {
    $client = makeSaasClient();
    $product = SaasProduct::query()->firstOrFail();

    $sub = SaasSubscription::query()->create([
        'subscription_code' => 'YUM-SAAS-2026-0001',
        'client_id' => $client->id,
        'saas_product_id' => $product->id,
        'instance_domain' => 'college.example.edu.ng',
        'billing_cycle' => 'annual',
        'currency' => 'NGN',
        'setup_fee' => 500000,
        'subscription_fee' => 600000,
        'hosting_fee' => 200000,
        'domain_fee' => 30000,
        'ssl_fee' => 40000,
        'maintenance_fee' => 150000,
        'start_date' => now()->toDateString(),
        'current_period_end' => now()->addYear()->toDateString(),
        'next_billing_date' => now()->addYear()->toDateString(),
        'status' => 'active',
    ]);

    $response = $this->actingAs($this->admin)
        ->post(route('admin.saas-subscriptions.onboarding-quotation', $sub));

    $quotation = Quotation::query()->with('items')->firstOrFail();
    $response->assertRedirect(route('admin.quotations.show', $quotation));
    expect($quotation->items)->toHaveCount(6);
    expect((float) $quotation->grand_total)->toBe(1520000.0);
});

it('generates a selective renewal invoice excluding setup fee and unchecked items', function (): void {
    $client = makeSaasClient();
    $product = SaasProduct::query()->firstOrFail();

    $sub = SaasSubscription::query()->create([
        'subscription_code' => 'YUM-SAAS-2026-0002',
        'client_id' => $client->id,
        'saas_product_id' => $product->id,
        'instance_domain' => 'sms.example.edu.ng',
        'billing_cycle' => 'termly',
        'currency' => 'NGN',
        'setup_fee' => 300000,
        'subscription_fee' => 150000,
        'hosting_fee' => 120000,
        'domain_fee' => 25000,
        'ssl_fee' => 30000,
        'maintenance_fee' => 100000,
        'start_date' => now()->toDateString(),
        'current_period_end' => now()->addMonths(4)->toDateString(),
        'next_billing_date' => now()->addDays(10)->toDateString(),
        'status' => 'active',
    ]);

    $response = $this->actingAs($this->admin)
        ->post(route('admin.saas-subscriptions.renewal-invoice', $sub), [
            'include_subscription' => true,
            'include_hosting' => true,
            'include_domain' => false,
            'include_ssl' => false,
            'include_maintenance' => false,
        ]);

    $invoice = Invoice::query()->with('items')->firstOrFail();
    $response->assertRedirect(route('admin.invoices.show', $invoice));
    expect($invoice->status)->toBe('draft');
    expect($invoice->items)->toHaveCount(2);
    expect((float) $invoice->total_payable)->toBe(270000.0);
});

it('sends an advance renewal notice and logs client communication', function (): void {
    Notification::fake();

    $client = makeSaasClient('registrar@example.edu.ng');
    $product = SaasProduct::query()->firstOrFail();

    $sub = SaasSubscription::query()->create([
        'subscription_code' => 'YUM-SAAS-2026-0003',
        'client_id' => $client->id,
        'saas_product_id' => $product->id,
        'instance_domain' => 'portal.example.edu.ng',
        'billing_cycle' => 'annual',
        'currency' => 'NGN',
        'subscription_fee' => 600000,
        'start_date' => now()->subMonths(11)->toDateString(),
        'current_period_end' => now()->addDays(10)->toDateString(),
        'next_billing_date' => now()->addDays(10)->toDateString(),
        'status' => 'active',
    ]);

    $this->actingAs($this->admin)
        ->post(route('admin.saas-subscriptions.send-renewal-notice', $sub))
        ->assertRedirect();

    Notification::assertSentOnDemand(SaasRenewalNoticeNotification::class);
    expect($client->communications()->count())->toBe(1);
});

it('processes upcoming SaaS, domain, and SSL renewals via command and shows them on calendar', function (): void {
    Notification::fake();

    $client = makeSaasClient('bursar@example.edu.ng');
    $product = SaasProduct::query()->firstOrFail();

    SaasSubscription::query()->create([
        'subscription_code' => 'YUM-SAAS-2026-0004',
        'client_id' => $client->id,
        'saas_product_id' => $product->id,
        'instance_domain' => 'healthcollege.edu.ng',
        'billing_cycle' => 'annual',
        'currency' => 'NGN',
        'subscription_fee' => 500000,
        'start_date' => now()->subYear()->toDateString(),
        'current_period_end' => now()->addDays(5)->toDateString(),
        'next_billing_date' => now()->addDays(5)->toDateString(),
        'domain_expiry_date' => now()->addDays(7)->toDateString(),
        'ssl_expiry_date' => now()->addDays(9)->toDateString(),
        'status' => 'active',
    ]);

    $this->artisan('yum:check-saas-renewals', ['--days' => 14, '--notify-clients' => true])
        ->expectsOutputToContain('Processed 1 upcoming SaaS renewal(s).')
        ->assertSuccessful();

    Notification::assertSentOnDemand(SaasRenewalNoticeNotification::class);

    $this->actingAs($this->admin)
        ->get('/admin/calendar')
        ->assertOk();
});
