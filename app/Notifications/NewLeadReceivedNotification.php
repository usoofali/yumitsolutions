<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewLeadReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Lead $lead,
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
            ->subject("New Website Enquiry: {$this->lead->reference_number}")
            ->greeting('New Enquiry Received')
            ->line("Reference: {$this->lead->reference_number}")
            ->line("Name: {$this->lead->name}")
            ->line("Email: {$this->lead->email}")
            ->line('Organization: '.($this->lead->organization ?? 'N/A'))
            ->line('Type: '.ucfirst($this->lead->enquiry_type))
            ->line("Message: {$this->lead->description}")
            ->action('View in Admin Portal', url('/admin/leads'));
    }
}
