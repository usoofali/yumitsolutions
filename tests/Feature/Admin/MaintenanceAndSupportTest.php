<?php

use App\Models\Client;
use App\Models\Invoice;
use App\Models\MaintenanceContract;
use App\Models\MaintenancePackage;
use App\Models\Role;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\MaintenanceRenewalReminderNotification;
use Database\Seeders\CompanySettingsSeeder;
use Database\Seeders\MaintenancePackageSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolesAndPermissionsSeeder::class,
        CompanySettingsSeeder::class,
        MaintenancePackageSeeder::class,
    ]);
});

it('creates a maintenance contract and generates a draft renewal invoice for review', function (): void {
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
    $package = MaintenancePackage::query()->where('slug', 'professional-care')->firstOrFail();
    $client = Client::query()->create([
        'client_code' => 'YUM-CLI-2026-0010',
        'type' => 'organization',
        'name' => 'Omega Systems',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    $this->actingAs($admin)
        ->post('/admin/maintenance', [
            'client_id' => $client->id,
            'maintenance_package_id' => $package->id,
            'managed_application' => 'Omega ERP Portal',
            'contract_type' => $package->name,
            'start_date' => '2026-12-01',
            'end_date' => '2027-11-30',
            'renewal_date' => '2026-12-25',
            'amount' => '150000.00',
            'billing_frequency' => 'monthly',
            'currency' => 'NGN',
            'status' => 'active',
        ])
        ->assertRedirect();

    $contract = MaintenanceContract::query()->firstOrFail();
    expect($contract->contract_reference)->toStartWith('MNT-');

    $this->actingAs($admin)
        ->post("/admin/maintenance/{$contract->id}/generate-invoice")
        ->assertRedirect();

    $invoice = Invoice::query()->firstOrFail();
    expect($invoice->status)->toBe('draft');
    expect($invoice->total_payable)->toBe('150000.00');
});

it('sends renewal reminders for contracts approaching renewal', function (): void {
    Notification::fake();

    $client = Client::query()->create([
        'client_code' => 'YUM-CLI-2026-0011',
        'type' => 'organization',
        'name' => 'Delta FinTech',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    MaintenanceContract::query()->create([
        'contract_reference' => 'YUM-MNT-2026-0055',
        'client_id' => $client->id,
        'managed_application' => 'Delta Core Portal',
        'contract_type' => 'Enterprise Care',
        'start_date' => now()->subMonths(11)->toDateString(),
        'end_date' => now()->addDays(5)->toDateString(),
        'renewal_date' => now()->addDays(5)->toDateString(),
        'amount' => '350000.00',
        'billing_frequency' => 'monthly',
        'currency' => 'NGN',
        'status' => 'active',
    ]);

    $this->artisan('yum:check-maintenance-renewals --days=14')->assertSuccessful();

    Notification::assertSentOnDemand(MaintenanceRenewalReminderNotification::class);
});

it('logs support tickets, activities, and allows technical support access', function (): void {
    $supportUser = User::factory()->create(['is_active' => true]);
    $supportRole = Role::query()->where('slug', 'technical-support')->firstOrFail();
    $supportUser->roles()->attach($supportRole->id);

    $client = Client::query()->create([
        'client_code' => 'YUM-CLI-2026-0012',
        'type' => 'organization',
        'name' => 'Kano Retail',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    $this->actingAs($supportUser)
        ->post('/admin/tickets', [
            'client_id' => $client->id,
            'title' => 'SSL Certificate Renewal Check',
            'description' => 'Client reported browser warning on WhatsApp.',
            'channel' => 'whatsapp',
            'priority' => 'high',
            'assigned_to' => $supportUser->id,
        ])
        ->assertRedirect();

    $ticket = SupportTicket::query()->firstOrFail();
    expect($ticket->ticket_reference)->toStartWith('TKT-');
    expect($ticket->status)->toBe('assigned');

    $this->actingAs($supportUser)
        ->post("/admin/tickets/{$ticket->id}/activities", [
            'activity_type' => 'fix',
            'notes' => 'Renewed SSL certificate and verified HTTPS.',
            'time_spent_minutes' => 25,
        ])
        ->assertRedirect();

    $this->actingAs($supportUser)
        ->patch("/admin/tickets/{$ticket->id}", [
            'status' => 'resolved',
            'priority' => 'high',
            'assigned_to' => $supportUser->id,
            'resolution_details' => 'SSL renewed and auto-renew verified.',
        ])
        ->assertRedirect();

    expect($ticket->fresh()->status)->toBe('resolved');
    expect($ticket->activities()->count())->toBe(1);

    $this->actingAs($supportUser)->get('/admin/calendar')->assertOk();
});

it('allows editing and deleting maintenance contracts and support tickets', function (): void {
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
    $client = Client::query()->create([
        'client_code' => 'YUM-CLI-2026-0098',
        'type' => 'organization',
        'name' => 'Support Edit Corp',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    $contract = MaintenanceContract::query()->create([
        'contract_reference' => 'YUM-MNT-2026-0098',
        'client_id' => $client->id,
        'managed_application' => 'Old App',
        'contract_type' => 'Standard Care',
        'start_date' => '2026-01-01',
        'end_date' => '2026-12-31',
        'renewal_date' => '2026-12-31',
        'amount' => '100000.00',
        'billing_frequency' => 'monthly',
        'currency' => 'NGN',
        'status' => 'active',
    ]);

    $this->actingAs($admin)->put("/admin/maintenance/{$contract->id}", [
        'client_id' => $client->id,
        'managed_application' => 'New App Name',
        'contract_type' => 'Enterprise Care',
        'start_date' => '2026-01-01',
        'end_date' => '2027-01-01',
        'renewal_date' => '2027-01-01',
        'amount' => 250000,
        'billing_frequency' => 'annual',
        'currency' => 'NGN',
        'status' => 'pending_renewal',
    ])->assertRedirect()->assertSessionHas('success');

    expect($contract->fresh()->managed_application)->toBe('New App Name');

    $this->actingAs($admin)->delete("/admin/maintenance/{$contract->id}")
        ->assertRedirect('/admin/maintenance')
        ->assertSessionHas('success');
    expect($contract->fresh()->trashed())->toBeTrue();

    $ticket = SupportTicket::query()->create([
        'ticket_reference' => 'YUM-TKT-2026-0098',
        'client_id' => $client->id,
        'title' => 'Old Title',
        'description' => 'Old description',
        'channel' => 'email',
        'priority' => 'normal',
        'status' => 'open',
    ]);

    $this->actingAs($admin)->patch("/admin/tickets/{$ticket->id}", [
        'title' => 'Updated Ticket Title',
        'description' => 'Updated ticket description',
        'channel' => 'whatsapp',
        'status' => 'in_progress',
        'priority' => 'critical',
    ])->assertRedirect()->assertSessionHas('success');

    expect($ticket->fresh()->title)->toBe('Updated Ticket Title');
    expect($ticket->fresh()->channel)->toBe('whatsapp');

    $this->actingAs($admin)->delete("/admin/tickets/{$ticket->id}")
        ->assertRedirect('/admin/tickets')
        ->assertSessionHas('success');
    expect($ticket->fresh()->trashed())->toBeTrue();
});
