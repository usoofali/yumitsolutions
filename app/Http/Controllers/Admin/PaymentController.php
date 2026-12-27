<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Finance\PaymentService;
use App\Domain\Settings\CompanySettingsService;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class PaymentController extends Controller
{
    public function index(): Response
    {
        $payments = Payment::query()
            ->with(['client:id,client_code,name', 'allocations.invoice:id,invoice_number'])
            ->latest('payment_date')
            ->paginate(15);

        $clients = Client::query()->where('status', 'active')->orderBy('name')->get(['id', 'client_code', 'name']);

        $openInvoices = Invoice::query()
            ->whereIn('status', ['issued', 'partially_paid', 'overdue'])
            ->where('outstanding_balance', '>', 0)
            ->get(['id', 'client_id', 'invoice_number', 'currency', 'outstanding_balance']);

        return Inertia::render('admin/payments/Index', [
            'payments' => $payments,
            'clients' => $clients,
            'openInvoices' => $openInvoices,
        ]);
    }

    public function store(Request $request, PaymentService $paymentService): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(['bank_transfer', 'cash', 'online', 'other'])],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'bank_details' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.invoice_id' => ['required', 'integer', 'exists:invoices,id'],
            'allocations.*.amount' => ['required', 'numeric', 'gt:0'],
        ]);

        $payment = $paymentService->record($validated, $validated['allocations'] ?? []);

        return back()->with('success', "Payment {$payment->payment_reference} recorded.");
    }

    public function update(Request $request, Payment $payment, PaymentService $paymentService): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in(['bank_transfer', 'cash', 'online', 'other'])],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'bank_details' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $paymentService->update($payment, $validated);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Payment {$payment->payment_reference} updated.");
    }

    public function destroy(Payment $payment, PaymentService $paymentService): RedirectResponse
    {
        $ref = $payment->payment_reference;
        $paymentService->delete($payment);

        return back()->with('success', "Payment {$ref} deleted and linked invoice balances updated.");
    }

    public function receipt(Payment $payment, CompanySettingsService $settingsService): HttpResponse
    {
        $payment->load(['client', 'allocations.invoice']);

        $pdf = Pdf::loadView('pdf.receipt', [
            'payment' => $payment,
            'company' => $settingsService->all(),
        ]);

        return $pdf->download("{$payment->payment_reference}-receipt.pdf");
    }
}
