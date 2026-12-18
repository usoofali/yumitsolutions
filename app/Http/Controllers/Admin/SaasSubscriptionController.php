<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Auth\AuditLogger;
use App\Domain\Finance\DocumentNumberGenerator;
use App\Domain\Saas\SaasBillingService;
use App\Http\Controllers\Controller;
use App\Models\Client;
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

class SaasSubscriptionController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->trim()->toString();

        $subscriptions = SaasSubscription::query()
            ->with(['client:id,client_code,name', 'product:id,name'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $clients = Client::query()->where('status', 'active')->orderBy('name')->get(['id', 'client_code', 'name']);
        $products = SaasProduct::query()->active()->orderBy('name')->get();

        return Inertia::render('admin/saas/Subscriptions', [
            'subscriptions' => $subscriptions,
            'clients' => $clients,
            'products' => $products,
            'filters' => ['status' => $status],
        ]);
    }

    public function store(Request $request, DocumentNumberGenerator $numberGenerator): RedirectResponse
    {
        $validated = $this->validateSubscription($request);
        $validated['subscription_code'] = $numberGenerator->next('YUM-SAAS');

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

        return Inertia::render('admin/saas/Show', [
            'subscription' => $saasSubscription,
        ]);
    }

    public function update(Request $request, SaasSubscription $saasSubscription): RedirectResponse
    {
        $validated = $this->validateSubscription($request);
        $saasSubscription->update($validated);

        AuditLogger::log('saas_subscription.updated', $saasSubscription, [
            'status' => $saasSubscription->status,
        ]);

        return back()->with('success', "Subscription {$saasSubscription->subscription_code} updated.");
    }

    public function onboardingQuotation(SaasSubscription $saasSubscription, SaasBillingService $billingService): RedirectResponse
    {
        $quotation = $billingService->createOnboardingQuotation($saasSubscription);

        return redirect()
            ->route('admin.quotations.show', $quotation)
            ->with('success', "Onboarding Quotation {$quotation->quotation_number} created.");
    }

    public function onboardingInvoice(SaasSubscription $saasSubscription, SaasBillingService $billingService): RedirectResponse
    {
        $invoice = $billingService->createOnboardingInvoice($saasSubscription);

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', "Draft Onboarding Invoice {$invoice->invoice_number} created for review.");
    }

    public function renewalInvoice(Request $request, SaasSubscription $saasSubscription, SaasBillingService $billingService): RedirectResponse
    {
        $invoice = $billingService->createRenewalInvoice($saasSubscription, [
            'subscription' => $request->boolean('include_subscription', true),
            'hosting' => $request->boolean('include_hosting'),
            'domain' => $request->boolean('include_domain'),
            'ssl' => $request->boolean('include_ssl'),
            'maintenance' => $request->boolean('include_maintenance'),
        ]);

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', "Draft Renewal Invoice {$invoice->invoice_number} created for review.");
    }

    public function sendRenewalNotice(SaasSubscription $saasSubscription): RedirectResponse
    {
        $saasSubscription->loadMissing(['client', 'product']);
        $email = $saasSubscription->client->email;

        if (blank($email)) {
            return back()->withErrors(['email' => 'This client does not have an email address on file.']);
        }

        Notification::route('mail', $email)
            ->notify(new SaasRenewalNoticeNotification($saasSubscription));

        $saasSubscription->client->communications()->create([
            'user_id' => Auth::id(),
            'channel' => 'email',
            'subject' => "SaaS renewal notice sent ({$saasSubscription->subscription_code})",
            'summary' => "Sent advance renewal notification for {$saasSubscription->product->name} ({$saasSubscription->instance_domain}) to {$email}.",
            'communicated_at' => now(),
        ]);

        AuditLogger::log('saas.renewal_notice_sent', $saasSubscription, ['email' => $email]);

        return back()->with('success', "Advance renewal notice sent to {$email}.");
    }

    public function advancePeriod(SaasSubscription $saasSubscription, SaasBillingService $billingService): RedirectResponse
    {
        $billingService->advancePeriod($saasSubscription);

        return back()->with('success', "Billing period advanced. Next renewal: {$saasSubscription->next_billing_date->toDateString()}.");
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
