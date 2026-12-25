<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommercialTenant extends Model
{
    protected $fillable = ['owner_id', 'plan_id', 'name', 'slug', 'status', 'custom_domain', 'custom_domain_verification_token', 'custom_domain_verification_expires_at', 'custom_domain_verified_at', 'trial_ends_at'];

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime', 'custom_domain_verification_expires_at' => 'datetime', 'custom_domain_verified_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(CommercialPlan::class, 'plan_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'commercial_tenant_user', 'tenant_id', 'user_id')->withPivot('role')->withTimestamps();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(CommercialSubscription::class, 'tenant_id');
    }
}
