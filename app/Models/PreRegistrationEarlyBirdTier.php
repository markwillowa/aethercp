<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PreRegistrationEarlyBirdTier extends Model
{
    protected $table = 'pre_reg_early_bird_tiers';

    protected $fillable = [
        'campaign_id', 'name', 'max_slots', 'description',
        'reward_image_url', 'rewards', 'sort_order', 'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'max_slots' => 'integer',
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
            'rewards' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationCampaign::class, 'campaign_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(PreRegistrationEarlyBirdClaim::class, 'tier_id')->orderBy('slot_number');
    }

    public function qualifiedClaims(): HasMany
    {
        return $this->claims()->where('status', 'qualified');
    }
}
