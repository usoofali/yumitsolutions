<?php

namespace App\Console\Commands;

use App\Domain\Settings\CompanySettingsService;
use App\Models\MaintenanceContract;
use App\Notifications\ClientRenewalNoticeNotification;
use App\Notifications\MaintenanceRenewalReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class CheckMaintenanceRenewals extends Command
{
    protected $signature = 'yum:check-maintenance-renewals {--days=14} {--notify-clients}';

    protected $description = 'Check for active maintenance contracts approaching renewal and send reminders.';

    public function handle(CompanySettingsService $settingsService): int
    {
        $days = (int) $this->option('days');
        $notifyClients = (bool) $this->option('notify-clients');
        $cutoff = now()->addDays($days)->toDateString();

        $contracts = MaintenanceContract::query()
            ->with('client')
            ->where('status', 'active')
            ->whereDate('renewal_date', '<=', $cutoff)
            ->get();

        $companyEmail = (string) $settingsService->get('email', '');

        foreach ($contracts as $contract) {
            if ($companyEmail !== '') {
                Notification::route('mail', $companyEmail)
                    ->notify(new MaintenanceRenewalReminderNotification($contract));
            }

            if ($notifyClients && filled($contract->client->email)) {
                Notification::route('mail', $contract->client->email)
                    ->notify(new ClientRenewalNoticeNotification($contract));
            }
        }

        $this->info("Processed {$contracts->count()} upcoming renewal(s).");

        return self::SUCCESS;
    }
}
