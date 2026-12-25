<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommercialInvoice extends Model
{
    protected $fillable = ['customer_id', 'subscription_id', 'license_id', 'invoice_number', 'amount', 'currency', 'status', 'due_at', 'paid_at', 'period_starts_at', 'period_ends_at', 'line_items'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'due_at' => 'datetime', 'paid_at' => 'datetime', 'period_starts_at' => 'datetime', 'period_ends_at' => 'datetime', 'line_items' => 'array'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(CommercialCustomer::class, 'customer_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(CommercialSubscription::class, 'subscription_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CommercialPayment::class, 'invoice_id');
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(CommercialLicense::class, 'license_id');
    }
}
