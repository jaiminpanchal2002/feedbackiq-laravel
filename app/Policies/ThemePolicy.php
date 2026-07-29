<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\Theme;
use App\Models\User;

class ThemePolicy
{
    public function viewAny(User $user, Company $company): bool
    {
        return $company->roleFor($user) !== null;
    }

    public function view(User $user, Theme $theme): bool
    {
        return $theme->company->roleFor($user) !== null;
    }
}
