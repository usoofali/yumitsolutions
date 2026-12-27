<?php

use App\Models\Client;
use App\Models\CompanyBankAccount;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\InvoiceSentToClientNotification;
use Database\Seeders\CompanyBankAccountSeeder;
use Database\Seeders\CompanySettingsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolesAndPermissionsSeeder::class,
        CompanySettingsSeeder::class,
        CompanyBankAccountSeeder::class,
    ]);

    $this->admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
});

it('seeds default NGN and USD bank accounts idempotently', function (): void {
    expect(CompanyBankAccount::query()->count())->toBe(2);

    $ngn = CompanyBankAccount::defaultForCurrency('NGN');
    $usd = CompanyBankAccount::defaultForCurrency('USD');

    expect($ngn)->not->toBeNull();
    expect($ngn->bank_name)->toBe('GT Bank Plc');
    expect($ngn->account_number)->toBe('3000137593');

    expect($usd)->not->toBeNull();
    expect($usd->bank_name)->toBe('Lead');
    expect($usd->account_number)->toBe('210195588566');
    expect($usd->routing_number)->toBe('101019644');
    expect($usd->account_type)->toBe('Checking');

    // Re-seeding does not duplicate
    $this->seed(CompanyBankAccountSeeder::class);
    expect(CompanyBankAccount::query()->count())->toBe(2);
});

it('allows adding, updating default, and deleting bank accounts in settings', function (): void {
    $this->actingAs($this->admin)
        ->post('/admin/settings/bank-accounts', [
            'label' => 'Secondary NGN',
            'bank_name' => 'Zenith Bank',
            'account_name' => 'YUM IT SOLUTIONS LTD',
            'account_number' => '1012345678',
            'currency' => 'NGN',
            'is_default' => true,
            'is_active' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $zenith = CompanyBankAccount::query()->where('account_number', '1012345678')->firstOrFail();
    $gtb = CompanyBankAccount::query()->where('account_number', '3000137593')->firstOrFail();

    expect($zenith->is_default)->toBeTrue();
    expect($gtb->is_default)->toBeFalse();

    $this->actingAs($this->admin)
        ->put("/admin/settings/bank-accounts/{$zenith->id}", [
            'label' => 'Updated Zenith',
            'bank_name' => 'Zenith Bank Plc',
            'account_name' => 'YUM IT SOLUTIONS LTD',
            'account_number' => '1012345678',
            'currency' => 'NGN',
            'is_default' => false,
            'is_active' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($zenith->fresh()->bank_name)->toBe('Zenith Bank Plc');

    $this->actingAs($this->admin)
        ->delete("/admin/settings/bank-accounts/{$zenith->id}")
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($zenith->fresh()->trashed())->toBeTrue();
});

it('auto-attaches default bank account to invoices and renders branded email with logo and account details', function (): void {
    Notification::fake();

    $client = Client::query()->create([
        'client_code' => 'YUM-001',
        'type' => 'organization',
        'name' => 'Global Tech School',
        'email' => 'accounts@globaltech.edu',
        'country' => 'United States',
        'status' => 'active',
    ]);

    $this->actingAs($this->admin)
        ->post('/admin/invoices', [
            'client_id' => $client->id,
            'invoice_date' => '2026-12-28',
            'currency' => 'USD',
            'tax_rate' => 0,
            'status' => 'issued',
            'items' => [['description' => 'Annual SaaS License', 'quantity' => 1, 'unit_price' => 1200]],
        ])
        ->assertRedirect();

    $invoice = Invoice::query()->with('bankAccount')->latest('id')->firstOrFail();
    expect($invoice->bankAccount)->not->toBeNull();
    expect($invoice->bankAccount->account_number)->toBe('210195588566');

    // PDF downloads cleanly with bank details
    $this->actingAs($this->admin)
        ->get("/admin/invoices/{$invoice->id}/pdf")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    // Rendered email HTML contains company logo, company name, tagline, corporate footer, and bank account details
    $notification = new InvoiceSentToClientNotification($invoice);
    $mailMessage = $notification->toMail($client);
    $html = (string) $mailMessage->render();

    expect($html)->toContain('yum-logo.png');
    expect($html)->toContain('YUM IT SOLUTIONS LIMITED');
    expect($html)->toContain('210195588566');
    expect($html)->toContain('101019644');
    expect($html)->toContain('1801 Main St., Kansas City, MO 64108');
});

it('embeds the company logo as a CID inline attachment when sending real emails', function (): void {
    config(['mail.default' => 'array']);
    app('mailer')->getSymfonyTransport()->flush();

    $client = Client::query()->create([
        'client_code' => 'YUM-002',
        'type' => 'organization',
        'name' => 'CID Verify Org',
        'email' => 'cid@example.com',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    $this->actingAs($this->admin)
        ->post('/admin/invoices', [
            'client_id' => $client->id,
            'invoice_date' => '2026-12-28',
            'currency' => 'NGN',
            'tax_rate' => 0,
            'status' => 'issued',
            'items' => [['description' => 'Web Portal', 'quantity' => 1, 'unit_price' => 50000]],
        ])
        ->assertRedirect();

    $invoice = Invoice::query()->latest('id')->firstOrFail();

    $this->actingAs($this->admin)
        ->post("/admin/invoices/{$invoice->id}/send-email")
        ->assertRedirect();

    $sent = app('mailer')->getSymfonyTransport()->messages();
    expect($sent)->toHaveCount(1);

    $original = $sent[0]->getOriginalMessage();
    expect($original->getHtmlBody())->toContain('cid:');
});
