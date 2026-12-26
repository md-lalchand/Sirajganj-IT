<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiFollowUpRule extends Model
{
    protected $fillable = [
        'tenant_id',
        'name',
        'delay_minutes',
        'message_template',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(CommercialTenant::class, 'tenant_id');
    }
}
