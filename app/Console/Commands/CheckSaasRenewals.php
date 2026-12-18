<?php

namespace App\Console\Commands;

use App\Domain\Settings\CompanySettingsService;
use App\Models\SaasSubscription;
use App\Notifications\SaasRenewalNoticeNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class CheckSaasRenewals extends Command
{
    protected $signature = 'yum:check-saas-renewals {--days=14} {--notify-clients}';

    protected $description = 'Check for upcoming SaaS subscription, domain, and SSL renewals and send advance notifications.';

    public function handle(CompanySettingsService $settingsService): int
    {
        $days = (int) $this->option('days');
        $notifyClients = (bool) $this->option('notify-clients');
        $cutoff = now()->addDays($days)->toDateString();

        $subscriptions = SaasSubscription::query()
            ->with(['client', 'product'])
            ->whereIn('status', ['active', 'trial', 'past_due'])
            ->where(function ($query) use ($cutoff): void {
                $query->whereDate('next_billing_date', '<=', $cutoff)
                    ->orWhereDate('domain_expiry_date', '<=', $cutoff)
                    ->orWhereDate('ssl_expiry_date', '<=', $cutoff);
            })
            ->get();

        $companyEmail = (string) $settingsService->get('email', '');

        foreach ($subscriptions as $sub) {
            $reasons = [];
            if ($sub->next_billing_date->toDateString() <= $cutoff) {
                $reasons[] = 'SaaS Subscription Renewal';
            }
            if ($sub->domain_expiry_date !== null && $sub->domain_expiry_date->toDateString() <= $cutoff) {
                $reasons[] = 'Domain Expiry';
            }
            if ($sub->ssl_expiry_date !== null && $sub->ssl_expiry_date->toDateString() <= $cutoff) {
                $reasons[] = 'SSL Certificate Expiry';
            }

            $reasonText = implode(', ', $reasons);

            if ($companyEmail !== '') {
                Notification::route('mail', $companyEmail)
                    ->notify(new SaasRenewalNoticeNotification($sub, $reasonText));
            }

            if ($notifyClients && filled($sub->client->email)) {
                Notification::route('mail', $sub->client->email)
                    ->notify(new SaasRenewalNoticeNotification($sub, $reasonText));
            }
        }

        $this->info("Processed {$subscriptions->count()} upcoming SaaS renewal(s).");

        return self::SUCCESS;
    }
}
