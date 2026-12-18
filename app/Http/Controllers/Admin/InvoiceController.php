<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Finance\InvoiceService;
use App\Domain\Settings\CompanySettingsService;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Service;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->trim()->toString();

        $invoices = Invoice::query()
            ->with(['client:id,client_code,name', 'project:id,project_code,title'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $clients = Client::query()->where('status', 'active')->orderBy('name')->get(['id', 'client_code', 'name']);
        $projects = Project::query()->orderBy('title')->get(['id', 'client_id', 'project_code', 'title']);
        $services = Service::query()->active()->get(['id', 'name', 'default_price', 'currency']);

        return Inertia::render('admin/invoices/Index', [
            'invoices' => $invoices,
            'clients' => $clients,
            'projects' => $projects,
            'services' => $services,
            'filters' => ['status' => $status],
        ]);
    }

    public function store(Request $request, InvoiceService $invoiceService): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['draft', 'issued'])],
            'payment_instructions' => ['nullable', 'string', 'max:1000'],
            'terms_and_conditions' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['nullable', 'integer', 'exists:services,id'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $invoice = $invoiceService->create($validated, $validated['items']);

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} created.");
    }

    public function show(Invoice $invoice): Response
    {
        $invoice->load([
            'client',
            'project',
            'quotation:id,quotation_number',
            'items',
            'paymentAllocations.payment',
            'creditNotes',
        ]);

        return Inertia::render('admin/invoices/Show', [
            'invoice' => $invoice,
        ]);
    }

    public function issue(Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        $invoiceService->issue($invoice);

        return back()->with('success', "Invoice {$invoice->invoice_number} issued.");
    }

    public function cancel(Request $request, Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'amount' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $creditNote = $invoiceService->cancelOrCredit(
            $invoice,
            $validated['reason'],
            isset($validated['amount']) ? (string) $validated['amount'] : null,
        );

        return back()->with('success', "Credit Note {$creditNote->credit_note_number} recorded.");
    }

    public function pdf(Invoice $invoice, CompanySettingsService $settingsService): HttpResponse
    {
        $invoice->load(['client', 'project', 'items']);

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'company' => $settingsService->all(),
        ]);

        return $pdf->download("{$invoice->invoice_number}.pdf");
    }
}
