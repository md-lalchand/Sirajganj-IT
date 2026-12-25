<?php

namespace Sirajganj\CmsAddons\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceInquiry extends Model
{
    protected $table = 'cms_addon_service_inquiries';

    protected $fillable = ['product_id', 'name', 'email', 'phone', 'message', 'status'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
