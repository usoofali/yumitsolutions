<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Domain\Finance\DocumentNumberGenerator;
use App\Domain\Finance\InvoiceService;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\MaintenanceContract;
use App\Models\MaintenancePackage;
use App\Models\Project;
use App\Notifications\ClientRenewalNoticeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->trim()->toString();

        $contracts = MaintenanceContract::query()
            ->with(['client:id,client_code,name', 'package:id,name'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $clients = Client::query()->where('status', 'active')->orderBy('name')->get(['id', 'client_code', 'name']);
        $projects = Project::query()->orderBy('title')->get(['id', 'client_id', 'project_code', 'title']);
        $packages = MaintenancePackage::query()->where('is_active', true)->get();

        return Inertia::render('admin/maintenance/Index', [
            'contracts' => $contracts,
            'clients' => $clients,
            'projects' => $projects,
            'packages' => $packages,
            'filters' => ['status' => $status],
        ]);
    }

    public function store(Request $request, DocumentNumberGenerator $numberGenerator): RedirectResponse
    {
        $validated = $this->validateContract($request);
        $validated['contract_reference'] = $numberGenerator->next('MNT');

        $contract = MaintenanceContract::query()->create($validated);

        AuditLogger::log('maintenance.created', $contract, [
            'contract_reference' => $contract->contract_reference,
            'managed_application' => $contract->managed_application,
        ]);

        return redirect()
            ->route('admin.maintenance.show', $contract)
            ->with('success', "Maintenance contract {$contract->contract_reference} created.");
    }

    public function show(MaintenanceContract $maintenance): Response
    {
        $maintenance->load(['client', 'project', 'package', 'tickets.assignee:id,name']);

        $clients = Client::query()
            ->where(fn ($q) => $q->where('status', 'active')->orWhere('id', $maintenance->client_id))
            ->orderBy('name')
            ->get(['id', 'client_code', 'name']);
        $projects = Project::query()->orderBy('title')->get(['id', 'client_id', 'project_code', 'title']);
        $packages = MaintenancePackage::query()->where('is_active', true)->get();

        return Inertia::render('admin/maintenance/Show', [
            'contract' => $maintenance,
            'clients' => $clients,
            'projects' => $projects,
            'packages' => $packages,
        ]);
    }

    public function update(Request $request, MaintenanceContract $maintenance): RedirectResponse
    {
        $validated = $this->validateContract($request);
        $maintenance->update($validated);

        AuditLogger::log('maintenance.updated', $maintenance, [
            'contract_reference' => $maintenance->contract_reference,
            'status' => $maintenance->status,
        ]);

        return back()->with('success', "Contract {$maintenance->contract_reference} updated.");
    }

    public function destroy(MaintenanceContract $maintenance): RedirectResponse
    {
        $ref = $maintenance->contract_reference;
        $maintenance->delete();

        AuditLogger::log('maintenance.deleted', $maintenance, ['contract_reference' => $ref]);

        return redirect()
            ->route('admin.maintenance.index')
            ->with('success', "Maintenance contract {$ref} deleted.");
    }

    public function generateInvoice(MaintenanceContract $maintenance, InvoiceService $invoiceService): RedirectResponse
    {
        $invoice = $invoiceService->create([
            'client_id' => $maintenance->client_id,
            'project_id' => $maintenance->project_id,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'description' => "Maintenance Renewal ({$maintenance->contract_reference}) — {$maintenance->managed_application}",
            'currency' => $maintenance->currency,
            'tax_rate' => 0,
            'status' => 'draft',
        ], [
            [
                'description' => "{$maintenance->contract_type} Maintenance ({$maintenance->billing_frequency}) — {$maintenance->managed_application}",
                'quantity' => 1,
                'unit_price' => (float) $maintenance->amount,
            ],
        ]);

        AuditLogger::log('maintenance.invoice_generated', $maintenance, [
            'invoice_number' => $invoice->invoice_number,
        ]);

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', "Draft renewal invoice {$invoice->invoice_number} generated for review.");
    }

    public function sendRenewalNotice(MaintenanceContract $maintenance): RedirectResponse
    {
        $maintenance->loadMissing('client');
        $email = $maintenance->client->email;

        if (blank($email)) {
            return back()->withErrors(['email' => 'This client does not have an email address on file.']);
        }

        Notification::route('mail', $email)
            ->notify(new ClientRenewalNoticeNotification($maintenance));

        $maintenance->client->communications()->create([
            'project_id' => $maintenance->project_id,
            'user_id' => Auth::id(),
            'channel' => 'email',
            'subject' => "Advance renewal notice sent ({$maintenance->contract_reference})",
            'summary' => "Sent advance renewal notification for {$maintenance->managed_application} (due {$maintenance->renewal_date->format('d M Y')}) to {$email}.",
            'communicated_at' => now(),
        ]);

        AuditLogger::log('maintenance.renewal_notice_sent', $maintenance, ['email' => $email]);

        return back()->with('success', "Advance renewal notice sent to {$email}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateContract(Request $request): array
    {
        return $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'maintenance_package_id' => ['nullable', 'integer', 'exists:maintenance_packages,id'],
            'managed_application' => ['required', 'string', 'max:200'],
            'contract_type' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'renewal_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'billing_frequency' => ['required', 'string', Rule::in(['monthly', 'quarterly', 'annual'])],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'scope_of_support' => ['nullable', 'string'],
            'service_level' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'string', Rule::in(['active', 'pending_renewal', 'expired', 'cancelled'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
