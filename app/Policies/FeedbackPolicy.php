<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\Feedback;
use App\Models\User;

class FeedbackPolicy
{
    public function viewAny(User $user, Company $company): bool
    {
        return $company->roleFor($user) !== null;
    }

    public function view(User $user, Feedback $feedback): bool
    {
        return $feedback->company->roleFor($user) !== null;
    }

    public function create(User $user, Company $company): bool
    {
        return $company->roleFor($user) !== null;
    }

    public function delete(User $user, Feedback $feedback): bool
    {
        return $feedback->company->roleFor($user) === 'owner';
    }
}
