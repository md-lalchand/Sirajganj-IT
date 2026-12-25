<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommercialPlan extends Model
{
    protected $fillable = ['name', 'slug', 'deployment_type', 'billing_cycle', 'price', 'currency', 'trial_days', 'limits', 'features', 'is_active'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'limits' => 'array', 'features' => 'array', 'is_active' => 'boolean'];
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(CommercialLicense::class, 'plan_id');
    }
}
