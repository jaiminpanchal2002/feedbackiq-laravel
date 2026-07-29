<?php

namespace App\Jobs;

use App\Enums\FeedbackStatus;
use App\Models\Feedback;
use App\Models\Theme;
use App\Services\Llm\LlmClassificationException;
use App\Services\Llm\LlmClassifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ClassifyFeedbackJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly Feedback $feedback,
    ) {}

    public function handle(LlmClassifier $classifier): void
    {
        $result = $classifier->classify($this->feedback);

        $themeIds = collect($result->themes)->map(function (string $name) {
            $theme = Theme::firstOrCreate(
                ['company_id' => $this->feedback->company_id, 'slug' => Str::slug($name)],
                ['name' => $name],
            );

            return $theme->id;
        });

        $this->feedback->forceFill([
            'sentiment' => $result->sentiment,
            'urgency' => $result->urgency,
            'summary' => $result->summary,
            'status' => FeedbackStatus::Classified,
            'classified_at' => now(),
            'failure_reason' => null,
        ])->save();

        $this->feedback->themes()->sync($themeIds);

        Cache::tags(["company:{$this->feedback->company_id}"])->flush();
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Feedback classification failed permanently', [
            'feedback_id' => $this->feedback->id,
            'error' => $exception?->getMessage(),
        ]);

        $this->feedback->forceFill([
            'status' => FeedbackStatus::Failed,
            'failure_reason' => $exception instanceof LlmClassificationException
                ? $exception->getMessage()
                : 'Classification failed after retries.',
        ])->save();
    }
}
