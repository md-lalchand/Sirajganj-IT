<?php

namespace App\Console\Commands;

use App\Models\CommercialSubscription;
use App\Models\CommercialTenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireCommercialSubscriptions extends Command
{
    protected $signature = 'commercial:subscriptions:expire';

    protected $description = 'Apply customer-requested subscription cancellations after the paid period ends';

    public function handle(): int
    {
        $cancelled = 0;

        CommercialSubscription::query()
            ->where('cancel_at_period_end', true)
            ->whereIn('status', ['active', 'trialing'])
            ->whereNotNull('current_period_ends_at')
            ->where('current_period_ends_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($subscriptions) use (&$cancelled): void {
                foreach ($subscriptions as $subscription) {
                    $didCancel = DB::transaction(function () use ($subscription): bool {
                        $locked = CommercialSubscription::query()
                            ->whereKey($subscription->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $locked || ! $locked->cancel_at_period_end || ! in_array($locked->status, ['active', 'trialing'], true) || ! $locked->current_period_ends_at?->lessThanOrEqualTo(now())) {
                            return false;
                        }

                        $tenantId = $locked->tenant_id;
                        $locked->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();

                        if ($tenantId) {
                            $hasEntitlement = CommercialSubscription::query()
                                ->where('tenant_id', $tenantId)
                                ->whereIn('status', ['active', 'trialing'])
                                ->where(function ($query): void {
                                    $query->whereNull('current_period_ends_at')
                                        ->orWhere('current_period_ends_at', '>', now());
                                })
                                ->exists();

                            if (! $hasEntitlement) {
                                CommercialTenant::query()->whereKey($tenantId)->update(['status' => 'suspended']);
                            }
                        }

                        return true;
                    });

                    if ($didCancel) {
                        $cancelled++;
                    }
                }
            });

        $this->info("Subscriptions cancelled after period end: {$cancelled}.");

        return self::SUCCESS;
    }
}
