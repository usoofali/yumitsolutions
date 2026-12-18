<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Notifications\InvoicePaymentReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendPaymentReminders extends Command
{
    protected $signature = 'yum:send-payment-reminders {--advance-days=3}';

    protected $description = 'Mark overdue invoices and send advance/overdue payment reminders to clients.';

    public function handle(): int
    {
        $advanceDays = (int) $this->option('advance-days');
        $today = now()->toDateString();
        $advanceCutoff = now()->addDays($advanceDays)->toDateString();

        // 1. Mark newly overdue invoices
        Invoice::query()
            ->where('status', 'issued')
            ->where('outstanding_balance', '>', 0)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->update(['status' => 'overdue']);

        // 2. Send reminders for invoices due within advance-days or overdue
        $invoices = Invoice::query()
            ->with('client')
            ->whereIn('status', ['issued', 'partially_paid', 'overdue'])
            ->where('outstanding_balance', '>', 0)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $advanceCutoff)
            ->get();

        $sentCount = 0;

        foreach ($invoices as $invoice) {
            $email = $invoice->client->email;
            if (blank($email)) {
                continue;
            }

            $type = ($invoice->due_date !== null && $invoice->due_date->isPast()) ? 'overdue' : 'due';

            Notification::route('mail', $email)
                ->notify(new InvoicePaymentReminderNotification($invoice, $type));

            $sentCount++;
        }

        $this->info("Sent {$sentCount} payment reminder(s).");

        return self::SUCCESS;
    }
}
