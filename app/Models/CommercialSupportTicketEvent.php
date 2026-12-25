<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommercialSupportTicketEvent extends Model
{
    protected $fillable = ['ticket_id', 'actor_user_id', 'event_type', 'summary', 'metadata'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(CommercialSupportTicket::class, 'ticket_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
