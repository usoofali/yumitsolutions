<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Domain\CRM\ClientDuplicateDetector;
use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $clients = Client::query()
            ->withCount('projects')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('client_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/clients/Index', [
            'clients' => $clients,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request, ClientDuplicateDetector $duplicateDetector): RedirectResponse
    {
        $validated = $this->validateClient($request);

        if (! $request->boolean('confirm_duplicate')) {
            $duplicates = $duplicateDetector->findPotentialDuplicates(
                $validated['email'] ?? null,
                $validated['phone'] ?? null,
                $validated['name'],
            );

            if ($duplicates->isNotEmpty()) {
                $codes = $duplicates->pluck('client_code')->implode(', ');

                return back()->withErrors([
                    'duplicate' => "Potential duplicate client(s) found ({$codes}). Check 'Confirm creation despite duplicate' to proceed.",
                ]);
            }
        }

        $validated['client_code'] = Client::generateClientCode();
        $validated['registered_at'] ??= now()->toDateString();

        $client = Client::query()->create($validated);

        AuditLogger::log('client.created', $client, [
            'client_code' => $client->client_code,
            'name' => $client->name,
        ]);

        return redirect()->route('admin.clients.show', $client)->with('success', "Client {$client->client_code} registered.");
    }

    public function show(Client $client): Response
    {
        $client->load([
            'projects.assignee:id,name',
            'quotations',
            'invoices',
            'payments',
            'maintenanceContracts',
            'saasSubscriptions.product:id,name',
            'supportTickets',
            'communications.user:id,name',
            'communications.project:id,title',
            'documents.uploader:id,name',
        ]);

        return Inertia::render('admin/clients/Show', [
            'client' => $client,
            'summary' => [
                'total_projects' => $client->projects->count(),
                'total_business_value' => (string) $client->invoices->whereNotIn('status', ['draft', 'cancelled'])->sum('total_payable'),
                'outstanding_balance' => (string) $client->invoices->whereNotIn('status', ['draft', 'cancelled'])->sum('outstanding_balance'),
            ],
        ]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $validated = $this->validateClient($request);
        $client->update($validated);

        AuditLogger::log('client.updated', $client, ['client_code' => $client->client_code]);

        return back()->with('success', "Client {$client->client_code} updated.");
    }

    public function destroy(Client $client): RedirectResponse
    {
        $code = $client->client_code;
        $client->delete();

        AuditLogger::log('client.deleted', $client, ['client_code' => $code]);

        return redirect()->route('admin.clients.index')->with('success', "Client {$code} archived.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateClient(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'string', Rule::in(['individual', 'organization'])],
            'name' => ['required', 'string', 'max:200'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'whatsapp_number' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'country' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'business_category' => ['nullable', 'string', 'max:120'],
            'tax_id' => ['nullable', 'string', 'max:80'],
            'registered_at' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(['active', 'inactive', 'suspended'])],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
