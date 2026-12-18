<?php

use App\Models\Client;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('registers a client with auto-generated code and detects duplicates', function (): void {
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();

    $this->actingAs($admin)
        ->post('/admin/clients', [
            'type' => 'organization',
            'name' => 'Zenith Logistics Ltd',
            'email' => 'ops@zenithlogistics.test',
            'phone' => '+2348099990001',
            'country' => 'Nigeria',
            'status' => 'active',
        ])
        ->assertRedirect();

    $client = Client::query()->where('email', 'ops@zenithlogistics.test')->firstOrFail();
    expect($client->client_code)->toStartWith('YUM-CLI-');

    // Duplicate email should be flagged unless confirmed
    $this->actingAs($admin)
        ->post('/admin/clients', [
            'type' => 'organization',
            'name' => 'Zenith Logistics Branch',
            'email' => 'ops@zenithlogistics.test',
            'country' => 'Nigeria',
            'status' => 'active',
        ])
        ->assertSessionHasErrors('duplicate');
});

it('converts a lead into a client and optional project', function (): void {
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();

    $lead = Lead::query()->create([
        'reference_number' => 'YUM-LD-2026-0150',
        'name' => 'Tunde Adeyemi',
        'email' => 'tunde@adeyemi.test',
        'phone' => '+2348022223333',
        'organization' => 'Adeyemi Holdings',
        'enquiry_type' => 'quotation',
        'description' => 'Need a custom ERP portal.',
        'source' => 'website',
        'priority' => 'high',
        'status' => 'proposal_sent',
    ]);

    $this->actingAs($admin)
        ->post("/admin/leads/{$lead->id}/convert", [
            'create_project' => true,
            'project_title' => 'Adeyemi Custom ERP Portal',
        ])
        ->assertRedirect();

    $lead->refresh();
    expect($lead->status)->toBe('converted');
    expect($lead->converted_client_id)->not->toBeNull();

    $project = Project::query()->where('lead_id', $lead->id)->first();
    expect($project)->not->toBeNull();
    expect($project->project_code)->toStartWith('YUM-PRJ-');
    expect($project->title)->toBe('Adeyemi Custom ERP Portal');
});

it('manages project milestones, tasks, communications, and protected documents', function (): void {
    Storage::fake('local');
    $admin = User::query()->where('email', 'admin@yumitsolutions.com')->firstOrFail();

    $client = Client::query()->create([
        'client_code' => 'YUM-CLI-2026-0001',
        'type' => 'organization',
        'name' => 'Alpha Corp',
        'country' => 'Nigeria',
        'status' => 'active',
    ]);

    $project = Project::query()->create([
        'project_code' => 'YUM-PRJ-2026-0001',
        'client_id' => $client->id,
        'title' => 'Alpha Web Platform',
        'currency' => 'NGN',
        'status' => 'in_progress',
        'progress_percentage' => 25,
    ]);

    $this->actingAs($admin)
        ->post("/admin/projects/{$project->id}/milestones", [
            'title' => 'Architecture Sign-off',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post("/admin/projects/{$project->id}/tasks", [
            'title' => 'Configure MySQL schema',
            'priority' => 'high',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post("/admin/clients/{$client->id}/communications", [
            'channel' => 'whatsapp',
            'subject' => 'Kickoff Confirmation',
            'summary' => 'Client approved milestone schedule.',
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->post('/admin/documents', [
            'documentable_type' => 'client',
            'documentable_id' => $client->id,
            'category' => 'agreement',
            'title' => 'Signed MSA',
            'file' => UploadedFile::fake()->create('msa.pdf', 120, 'application/pdf'),
        ])
        ->assertRedirect();

    expect($project->milestones()->count())->toBe(1);
    expect($project->tasks()->count())->toBe(1);
    expect($client->communications()->count())->toBe(1);
    expect($client->documents()->count())->toBe(1);
});

it('blocks technical support from creating clients', function (): void {
    $supportUser = User::factory()->create(['is_active' => true]);
    $supportRole = Role::query()->where('slug', 'technical-support')->firstOrFail();
    $supportUser->roles()->attach($supportRole->id);

    $this->actingAs($supportUser)
        ->post('/admin/clients', [
            'type' => 'individual',
            'name' => 'Unauthorized Client',
            'country' => 'Nigeria',
            'status' => 'active',
        ])
        ->assertForbidden();
});
