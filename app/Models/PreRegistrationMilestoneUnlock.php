<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreRegistrationMilestoneUnlock extends Model
{
    protected $table = 'pre_reg_milestone_unlocks';

    protected $fillable = [
        'campaign_id', 'milestone_id', 'eligible_count_at_unlock', 'unlocked_at',
    ];

    protected function casts(): array
    {
        return [
            'eligible_count_at_unlock' => 'integer',
            'unlocked_at' => 'datetime',
        ];
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationMilestone::class, 'milestone_id');
    }
}
