<?php

namespace Sirajganj\CmsAddons\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Sirajganj\CmsAddons\Models\Concerns\BelongsToCommercialTenant;

class Product extends Model
{
    use BelongsToCommercialTenant;

    protected $table = 'cms_addon_products';

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
        'type',
        'summary',
        'description',
        'price',
        'is_active',
        'download_path',
        'download_filename',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(ServiceInquiry::class);
    }
}
