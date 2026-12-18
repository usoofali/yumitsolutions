<?php

namespace App\Domain\CRM;

use App\Domain\Auth\AuditLogger;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LeadConversionService
{
    /**
     * Convert a qualified lead into a registered client (and optional initial project).
     */
    public function convert(Lead $lead, bool $createProject = false, ?string $projectTitle = null): Client
    {
        if ($lead->converted_client_id !== null) {
            throw new InvalidArgumentException('This lead has already been converted to a client.');
        }

        return DB::transaction(function () use ($lead, $createProject, $projectTitle): Client {
            $isOrganization = filled($lead->organization);

            $client = Client::query()->create([
                'client_code' => Client::generateClientCode(),
                'type' => $isOrganization ? 'organization' : 'individual',
                'name' => $isOrganization ? (string) $lead->organization : $lead->name,
                'contact_person' => $isOrganization ? $lead->name : null,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'whatsapp_number' => $lead->whatsapp_number,
                'registered_at' => now()->toDateString(),
                'status' => 'active',
                'internal_notes' => "Converted from Lead {$lead->reference_number}.\n\n{$lead->description}",
            ]);

            $lead->update([
                'status' => 'converted',
                'converted_client_id' => $client->id,
            ]);

            if ($createProject) {
                $title = filled($projectTitle)
                    ? (string) $projectTitle
                    : ($lead->service->name ?? "{$client->name} Technology Project");

                $project = Project::query()->create([
                    'project_code' => Project::generateProjectCode(),
                    'client_id' => $client->id,
                    'lead_id' => $lead->id,
                    'title' => $title,
                    'description' => $lead->description,
                    'status' => 'planning',
                    'currency' => 'NGN',
                    'assigned_to' => $lead->assigned_to,
                ]);

                AuditLogger::log('project.created', $project, ['from_lead' => $lead->reference_number]);
            }

            AuditLogger::log('lead.converted', $lead, [
                'client_id' => $client->id,
                'client_code' => $client->client_code,
            ]);

            return $client;
        });
    }
}
