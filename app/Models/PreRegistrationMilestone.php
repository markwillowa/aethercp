<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PreRegistrationMilestone extends Model
{
    protected $table = 'pre_reg_milestones';

    protected $fillable = [
        'campaign_id', 'title', 'target_count', 'description',
        'reward_image_url', 'rewards', 'sort_order', 'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'target_count' => 'integer',
            'sort_order' => 'integer',
            'is_enabled' => 'boolean',
            'rewards' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationCampaign::class, 'campaign_id');
    }

    public function unlock(): HasOne
    {
        return $this->hasOne(PreRegistrationMilestoneUnlock::class, 'milestone_id');
    }
}
