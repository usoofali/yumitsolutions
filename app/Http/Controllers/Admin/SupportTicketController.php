<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Domain\Finance\DocumentNumberGenerator;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\MaintenanceContract;
use App\Models\Project;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SupportTicketController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->trim()->toString();
        $priority = $request->string('priority')->trim()->toString();

        $tickets = SupportTicket::query()
            ->with(['client:id,client_code,name', 'assignee:id,name', 'contract:id,contract_reference'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($priority !== '', fn ($q) => $q->where('priority', $priority))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $clients = Client::query()->orderBy('name')->get(['id', 'client_code', 'name']);
        $projects = Project::query()->orderBy('title')->get(['id', 'client_id', 'title']);
        $contracts = MaintenanceContract::query()->orderBy('contract_reference')->get(['id', 'client_id', 'contract_reference', 'managed_application']);
        $staff = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return Inertia::render('admin/tickets/Index', [
            'tickets' => $tickets,
            'clients' => $clients,
            'projects' => $projects,
            'contracts' => $contracts,
            'staff' => $staff,
            'filters' => ['status' => $status, 'priority' => $priority],
        ]);
    }

    public function store(Request $request, DocumentNumberGenerator $numberGenerator): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'maintenance_contract_id' => ['nullable', 'integer', 'exists:maintenance_contracts,id'],
            'title' => ['required', 'string', 'max:220'],
            'description' => ['required', 'string', 'max:5000'],
            'channel' => ['required', 'string', Rule::in(['portal', 'email', 'whatsapp', 'phone'])],
            'priority' => ['required', 'string', Rule::in(['low', 'normal', 'high', 'critical'])],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $ticket = SupportTicket::query()->create([
            ...$validated,
            'ticket_reference' => $numberGenerator->next('TKT'),
            'status' => empty($validated['assigned_to']) ? 'open' : 'assigned',
            'created_by' => Auth::id(),
        ]);

        AuditLogger::log('ticket.created', $ticket, [
            'ticket_reference' => $ticket->ticket_reference,
            'priority' => $ticket->priority,
        ]);

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('success', "Support ticket {$ticket->ticket_reference} created.");
    }

    public function show(SupportTicket $ticket): Response
    {
        $ticket->load(['client', 'project', 'contract', 'assignee:id,name', 'activities.user:id,name']);
        $staff = User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $contracts = MaintenanceContract::query()
            ->where('client_id', $ticket->client_id)
            ->orderBy('contract_reference')
            ->get(['id', 'client_id', 'contract_reference', 'managed_application']);

        return Inertia::render('admin/tickets/Show', [
            'ticket' => $ticket,
            'staff' => $staff,
            'contracts' => $contracts,
        ]);
    }

    public function update(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:220'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'channel' => ['sometimes', 'required', 'string', Rule::in(['portal', 'email', 'whatsapp', 'phone'])],
            'maintenance_contract_id' => ['sometimes', 'nullable', 'integer', 'exists:maintenance_contracts,id'],
            'status' => ['required', 'string', Rule::in(['open', 'assigned', 'in_progress', 'awaiting_client', 'resolved', 'closed'])],
            'priority' => ['required', 'string', Rule::in(['low', 'normal', 'high', 'critical'])],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'resolution_details' => ['nullable', 'string', 'max:5000'],
        ]);

        $resolvedAt = $ticket->resolved_at;
        if (in_array($validated['status'], ['resolved', 'closed'], true) && $resolvedAt === null) {
            $resolvedAt = now();
        }

        $ticket->update([
            ...$validated,
            'resolved_at' => $resolvedAt,
        ]);

        AuditLogger::log('ticket.updated', $ticket, ['status' => $ticket->status]);

        return back()->with('success', "Ticket {$ticket->ticket_reference} updated.");
    }

    public function destroy(SupportTicket $ticket): RedirectResponse
    {
        $ref = $ticket->ticket_reference;
        $ticket->delete();

        AuditLogger::log('ticket.deleted', $ticket, ['ticket_reference' => $ref]);

        return redirect()
            ->route('admin.tickets.index')
            ->with('success', "Support ticket {$ref} deleted.");
    }

    public function storeActivity(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'activity_type' => ['required', 'string', Rule::in(['investigation', 'fix', 'update', 'client_reply', 'note'])],
            'notes' => ['required', 'string', 'max:5000'],
            'time_spent_minutes' => ['nullable', 'integer', 'min:1'],
        ]);

        $ticket->activities()->create([
            ...$validated,
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', 'Support activity recorded.');
    }
}
