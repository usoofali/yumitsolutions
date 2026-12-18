<?php

use App\Models\ActivityLog;
use App\Models\Lead;
use App\Models\Role;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\CompanySettingsSeeder;
use Database\Seeders\PublicContentSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolesAndPermissionsSeeder::class,
        CompanySettingsSeeder::class,
        PublicContentSeeder::class,
    ]);
});

it('redirects guests away from the admin portal', function (): void {
    $this->get('/admin')->assertRedirect('/login');
});

it('allows super admin to access admin modules and mutate records with audit logs', function (): void {
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
    $category = ServiceCategory::query()->firstOrFail();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();

    $this->actingAs($admin)
        ->post('/admin/services', [
            'service_category_id' => $category->id,
            'name' => 'Cloud Migration Advisory',
            'pricing_method' => 'fixed',
            'default_price' => '450000.00',
            'currency' => 'NGN',
            'is_active' => true,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('services', ['name' => 'Cloud Migration Advisory']);
    expect(ActivityLog::query()->where('action', 'service.created')->exists())->toBeTrue();
});

it('enforces role-based permissions on restricted admin routes', function (): void {
    $supportUser = User::factory()->create(['is_active' => true]);
    $supportRole = Role::query()->where('slug', 'technical-support')->firstOrFail();
    $supportUser->roles()->attach($supportRole->id);

    $this->actingAs($supportUser)->get('/admin')->assertOk();
    $this->actingAs($supportUser)->get('/admin/settings')->assertForbidden();
    $this->actingAs($supportUser)->get('/admin/users')->assertForbidden();
});

it('allows admin to update lead status', function (): void {
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
    $lead = Lead::query()->create([
        'reference_number' => 'YUM-LD-2026-0099',
        'name' => 'Test Client',
        'email' => 'client@example.com',
        'enquiry_type' => 'contact',
        'description' => 'Looking for software maintenance support.',
        'source' => 'website',
        'priority' => 'normal',
        'status' => 'new',
    ]);

    $this->actingAs($admin)
        ->patch("/admin/leads/{$lead->id}", [
            'status' => 'contacted',
            'priority' => 'high',
            'assigned_to' => $admin->id,
            'internal_notes' => 'Called and scheduled discovery.',
        ])
        ->assertRedirect();

    expect($lead->fresh()->status)->toBe('contacted');
    expect($lead->fresh()->priority)->toBe('high');
});

it('downloads the redesigned official company letterhead pdf', function (): void {
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();

    $this->actingAs($admin)
        ->get('/admin/settings/letterhead')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});
