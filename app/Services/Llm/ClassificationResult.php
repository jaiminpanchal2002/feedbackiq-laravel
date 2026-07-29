<?php

namespace App\Services\Llm;

use App\Enums\Sentiment;

final readonly class ClassificationResult
{
    /**
     * @param  list<string>  $themes
     */
    public function __construct(
        public Sentiment $sentiment,
        public int $urgency,
        public array $themes,
        public string $summary,
    ) {}
}
