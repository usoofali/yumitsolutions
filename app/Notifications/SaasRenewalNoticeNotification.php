<?php

namespace App\Notifications;

use App\Domain\Settings\CompanySettingsService;
use App\Models\CompanyBankAccount;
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
        public readonly ?string $customSubject = null,
        public readonly ?string $customMessage = null,
        public readonly bool $includeFeeBreakdown = false,
        public readonly ?CompanyBankAccount $bankAccount = null,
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

        $subject = filled($this->customSubject)
            ? (string) $this->customSubject
            : "Advance Renewal Notice: {$this->subscription->product->name} ({$this->subscription->subscription_code})";

        $mail = (new MailMessage)
            ->subject($subject)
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
            );

        if ($this->includeFeeBreakdown) {
            $currency = $this->subscription->currency;
            $fees = [
                'SaaS Subscription ('.ucfirst($this->subscription->billing_cycle).')' => (float) $this->subscription->subscription_fee,
                'Managed Cloud Hosting' => (float) $this->subscription->hosting_fee,
                'Domain Renewal' => (float) $this->subscription->domain_fee,
                'SSL Security Certificate' => (float) $this->subscription->ssl_fee,
                'Maintenance & Technical Support' => (float) $this->subscription->maintenance_fee,
            ];

            $total = 0.0;
            $lines = [];
            foreach ($fees as $label => $amount) {
                if ($amount > 0) {
                    $lines[] = "- {$label}: **{$currency} ".number_format($amount, 2).'**';
                    $total += $amount;
                }
            }

            if ($lines !== []) {
                $mail->line('**Recurring Fee Summary:**');
                foreach ($lines as $line) {
                    $mail->line($line);
                }
                $mail->line("**Estimated Total: {$currency} ".number_format($total, 2).'**');
            }
        }

        if ($this->bankAccount !== null) {
            $mail->line('**Bank Payment Details:**');
            foreach ($this->bankAccount->detailLines() as $item) {
                $mail->line("{$item['label']}: **{$item['value']}**");
            }
        }

        if (filled($this->customMessage)) {
            $paragraphs = preg_split('/\R{2,}/', trim((string) $this->customMessage)) ?: [];
            foreach ($paragraphs as $paragraph) {
                if (trim($paragraph) !== '') {
                    $mail->line(trim($paragraph));
                }
            }
        } else {
            $mail->line('Please contact us to confirm your renewal and payment to ensure uninterrupted service.');
        }

        return $mail->salutation("Regards,\n{$company['company_name']}");
    }
}
