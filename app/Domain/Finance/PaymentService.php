<?php

namespace App\Domain\Finance;

use App\Domain\Auth\AuditLogger;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numberGenerator,
        private readonly InvoiceService $invoiceService,
    ) {}

    /**
     * Record a client payment and optionally allocate to one or more invoices atomically.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array{invoice_id: int, amount: numeric-string|int|float}>  $allocations
     */
    public function record(array $data, array $allocations = []): Payment
    {
        $paymentMinor = FinancialCalculator::toMinor($data['amount']);
        if ($paymentMinor <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($data, $allocations, $paymentMinor): Payment {
            $allocatedSumMinor = 0;
            foreach ($allocations as $alloc) {
                $allocMinor = FinancialCalculator::toMinor($alloc['amount']);
                if ($allocMinor <= 0) {
                    throw new InvalidArgumentException('Allocation amount must be greater than zero.');
                }
                $allocatedSumMinor += $allocMinor;
            }

            if ($allocatedSumMinor > $paymentMinor) {
                throw new InvalidArgumentException('Total allocated amount cannot exceed the payment amount.');
            }

            $payment = Payment::query()->create([
                'payment_reference' => $this->numberGenerator->next('PAY'),
                'client_id' => $data['client_id'],
                'amount' => FinancialCalculator::fromMinor($paymentMinor),
                'unallocated_amount' => FinancialCalculator::fromMinor($paymentMinor - $allocatedSumMinor),
                'currency' => $data['currency'],
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'bank_details' => $data['bank_details'] ?? null,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => Auth::id(),
            ]);

            foreach ($allocations as $alloc) {
                $invoice = Invoice::query()->lockForUpdate()->findOrFail($alloc['invoice_id']);

                if ($invoice->client_id !== (int) $data['client_id']) {
                    throw new InvalidArgumentException("Invoice {$invoice->invoice_number} does not belong to the selected client.");
                }
                if ($invoice->currency !== $data['currency']) {
                    throw new InvalidArgumentException("Invoice {$invoice->invoice_number} currency ({$invoice->currency}) does not match payment currency.");
                }
                if ($invoice->status === 'draft' || $invoice->status === 'cancelled') {
                    throw new InvalidArgumentException("Cannot allocate payment to a {$invoice->status} invoice.");
                }

                $allocMinor = FinancialCalculator::toMinor($alloc['amount']);
                $outstandingMinor = FinancialCalculator::toMinor($invoice->outstanding_balance);

                if ($allocMinor > $outstandingMinor) {
                    throw new InvalidArgumentException("Allocation exceeds outstanding balance for {$invoice->invoice_number}.");
                }

                $payment->allocations()->create([
                    'invoice_id' => $invoice->id,
                    'allocated_amount' => FinancialCalculator::fromMinor($allocMinor),
                ]);

                $this->invoiceService->recalculateBalances($invoice);
            }

            AuditLogger::log('payment.recorded', $payment, [
                'payment_reference' => $payment->payment_reference,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
            ]);

            return $payment;
        });
    }

    /**
     * Update payment metadata and (when safe) amount.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Payment $payment, array $data): Payment
    {
        $newMinor = FinancialCalculator::toMinor($data['amount']);
        if ($newMinor <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        return DB::transaction(function () use ($payment, $data, $newMinor): Payment {
            $allocatedMinor = $payment->allocations()
                ->get()
                ->sum(fn ($alloc): int => FinancialCalculator::toMinor($alloc->allocated_amount));

            if ($newMinor < $allocatedMinor) {
                throw new InvalidArgumentException('Payment amount cannot be less than the amount already allocated to invoices.');
            }

            $payment->update([
                'amount' => FinancialCalculator::fromMinor($newMinor),
                'unallocated_amount' => FinancialCalculator::fromMinor($newMinor - $allocatedMinor),
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'bank_details' => $data['bank_details'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            AuditLogger::log('payment.updated', $payment, [
                'payment_reference' => $payment->payment_reference,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
            ]);

            return $payment->fresh() ?? $payment;
        });
    }

    /**
     * Reverse a payment, remove its allocations, and recalculate affected invoices.
     */
    public function delete(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $ref = $payment->payment_reference;
            $invoiceIds = $payment->allocations()->pluck('invoice_id')->unique()->all();

            $payment->allocations()->delete();
            $payment->delete();

            foreach ($invoiceIds as $invoiceId) {
                $invoice = Invoice::query()->find($invoiceId);
                if ($invoice !== null) {
                    $this->invoiceService->recalculateBalances($invoice);
                }
            }

            AuditLogger::log('payment.deleted', $payment, [
                'payment_reference' => $ref,
            ]);
        });
    }
}
