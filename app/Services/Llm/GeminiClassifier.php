<?php

namespace App\Services\Llm;

use App\Models\Feedback;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiClassifier implements LlmClassifier
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly int $timeout,
    ) {}

    public function classify(Feedback $feedback): ClassificationResult
    {
        $response = Http::timeout($this->timeout)
            ->baseUrl($this->baseUrl)
            ->withHeader('x-goog-api-key', $this->apiKey)
            ->post("/models/{$this->model}:generateContent", [
                'contents' => [
                    ['parts' => [['text' => $this->prompt($feedback)]]],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema' => $this->responseSchema(),
                    'temperature' => 0.2,
                ],
            ]);

        if ($response->failed()) {
            Log::warning('Gemini classification request failed', [
                'feedback_id' => $feedback->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new LlmClassificationException(
                "Gemini request failed with status {$response->status()}"
            );
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        if (! is_string($text) || $text === '') {
            throw new LlmClassificationException('Gemini response contained no content.');
        }

        try {
            $decoded = json_decode($text, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            throw new LlmClassificationException('Gemini response was not valid JSON: '.$e->getMessage());
        }

        if (! is_array($decoded)) {
            throw new LlmClassificationException('Gemini response JSON was not an object.');
        }

        return FeedbackClassificationSchema::validate($decoded);
    }

    private function prompt(Feedback $feedback): string
    {
        return <<<PROMPT
            You are a feedback triage assistant for a SaaS product. Analyze the customer
            feedback below and classify it strictly as JSON matching the required schema.

            Feedback source: {$feedback->source->value}
            Feedback rating: {$this->ratingLabel($feedback)}
            Feedback content:
            "{$feedback->content}"

            Rules:
            - sentiment must be one of: positive, neutral, negative.
            - urgency is an integer from 1 (no action needed) to 5 (critical, needs immediate attention).
            - themes is a list of 1-5 short topical tags (e.g. "billing", "onboarding", "performance").
            - summary is a single sentence, no more than 200 characters, capturing the key point.
            PROMPT;
    }

    private function ratingLabel(Feedback $feedback): string
    {
        return $feedback->rating !== null ? (string) $feedback->rating : 'n/a';
    }

    private function responseSchema(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'sentiment' => ['type' => 'STRING', 'enum' => ['positive', 'neutral', 'negative']],
                'urgency' => ['type' => 'INTEGER'],
                'themes' => [
                    'type' => 'ARRAY',
                    'items' => ['type' => 'STRING'],
                ],
                'summary' => ['type' => 'STRING'],
            ],
            'required' => ['sentiment', 'urgency', 'themes', 'summary'],
        ];
    }
}
