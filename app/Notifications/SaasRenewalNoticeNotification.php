<?php

namespace App\Notifications;

use App\Domain\Settings\CompanySettingsService;
use App\Models\SaasSubscription;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SaasRenewalNoticeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly SaasSubscription $subscription,
        public readonly string $noticeReason = 'SaaS Subscription Renewal',
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->subscription->loadMissing(['client', 'product']);
        $company = app(CompanySettingsService::class)->all();
        $domain = $this->subscription->instance_domain ?? 'N/A';

        return (new MailMessage)
            ->subject("Advance Renewal Notice: {$this->subscription->product->name} ({$this->subscription->subscription_code})")
            ->greeting("Hello {$this->subscription->client->name},")
            ->line("This is an advance notification regarding **{$this->noticeReason}** for your **{$this->subscription->product->name}** deployment.")
            ->line("Subscription Reference: **{$this->subscription->subscription_code}**")
            ->line("Instance Domain: **{$domain}**")
            ->line('Billing Cycle: **'.ucfirst($this->subscription->billing_cycle).'**')
            ->line("Next Renewal Date: **{$this->subscription->next_billing_date->format('d M Y')}**")
            ->when(
                $this->subscription->domain_expiry_date !== null,
                fn (MailMessage $mail) => $mail->line("Domain Expiry: **{$this->subscription->domain_expiry_date?->format('d M Y')}**"),
            )
            ->when(
                $this->subscription->ssl_expiry_date !== null,
                fn (MailMessage $mail) => $mail->line("SSL Certificate Expiry: **{$this->subscription->ssl_expiry_date?->format('d M Y')}**"),
            )
            ->line('Please contact us to confirm your renewal and payment to ensure uninterrupted service.')
            ->salutation("Regards,\n{$company['company_name']}");
    }
}
