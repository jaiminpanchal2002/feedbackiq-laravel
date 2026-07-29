<?php

use App\Enums\CompanyRole;
use App\Enums\FeedbackStatus;
use App\Enums\Sentiment;
use App\Jobs\ClassifyFeedbackJob;
use App\Models\Feedback;
use App\Services\Llm\ClassificationResult;
use App\Services\Llm\LlmClassificationException;
use App\Services\Llm\LlmClassifier;

it('classifies feedback and attaches themes on success', function () {
    [, $company] = createCompanyMember(CompanyRole::Owner);
    $project = $company->projects()->create(['name' => 'Web App', 'slug' => 'web-app']);
    $feedback = $project->feedback()->create([
        'company_id' => $company->id,
        'source' => 'review',
        'content' => 'Checkout is broken on Safari.',
    ]);

    $this->instance(LlmClassifier::class, new class implements LlmClassifier
    {
        public function classify(Feedback $feedback): ClassificationResult
        {
            return new ClassificationResult(
                sentiment: Sentiment::Negative,
                urgency: 5,
                themes: ['checkout', 'browser-compatibility'],
                summary: 'Checkout fails on Safari.',
            );
        }
    });

    ClassifyFeedbackJob::dispatchSync($feedback);

    $feedback->refresh();

    expect($feedback->status)->toBe(FeedbackStatus::Classified)
        ->and($feedback->sentiment)->toBe(Sentiment::Negative)
        ->and($feedback->urgency)->toBe(5)
        ->and($feedback->themes()->pluck('name')->all())->toEqual(['checkout', 'browser-compatibility']);
});

it('marks feedback failed after the classifier keeps failing', function () {
    [, $company] = createCompanyMember(CompanyRole::Owner);
    $project = $company->projects()->create(['name' => 'Web App', 'slug' => 'web-app']);
    $feedback = $project->feedback()->create([
        'company_id' => $company->id,
        'source' => 'review',
        'content' => 'Not sure how I feel about this.',
    ]);

    $this->instance(LlmClassifier::class, new class implements LlmClassifier
    {
        public function classify(Feedback $feedback): ClassificationResult
        {
            throw new LlmClassificationException('Gemini timed out.');
        }
    });

    $job = new ClassifyFeedbackJob($feedback);
    $job->failed(new LlmClassificationException('Gemini timed out.'));

    $feedback->refresh();

    expect($feedback->status)->toBe(FeedbackStatus::Failed)
        ->and($feedback->failure_reason)->toBe('Gemini timed out.');
});
