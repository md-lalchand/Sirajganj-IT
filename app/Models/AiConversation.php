<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiConversation extends Model
{
    protected $fillable = [
        'tenant_id',
        'channel_connection_id',
        'channel',
        'external_conversation_id',
        'customer_name',
        'customer_identifier',
        'status',
        'last_message_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(AiChannelConnection::class, 'channel_connection_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(CommercialTenant::class, 'tenant_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class, 'conversation_id');
    }
}
