<?php

namespace Database\Seeders;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\Feedback;
use App\Models\Project;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $owner = User::factory()->create([
            'name' => 'Ada Owner',
            'email' => 'owner@example.com',
        ]);

        $member = User::factory()->create([
            'name' => 'Max Member',
            'email' => 'member@example.com',
        ]);

        $company = Company::factory()->create([
            'name' => 'Acme Inc',
            'slug' => 'acme-inc',
        ]);

        $company->users()->attach($owner->id, ['role' => CompanyRole::Owner->value]);
        $company->users()->attach($member->id, ['role' => CompanyRole::Member->value]);

        $themes = Theme::factory(5)->for($company)->create();

        Project::factory(2)
            ->for($company)
            ->create()
            ->each(function (Project $project) use ($company, $themes) {
                Feedback::factory(15)
                    ->for($company)
                    ->for($project)
                    ->classified()
                    ->create()
                    ->each(fn (Feedback $feedback) => $feedback->themes()->attach(
                        $themes->random(rand(1, 3))->pluck('id')
                    ));

                Feedback::factory(5)->for($company)->for($project)->create();
            });
    }
}
