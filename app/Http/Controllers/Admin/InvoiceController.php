<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Domain\Finance\InvoiceService;
use App\Domain\Settings\CompanySettingsService;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CompanyBankAccount;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Service;
use App\Notifications\InvoicePaymentReminderNotification;
use App\Notifications\InvoiceSentToClientNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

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
        $bankAccounts = CompanyBankAccount::query()->active()->orderBy('currency')->orderByDesc('is_default')->orderBy('bank_name')->get();

        return Inertia::render('admin/invoices/Index', [
            'invoices' => $invoices,
            'clients' => $clients,
            'projects' => $projects,
            'services' => $services,
            'bankAccounts' => $bankAccounts,
            'filters' => ['status' => $status],
        ]);
    }

    public function store(Request $request, InvoiceService $invoiceService): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'company_bank_account_id' => ['nullable', 'integer', 'exists:company_bank_accounts,id'],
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
            'bankAccount',
            'items',
            'paymentAllocations.payment',
            'creditNotes',
        ]);

        $clients = Client::query()
            ->where(fn ($q) => $q->where('status', 'active')->orWhere('id', $invoice->client_id))
            ->orderBy('name')
            ->get(['id', 'client_code', 'name']);
        $projects = Project::query()->orderBy('title')->get(['id', 'client_id', 'project_code', 'title']);
        $services = Service::query()->active()->get(['id', 'name', 'default_price', 'currency']);
        $bankAccounts = CompanyBankAccount::query()->active()->orderBy('currency')->orderByDesc('is_default')->orderBy('bank_name')->get();

        return Inertia::render('admin/invoices/Show', [
            'invoice' => $invoice,
            'clients' => $clients,
            'projects' => $projects,
            'services' => $services,
            'bankAccounts' => $bankAccounts,
        ]);
    }

    public function update(Request $request, Invoice $invoice, InvoiceService $invoiceService): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'company_bank_account_id' => ['nullable', 'integer', 'exists:company_bank_accounts,id'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_instructions' => ['nullable', 'string', 'max:1000'],
            'terms_and_conditions' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => ['nullable', 'integer', 'exists:services,id'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $invoiceService->update($invoice, $validated, $validated['items']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Invoice {$invoice->invoice_number} updated.");
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        if ($invoice->paymentAllocations()->exists()) {
            return back()->with('error', 'Invoices with recorded payments cannot be deleted. Remove or reverse the payments first.');
        }

        $number = $invoice->invoice_number;
        $invoice->delete();

        AuditLogger::log('invoice.deleted', $invoice, ['invoice_number' => $number]);

        return redirect()
            ->route('admin.invoices.index')
            ->with('success', "Invoice {$number} deleted.");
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
        $invoice->load(['client', 'project', 'bankAccount', 'items']);

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'company' => $settingsService->all(),
        ]);

        return $pdf->download("{$invoice->invoice_number}.pdf");
    }

    public function sendEmail(Invoice $invoice): RedirectResponse
    {
        $invoice->loadMissing('client');
        $email = $invoice->client->email;

        if (blank($email)) {
            return back()->withErrors(['email' => 'This client does not have an email address on file.']);
        }

        Notification::route('mail', $email)
            ->notify(new InvoiceSentToClientNotification($invoice));

        $invoice->client->communications()->create([
            'project_id' => $invoice->project_id,
            'user_id' => Auth::id(),
            'channel' => 'email',
            'subject' => "Invoice {$invoice->invoice_number} sent to client",
            'summary' => "Sent Invoice {$invoice->invoice_number} ({$invoice->currency} {$invoice->total_payable}) to {$email}.",
            'communicated_at' => now(),
        ]);

        AuditLogger::log('invoice.emailed', $invoice, ['email' => $email]);

        return back()->with('success', "Invoice {$invoice->invoice_number} sent to {$email}.");
    }

    public function sendReminder(Invoice $invoice): RedirectResponse
    {
        $invoice->loadMissing('client');
        $email = $invoice->client->email;

        if (blank($email)) {
            return back()->withErrors(['email' => 'This client does not have an email address on file.']);
        }

        $isOverdue = $invoice->status === 'overdue'
            || ($invoice->due_date !== null && $invoice->due_date->isPast());

        $type = $isOverdue ? 'overdue' : 'due';

        Notification::route('mail', $email)
            ->notify(new InvoicePaymentReminderNotification($invoice, $type));

        $invoice->client->communications()->create([
            'project_id' => $invoice->project_id,
            'user_id' => Auth::id(),
            'channel' => 'email',
            'subject' => "Payment reminder sent for {$invoice->invoice_number}",
            'summary' => "Sent {$type} payment reminder (Balance: {$invoice->currency} {$invoice->outstanding_balance}) to {$email}.",
            'communicated_at' => now(),
        ]);

        AuditLogger::log('invoice.reminder_sent', $invoice, ['email' => $email, 'type' => $type]);

        return back()->with('success', "Payment reminder for {$invoice->invoice_number} sent to {$email}.");
    }
}
