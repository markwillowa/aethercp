<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreRegistrationEarlyBirdClaim extends Model
{
    protected $table = 'pre_reg_early_bird_claims';

    protected $fillable = [
        'campaign_id', 'tier_id', 'registration_id',
        'slot_number', 'status', 'claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'slot_number' => 'integer',
            'claimed_at' => 'datetime',
        ];
    }

    public function tier(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationEarlyBirdTier::class, 'tier_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(PreRegistration::class, 'registration_id');
    }
}
