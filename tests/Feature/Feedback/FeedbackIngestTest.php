<?php

use App\Enums\CompanyRole;
use App\Enums\FeedbackStatus;
use App\Jobs\ClassifyFeedbackJob;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

it('accepts feedback, stores it as pending, and queues classification', function () {
    Bus::fake();

    [$member, $company] = createCompanyMember(CompanyRole::Member);
    $project = $company->projects()->create(['name' => 'Web App', 'slug' => 'web-app']);

    $response = $this->actingAs($member)->postJson(
        "/api/v1/companies/{$company->id}/projects/{$project->id}/feedback",
        [
            'source' => 'review',
            'content' => 'The dashboard is slow to load on mobile.',
            'rating' => 2,
        ]
    );

    $response->assertAccepted()
        ->assertJsonPath('data.status', FeedbackStatus::Pending->value);

    $this->assertDatabaseHas('feedback', [
        'project_id' => $project->id,
        'company_id' => $company->id,
        'status' => FeedbackStatus::Pending->value,
    ]);

    Bus::assertDispatched(ClassifyFeedbackJob::class, fn ($job) => $job->feedback->project_id === $project->id
    );
});

it('rejects feedback from a non-member', function () {
    [$member, $company] = createCompanyMember(CompanyRole::Member);
    $project = $company->projects()->create(['name' => 'Web App', 'slug' => 'web-app']);

    $outsider = User::factory()->create();

    $this->actingAs($outsider)->postJson(
        "/api/v1/companies/{$company->id}/projects/{$project->id}/feedback",
        ['source' => 'review', 'content' => 'Great product!']
    )->assertForbidden();
});

it('validates required feedback fields', function () {
    [$member, $company] = createCompanyMember(CompanyRole::Member);
    $project = $company->projects()->create(['name' => 'Web App', 'slug' => 'web-app']);

    $this->actingAs($member)->postJson(
        "/api/v1/companies/{$company->id}/projects/{$project->id}/feedback",
        ['source' => 'not-a-real-source']
    )->assertUnprocessable()->assertJsonValidationErrors(['source', 'content']);
});
