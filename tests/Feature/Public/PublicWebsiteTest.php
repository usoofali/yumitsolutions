<?php

use App\Models\PortfolioProject;
use Database\Seeders\CompanySettingsSeeder;
use Database\Seeders\PublicContentSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SaasProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolesAndPermissionsSeeder::class,
        CompanySettingsSeeder::class,
        PublicContentSeeder::class,
        SaasProductSeeder::class,
    ]);
});

it('renders all public corporate website pages', function (string $uri): void {
    $this->get($uri)->assertOk();
})->with([
    '/',
    '/about',
    '/services',
    '/services/custom-business-software',
    '/products',
    '/pricing',
    '/portfolio',
    '/portfolio/enterprise-operations-billing-platform',
    '/approach',
    '/insights',
    '/insights/why-software-maintenance-matters-more-than-launch-day',
    '/contact',
]);

it('hides confidential portfolio client names from public pages', function (): void {
    PortfolioProject::query()->create([
        'title' => 'Secret Core Banking Upgrade',
        'slug' => 'secret-core-banking-upgrade',
        'client_name' => 'Top Secret Bank Ltd',
        'is_client_confidential' => true,
        'category' => 'Cybersecurity',
        'summary' => 'Confidential security project.',
        'status' => 'published',
    ]);

    $response = $this->get('/portfolio/secret-core-banking-upgrade');

    $response->assertOk();
    $response->assertDontSee('Top Secret Bank Ltd');
    $response->assertSee('Confidential Client');
});

it('generates a valid xml sitemap', function (): void {
    $response = $this->get('/sitemap.xml');

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/xml');
    $response->assertSee('<urlset', false);
    $response->assertSee('/services/custom-business-software', false);
});
