<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user, Company $company): bool
    {
        return $company->roleFor($user) !== null;
    }

    public function view(User $user, Project $project): bool
    {
        return $project->company->roleFor($user) !== null;
    }

    public function create(User $user, Company $company): bool
    {
        return $company->roleFor($user) === 'owner';
    }

    public function update(User $user, Project $project): bool
    {
        return $project->company->roleFor($user) === 'owner';
    }

    public function delete(User $user, Project $project): bool
    {
        return $project->company->roleFor($user) === 'owner';
    }
}
