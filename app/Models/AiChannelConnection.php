<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiChannelConnection extends Model
{
    protected $fillable = [
        'tenant_id',
        'channel',
        'name',
        'provider_account_id',
        'access_token',
        'app_secret',
        'webhook_token',
        'settings',
        'status',
        'last_verified_at',
    ];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'app_secret' => 'encrypted',
            'webhook_token' => 'encrypted',
            'settings' => 'array',
            'last_verified_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(CommercialTenant::class, 'tenant_id');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(AiConversation::class, 'channel_connection_id');
    }
}
