<?php

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\User;

it('allows an owner to create a project', function () {
    [$owner, $company] = createCompanyMember(CompanyRole::Owner);

    $response = $this->actingAs($owner)->postJson("/api/v1/companies/{$company->id}/projects", [
        'name' => 'Mobile App',
        'slug' => 'mobile-app',
    ]);

    $response->assertCreated()->assertJsonPath('data.slug', 'mobile-app');
    $this->assertDatabaseHas('projects', ['slug' => 'mobile-app', 'company_id' => $company->id]);
});

it('forbids a member from creating a project', function () {
    [$member, $company] = createCompanyMember(CompanyRole::Member);

    $response = $this->actingAs($member)->postJson("/api/v1/companies/{$company->id}/projects", [
        'name' => 'Mobile App',
        'slug' => 'mobile-app',
    ]);

    $response->assertForbidden();
});

it('lets a member view projects', function () {
    [$member, $company] = createCompanyMember(CompanyRole::Member);
    $company->projects()->create(['name' => 'Web App', 'slug' => 'web-app']);

    $response = $this->actingAs($member)->getJson("/api/v1/companies/{$company->id}/projects");

    $response->assertOk()->assertJsonCount(1, 'data');
});

it('forbids access to a company the user does not belong to', function () {
    $outsider = User::factory()->create();
    $company = Company::factory()->create();

    $response = $this->actingAs($outsider)->getJson("/api/v1/companies/{$company->id}/projects");

    $response->assertForbidden();
});
