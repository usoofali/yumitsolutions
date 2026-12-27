<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Domain\Finance\QuotationService;
use App\Domain\Settings\CompanySettingsService;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\Service;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class QuotationController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->trim()->toString();

        $quotations = Quotation::query()
            ->with(['client:id,client_code,name', 'project:id,project_code,title'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $clients = Client::query()->where('status', 'active')->orderBy('name')->get(['id', 'client_code', 'name']);
        $projects = Project::query()->orderBy('title')->get(['id', 'client_id', 'project_code', 'title']);
        $services = Service::query()->active()->get(['id', 'name', 'default_price', 'currency']);

        return Inertia::render('admin/quotations/Index', [
            'quotations' => $quotations,
            'clients' => $clients,
            'projects' => $projects,
            'services' => $services,
            'filters' => ['status' => $status],
        ]);
    }

    public function store(Request $request, QuotationService $quotationService): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date'],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_terms' => ['nullable', 'string', 'max:1000'],
            'terms_and_conditions' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['nullable', 'integer', 'exists:services,id'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $quotation = $quotationService->create($validated, $validated['items']);

        return redirect()
            ->route('admin.quotations.show', $quotation)
            ->with('success', "Quotation {$quotation->quotation_number} created.");
    }

    public function show(Quotation $quotation): Response
    {
        $quotation->load(['client', 'project', 'items', 'invoice:id,quotation_id,invoice_number']);

        $clients = Client::query()
            ->where(fn ($q) => $q->where('status', 'active')->orWhere('id', $quotation->client_id))
            ->orderBy('name')
            ->get(['id', 'client_code', 'name']);
        $projects = Project::query()->orderBy('title')->get(['id', 'client_id', 'project_code', 'title']);
        $services = Service::query()->active()->get(['id', 'name', 'default_price', 'currency']);

        return Inertia::render('admin/quotations/Show', [
            'quotation' => $quotation,
            'clients' => $clients,
            'projects' => $projects,
            'services' => $services,
        ]);
    }

    public function update(Request $request, Quotation $quotation, QuotationService $quotationService): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'quotation_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date'],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_terms' => ['nullable', 'string', 'max:1000'],
            'terms_and_conditions' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['nullable', 'integer', 'exists:services,id'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $quotationService->update($quotation, $validated, $validated['items']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Quotation {$quotation->quotation_number} updated.");
    }

    public function destroy(Quotation $quotation): RedirectResponse
    {
        if ($quotation->status === 'converted' || $quotation->invoice()->exists()) {
            return back()->with('error', 'Converted quotations linked to an invoice cannot be deleted.');
        }

        $number = $quotation->quotation_number;
        $quotation->delete();

        AuditLogger::log('quotation.deleted', $quotation, ['quotation_number' => $number]);

        return redirect()
            ->route('admin.quotations.index')
            ->with('success', "Quotation {$number} deleted.");
    }

    public function updateStatus(Request $request, Quotation $quotation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['draft', 'sent', 'accepted', 'rejected', 'expired'])],
        ]);

        $quotation->update(['status' => $validated['status']]);
        AuditLogger::log('quotation.status_updated', $quotation, ['status' => $validated['status']]);

        return back()->with('success', "Quotation {$quotation->quotation_number} marked as {$validated['status']}.");
    }

    public function convertToInvoice(Quotation $quotation, QuotationService $quotationService): RedirectResponse
    {
        $invoice = $quotationService->convertToInvoice($quotation);

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', "Quotation {$quotation->quotation_number} converted to Invoice {$invoice->invoice_number}.");
    }

    public function pdf(Quotation $quotation, CompanySettingsService $settingsService): HttpResponse
    {
        $quotation->load(['client', 'project', 'items']);

        $pdf = Pdf::loadView('pdf.quotation', [
            'quotation' => $quotation,
            'company' => $settingsService->all(),
        ]);

        return $pdf->download("{$quotation->quotation_number}.pdf");
    }
}
