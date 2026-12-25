<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommercialLicenseEvent extends Model
{
    protected $fillable = ['license_id', 'actor_user_id', 'action', 'reason', 'metadata'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(CommercialLicense::class, 'license_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
