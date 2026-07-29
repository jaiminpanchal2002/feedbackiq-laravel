<?php

namespace App\Models;

use App\Enums\FeedbackSource;
use App\Enums\FeedbackStatus;
use App\Enums\Sentiment;
use Database\Factories\FeedbackFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Feedback extends Model
{
    /** @use HasFactory<FeedbackFactory> */
    use HasFactory;

    protected $table = 'feedback';

    protected $fillable = [
        'company_id',
        'project_id',
        'source',
        'content',
        'rating',
        'external_id',
        'submitted_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'source' => FeedbackSource::class,
            'status' => FeedbackStatus::class,
            'sentiment' => Sentiment::class,
            'rating' => 'integer',
            'urgency' => 'integer',
            'submitted_at' => 'datetime',
            'classified_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function themes(): BelongsToMany
    {
        return $this->belongsToMany(Theme::class, 'feedback_theme')
            ->withTimestamps();
    }
}
