<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreRegistrationActivityLog extends Model
{
    protected $table = 'pre_reg_activity_logs';

    protected $fillable = [
        'campaign_id', 'actor_user_id', 'event_type',
        'subject_type', 'subject_id', 'description', 'payload', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationCampaign::class, 'campaign_id');
    }
}
