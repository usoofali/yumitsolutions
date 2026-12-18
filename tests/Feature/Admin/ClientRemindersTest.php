<?php

use App\Models\Client;
use App\Models\Invoice;
use App\Models\MaintenanceContract;
use App\Models\User;
use App\Notifications\ClientRenewalNoticeNotification;
use App\Notifications\InvoicePaymentReminderNotification;
use App\Notifications\InvoiceSentToClientNotification;
use Database\Seeders\CompanySettingsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolesAndPermissionsSeeder::class,
        CompanySettingsSeeder::class,
    ]);
});

it('emails an invoice and payment reminder to a client and logs communication', function (): void {
    Notification::fake();

    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
    $client = Client::query()->create([
        'client_code' => 'YUM-CLI-2026-0020',
        'type' => 'organization',
        'name' => 'Kano Tech Ltd',
        'email' => 'billing@kanotech.test',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    $invoice = Invoice::query()->create([
        'invoice_number' => 'YUM-INV-2026-0200',
        'client_id' => $client->id,
        'invoice_date' => now()->subDays(10)->toDateString(),
        'due_date' => now()->addDays(2)->toDateString(),
        'currency' => 'NGN',
        'subtotal' => '100000.00',
        'total_payable' => '100000.00',
        'outstanding_balance' => '100000.00',
        'status' => 'issued',
    ]);
    $invoice->items()->create([
        'description' => 'Annual Hosting',
        'quantity' => 1,
        'unit_price' => '100000.00',
        'line_total' => '100000.00',
        'sort_order' => 1,
    ]);

    $this->actingAs($admin)
        ->post("/admin/invoices/{$invoice->id}/send-email")
        ->assertRedirect();

    $this->actingAs($admin)
        ->post("/admin/invoices/{$invoice->id}/send-reminder")
        ->assertRedirect();

    Notification::assertSentOnDemand(InvoiceSentToClientNotification::class);
    Notification::assertSentOnDemand(InvoicePaymentReminderNotification::class);
    expect($client->communications()->count())->toBe(2);
});

it('marks overdue invoices and sends automated payment reminders via artisan command', function (): void {
    Notification::fake();

    $client = Client::query()->create([
        'client_code' => 'YUM-CLI-2026-0021',
        'type' => 'individual',
        'name' => 'Sadiq Umar',
        'email' => 'sadiq@umar.test',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    $overdueInvoice = Invoice::query()->create([
        'invoice_number' => 'YUM-INV-2026-0201',
        'client_id' => $client->id,
        'invoice_date' => now()->subDays(20)->toDateString(),
        'due_date' => now()->subDays(2)->toDateString(),
        'currency' => 'NGN',
        'subtotal' => '50000.00',
        'total_payable' => '50000.00',
        'outstanding_balance' => '50000.00',
        'status' => 'issued',
    ]);
    $overdueInvoice->items()->create([
        'description' => 'Domain Registration',
        'quantity' => 1,
        'unit_price' => '50000.00',
        'line_total' => '50000.00',
        'sort_order' => 1,
    ]);

    $this->artisan('yum:send-payment-reminders')->assertSuccessful();

    expect($overdueInvoice->fresh()->status)->toBe('overdue');
    Notification::assertSentOnDemand(InvoicePaymentReminderNotification::class);
});

it('sends an advance renewal notice directly to the client', function (): void {
    Notification::fake();

    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
    $client = Client::query()->create([
        'client_code' => 'YUM-CLI-2026-0022',
        'type' => 'organization',
        'name' => 'Abuja Health',
        'email' => 'it@abujahealth.test',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    $contract = MaintenanceContract::query()->create([
        'contract_reference' => 'YUM-MNT-2026-0200',
        'client_id' => $client->id,
        'managed_application' => 'Patient Portal & Domain',
        'contract_type' => 'Professional Care',
        'start_date' => now()->subMonths(11)->toDateString(),
        'end_date' => now()->addDays(10)->toDateString(),
        'renewal_date' => now()->addDays(10)->toDateString(),
        'amount' => '150000.00',
        'billing_frequency' => 'annual',
        'currency' => 'NGN',
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->post("/admin/maintenance/{$contract->id}/send-renewal-notice")
        ->assertRedirect();

    Notification::assertSentOnDemand(ClientRenewalNoticeNotification::class);
    expect($client->communications()->count())->toBe(1);
});
