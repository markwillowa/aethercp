<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreRegistrationGuildMembership extends Model
{
    protected $table = 'pre_reg_guild_memberships';

    protected $fillable = [
        'campaign_id', 'guild_id', 'registration_id', 'role', 'status',
        'application_note', 'requested_at', 'responded_at', 'responded_by', 'left_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'responded_at' => 'datetime',
            'left_at' => 'datetime',
        ];
    }

    public function guild(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationGuild::class, 'guild_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(PreRegistration::class, 'registration_id');
    }
}
