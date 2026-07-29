<?php

use App\Enums\Sentiment;
use App\Services\Llm\FeedbackClassificationSchema;
use App\Services\Llm\LlmClassificationException;

it('accepts a well-formed payload', function () {
    $result = FeedbackClassificationSchema::validate([
        'sentiment' => 'negative',
        'urgency' => 4,
        'themes' => ['billing', 'refunds'],
        'summary' => 'Customer wants a refund for a duplicate charge.',
    ]);

    expect($result->sentiment)->toBe(Sentiment::Negative)
        ->and($result->urgency)->toBe(4)
        ->and($result->themes)->toEqual(['billing', 'refunds'])
        ->and($result->summary)->toBe('Customer wants a refund for a duplicate charge.');
});

it('rejects an invalid sentiment value', function () {
    FeedbackClassificationSchema::validate([
        'sentiment' => 'furious',
        'urgency' => 3,
        'themes' => ['support'],
        'summary' => 'Angry customer.',
    ]);
})->throws(LlmClassificationException::class);

it('rejects urgency outside 1-5', function () {
    FeedbackClassificationSchema::validate([
        'sentiment' => 'positive',
        'urgency' => 9,
        'themes' => ['onboarding'],
        'summary' => 'Loves the product.',
    ]);
})->throws(LlmClassificationException::class);

it('rejects an empty themes list', function () {
    FeedbackClassificationSchema::validate([
        'sentiment' => 'neutral',
        'urgency' => 2,
        'themes' => [],
        'summary' => 'Neutral feedback.',
    ]);
})->throws(LlmClassificationException::class);

it('rejects a missing summary', function () {
    FeedbackClassificationSchema::validate([
        'sentiment' => 'neutral',
        'urgency' => 2,
        'themes' => ['general'],
    ]);
})->throws(LlmClassificationException::class);
