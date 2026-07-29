<?php

namespace App\Listeners;

use App\Events\FeedbackReceived;
use App\Jobs\ClassifyFeedbackJob;

class DispatchFeedbackClassificationJob
{
    public function handle(FeedbackReceived $event): void
    {
        ClassifyFeedbackJob::dispatch($event->feedback)->onQueue('llm');
    }
}
