<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FeedbackStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\FeedbackResource;
use App\Models\Company;
use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * @group Analytics
 */
class AnalyticsController extends Controller
{
    private const CACHE_TTL_SECONDS = 300;

    public function trends(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Feedback::class, $company]);

        $days = (int) $request->integer('days', 30);

        $data = Cache::tags(["company:{$company->id}"])
            ->remember("analytics:trends:{$company->id}:{$days}", self::CACHE_TTL_SECONDS, function () use ($company, $days) {
                return $company->feedback()
                    ->where('status', FeedbackStatus::Classified)
                    ->where('created_at', '>=', now()->subDays($days))
                    ->selectRaw('DATE(created_at) as date, sentiment, COUNT(*) as total')
                    ->groupBy('date', 'sentiment')
                    ->orderBy('date')
                    ->get()
                    ->groupBy('date')
                    ->map(fn ($rows) => $rows->mapWithKeys(fn ($row) => [
                        $row->sentiment->value => $row->total,
                    ]));
            });

        return response()->json(['data' => $data]);
    }

    public function themes(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Feedback::class, $company]);

        $limit = (int) $request->integer('limit', 10);

        $data = Cache::tags(["company:{$company->id}"])
            ->remember("analytics:themes:{$company->id}:{$limit}", self::CACHE_TTL_SECONDS, function () use ($company, $limit) {
                return DB::table('themes')
                    ->join('feedback_theme', 'themes.id', '=', 'feedback_theme.theme_id')
                    ->join('feedback', 'feedback.id', '=', 'feedback_theme.feedback_id')
                    ->where('themes.company_id', $company->id)
                    ->selectRaw('themes.id, themes.name, COUNT(*) as feedback_count, AVG(feedback.urgency) as avg_urgency')
                    ->groupBy('themes.id', 'themes.name')
                    ->orderByDesc('feedback_count')
                    ->limit($limit)
                    ->get();
            });

        return response()->json(['data' => $data]);
    }

    public function urgent(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Feedback::class, $company]);

        $threshold = (int) $request->integer('threshold', 4);

        $feedback = $company->feedback()
            ->with('themes')
            ->where('status', FeedbackStatus::Classified)
            ->where('urgency', '>=', $threshold)
            ->orderByDesc('urgency')
            ->latest()
            ->paginate(20);

        return FeedbackResource::collection($feedback);
    }
}
