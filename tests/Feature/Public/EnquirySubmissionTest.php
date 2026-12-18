<?php

use App\Models\Lead;
use App\Models\Service;
use App\Notifications\NewLeadReceivedNotification;
use Database\Seeders\CompanySettingsSeeder;
use Database\Seeders\PublicContentSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        RolesAndPermissionsSeeder::class,
        CompanySettingsSeeder::class,
        PublicContentSeeder::class,
    ]);
});

it('records a website enquiry as a lead and sends notification', function (): void {
    Notification::fake();

    $service = Service::query()->firstOrFail();

    $response = $this->post('/contact', [
        'name' => 'Amina Bello',
        'email' => 'amina@example.com',
        'phone' => '+2348012345678',
        'organization' => 'Bello Ventures',
        'service_id' => $service->id,
        'enquiry_type' => 'quotation',
        'description' => 'We need a custom inventory and invoicing system for our branches.',
        'website_hp' => '',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $lead = Lead::query()->where('email', 'amina@example.com')->first();
    expect($lead)->not->toBeNull();
    expect($lead->reference_number)->toStartWith('YUM-LD-');
    expect($lead->priority)->toBe('high');
    expect($lead->status)->toBe('new');

    Notification::assertSentOnDemand(NewLeadReceivedNotification::class);
});

it('blocks honeypot spam submissions', function (): void {
    $response = $this->post('/contact', [
        'name' => 'Spam Bot',
        'email' => 'bot@spam.test',
        'enquiry_type' => 'contact',
        'description' => 'Automated spam message content here.',
        'website_hp' => 'http://spam.link',
    ]);

    $response->assertSessionHasErrors('website_hp');
    expect(Lead::query()->where('email', 'bot@spam.test')->exists())->toBeFalse();
});
