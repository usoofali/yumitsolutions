<?php

namespace App\Notifications;

use App\Domain\Settings\CompanySettingsService;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceSentToClientNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Invoice $invoice,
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

        $dueDate = $this->invoice->due_date?->format('d M Y') ?? 'Upon receipt';

        $mail = (new MailMessage)
            ->subject("Invoice {$this->invoice->invoice_number} from {$company['company_name']}")
            ->greeting("Hello {$this->invoice->client->name},")
            ->line("Please find attached Invoice **{$this->invoice->invoice_number}**.")
            ->line("Total Payable: **{$this->invoice->currency} ".number_format((float) $this->invoice->total_payable, 2).'**')
            ->line("Outstanding Balance: **{$this->invoice->currency} ".number_format((float) $this->invoice->outstanding_balance, 2).'**')
            ->line("Due Date: **{$dueDate}**");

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
            ->salutation("Regards,\n{$company['company_name']}");
    }
}
