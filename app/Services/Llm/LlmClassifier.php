<?php

namespace App\Services\Llm;

use App\Models\Feedback;

interface LlmClassifier
{
    /**
     * Classify a piece of feedback, returning validated sentiment, urgency,
     * themes, and a one-line summary.
     *
     * @throws LlmClassificationException
     */
    public function classify(Feedback $feedback): ClassificationResult;
}
