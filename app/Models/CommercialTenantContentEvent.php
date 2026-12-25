<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Sirajganj\CmsAddons\Models\Product;

class CommercialTenantContentEvent extends Model
{
    protected $fillable = ['tenant_id', 'product_id', 'actor_user_id', 'action', 'before_values', 'after_values'];

    protected function casts(): array
    {
        return ['before_values' => 'array', 'after_values' => 'array'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(CommercialTenant::class, 'tenant_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
