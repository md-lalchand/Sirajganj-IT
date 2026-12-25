<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommercialSubscription extends Model
{
    protected $fillable = ['customer_id', 'plan_id', 'tenant_id', 'license_id', 'gateway', 'provider_reference', 'status', 'trial_ends_at', 'current_period_starts_at', 'current_period_ends_at', 'cancelled_at', 'cancel_at_period_end', 'cancellation_requested_at', 'cancellation_reason', 'metadata'];

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime', 'current_period_starts_at' => 'datetime', 'current_period_ends_at' => 'datetime', 'cancelled_at' => 'datetime', 'cancel_at_period_end' => 'boolean', 'cancellation_requested_at' => 'datetime', 'metadata' => 'array'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(CommercialCustomer::class, 'customer_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(CommercialPlan::class, 'plan_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(CommercialTenant::class, 'tenant_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(CommercialInvoice::class, 'subscription_id');
    }
}
