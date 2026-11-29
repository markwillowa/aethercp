<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PreRegistration extends Model
{
    use SoftDeletes;

    protected $table = 'pre_reg_registrations';

    protected $fillable = [
        'campaign_id', 'sequence_number', 'registration_code',
        'user_id', 'account_id', 'username', 'email',
        'password_hash', 'game_password_hash', 'gender',
        'full_name', 'country', 'discord_username',
        'referral_code', 'referred_by_registration_id',
        'status', 'is_eligible', 'approved_at', 'converted_at',
        'rejected_at', 'rejection_reason', 'ip_address', 'metadata',
    ];

    protected $hidden = [
        'password_hash',
        'game_password_hash',
    ];

    protected function casts(): array
    {
        return [
            'sequence_number' => 'integer',
            'user_id' => 'integer',
            'account_id' => 'integer',
            'is_eligible' => 'boolean',
            'approved_at' => 'datetime',
            'converted_at' => 'datetime',
            'rejected_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationCampaign::class, 'campaign_id');
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by_registration_id');
    }

    public function referralsMade(): HasMany
    {
        return $this->hasMany(PreRegistrationReferral::class, 'referrer_registration_id');
    }

    public function earlyBirdClaims(): HasMany
    {
        return $this->hasMany(PreRegistrationEarlyBirdClaim::class, 'registration_id');
    }

    public function guildMemberships(): HasMany
    {
        return $this->hasMany(PreRegistrationGuildMembership::class, 'registration_id');
    }

    public function activeGuildMembership(): ?PreRegistrationGuildMembership
    {
        return $this->guildMemberships()
            ->whereIn('status', ['pending', 'approved'])
            ->latest()
            ->first();
    }

    public function isCountedAsEligible(): bool
    {
        return $this->is_eligible && in_array($this->status, ['pending', 'approved', 'converted'], true);
    }
}
