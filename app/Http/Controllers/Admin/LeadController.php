<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Domain\CRM\LeadConversionService;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $leads = Lead::query()
            ->with(['service:id,name', 'assignee:id,name'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('reference_number', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('organization', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $staff = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('admin/leads/Index', [
            'leads' => $leads,
            'staff' => $staff,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['new', 'contacted', 'discussion', 'proposal_sent', 'negotiation', 'converted', 'lost'])],
            'priority' => ['required', 'string', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'follow_up_date' => ['nullable', 'date'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $lead->update($validated);

        AuditLogger::log('lead.updated', $lead, [
            'status' => $lead->status,
            'priority' => $lead->priority,
        ]);

        return back()->with('success', "Lead {$lead->reference_number} updated.");
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $reference = $lead->reference_number;
        $lead->delete();

        AuditLogger::log('lead.deleted', $lead, ['reference_number' => $reference]);

        return back()->with('success', "Lead {$reference} archived.");
    }

    public function convert(Request $request, Lead $lead, LeadConversionService $conversionService): RedirectResponse
    {
        $validated = $request->validate([
            'create_project' => ['boolean'],
            'project_title' => ['nullable', 'string', 'max:220'],
        ]);

        $client = $conversionService->convert(
            $lead,
            $request->boolean('create_project'),
            $validated['project_title'] ?? null,
        );

        return redirect()
            ->route('admin.clients.show', $client)
            ->with('success', "Lead {$lead->reference_number} converted to Client {$client->client_code}.");
    }
}
