<?php

use App\Enums\CompanyRole;
use App\Enums\Sentiment;
use App\Models\Feedback;
use App\Models\WeeklyRollup;

it('aggregates last week\'s classified feedback into a rollup', function () {
    [, $company] = createCompanyMember(CompanyRole::Owner);
    $project = $company->projects()->create(['name' => 'Web App', 'slug' => 'web-app']);

    $lastWeek = now()->subWeek();

    Feedback::factory()->for($company)->for($project)->classified()->create([
        'content' => 'Loving the new dashboard.',
        'sentiment' => Sentiment::Positive,
        'urgency' => 1,
        'created_at' => $lastWeek,
        'updated_at' => $lastWeek,
    ]);

    Feedback::factory()->for($company)->for($project)->classified()->create([
        'content' => 'Login is broken.',
        'sentiment' => Sentiment::Negative,
        'urgency' => 5,
        'created_at' => $lastWeek,
        'updated_at' => $lastWeek,
    ]);

    $this->artisan('app:generate-weekly-rollups')->assertSuccessful();

    $rollup = WeeklyRollup::where('company_id', $company->id)->first();

    expect($rollup)->not->toBeNull()
        ->and($rollup->total_feedback)->toBe(2)
        ->and($rollup->avg_urgency)->toBe(3.0)
        ->and($rollup->sentiment_breakdown)->toMatchArray(['positive' => 1, 'negative' => 1, 'neutral' => 0]);
});
