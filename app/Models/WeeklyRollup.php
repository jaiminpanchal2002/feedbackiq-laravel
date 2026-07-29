<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeeklyRollup extends Model
{
    protected $fillable = [
        'company_id',
        'week_start',
        'total_feedback',
        'avg_urgency',
        'sentiment_breakdown',
        'top_themes',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'avg_urgency' => 'float',
            'sentiment_breakdown' => 'array',
            'top_themes' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
