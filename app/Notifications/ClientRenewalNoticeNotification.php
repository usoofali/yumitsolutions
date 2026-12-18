<?php

namespace App\Notifications;

use App\Domain\Settings\CompanySettingsService;
use App\Models\MaintenanceContract;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClientRenewalNoticeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly MaintenanceContract $contract,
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
        $this->contract->loadMissing('client');
        $company = app(CompanySettingsService::class)->all();

        return (new MailMessage)
            ->subject("Advance Renewal Notice: {$this->contract->managed_application} ({$this->contract->contract_reference})")
            ->greeting("Hello {$this->contract->client->name},")
            ->line("This is an advance notification that your **{$this->contract->contract_type}** service/registration for **{$this->contract->managed_application}** is due for renewal.")
            ->line("Contract Reference: **{$this->contract->contract_reference}**")
            ->line("Renewal Due Date: **{$this->contract->renewal_date->format('d M Y')}**")
            ->line("Renewal Amount: **{$this->contract->currency} ".number_format((float) $this->contract->amount, 2).'**')
            ->line('Please reply to this email or contact us to confirm your renewal and payment.')
            ->salutation("Regards,\n{$company['company_name']}");
    }
}
