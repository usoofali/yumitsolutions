<?php

namespace App\Domain\Finance;

use App\Domain\Auth\AuditLogger;
use App\Domain\Settings\CompanySettingsService;
use App\Models\CompanyBankAccount;
use App\Models\CreditNote;
use App\Models\Invoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InvoiceService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numberGenerator,
        private readonly CompanySettingsService $settingsService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{service_id?: int|null, description: string, quantity: numeric-string|int|float, unit_price: numeric-string|int|float}>  $items
     */
    public function create(array $data, array $items): Invoice
    {
        $totals = FinancialCalculator::calculate(
            $items,
            $data['discount_amount'] ?? 0,
            $data['tax_rate'] ?? 0,
        );

        $prefix = (string) $this->settingsService->get('invoice_prefix', 'INV');

        return DB::transaction(function () use ($data, $totals, $prefix): Invoice {
            $status = ($data['status'] ?? 'draft') === 'issued' ? 'issued' : 'draft';
            $bankAccountId = ! empty($data['company_bank_account_id'])
                ? (int) $data['company_bank_account_id']
                : CompanyBankAccount::defaultForCurrency((string) $data['currency'])?->id;

            $invoice = Invoice::query()->create([
                'invoice_number' => $this->numberGenerator->next($prefix),
                'client_id' => $data['client_id'],
                'project_id' => $data['project_id'] ?? null,
                'quotation_id' => $data['quotation_id'] ?? null,
                'company_bank_account_id' => $bankAccountId,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'description' => $data['description'] ?? null,
                'currency' => $data['currency'],
                'subtotal' => $totals['subtotal'],
                'discount_amount' => $totals['discount_amount'],
                'tax_rate' => $totals['tax_rate'],
                'tax_amount' => $totals['tax_amount'],
                'total_payable' => $totals['grand_total'],
                'amount_paid' => '0.00',
                'outstanding_balance' => $totals['grand_total'],
                'status' => $status,
                'payment_instructions' => $data['payment_instructions'] ?? null,
                'terms_and_conditions' => $data['terms_and_conditions'] ?? null,
                'issued_at' => $status === 'issued' ? now() : null,
                'created_by' => Auth::id(),
            ]);

            $invoice->items()->createMany($totals['items']);

            AuditLogger::log('invoice.created', $invoice, [
                'invoice_number' => $invoice->invoice_number,
                'total_payable' => $invoice->total_payable,
                'currency' => $invoice->currency,
            ]);

            return $invoice;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{service_id?: int|null, description: string, quantity: numeric-string|int|float, unit_price: numeric-string|int|float}>  $items
     */
    public function update(Invoice $invoice, array $data, array $items): Invoice
    {
        if ($invoice->status === 'cancelled') {
            throw new InvalidArgumentException('Cancelled invoices cannot be edited.');
        }

        $totals = FinancialCalculator::calculate(
            $items,
            $data['discount_amount'] ?? 0,
            $data['tax_rate'] ?? 0,
        );

        $paidMinor = FinancialCalculator::toMinor($invoice->amount_paid);
        $newTotalMinor = FinancialCalculator::toMinor($totals['grand_total']);
        if ($newTotalMinor < $paidMinor) {
            throw new InvalidArgumentException('Invoice total cannot be less than the amount already paid.');
        }

        return DB::transaction(function () use ($invoice, $data, $totals): Invoice {
            $invoice->update([
                'client_id' => $data['client_id'],
                'project_id' => $data['project_id'] ?? null,
                'company_bank_account_id' => array_key_exists('company_bank_account_id', $data)
                    ? ($data['company_bank_account_id'] ?: null)
                    : $invoice->company_bank_account_id,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'description' => $data['description'] ?? null,
                'currency' => $data['currency'],
                'subtotal' => $totals['subtotal'],
                'discount_amount' => $totals['discount_amount'],
                'tax_rate' => $totals['tax_rate'],
                'tax_amount' => $totals['tax_amount'],
                'total_payable' => $totals['grand_total'],
                'payment_instructions' => $data['payment_instructions'] ?? null,
                'terms_and_conditions' => $data['terms_and_conditions'] ?? null,
            ]);

            $invoice->items()->delete();
            $invoice->items()->createMany($totals['items']);

            $updated = $this->recalculateBalances($invoice);

            AuditLogger::log('invoice.updated', $updated, [
                'invoice_number' => $updated->invoice_number,
                'total_payable' => $updated->total_payable,
                'currency' => $updated->currency,
            ]);

            return $updated;
        });
    }

    public function issue(Invoice $invoice): Invoice
    {
        if (! $invoice->isMutable()) {
            throw new InvalidArgumentException('Only draft invoices can be issued.');
        }

        $invoice->update([
            'status' => 'issued',
            'issued_at' => now(),
        ]);

        AuditLogger::log('invoice.issued', $invoice, ['invoice_number' => $invoice->invoice_number]);

        return $invoice;
    }

    /**
     * Cancel an issued invoice or record a credit note with full audit history.
     */
    public function cancelOrCredit(Invoice $invoice, string $reason, ?string $creditAmount = null): CreditNote
    {
        if ($invoice->status === 'cancelled') {
            throw new InvalidArgumentException('Invoice is already cancelled.');
        }

        return DB::transaction(function () use ($invoice, $reason, $creditAmount): CreditNote {
            $amountMinor = $creditAmount !== null
                ? FinancialCalculator::toMinor($creditAmount)
                : FinancialCalculator::toMinor($invoice->outstanding_balance);

            if ($amountMinor <= 0) {
                $amountMinor = FinancialCalculator::toMinor($invoice->total_payable);
            }

            $creditNote = CreditNote::query()->create([
                'credit_note_number' => $this->numberGenerator->next('CRN'),
                'invoice_id' => $invoice->id,
                'client_id' => $invoice->client_id,
                'amount' => FinancialCalculator::fromMinor($amountMinor),
                'currency' => $invoice->currency,
                'reason' => $reason,
                'issued_at' => now(),
                'created_by' => Auth::id(),
            ]);

            if (FinancialCalculator::toMinor($invoice->amount_paid) === 0) {
                $invoice->update([
                    'status' => 'cancelled',
                    'outstanding_balance' => '0.00',
                ]);
            } else {
                $this->recalculateBalances($invoice);
            }

            AuditLogger::log('invoice.credit_note_issued', $invoice, [
                'credit_note_number' => $creditNote->credit_note_number,
                'amount' => $creditNote->amount,
                'reason' => $reason,
            ]);

            return $creditNote;
        });
    }

    public function recalculateBalances(Invoice $invoice): Invoice
    {
        $paidMinor = $invoice->paymentAllocations()
            ->get()
            ->sum(fn ($alloc): int => FinancialCalculator::toMinor($alloc->allocated_amount));

        $creditMinor = $invoice->creditNotes()
            ->get()
            ->sum(fn ($cn): int => FinancialCalculator::toMinor($cn->amount));

        $totalMinor = FinancialCalculator::toMinor($invoice->total_payable);
        $outstandingMinor = max(0, $totalMinor - $paidMinor - $creditMinor);

        $status = $invoice->status;
        if ($status !== 'cancelled' && $status !== 'draft') {
            if ($outstandingMinor === 0) {
                $status = 'paid';
            } elseif ($paidMinor > 0) {
                $status = 'partially_paid';
            } elseif ($invoice->due_date !== null && $invoice->due_date->isPast()) {
                $status = 'overdue';
            } else {
                $status = 'issued';
            }
        }

        $invoice->update([
            'amount_paid' => FinancialCalculator::fromMinor($paidMinor),
            'outstanding_balance' => FinancialCalculator::fromMinor($outstandingMinor),
            'status' => $status,
        ]);

        return $invoice->fresh() ?? $invoice;
    }
}
