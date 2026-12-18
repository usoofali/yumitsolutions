<?php

use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\CompanySettingsSeeder;
use Database\Seeders\PublicContentSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolesAndPermissionsSeeder::class,
        CompanySettingsSeeder::class,
        PublicContentSeeder::class,
    ]);
});

it('serves NGN for Nigerian visitors and USD for foreign visitors', function (): void {
    $this->withHeaders(['CF-IPCountry' => 'NG'])
        ->get('/services')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('visitorCurrency.code', 'NGN')
            ->where('visitorCurrency.symbol', '₦')
            ->where('visitorCurrency.isNigeria', true),
        );

    $this->withHeaders(['CF-IPCountry' => 'US'])
        ->get('/services')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('visitorCurrency.code', 'USD')
            ->where('visitorCurrency.symbol', '$')
            ->where('visitorCurrency.isNigeria', false),
        );
});

it('allows switching currency via POST /currency', function (): void {
    $this->post('/currency', ['currency' => 'USD'])->assertRedirect();

    $this->get('/services')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('visitorCurrency.code', 'USD')
            ->where('visitorCurrency.symbol', '$'),
        );
});

it('stores both Nigeria NGN and International USD prices on services', function (): void {
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();
    $category = ServiceCategory::query()->firstOrFail();

    $this->actingAs($admin)
        ->post('/admin/services', [
            'service_category_id' => $category->id,
            'name' => 'Dual Priced Advisory',
            'pricing_method' => 'fixed',
            'default_price' => '250000.00',
            'usd_price' => '400.00',
            'currency' => 'NGN',
            'is_active' => true,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('services', [
        'name' => 'Dual Priced Advisory',
        'default_price' => '250000.00',
        'usd_price' => '400.00',
    ]);
});
