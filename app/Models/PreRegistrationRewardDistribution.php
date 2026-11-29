<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreRegistrationRewardDistribution extends Model
{
    protected $table = 'pre_reg_reward_distributions';

    protected $fillable = [
        'campaign_id', 'source_type', 'source_config_id',
        'registration_id', 'guild_id', 'account_id',
        'reward_type', 'reward_name', 'item_id', 'reward_quantity',
        'status', 'idempotency_key', 'delivery_reference',
        'attempt_count', 'failure_reason', 'delivered_at', 'metadata',
    ];

    protected function casts(): array
    {
        return [
            'item_id' => 'integer',
            'reward_quantity' => 'integer',
            'attempt_count' => 'integer',
            'delivered_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationCampaign::class, 'campaign_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(PreRegistration::class, 'registration_id');
    }

    public function guild(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationGuild::class, 'guild_id');
    }
}
