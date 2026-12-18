<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\MaintenanceContract;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\SaasSubscription;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function __invoke(): Response
    {
        $events = collect();

        Project::query()
            ->whereNotNull('expected_completion_date')
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->get(['id', 'project_code', 'title', 'expected_completion_date'])
            ->each(function (Project $p) use ($events): void {
                $events->push([
                    'type' => 'Project Deadline',
                    'title' => "{$p->project_code} — {$p->title}",
                    'date' => $p->expected_completion_date?->toDateString(),
                    'href' => "/admin/projects/{$p->id}",
                ]);
            });

        Invoice::query()
            ->whereNotNull('due_date')
            ->whereIn('status', ['issued', 'partially_paid', 'overdue'])
            ->get(['id', 'invoice_number', 'due_date'])
            ->each(function (Invoice $inv) use ($events): void {
                $events->push([
                    'type' => 'Invoice Due',
                    'title' => $inv->invoice_number,
                    'date' => $inv->due_date?->toDateString(),
                    'href' => "/admin/invoices/{$inv->id}",
                ]);
            });

        Quotation::query()
            ->whereNotNull('valid_until')
            ->whereIn('status', ['draft', 'sent'])
            ->get(['id', 'quotation_number', 'valid_until'])
            ->each(function (Quotation $q) use ($events): void {
                $events->push([
                    'type' => 'Quotation Expiry',
                    'title' => $q->quotation_number,
                    'date' => $q->valid_until?->toDateString(),
                    'href' => "/admin/quotations/{$q->id}",
                ]);
            });

        MaintenanceContract::query()
            ->whereIn('status', ['active', 'pending_renewal'])
            ->get(['id', 'contract_reference', 'managed_application', 'renewal_date'])
            ->each(function (MaintenanceContract $m) use ($events): void {
                $events->push([
                    'type' => 'Contract Renewal',
                    'title' => "{$m->contract_reference} — {$m->managed_application}",
                    'date' => $m->renewal_date->toDateString(),
                    'href' => "/admin/maintenance/{$m->id}",
                ]);
            });

        Lead::query()
            ->whereNotNull('follow_up_date')
            ->whereNotIn('status', ['converted', 'lost'])
            ->get(['id', 'reference_number', 'name', 'follow_up_date'])
            ->each(function (Lead $l) use ($events): void {
                $events->push([
                    'type' => 'Lead Follow-up',
                    'title' => "{$l->reference_number} — {$l->name}",
                    'date' => $l->follow_up_date?->toDateString(),
                    'href' => '/admin/leads',
                ]);
            });

        SaasSubscription::query()
            ->with('product:id,name')
            ->whereIn('status', ['trial', 'active', 'past_due'])
            ->get()
            ->each(function (SaasSubscription $s) use ($events): void {
                $events->push([
                    'type' => 'SaaS Renewal',
                    'title' => "{$s->subscription_code} — {$s->product->name}",
                    'date' => $s->next_billing_date->toDateString(),
                    'href' => "/admin/saas-subscriptions/{$s->id}",
                ]);
                if ($s->domain_expiry_date !== null) {
                    $events->push([
                        'type' => 'Domain Expiry',
                        'title' => "{$s->subscription_code} — {$s->instance_domain}",
                        'date' => $s->domain_expiry_date->toDateString(),
                        'href' => "/admin/saas-subscriptions/{$s->id}",
                    ]);
                }
                if ($s->ssl_expiry_date !== null) {
                    $events->push([
                        'type' => 'SSL Expiry',
                        'title' => "{$s->subscription_code} — {$s->instance_domain}",
                        'date' => $s->ssl_expiry_date->toDateString(),
                        'href' => "/admin/saas-subscriptions/{$s->id}",
                    ]);
                }
            });

        $sorted = $events->sortBy('date')->values();

        return Inertia::render('admin/calendar/Index', [
            'events' => $sorted,
        ]);
    }
}
