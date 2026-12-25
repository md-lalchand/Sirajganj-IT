<?php

namespace App\Console\Commands;

use App\Models\CommercialInvoice;
use App\Models\CommercialSubscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCommercialRenewalInvoices extends Command
{
    protected $signature = 'commercial:renewal-invoices {--days=7 : Create invoices for periods ending within this many days}';

    protected $description = 'Create idempotent renewal invoices for active SaaS subscriptions nearing period end';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        if ($days < 1 || $days > 30) {
            $this->error('The renewal invoice window must be between 1 and 30 days.');

            return self::FAILURE;
        }

        $created = 0;

        CommercialSubscription::query()
            ->with(['customer', 'plan'])
            ->where('status', 'active')
            ->where('cancel_at_period_end', false)
            ->whereNotNull('current_period_ends_at')
            ->whereBetween('current_period_ends_at', [now(), now()->addDays($days)])
            ->orderBy('id')
            ->chunkById(100, function ($subscriptions) use (&$created): void {
                foreach ($subscriptions as $subscription) {
                    $didCreate = DB::transaction(function () use ($subscription): bool {
                        $locked = CommercialSubscription::query()
                            ->whereKey($subscription->id)
                            ->lockForUpdate()
                            ->first();

                        if (
                            ! $locked
                            || $locked->status !== 'active'
                            || $locked->cancel_at_period_end
                            || ! $locked->current_period_ends_at
                            || $locked->current_period_ends_at->isPast()
                        ) {
                            return false;
                        }

                        $plan = $locked->plan;
                        if (! $plan || ! $plan->is_active || ! in_array($plan->billing_cycle, ['monthly', 'yearly'], true) || (float) $plan->price <= 0 || strtoupper($plan->currency) !== 'BDT') {
                            return false;
                        }

                        $periodStart = $locked->current_period_ends_at->copy();
                        if (CommercialInvoice::query()
                            ->where('subscription_id', $locked->id)
                            ->where('period_starts_at', $periodStart)
                            ->exists()) {
                            return false;
                        }

                        $periodEnd = match ($plan->billing_cycle) {
                            'monthly' => $periodStart->copy()->addMonthNoOverflow(),
                            'yearly' => $periodStart->copy()->addYearNoOverflow(),
                        };

                        CommercialInvoice::query()->create([
                            'customer_id' => $locked->customer_id,
                            'subscription_id' => $locked->id,
                            'invoice_number' => 'SIT-REN-'.now()->format('Ymd').'-'.Str::upper(Str::random(10)),
                            'amount' => $plan->price,
                            'currency' => $plan->currency,
                            'status' => 'open',
                            'due_at' => $periodStart,
                            'period_starts_at' => $periodStart,
                            'period_ends_at' => $periodEnd,
                            'line_items' => [[
                                'description' => $plan->name.' renewal ('.$plan->billing_cycle.')',
                                'quantity' => 1,
                                'unit_price' => (string) $plan->price,
                                'amount' => (string) $plan->price,
                            ]],
                        ]);

                        return true;
                    });

                    if ($didCreate) {
                        $created++;
                    }
                }
            });

        $this->info("Renewal invoices created: {$created}.");

        return self::SUCCESS;
    }
}
