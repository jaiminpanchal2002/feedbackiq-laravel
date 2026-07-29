<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ThemeResource;
use App\Models\Company;
use App\Models\Theme;

/**
 * @group Themes
 */
class ThemeController extends Controller
{
    public function index(Company $company)
    {
        $this->authorize('viewAny', [Theme::class, $company]);

        return ThemeResource::collection(
            $company->themes()->withCount('feedback')->orderByDesc('feedback_count')->paginate(20)
        );
    }

    public function show(Company $company, Theme $theme)
    {
        $this->authorize('view', $theme);

        return new ThemeResource($theme->loadCount('feedback'));
    }
}
