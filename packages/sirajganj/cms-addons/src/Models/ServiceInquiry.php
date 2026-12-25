<?php

namespace Sirajganj\CmsAddons\Models;

use Illuminate\Database\Eloquent\Model;
use Sirajganj\CmsAddons\Models\Concerns\BelongsToCommercialTenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceInquiry extends Model
{
    use BelongsToCommercialTenant;

    protected $table = 'cms_addon_service_inquiries';

    protected $fillable = ['tenant_id', 'product_id', 'name', 'email', 'phone', 'message', 'status'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
