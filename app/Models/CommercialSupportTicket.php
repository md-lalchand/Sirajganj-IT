<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommercialSupportTicket extends Model
{
    protected $fillable = [
        'customer_id',
        'tenant_id',
        'license_id',
        'subject',
        'status',
        'priority',
        'assigned_admin_id',
        'last_reply_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return ['last_reply_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(CommercialCustomer::class, 'customer_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(CommercialTenant::class, 'tenant_id');
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(CommercialLicense::class, 'license_id');
    }

    public function assignedAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_admin_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CommercialSupportTicketEvent::class, 'ticket_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CommercialSupportTicketMessage::class, 'ticket_id');
    }
}
