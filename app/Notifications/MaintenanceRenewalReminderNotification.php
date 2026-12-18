<?php

namespace App\Notifications;

use App\Models\MaintenanceContract;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaintenanceRenewalReminderNotification extends Notification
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
        return (new MailMessage)
            ->subject("Maintenance Renewal Upcoming: {$this->contract->contract_reference}")
            ->greeting('Contract Renewal Reminder')
            ->line("Contract: {$this->contract->contract_reference}")
            ->line("Application: {$this->contract->managed_application}")
            ->line("Renewal Date: {$this->contract->renewal_date->format('d M Y')}")
            ->line("Amount: {$this->contract->currency} {$this->contract->amount}")
            ->action('Review Contract', url("/admin/maintenance/{$this->contract->id}"));
    }
}
