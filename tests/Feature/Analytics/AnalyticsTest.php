<?php

use App\Enums\CompanyRole;
use App\Enums\Sentiment;
use App\Models\Feedback;
use App\Models\User;

it('returns daily sentiment trends keyed by sentiment value', function () {
    [$owner, $company] = createCompanyMember(CompanyRole::Owner);
    $project = $company->projects()->create(['name' => 'Web App', 'slug' => 'web-app']);

    Feedback::factory()->for($company)->for($project)->classified()->create([
        'sentiment' => Sentiment::Positive,
    ]);

    Feedback::factory()->for($company)->for($project)->classified()->create([
        'sentiment' => Sentiment::Negative,
    ]);

    $response = $this->actingAs($owner)->getJson("/api/v1/companies/{$company->id}/analytics/trends");

    $response->assertOk();

    $today = now()->toDateString();
    expect($response->json("data.{$today}.positive"))->toBe(1)
        ->and($response->json("data.{$today}.negative"))->toBe(1);
});

it('returns urgent classified feedback above the threshold', function () {
    [$owner, $company] = createCompanyMember(CompanyRole::Owner);
    $project = $company->projects()->create(['name' => 'Web App', 'slug' => 'web-app']);

    Feedback::factory()->for($company)->for($project)->classified()->create([
        'content' => 'Everything is on fire.',
        'urgency' => 5,
    ]);

    Feedback::factory()->for($company)->for($project)->classified()->create([
        'content' => 'Minor typo on the pricing page.',
        'urgency' => 1,
    ]);

    $response = $this->actingAs($owner)->getJson("/api/v1/companies/{$company->id}/analytics/urgent");

    $response->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.urgency', 5);
});

it('returns top themes ranked by feedback count', function () {
    [$owner, $company] = createCompanyMember(CompanyRole::Owner);
    $project = $company->projects()->create(['name' => 'Web App', 'slug' => 'web-app']);
    $theme = $company->themes()->create(['name' => 'Billing', 'slug' => 'billing']);

    foreach (range(1, 3) as $i) {
        $feedback = Feedback::factory()->for($company)->for($project)->classified()->create([
            'content' => "Billing issue {$i}",
        ]);
        $feedback->themes()->attach($theme->id);
    }

    $response = $this->actingAs($owner)->getJson("/api/v1/companies/{$company->id}/analytics/themes");

    $response->assertOk()->assertJsonPath('data.0.name', 'Billing')
        ->assertJsonPath('data.0.feedback_count', 3);
});

it('denies analytics access to non-members', function () {
    [, $company] = createCompanyMember(CompanyRole::Owner);
    $outsider = User::factory()->create();

    $this->actingAs($outsider)
        ->getJson("/api/v1/companies/{$company->id}/analytics/urgent")
        ->assertForbidden();
});
