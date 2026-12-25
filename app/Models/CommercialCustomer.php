<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommercialCustomer extends Model
{
    protected $fillable = ['user_id', 'name', 'email', 'phone', 'company'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(CommercialLicense::class, 'customer_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(CommercialSubscription::class, 'customer_id');
    }
}
