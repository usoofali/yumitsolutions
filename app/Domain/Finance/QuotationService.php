<?php

namespace App\Domain\Finance;

use App\Domain\Auth\AuditLogger;
use App\Domain\Settings\CompanySettingsService;
use App\Models\Invoice;
use App\Models\Quotation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QuotationService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numberGenerator,
        private readonly CompanySettingsService $settingsService,
        private readonly InvoiceService $invoiceService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{service_id?: int|null, description: string, quantity: numeric-string|int|float, unit_price: numeric-string|int|float}>  $items
     */
    public function create(array $data, array $items): Quotation
    {
        $totals = FinancialCalculator::calculate(
            $items,
            $data['discount_amount'] ?? 0,
            $data['tax_rate'] ?? 0,
        );

        $prefix = (string) $this->settingsService->get('quotation_prefix', 'QTN');

        return DB::transaction(function () use ($data, $totals, $prefix): Quotation {
            $quotation = Quotation::query()->create([
                'quotation_number' => $this->numberGenerator->next($prefix),
                'client_id' => $data['client_id'],
                'project_id' => $data['project_id'] ?? null,
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'currency' => $data['currency'],
                'subtotal' => $totals['subtotal'],
                'discount_amount' => $totals['discount_amount'],
                'tax_rate' => $totals['tax_rate'],
                'tax_amount' => $totals['tax_amount'],
                'grand_total' => $totals['grand_total'],
                'status' => $data['status'] ?? 'draft',
                'payment_terms' => $data['payment_terms'] ?? null,
                'terms_and_conditions' => $data['terms_and_conditions'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $quotation->items()->createMany($totals['items']);

            AuditLogger::log('quotation.created', $quotation, [
                'quotation_number' => $quotation->quotation_number,
                'grand_total' => $quotation->grand_total,
                'currency' => $quotation->currency,
            ]);

            return $quotation;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{service_id?: int|null, description: string, quantity: numeric-string|int|float, unit_price: numeric-string|int|float}>  $items
     */
    public function update(Quotation $quotation, array $data, array $items): Quotation
    {
        if ($quotation->status === 'converted') {
            throw new InvalidArgumentException('Converted quotations cannot be edited.');
        }

        $totals = FinancialCalculator::calculate(
            $items,
            $data['discount_amount'] ?? 0,
            $data['tax_rate'] ?? 0,
        );

        return DB::transaction(function () use ($quotation, $data, $totals): Quotation {
            $quotation->update([
                'client_id' => $data['client_id'],
                'project_id' => $data['project_id'] ?? null,
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'currency' => $data['currency'],
                'subtotal' => $totals['subtotal'],
                'discount_amount' => $totals['discount_amount'],
                'tax_rate' => $totals['tax_rate'],
                'tax_amount' => $totals['tax_amount'],
                'grand_total' => $totals['grand_total'],
                'status' => $data['status'] ?? $quotation->status,
                'payment_terms' => $data['payment_terms'] ?? null,
                'terms_and_conditions' => $data['terms_and_conditions'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $quotation->items()->delete();
            $quotation->items()->createMany($totals['items']);

            AuditLogger::log('quotation.updated', $quotation, [
                'quotation_number' => $quotation->quotation_number,
                'grand_total' => $quotation->grand_total,
                'currency' => $quotation->currency,
            ]);

            return $quotation->fresh(['items']) ?? $quotation;
        });
    }

    public function convertToInvoice(Quotation $quotation, ?string $dueDate = null): Invoice
    {
        if ($quotation->status === 'converted' || $quotation->invoice()->exists()) {
            throw new InvalidArgumentException('This quotation has already been converted to an invoice.');
        }

        return DB::transaction(function () use ($quotation, $dueDate): Invoice {
            $quotation->loadMissing('items');

            $items = $quotation->items->map(fn ($item): array => [
                'service_id' => $item->service_id,
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
            ])->all();

            $invoice = $this->invoiceService->create([
                'client_id' => $quotation->client_id,
                'project_id' => $quotation->project_id,
                'quotation_id' => $quotation->id,
                'invoice_date' => now()->toDateString(),
                'due_date' => $dueDate ?? now()->addDays(14)->toDateString(),
                'description' => "Converted from Quotation {$quotation->quotation_number}",
                'currency' => $quotation->currency,
                'discount_amount' => $quotation->discount_amount,
                'tax_rate' => $quotation->tax_rate,
                'payment_instructions' => $this->settingsService->get('invoice_payment_terms'),
                'terms_and_conditions' => $quotation->terms_and_conditions,
                'status' => 'draft',
            ], $items);

            $quotation->update(['status' => 'converted']);

            AuditLogger::log('quotation.converted', $quotation, [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
            ]);

            return $invoice;
        });
    }
}
