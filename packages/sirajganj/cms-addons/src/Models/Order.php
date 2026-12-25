<?php

namespace Sirajganj\CmsAddons\Models;

use Illuminate\Database\Eloquent\Model;
use Sirajganj\CmsAddons\Models\Concerns\BelongsToCommercialTenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use BelongsToCommercialTenant;

    protected $table = 'cms_addon_orders';

    protected $fillable = [
        'tenant_id',
        'order_number',
        'product_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'amount',
        'payment_method',
        'payment_mode',
        'transaction_reference',
        'gateway_transaction_id',
        'gateway_validation_id',
        'paid_at',
        'download_path',
        'download_filename',
        'license_key',
        'download_token_hash',
        'delivery_email_sent_at',
        'status',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'license_key' => 'encrypted',
        'delivery_email_sent_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
