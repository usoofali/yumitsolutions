<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Domain\Finance\DocumentNumberGenerator;
use App\Domain\Saas\SaasBillingService;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CompanyBankAccount;
use App\Models\SaasProduct;
use App\Models\SaasSubscription;
use App\Notifications\SaasRenewalNoticeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class SaasSubscriptionController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('search')->trim()->toString();

        $subscriptions = SaasSubscription::query()
            ->with(['client:id,client_code,name', 'product:id,name'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($inner) use ($search): void {
                    $inner->where('subscription_code', 'like', "%{$search}%")
                        ->orWhere('instance_domain', 'like', "%{$search}%")
                        ->orWhereHas('client', fn ($clientQuery) => $clientQuery->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('product', fn ($productQuery) => $productQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $clients = Client::query()->where('status', 'active')->orderBy('name')->get(['id', 'client_code', 'name']);
        $products = SaasProduct::query()->active()->orderBy('name')->get();

        return Inertia::render('admin/saas/Subscriptions', [
            'subscriptions' => $subscriptions,
            'clients' => $clients,
            'products' => $products,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request, DocumentNumberGenerator $numberGenerator): RedirectResponse
    {
        $validated = $this->validateSubscription($request);
        $validated['subscription_code'] = $numberGenerator->next('SAAS');

        $subscription = SaasSubscription::query()->create($validated);

        AuditLogger::log('saas_subscription.created', $subscription, [
            'subscription_code' => $subscription->subscription_code,
            'instance_domain' => $subscription->instance_domain,
        ]);

        return redirect()
            ->route('admin.saas-subscriptions.show', $subscription)
            ->with('success', "SaaS Subscription {$subscription->subscription_code} created.");
    }

    public function show(SaasSubscription $saasSubscription): Response
    {
        $saasSubscription->load(['client', 'product']);

        $clients = Client::query()
            ->where(function ($q) use ($saasSubscription): void {
                $q->where('status', 'active')
                    ->orWhere('id', $saasSubscription->client_id);
            })
            ->orderBy('name')
            ->get(['id', 'client_code', 'name']);

        $products = SaasProduct::query()
            ->where(function ($q) use ($saasSubscription): void {
                $q->where('is_active', true)
                    ->orWhere('id', $saasSubscription->saas_product_id);
            })
            ->orderBy('name')
            ->get();

        $bankAccounts = CompanyBankAccount::query()
            ->active()
            ->orderBy('currency')
            ->orderByDesc('is_default')
            ->orderBy('bank_name')
            ->get();

        return Inertia::render('admin/saas/Show', [
            'subscription' => $saasSubscription,
            'clients' => $clients,
            'products' => $products,
            'bankAccounts' => $bankAccounts,
        ]);
    }

    public function update(Request $request, SaasSubscription $saasSubscription): RedirectResponse
    {
        $validated = $this->validateSubscription($request);
        $saasSubscription->update($validated);

        AuditLogger::log('saas_subscription.updated', $saasSubscription, [
            'status' => $saasSubscription->status,
            'billing_cycle' => $saasSubscription->billing_cycle,
            'next_billing_date' => $saasSubscription->next_billing_date->toDateString(),
        ]);

        return back()->with('success', "Subscription {$saasSubscription->subscription_code} updated.");
    }

    public function destroy(SaasSubscription $saasSubscription): RedirectResponse
    {
        $code = $saasSubscription->subscription_code;
        $saasSubscription->delete();

        AuditLogger::log('saas_subscription.deleted', $saasSubscription, [
            'subscription_code' => $code,
        ]);

        return redirect()
            ->route('admin.saas-subscriptions.index')
            ->with('success', "Subscription {$code} deleted.");
    }

    public function onboardingQuotation(Request $request, SaasSubscription $saasSubscription, SaasBillingService $billingService): RedirectResponse
    {
        $validated = $request->validate([
            'include_setup' => ['nullable', 'boolean'],
            'include_subscription' => ['nullable', 'boolean'],
            'include_hosting' => ['nullable', 'boolean'],
            'include_domain' => ['nullable', 'boolean'],
            'include_ssl' => ['nullable', 'boolean'],
            'include_maintenance' => ['nullable', 'boolean'],
            'valid_until' => ['nullable', 'date'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_terms' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $include = [
            'setup' => $request->has('include_setup') ? $request->boolean('include_setup') : true,
            'subscription' => $request->has('include_subscription') ? $request->boolean('include_subscription') : true,
            'hosting' => $request->has('include_hosting') ? $request->boolean('include_hosting') : true,
            'domain' => $request->has('include_domain') ? $request->boolean('include_domain') : true,
            'ssl' => $request->has('include_ssl') ? $request->boolean('include_ssl') : true,
            'maintenance' => $request->has('include_maintenance') ? $request->boolean('include_maintenance') : true,
        ];

        try {
            $quotation = $billingService->createOnboardingQuotation($saasSubscription, [
                'include' => $include,
                'valid_until' => $validated['valid_until'] ?? null,
                'tax_rate' => $validated['tax_rate'] ?? 0,
                'payment_terms' => $validated['payment_terms'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['billing' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.quotations.show', $quotation)
            ->with('success', "Onboarding Quotation {$quotation->quotation_number} created.");
    }

    public function onboardingInvoice(Request $request, SaasSubscription $saasSubscription, SaasBillingService $billingService): RedirectResponse
    {
        $validated = $request->validate([
            'include_setup' => ['nullable', 'boolean'],
            'include_subscription' => ['nullable', 'boolean'],
            'include_hosting' => ['nullable', 'boolean'],
            'include_domain' => ['nullable', 'boolean'],
            'include_ssl' => ['nullable', 'boolean'],
            'include_maintenance' => ['nullable', 'boolean'],
            'due_date' => ['nullable', 'date'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $include = [
            'setup' => $request->has('include_setup') ? $request->boolean('include_setup') : true,
            'subscription' => $request->has('include_subscription') ? $request->boolean('include_subscription') : true,
            'hosting' => $request->has('include_hosting') ? $request->boolean('include_hosting') : true,
            'domain' => $request->has('include_domain') ? $request->boolean('include_domain') : true,
            'ssl' => $request->has('include_ssl') ? $request->boolean('include_ssl') : true,
            'maintenance' => $request->has('include_maintenance') ? $request->boolean('include_maintenance') : true,
        ];

        try {
            $invoice = $billingService->createOnboardingInvoice($saasSubscription, [
                'include' => $include,
                'due_date' => $validated['due_date'] ?? null,
                'tax_rate' => $validated['tax_rate'] ?? 0,
                'description' => $validated['description'] ?? null,
            ]);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['billing' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', "Draft Onboarding Invoice {$invoice->invoice_number} created for review.");
    }

    public function renewalInvoice(Request $request, SaasSubscription $saasSubscription, SaasBillingService $billingService): RedirectResponse
    {
        $validated = $request->validate([
            'include_subscription' => ['nullable', 'boolean'],
            'include_hosting' => ['nullable', 'boolean'],
            'include_domain' => ['nullable', 'boolean'],
            'include_ssl' => ['nullable', 'boolean'],
            'include_maintenance' => ['nullable', 'boolean'],
            'due_date' => ['nullable', 'date'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'fee_overrides' => ['nullable', 'array'],
            'fee_overrides.subscription' => ['nullable', 'numeric', 'min:0'],
            'fee_overrides.hosting' => ['nullable', 'numeric', 'min:0'],
            'fee_overrides.domain' => ['nullable', 'numeric', 'min:0'],
            'fee_overrides.ssl' => ['nullable', 'numeric', 'min:0'],
            'fee_overrides.maintenance' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $invoice = $billingService->createRenewalInvoice(
                $saasSubscription,
                [
                    'subscription' => $request->boolean('include_subscription', true),
                    'hosting' => $request->boolean('include_hosting'),
                    'domain' => $request->boolean('include_domain'),
                    'ssl' => $request->boolean('include_ssl'),
                    'maintenance' => $request->boolean('include_maintenance'),
                ],
                [
                    'due_date' => $validated['due_date'] ?? null,
                    'tax_rate' => $validated['tax_rate'] ?? 0,
                    'description' => $validated['description'] ?? null,
                    'fee_overrides' => $validated['fee_overrides'] ?? [],
                ],
            );
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['billing' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', "Draft Renewal Invoice {$invoice->invoice_number} created for review.");
    }

    public function sendRenewalNotice(Request $request, SaasSubscription $saasSubscription): RedirectResponse
    {
        $saasSubscription->loadMissing(['client', 'product']);

        $validated = $request->validate([
            'recipient_email' => ['nullable', 'email', 'max:200'],
            'subject' => ['nullable', 'string', 'max:200'],
            'notice_reason' => ['nullable', 'string', 'max:150'],
            'custom_message' => ['nullable', 'string', 'max:3000'],
            'include_fee_breakdown' => ['nullable', 'boolean'],
            'company_bank_account_id' => ['nullable', 'integer', 'exists:company_bank_accounts,id'],
        ]);

        $email = filled($validated['recipient_email'] ?? null)
            ? (string) $validated['recipient_email']
            : $saasSubscription->client->email;

        if (blank($email)) {
            return back()->withErrors(['recipient_email' => 'Please provide a recipient email address (this client does not have one on file).']);
        }

        $noticeReason = filled($validated['notice_reason'] ?? null)
            ? (string) $validated['notice_reason']
            : 'SaaS Subscription Renewal';

        $customSubject = filled($validated['subject'] ?? null) ? (string) $validated['subject'] : null;
        $customMessage = filled($validated['custom_message'] ?? null) ? (string) $validated['custom_message'] : null;
        $includeFeeBreakdown = $request->boolean('include_fee_breakdown');
        $bankAccount = ! empty($validated['company_bank_account_id'])
            ? CompanyBankAccount::query()->find($validated['company_bank_account_id'])
            : null;

        Notification::route('mail', $email)
            ->notify(new SaasRenewalNoticeNotification(
                subscription: $saasSubscription,
                noticeReason: $noticeReason,
                customSubject: $customSubject,
                customMessage: $customMessage,
                includeFeeBreakdown: $includeFeeBreakdown,
                bankAccount: $bankAccount,
            ));

        $logSubject = $customSubject ?? "SaaS renewal notice sent ({$saasSubscription->subscription_code})";

        $saasSubscription->client->communications()->create([
            'user_id' => Auth::id(),
            'channel' => 'email',
            'subject' => $logSubject,
            'summary' => "Sent {$noticeReason} notice for {$saasSubscription->product->name} ({$saasSubscription->instance_domain}) to {$email}.",
            'communicated_at' => now(),
        ]);

        AuditLogger::log('saas.renewal_notice_sent', $saasSubscription, [
            'email' => $email,
            'reason' => $noticeReason,
            'subject' => $logSubject,
        ]);

        return back()->with('success', "Renewal notice sent to {$email}.");
    }

    public function advancePeriod(Request $request, SaasSubscription $saasSubscription, SaasBillingService $billingService): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['nullable', 'string', Rule::in(['duration', 'exact'])],
            'duration_value' => ['nullable', 'integer', 'min:1', 'max:120'],
            'duration_unit' => ['nullable', 'string', Rule::in(['days', 'weeks', 'months', 'years'])],
            'from_today' => ['nullable', 'boolean'],
            'current_period_end' => ['nullable', 'required_if:mode,exact', 'date'],
            'next_billing_date' => ['nullable', 'required_if:mode,exact', 'date'],
            'extend_domain' => ['nullable', 'boolean'],
            'domain_expiry_date' => ['nullable', 'date'],
            'extend_ssl' => ['nullable', 'boolean'],
            'ssl_expiry_date' => ['nullable', 'date'],
            'status' => ['nullable', 'string', Rule::in(['trial', 'active', 'past_due', 'suspended', 'cancelled'])],
        ]);

        $billingService->advancePeriod($saasSubscription, [
            'mode' => $validated['mode'] ?? 'duration',
            'duration_value' => isset($validated['duration_value']) ? (int) $validated['duration_value'] : null,
            'duration_unit' => $validated['duration_unit'] ?? null,
            'from_today' => $request->boolean('from_today'),
            'current_period_end' => $validated['current_period_end'] ?? null,
            'next_billing_date' => $validated['next_billing_date'] ?? null,
            'extend_domain' => $request->boolean('extend_domain'),
            'domain_expiry_date' => $validated['domain_expiry_date'] ?? null,
            'extend_ssl' => $request->boolean('extend_ssl'),
            'ssl_expiry_date' => $validated['ssl_expiry_date'] ?? null,
            'status' => $validated['status'] ?? null,
        ]);

        return back()->with('success', "Billing period updated. Next renewal: {$saasSubscription->next_billing_date->toDateString()}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSubscription(Request $request): array
    {
        $data = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'saas_product_id' => ['required', 'integer', 'exists:saas_products,id'],
            'instance_domain' => ['nullable', 'string', 'max:200'],
            'billing_cycle' => ['required', 'string', Rule::in(['annual', 'termly', 'quarterly', 'monthly'])],
            'currency' => ['required', 'string', Rule::in(['NGN', 'USD'])],
            'setup_fee' => ['nullable', 'numeric', 'min:0'],
            'subscription_fee' => ['nullable', 'numeric', 'min:0'],
            'hosting_fee' => ['nullable', 'numeric', 'min:0'],
            'domain_fee' => ['nullable', 'numeric', 'min:0'],
            'ssl_fee' => ['nullable', 'numeric', 'min:0'],
            'maintenance_fee' => ['nullable', 'numeric', 'min:0'],
            'start_date' => ['required', 'date'],
            'current_period_end' => ['required', 'date'],
            'next_billing_date' => ['required', 'date'],
            'domain_expiry_date' => ['nullable', 'date'],
            'ssl_expiry_date' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(['trial', 'active', 'past_due', 'suspended', 'cancelled'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach (['setup_fee', 'subscription_fee', 'hosting_fee', 'domain_fee', 'ssl_fee', 'maintenance_fee'] as $field) {
            $data[$field] = $data[$field] ?? 0;
        }

        return $data;
    }
}
