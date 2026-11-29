<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PreRegistrationGuild extends Model
{
    use SoftDeletes;

    protected $table = 'pre_reg_guilds';

    protected $fillable = [
        'campaign_id', 'name', 'name_normalized', 'emblem_url', 'description',
        'guild_type', 'expected_members', 'country', 'primary_language',
        'recruitment_status', 'public_recruitment', 'is_featured', 'playstyles',
        'leader_registration_id', 'leader_account_id', 'leader_name',
        'contact_email', 'discord_username', 'discord_invite_url',
        'status', 'internal_notes', 'recruitment_code',
    ];

    protected function casts(): array
    {
        return [
            'expected_members' => 'integer',
            'public_recruitment' => 'boolean',
            'is_featured' => 'boolean',
            'playstyles' => 'array',
            'leader_registration_id' => 'integer',
            'leader_account_id' => 'integer',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationCampaign::class, 'campaign_id');
    }

    public function leaderRegistration(): BelongsTo
    {
        return $this->belongsTo(PreRegistration::class, 'leader_registration_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(PreRegistrationGuildMembership::class, 'guild_id');
    }

    public function approvedMemberships(): HasMany
    {
        return $this->memberships()->where('status', 'approved');
    }

    public function pendingMemberships(): HasMany
    {
        return $this->memberships()->where('status', 'pending');
    }
}
