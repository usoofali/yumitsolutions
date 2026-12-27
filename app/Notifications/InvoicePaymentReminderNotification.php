<?php

namespace App\Notifications;

use App\Domain\Settings\CompanySettingsService;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoicePaymentReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Invoice $invoice,
        public readonly string $reminderType = 'due',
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
        $this->invoice->loadMissing(['client', 'items', 'bankAccount']);
        $company = app(CompanySettingsService::class)->all();

        $pdfOutput = Pdf::loadView('pdf.invoice', [
            'invoice' => $this->invoice,
            'company' => $company,
        ])->output();

        $isOverdue = $this->reminderType === 'overdue';
        $subjectPrefix = $isOverdue ? 'Overdue Payment Reminder' : 'Payment Reminder';
        $dueDate = $this->invoice->due_date?->format('d M Y') ?? 'Due';

        $mail = (new MailMessage)
            ->subject("{$subjectPrefix}: Invoice {$this->invoice->invoice_number} ({$company['company_name']})")
            ->greeting("Hello {$this->invoice->client->name},")
            ->line(
                $isOverdue
                    ? "This is a gentle reminder that Invoice **{$this->invoice->invoice_number}** is now overdue (due {$dueDate})."
                    : "This is a friendly advance reminder that payment for Invoice **{$this->invoice->invoice_number}** is due on **{$dueDate}**.",
            )
            ->line("Outstanding Balance: **{$this->invoice->currency} ".number_format((float) $this->invoice->outstanding_balance, 2).'**');

        if ($this->invoice->bankAccount !== null) {
            $mail->line('**Bank Payment Details:**');
            foreach ($this->invoice->bankAccount->detailLines() as $item) {
                $mail->line("{$item['label']}: **{$item['value']}**");
            }
        }

        return $mail
            ->when(
                filled($this->invoice->payment_instructions),
                fn (MailMessage $m) => $m->line("Payment Instructions: {$this->invoice->payment_instructions}"),
            )
            ->attachData($pdfOutput, "{$this->invoice->invoice_number}.pdf", [
                'mime' => 'application/pdf',
            ])
            ->salutation("Thank you,\n{$company['company_name']}");
    }
}
