<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreRegistrationReferral extends Model
{
    protected $table = 'pre_reg_referrals';

    protected $fillable = [
        'campaign_id', 'referrer_registration_id', 'referred_registration_id',
        'status', 'is_eligible', 'qualified_at',
    ];

    protected function casts(): array
    {
        return [
            'is_eligible' => 'boolean',
            'qualified_at' => 'datetime',
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(PreRegistration::class, 'referrer_registration_id');
    }

    public function referred(): BelongsTo
    {
        return $this->belongsTo(PreRegistration::class, 'referred_registration_id');
    }
}
