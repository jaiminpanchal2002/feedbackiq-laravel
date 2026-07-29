<?php

use App\Enums\FeedbackSource;
use App\Models\Feedback;
use App\Services\Llm\GeminiClassifier;
use App\Services\Llm\LlmClassificationException;
use Illuminate\Support\Facades\Http;

function makeGeminiClassifier(): GeminiClassifier
{
    return new GeminiClassifier(
        apiKey: 'test-key',
        model: 'gemini-2.0-flash',
        baseUrl: 'https://generativelanguage.googleapis.com/v1beta',
        timeout: 5,
    );
}

function makeFeedback(string $content = 'The app crashes on startup.'): Feedback
{
    return new Feedback([
        'source' => FeedbackSource::Support,
        'content' => $content,
        'rating' => null,
    ]);
}

it('parses a valid Gemini response into a classification result', function () {
    Http::fake([
        '*generateContent*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode([
                            'sentiment' => 'negative',
                            'urgency' => 5,
                            'themes' => ['stability', 'crashes'],
                            'summary' => 'App crashes on startup.',
                        ]),
                    ]],
                ],
            ]],
        ], 200),
    ]);

    $result = makeGeminiClassifier()->classify(makeFeedback());

    expect($result->urgency)->toBe(5)
        ->and($result->themes)->toEqual(['stability', 'crashes']);
});

it('throws when Gemini returns a non-2xx response', function () {
    Http::fake([
        '*generateContent*' => Http::response(['error' => 'rate limited'], 429),
    ]);

    makeGeminiClassifier()->classify(makeFeedback());
})->throws(LlmClassificationException::class);

it('throws when Gemini returns malformed JSON', function () {
    Http::fake([
        '*generateContent*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => 'not json']]],
            ]],
        ], 200),
    ]);

    makeGeminiClassifier()->classify(makeFeedback());
})->throws(LlmClassificationException::class);
