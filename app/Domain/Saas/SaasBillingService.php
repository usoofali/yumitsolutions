<?php

namespace App\Domain\Saas;

use App\Domain\Auth\AuditLogger;
use App\Domain\Finance\InvoiceService;
use App\Domain\Finance\QuotationService;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\SaasSubscription;
use InvalidArgumentException;

class SaasBillingService
{
    public function __construct(
        private readonly QuotationService $quotationService,
        private readonly InvoiceService $invoiceService,
    ) {}

    public function createOnboardingQuotation(SaasSubscription $subscription): Quotation
    {
        $subscription->loadMissing('product');
        $items = $this->buildItems($subscription, includeSetup: true, include: [
            'subscription' => true,
            'hosting' => true,
            'domain' => true,
            'ssl' => true,
            'maintenance' => true,
        ]);

        if ($items === []) {
            throw new InvalidArgumentException('No billable items greater than zero were configured on this subscription.');
        }

        $quotation = $this->quotationService->create([
            'client_id' => $subscription->client_id,
            'quotation_date' => now()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(),
            'currency' => $subscription->currency,
            'tax_rate' => 0,
            'payment_terms' => '100% due before production deployment.',
            'notes' => "Onboarding Quotation for {$subscription->product->name} ({$subscription->subscription_code}).",
        ], $items);

        AuditLogger::log('saas.onboarding_quotation_created', $subscription, [
            'quotation_number' => $quotation->quotation_number,
        ]);

        return $quotation;
    }

    public function createOnboardingInvoice(SaasSubscription $subscription): Invoice
    {
        $subscription->loadMissing('product');
        $items = $this->buildItems($subscription, includeSetup: true, include: [
            'subscription' => true,
            'hosting' => true,
            'domain' => true,
            'ssl' => true,
            'maintenance' => true,
        ]);

        if ($items === []) {
            throw new InvalidArgumentException('No billable items greater than zero were configured on this subscription.');
        }

        $invoice = $this->invoiceService->create([
            'client_id' => $subscription->client_id,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'description' => "Onboarding & Deployment — {$subscription->product->name} ({$subscription->subscription_code})",
            'currency' => $subscription->currency,
            'tax_rate' => 0,
            'status' => 'draft',
        ], $items);

        AuditLogger::log('saas.onboarding_invoice_created', $subscription, [
            'invoice_number' => $invoice->invoice_number,
        ]);

        return $invoice;
    }

    /**
     * @param  array{subscription?: bool, hosting?: bool, domain?: bool, ssl?: bool, maintenance?: bool}  $include
     */
    public function createRenewalInvoice(SaasSubscription $subscription, array $include): Invoice
    {
        $subscription->loadMissing('product');
        $items = $this->buildItems($subscription, includeSetup: false, include: $include);

        if ($items === []) {
            throw new InvalidArgumentException('Please select at least one renewal item with a fee greater than zero.');
        }

        $invoice = $this->invoiceService->create([
            'client_id' => $subscription->client_id,
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'description' => "SaaS Renewal — {$subscription->product->name} ({$subscription->subscription_code})",
            'currency' => $subscription->currency,
            'tax_rate' => 0,
            'status' => 'draft',
        ], $items);

        AuditLogger::log('saas.renewal_invoice_created', $subscription, [
            'invoice_number' => $invoice->invoice_number,
            'included' => array_keys(array_filter($include)),
        ]);

        return $invoice;
    }

    public function advancePeriod(SaasSubscription $subscription): SaasSubscription
    {
        $months = match ($subscription->billing_cycle) {
            'annual' => 12,
            'termly' => 4,
            'quarterly' => 3,
            'monthly' => 1,
            default => 12,
        };

        $newPeriodEnd = $subscription->current_period_end->copy()->addMonths($months);
        $newNextBilling = $subscription->next_billing_date->copy()->addMonths($months);

        $subscription->update([
            'current_period_end' => $newPeriodEnd,
            'next_billing_date' => $newNextBilling,
            'status' => 'active',
        ]);

        AuditLogger::log('saas.period_advanced', $subscription, [
            'next_billing_date' => $newNextBilling->toDateString(),
        ]);

        return $subscription;
    }

    /**
     * @param  array{subscription?: bool, hosting?: bool, domain?: bool, ssl?: bool, maintenance?: bool}  $include
     * @return list<array{description: string, quantity: int, unit_price: float}>
     */
    private function buildItems(SaasSubscription $subscription, bool $includeSetup, array $include): array
    {
        $productName = $subscription->product->name;
        $domainSuffix = filled($subscription->instance_domain) ? " ({$subscription->instance_domain})" : '';
        $cycleLabel = ucfirst($subscription->billing_cycle);
        $items = [];

        if ($includeSetup && (float) $subscription->setup_fee > 0) {
            $items[] = [
                'description' => "Initial Setup & Deployment — {$productName}{$domainSuffix}",
                'quantity' => 1,
                'unit_price' => (float) $subscription->setup_fee,
            ];
        }

        if (($include['subscription'] ?? false) && (float) $subscription->subscription_fee > 0) {
            $items[] = [
                'description' => "{$productName} — {$cycleLabel} SaaS Subscription{$domainSuffix}",
                'quantity' => 1,
                'unit_price' => (float) $subscription->subscription_fee,
            ];
        }

        if (($include['hosting'] ?? false) && (float) $subscription->hosting_fee > 0) {
            $items[] = [
                'description' => "Managed Cloud Hosting{$domainSuffix}",
                'quantity' => 1,
                'unit_price' => (float) $subscription->hosting_fee,
            ];
        }

        if (($include['domain'] ?? false) && (float) $subscription->domain_fee > 0) {
            $items[] = [
                'description' => "Domain Name Registration / Renewal{$domainSuffix}",
                'quantity' => 1,
                'unit_price' => (float) $subscription->domain_fee,
            ];
        }

        if (($include['ssl'] ?? false) && (float) $subscription->ssl_fee > 0) {
            $items[] = [
                'description' => "SSL Security Certificate{$domainSuffix}",
                'quantity' => 1,
                'unit_price' => (float) $subscription->ssl_fee,
            ];
        }

        if (($include['maintenance'] ?? false) && (float) $subscription->maintenance_fee > 0) {
            $items[] = [
                'description' => "Maintenance & Technical Support — {$productName}",
                'quantity' => 1,
                'unit_price' => (float) $subscription->maintenance_fee,
            ];
        }

        return $items;
    }
}
