<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommercialLicense extends Model
{
    protected $fillable = ['customer_id', 'plan_id', 'key_hash', 'key_prefix', 'deployment_type', 'status', 'licensed_domain', 'max_activations', 'starts_at', 'expires_at', 'last_validated_at', 'revoked_at', 'metadata'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'expires_at' => 'datetime', 'last_validated_at' => 'datetime', 'revoked_at' => 'datetime', 'metadata' => 'array'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(CommercialCustomer::class, 'customer_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(CommercialPlan::class, 'plan_id');
    }

    public function activations(): HasMany
    {
        return $this->hasMany(CommercialLicenseActivation::class, 'license_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CommercialLicenseEvent::class, 'license_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(CommercialInvoice::class, 'license_id');
    }
}
