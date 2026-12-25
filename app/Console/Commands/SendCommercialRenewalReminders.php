<?php

namespace App\Console\Commands;

use App\Models\CommercialSubscription;
use App\Notifications\CommercialInvoiceNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Throwable;

class SendCommercialRenewalReminders extends Command
{
    protected $signature = 'commercial:renewal-reminders {--days=7 : Number of days before period end}';

    protected $description = 'Email workspace owners about upcoming subscription renewals';

    public function handle(): int
    {
        $days = filter_var($this->option('days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 30]]);
        if ($days === false) {
            $this->error('The --days option must be between 1 and 30.');

            return self::FAILURE;
        }

        $sent = 0;
        $failed = 0;

        CommercialSubscription::query()
            ->with(['customer', 'invoices' => fn ($query) => $query->latest()->limit(1)])
            ->where('status', 'active')
            ->whereNotNull('tenant_id')
            ->whereBetween('current_period_ends_at', [now(), now()->addDays($days)])
            ->whereNull('renewal_reminder_sent_at')
            ->orderBy('id')
            ->chunkById(100, function ($subscriptions) use (&$sent, &$failed): void {
                foreach ($subscriptions as $subscription) {
                    $customer = $subscription->customer;
                    $invoice = $subscription->invoices->first();

                    if (! $customer?->email || ! $invoice) {
                        continue;
                    }

                    try {
                        Notification::route('mail', $customer->email)
                            ->notify(new CommercialInvoiceNotification($invoice, true));
                        $subscription->forceFill(['renewal_reminder_sent_at' => now()])->save();
                        $sent++;
                    } catch (Throwable $exception) {
                        report($exception);
                        $failed++;
                    }
                }
            });

        $this->info("Renewal reminders sent: {$sent}; failed: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
