<?php

use App\Domain\Settings\CompanySettingsService;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds only users/roles and non-destructive company settings in production', function (): void {
    $settings = app(CompanySettingsService::class);
    $settings->setMany([
        'company_name' => ['group' => 'general', 'value' => 'Custom Production Name'],
    ]);

    app()->detectEnvironment(fn (): string => 'production');

    try {
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        expect(User::query()->where('email', 'admin@yumitsolutions.com')->exists())->toBeTrue();
        expect($settings->get('company_name'))->toBe('Custom Production Name');
        expect($settings->get('rc_number'))->toBe('8042677');
        expect(Service::query()->count())->toBe(0);
    } finally {
        app()->detectEnvironment(fn (): string => 'testing');
    }
});

it('seeds full sample catalog and packages in non-production environments', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('email', 'admin@yumitsolutions.com')->exists())->toBeTrue();
    expect(Service::query()->count())->toBeGreaterThan(0);
});
