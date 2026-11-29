<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreRegistrationFaq extends Model
{
    protected $table = 'pre_reg_faqs';

    protected $fillable = [
        'campaign_id', 'question', 'answer', 'sort_order', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PreRegistrationCampaign::class, 'campaign_id');
    }
}
