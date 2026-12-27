<?php

use App\Domain\Finance\FinancialCalculator;
use App\Models\Client;
use App\Models\ExpenseCategory;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CompanySettingsSeeder;
use Database\Seeders\ExpenseCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolesAndPermissionsSeeder::class,
        CompanySettingsSeeder::class,
        ExpenseCategorySeeder::class,
    ]);
});

it('calculates exact 2-decimal totals with discount and tax', function (): void {
    $result = FinancialCalculator::calculate([
        ['description' => 'Web App', 'quantity' => 2, 'unit_price' => '150000.00'],
        ['description' => 'Training', 'quantity' => 1, 'unit_price' => '50000.00'],
    ], '50000.00', '7.5');

    expect($result['subtotal'])->toBe('350000.00');
    expect($result['discount_amount'])->toBe('50000.00');
    expect($result['tax_amount'])->toBe('22500.00');
    expect($result['grand_total'])->toBe('322500.00');
});

it('creates quotation, converts to invoice, records partial and full payments, and generates pdfs', function (): void {
    $financeOfficer = User::factory()->create(['is_active' => true]);
    $financeRole = Role::query()->where('slug', 'finance-officer')->firstOrFail();
    $financeOfficer->roles()->attach($financeRole->id);

    $client = Client::query()->create([
        'client_code' => 'YUM-CLI-2026-0001',
        'type' => 'organization',
        'name' => 'Beta Enterprise Ltd',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    // 1. Create Quotation
    $this->actingAs($financeOfficer)
        ->post('/admin/quotations', [
            'client_id' => $client->id,
            'quotation_date' => '2026-12-18',
            'currency' => 'NGN',
            'discount_amount' => 0,
            'tax_rate' => 10,
            'items' => [
                ['description' => 'Custom Portal', 'quantity' => 1, 'unit_price' => 100000],
            ],
        ])
        ->assertRedirect();

    $quotation = Quotation::query()->firstOrFail();
    expect($quotation->quotation_number)->toStartWith('QTN-');
    expect($quotation->grand_total)->toBe('110000.00');

    // Download Quotation PDF
    $this->actingAs($financeOfficer)
        ->get("/admin/quotations/{$quotation->id}/pdf")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    // 2. Convert Quotation to Invoice (preserves quotation)
    $this->actingAs($financeOfficer)
        ->post("/admin/quotations/{$quotation->id}/convert")
        ->assertRedirect();

    expect($quotation->fresh()->status)->toBe('converted');
    $invoice = Invoice::query()->where('quotation_id', $quotation->id)->firstOrFail();
    expect($invoice->invoice_number)->toStartWith('INV-');
    expect($invoice->total_payable)->toBe('110000.00');
    expect($invoice->outstanding_balance)->toBe('110000.00');

    // Issue Invoice
    $this->actingAs($financeOfficer)
        ->post("/admin/invoices/{$invoice->id}/issue")
        ->assertRedirect();
    expect($invoice->fresh()->status)->toBe('issued');

    // 3. Partial Payment (50,000)
    $this->actingAs($financeOfficer)
        ->post('/admin/payments', [
            'client_id' => $client->id,
            'amount' => 50000,
            'currency' => 'NGN',
            'payment_date' => '2026-12-18',
            'payment_method' => 'bank_transfer',
            'allocations' => [
                ['invoice_id' => $invoice->id, 'amount' => 50000],
            ],
        ])
        ->assertRedirect();

    $invoice->refresh();
    expect($invoice->amount_paid)->toBe('50000.00');
    expect($invoice->outstanding_balance)->toBe('60000.00');
    expect($invoice->status)->toBe('partially_paid');

    // 4. Final Payment (60,000)
    $this->actingAs($financeOfficer)
        ->post('/admin/payments', [
            'client_id' => $client->id,
            'amount' => 60000,
            'currency' => 'NGN',
            'payment_date' => '2026-12-18',
            'payment_method' => 'bank_transfer',
            'allocations' => [
                ['invoice_id' => $invoice->id, 'amount' => 60000],
            ],
        ])
        ->assertRedirect();

    $invoice->refresh();
    expect($invoice->amount_paid)->toBe('110000.00');
    expect($invoice->outstanding_balance)->toBe('0.00');
    expect($invoice->status)->toBe('paid');

    // Download Invoice PDF
    $this->actingAs($financeOfficer)
        ->get("/admin/invoices/{$invoice->id}/pdf")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('records expenses and generates separate operational report metrics and exports', function (): void {
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
    $category = ExpenseCategory::query()->firstOrFail();

    $this->actingAs($admin)
        ->post('/admin/expenses', [
            'expense_category_id' => $category->id,
            'description' => 'Cloud VPS Renewal',
            'amount' => 25000,
            'currency' => 'NGN',
            'expense_date' => '2026-12-18',
            'payment_method' => 'bank_transfer',
        ])
        ->assertRedirect();

    $this->actingAs($admin)->get('/admin/reports?currency=NGN')->assertOk();
    $this->actingAs($admin)->get('/admin/reports/pdf?currency=NGN')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($admin)->get('/admin/reports/csv?currency=NGN')->assertOk();
});

it('issues a credit note on an issued invoice', function (): void {
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
    $client = Client::query()->create([
        'client_code' => 'YUM-CLI-2026-0002',
        'type' => 'individual',
        'name' => 'Chidi Nwosu',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    $this->actingAs($admin)->post('/admin/invoices', [
        'client_id' => $client->id,
        'invoice_date' => '2026-12-18',
        'currency' => 'USD',
        'tax_rate' => 0,
        'status' => 'issued',
        'items' => [['description' => 'Consulting', 'quantity' => 1, 'unit_price' => 500]],
    ])->assertRedirect();

    $invoice = Invoice::query()->firstOrFail();
    $this->actingAs($admin)->post("/admin/invoices/{$invoice->id}/cancel", [
        'reason' => 'Scope cancelled by mutual agreement.',
    ])->assertRedirect();

    expect($invoice->fresh()->status)->toBe('cancelled');
    expect($invoice->creditNotes()->count())->toBe(1);
});

it('blocks technical support from accessing financial modules', function (): void {
    $supportUser = User::factory()->create(['is_active' => true]);
    $supportRole = Role::query()->where('slug', 'technical-support')->firstOrFail();
    $supportUser->roles()->attach($supportRole->id);

    $this->actingAs($supportUser)->get('/admin/invoices')->assertForbidden();
    $this->actingAs($supportUser)->get('/admin/payments')->assertForbidden();
    $this->actingAs($supportUser)->get('/admin/reports')->assertForbidden();
});

it('allows editing and deleting quotations, invoices, payments, and expenses with balance recalculation', function (): void {
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
    $client = Client::query()->create([
        'client_code' => 'YUM-CLI-2026-0099',
        'type' => 'organization',
        'name' => 'Edit Delete Test Corp',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    // 1. Quotation edit & delete
    $this->actingAs($admin)->post('/admin/quotations', [
        'client_id' => $client->id,
        'quotation_date' => '2026-12-18',
        'currency' => 'NGN',
        'tax_rate' => 0,
        'items' => [['description' => 'Initial Scope', 'quantity' => 1, 'unit_price' => 100000]],
    ])->assertRedirect();

    $quotation = Quotation::query()->latest('id')->firstOrFail();
    $this->actingAs($admin)->put("/admin/quotations/{$quotation->id}", [
        'client_id' => $client->id,
        'quotation_date' => '2026-12-19',
        'currency' => 'NGN',
        'tax_rate' => 10,
        'items' => [['description' => 'Updated Scope', 'quantity' => 2, 'unit_price' => 75000]],
    ])->assertRedirect()->assertSessionHas('success');

    expect((float) $quotation->fresh()->grand_total)->toBe(165000.0);

    $this->actingAs($admin)->delete("/admin/quotations/{$quotation->id}")
        ->assertRedirect('/admin/quotations')
        ->assertSessionHas('success');
    expect($quotation->fresh()->trashed())->toBeTrue();

    // 2. Invoice edit, payment edit/delete (recalculating invoice), and invoice delete
    $this->actingAs($admin)->post('/admin/invoices', [
        'client_id' => $client->id,
        'invoice_date' => '2026-12-18',
        'currency' => 'NGN',
        'tax_rate' => 0,
        'status' => 'issued',
        'items' => [['description' => 'Build', 'quantity' => 1, 'unit_price' => 200000]],
    ])->assertRedirect();

    $invoice = Invoice::query()->latest('id')->firstOrFail();
    $this->actingAs($admin)->put("/admin/invoices/{$invoice->id}", [
        'client_id' => $client->id,
        'invoice_date' => '2026-12-18',
        'due_date' => '2026-12-30',
        'currency' => 'NGN',
        'tax_rate' => 0,
        'description' => 'Revised Build',
        'items' => [['description' => 'Revised Build', 'quantity' => 1, 'unit_price' => 250000]],
    ])->assertRedirect()->assertSessionHas('success');

    expect((float) $invoice->fresh()->total_payable)->toBe(250000.0);
    expect((float) $invoice->fresh()->outstanding_balance)->toBe(250000.0);

    $this->actingAs($admin)->post('/admin/payments', [
        'client_id' => $client->id,
        'amount' => 100000,
        'currency' => 'NGN',
        'payment_date' => '2026-12-20',
        'payment_method' => 'bank_transfer',
        'allocations' => [['invoice_id' => $invoice->id, 'amount' => 100000]],
    ])->assertRedirect();

    $payment = Payment::query()->latest('id')->firstOrFail();
    expect((float) $invoice->fresh()->outstanding_balance)->toBe(150000.0);

    // Edit payment
    $this->actingAs($admin)->put("/admin/payments/{$payment->id}", [
        'amount' => 120000,
        'payment_date' => '2026-12-21',
        'payment_method' => 'online',
        'transaction_reference' => 'TX-999',
    ])->assertRedirect()->assertSessionHas('success');
    expect($payment->fresh()->transaction_reference)->toBe('TX-999');

    // Invoice with allocated payment cannot be deleted yet
    $this->actingAs($admin)->delete("/admin/invoices/{$invoice->id}")
        ->assertRedirect()
        ->assertSessionHas('error');
    expect($invoice->fresh()->trashed())->toBeFalse();

    // Delete payment reverses allocation & restores invoice balance
    $this->actingAs($admin)->delete("/admin/payments/{$payment->id}")
        ->assertRedirect()
        ->assertSessionHas('success');
    expect(Payment::query()->find($payment->id))->toBeNull();
    expect((float) $invoice->fresh()->outstanding_balance)->toBe(250000.0);

    // Now invoice can be deleted
    $this->actingAs($admin)->delete("/admin/invoices/{$invoice->id}")
        ->assertRedirect('/admin/invoices')
        ->assertSessionHas('success');
    expect($invoice->fresh()->trashed())->toBeTrue();

    // 3. Expense edit & delete
    $category = ExpenseCategory::query()->firstOrFail();
    $this->actingAs($admin)->post('/admin/expenses', [
        'expense_category_id' => $category->id,
        'description' => 'Initial Hosting',
        'amount' => 15000,
        'currency' => 'NGN',
        'expense_date' => '2026-12-18',
        'payment_method' => 'card',
    ])->assertRedirect();

    $expense = \App\Models\Expense::query()->latest('id')->firstOrFail();
    $this->actingAs($admin)->put("/admin/expenses/{$expense->id}", [
        'expense_category_id' => $category->id,
        'description' => 'Updated Hosting',
        'amount' => 18500,
        'currency' => 'NGN',
        'expense_date' => '2026-12-19',
        'payment_method' => 'bank_transfer',
        'vendor' => 'DigitalOcean',
    ])->assertRedirect()->assertSessionHas('success');

    expect($expense->fresh()->description)->toBe('Updated Hosting');
    expect((float) $expense->fresh()->amount)->toBe(18500.0);
});
