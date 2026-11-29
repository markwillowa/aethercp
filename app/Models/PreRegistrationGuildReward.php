<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreRegistrationGuildReward extends Model
{
    protected $table = 'pre_reg_guild_rewards';

    protected $fillable = [
        'campaign_id', 'title', 'description', 'min_linked_members',
        'min_verified_members', 'delivery_mode', 'require_recruitment',
        'registered_before', 'rewards', 'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'min_linked_members' => 'integer',
            'min_verified_members' => 'integer',
            'require_recruitment' => 'boolean',
            'is_enabled' => 'boolean',
            'registered_before' => 'datetime',
            'rewards' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationCampaign::class, 'campaign_id');
    }
}
