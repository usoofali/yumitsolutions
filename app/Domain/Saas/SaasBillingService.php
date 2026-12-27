<?php

namespace App\Domain\Saas;

use App\Domain\Auth\AuditLogger;
use App\Domain\Finance\InvoiceService;
use App\Domain\Finance\QuotationService;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\SaasSubscription;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class SaasBillingService
{
    public function __construct(
        private readonly QuotationService $quotationService,
        private readonly InvoiceService $invoiceService,
    ) {}

    /**
     * @param  array{
     *     include?: array{setup?: bool, subscription?: bool, hosting?: bool, domain?: bool, ssl?: bool, maintenance?: bool},
     *     valid_until?: string|null,
     *     tax_rate?: float|int|null,
     *     payment_terms?: string|null,
     *     notes?: string|null,
     *     fee_overrides?: array<string, float|int|string|null>
     * }  $options
     */
    public function createOnboardingQuotation(SaasSubscription $subscription, array $options = []): Quotation
    {
        $subscription->loadMissing('product');

        $include = array_merge([
            'setup' => true,
            'subscription' => true,
            'hosting' => true,
            'domain' => true,
            'ssl' => true,
            'maintenance' => true,
        ], $options['include'] ?? []);

        $items = $this->buildItems(
            $subscription,
            includeSetup: (bool) ($include['setup'] ?? true),
            include: $include,
            feeOverrides: $options['fee_overrides'] ?? [],
        );

        if ($items === []) {
            throw new InvalidArgumentException('No billable items greater than zero were selected on this subscription.');
        }

        $quotation = $this->quotationService->create([
            'client_id' => $subscription->client_id,
            'quotation_date' => now()->toDateString(),
            'valid_until' => filled($options['valid_until'] ?? null)
                ? (string) $options['valid_until']
                : now()->addDays(30)->toDateString(),
            'currency' => $subscription->currency,
            'tax_rate' => (float) ($options['tax_rate'] ?? 0),
            'payment_terms' => filled($options['payment_terms'] ?? null)
                ? (string) $options['payment_terms']
                : '100% due before production deployment.',
            'notes' => filled($options['notes'] ?? null)
                ? (string) $options['notes']
                : "Onboarding Quotation for {$subscription->product->name} ({$subscription->subscription_code}).",
        ], $items);

        AuditLogger::log('saas.onboarding_quotation_created', $subscription, [
            'quotation_number' => $quotation->quotation_number,
        ]);

        return $quotation;
    }

    /**
     * @param  array{
     *     include?: array{setup?: bool, subscription?: bool, hosting?: bool, domain?: bool, ssl?: bool, maintenance?: bool},
     *     due_date?: string|null,
     *     tax_rate?: float|int|null,
     *     description?: string|null,
     *     fee_overrides?: array<string, float|int|string|null>
     * }  $options
     */
    public function createOnboardingInvoice(SaasSubscription $subscription, array $options = []): Invoice
    {
        $subscription->loadMissing('product');

        $include = array_merge([
            'setup' => true,
            'subscription' => true,
            'hosting' => true,
            'domain' => true,
            'ssl' => true,
            'maintenance' => true,
        ], $options['include'] ?? []);

        $items = $this->buildItems(
            $subscription,
            includeSetup: (bool) ($include['setup'] ?? true),
            include: $include,
            feeOverrides: $options['fee_overrides'] ?? [],
        );

        if ($items === []) {
            throw new InvalidArgumentException('No billable items greater than zero were selected on this subscription.');
        }

        $invoice = $this->invoiceService->create([
            'client_id' => $subscription->client_id,
            'invoice_date' => now()->toDateString(),
            'due_date' => filled($options['due_date'] ?? null)
                ? (string) $options['due_date']
                : now()->addDays(14)->toDateString(),
            'description' => filled($options['description'] ?? null)
                ? (string) $options['description']
                : "Onboarding & Deployment — {$subscription->product->name} ({$subscription->subscription_code})",
            'currency' => $subscription->currency,
            'tax_rate' => (float) ($options['tax_rate'] ?? 0),
            'status' => 'draft',
        ], $items);

        AuditLogger::log('saas.onboarding_invoice_created', $subscription, [
            'invoice_number' => $invoice->invoice_number,
        ]);

        return $invoice;
    }

    /**
     * @param  array{subscription?: bool, hosting?: bool, domain?: bool, ssl?: bool, maintenance?: bool}  $include
     * @param  array{
     *     due_date?: string|null,
     *     tax_rate?: float|int|null,
     *     description?: string|null,
     *     fee_overrides?: array<string, float|int|string|null>
     * }  $options
     */
    public function createRenewalInvoice(SaasSubscription $subscription, array $include, array $options = []): Invoice
    {
        $subscription->loadMissing('product');
        $items = $this->buildItems(
            $subscription,
            includeSetup: false,
            include: $include,
            feeOverrides: $options['fee_overrides'] ?? [],
        );

        if ($items === []) {
            throw new InvalidArgumentException('Please select at least one renewal item with a fee greater than zero.');
        }

        $invoice = $this->invoiceService->create([
            'client_id' => $subscription->client_id,
            'invoice_date' => now()->toDateString(),
            'due_date' => filled($options['due_date'] ?? null)
                ? (string) $options['due_date']
                : now()->addDays(14)->toDateString(),
            'description' => filled($options['description'] ?? null)
                ? (string) $options['description']
                : "SaaS Renewal — {$subscription->product->name} ({$subscription->subscription_code})",
            'currency' => $subscription->currency,
            'tax_rate' => (float) ($options['tax_rate'] ?? 0),
            'status' => 'draft',
        ], $items);

        AuditLogger::log('saas.renewal_invoice_created', $subscription, [
            'invoice_number' => $invoice->invoice_number,
            'included' => array_keys(array_filter($include)),
        ]);

        return $invoice;
    }

    /**
     * @param  array{
     *     mode?: string|null,
     *     duration_value?: int|null,
     *     duration_unit?: string|null,
     *     from_today?: bool,
     *     current_period_end?: string|null,
     *     next_billing_date?: string|null,
     *     extend_domain?: bool,
     *     domain_expiry_date?: string|null,
     *     extend_ssl?: bool,
     *     ssl_expiry_date?: string|null,
     *     status?: string|null
     * }  $options
     */
    public function advancePeriod(SaasSubscription $subscription, array $options = []): SaasSubscription
    {
        $oldPeriodEnd = $subscription->current_period_end->toDateString();
        $oldNextBilling = $subscription->next_billing_date->toDateString();

        $mode = $options['mode'] ?? 'duration';

        if ($mode === 'exact' && filled($options['current_period_end'] ?? null) && filled($options['next_billing_date'] ?? null)) {
            $newPeriodEnd = Carbon::parse((string) $options['current_period_end']);
            $newNextBilling = Carbon::parse((string) $options['next_billing_date']);
        } else {
            $defaultMonths = match ($subscription->billing_cycle) {
                'annual' => 12,
                'termly' => 4,
                'quarterly' => 3,
                'monthly' => 1,
                default => 12,
            };

            $value = max(1, (int) ($options['duration_value'] ?? $defaultMonths));
            $unit = (string) ($options['duration_unit'] ?? 'months');
            $fromToday = (bool) ($options['from_today'] ?? false);

            $basePeriodEnd = $fromToday ? now()->startOfDay() : $subscription->current_period_end->copy();
            $baseNextBilling = $fromToday ? now()->startOfDay() : $subscription->next_billing_date->copy();

            $newPeriodEnd = $this->addDuration($basePeriodEnd, $value, $unit);
            $newNextBilling = $this->addDuration($baseNextBilling, $value, $unit);
        }

        $updates = [
            'current_period_end' => $newPeriodEnd,
            'next_billing_date' => $newNextBilling,
            'status' => filled($options['status'] ?? null) ? (string) $options['status'] : 'active',
        ];

        if ((bool) ($options['extend_domain'] ?? false)) {
            $updates['domain_expiry_date'] = filled($options['domain_expiry_date'] ?? null)
                ? Carbon::parse((string) $options['domain_expiry_date'])
                : ($subscription->domain_expiry_date?->copy() ?? now()->startOfDay())->addYear();
        }

        if ((bool) ($options['extend_ssl'] ?? false)) {
            $updates['ssl_expiry_date'] = filled($options['ssl_expiry_date'] ?? null)
                ? Carbon::parse((string) $options['ssl_expiry_date'])
                : ($subscription->ssl_expiry_date?->copy() ?? now()->startOfDay())->addYear();
        }

        $subscription->update($updates);

        AuditLogger::log('saas.period_advanced', $subscription, [
            'mode' => $mode,
            'old_period_end' => $oldPeriodEnd,
            'new_period_end' => $subscription->current_period_end->toDateString(),
            'old_next_billing_date' => $oldNextBilling,
            'next_billing_date' => $subscription->next_billing_date->toDateString(),
            'status' => $subscription->status,
        ]);

        return $subscription;
    }

    private function addDuration(CarbonInterface $date, int $value, string $unit): CarbonInterface
    {
        return match ($unit) {
            'days' => $date->copy()->addDays($value),
            'weeks' => $date->copy()->addWeeks($value),
            'years' => $date->copy()->addYears($value),
            default => $date->copy()->addMonths($value),
        };
    }

    /**
     * @param  array{subscription?: bool, hosting?: bool, domain?: bool, ssl?: bool, maintenance?: bool}  $include
     * @param  array<string, float|int|string|null>  $feeOverrides
     * @return list<array{description: string, quantity: int, unit_price: float}>
     */
    private function buildItems(
        SaasSubscription $subscription,
        bool $includeSetup,
        array $include,
        array $feeOverrides = [],
    ): array {
        $productName = $subscription->product->name;
        $domainSuffix = filled($subscription->instance_domain) ? " ({$subscription->instance_domain})" : '';
        $cycleLabel = ucfirst($subscription->billing_cycle);
        $items = [];

        $resolveFee = static function (string $key, mixed $default) use ($feeOverrides): float {
            if (array_key_exists($key, $feeOverrides) && $feeOverrides[$key] !== null && $feeOverrides[$key] !== '') {
                return (float) $feeOverrides[$key];
            }

            return (float) $default;
        };

        $setupFee = $resolveFee('setup', $subscription->setup_fee);
        if ($includeSetup && $setupFee > 0) {
            $items[] = [
                'description' => "Initial Setup & Deployment — {$productName}{$domainSuffix}",
                'quantity' => 1,
                'unit_price' => $setupFee,
            ];
        }

        $subscriptionFee = $resolveFee('subscription', $subscription->subscription_fee);
        if (($include['subscription'] ?? false) && $subscriptionFee > 0) {
            $items[] = [
                'description' => "{$productName} — {$cycleLabel} SaaS Subscription{$domainSuffix}",
                'quantity' => 1,
                'unit_price' => $subscriptionFee,
            ];
        }

        $hostingFee = $resolveFee('hosting', $subscription->hosting_fee);
        if (($include['hosting'] ?? false) && $hostingFee > 0) {
            $items[] = [
                'description' => "Managed Cloud Hosting{$domainSuffix}",
                'quantity' => 1,
                'unit_price' => $hostingFee,
            ];
        }

        $domainFee = $resolveFee('domain', $subscription->domain_fee);
        if (($include['domain'] ?? false) && $domainFee > 0) {
            $items[] = [
                'description' => "Domain Name Registration / Renewal{$domainSuffix}",
                'quantity' => 1,
                'unit_price' => $domainFee,
            ];
        }

        $sslFee = $resolveFee('ssl', $subscription->ssl_fee);
        if (($include['ssl'] ?? false) && $sslFee > 0) {
            $items[] = [
                'description' => "SSL Security Certificate{$domainSuffix}",
                'quantity' => 1,
                'unit_price' => $sslFee,
            ];
        }

        $maintenanceFee = $resolveFee('maintenance', $subscription->maintenance_fee);
        if (($include['maintenance'] ?? false) && $maintenanceFee > 0) {
            $items[] = [
                'description' => "Maintenance & Technical Support — {$productName}",
                'quantity' => 1,
                'unit_price' => $maintenanceFee,
            ];
        }

        return $items;
    }
}
