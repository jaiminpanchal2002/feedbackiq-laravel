<?php

namespace App\Console\Commands;

use App\Enums\FeedbackStatus;
use App\Enums\Sentiment;
use App\Models\Company;
use App\Models\WeeklyRollup;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateWeeklyRollups extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-weekly-rollups {--week= : ISO date (Y-m-d) of any day in the target week, defaults to last week}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Aggregate the previous week\'s feedback into per-company analytics rollups.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $anchor = $this->option('week') ? now()->parse($this->option('week')) : now()->subWeek();
        $weekStart = $anchor->clone()->startOfWeek();
        $weekEnd = $anchor->clone()->endOfWeek();

        Company::query()->chunkById(50, function ($companies) use ($weekStart, $weekEnd) {
            foreach ($companies as $company) {
                $this->rollupCompany($company, $weekStart, $weekEnd);
            }
        });

        $this->info("Generated weekly rollups for week starting {$weekStart->toDateString()}.");

        return self::SUCCESS;
    }

    private function rollupCompany(Company $company, Carbon $weekStart, Carbon $weekEnd): void
    {
        $feedback = $company->feedback()
            ->whereBetween('created_at', [$weekStart, $weekEnd]);

        $total = (clone $feedback)->count();

        $sentimentBreakdown = (clone $feedback)
            ->where('status', FeedbackStatus::Classified)
            ->selectRaw('sentiment, COUNT(*) as total')
            ->groupBy('sentiment')
            ->pluck('total', 'sentiment');

        $avgUrgency = (clone $feedback)
            ->where('status', FeedbackStatus::Classified)
            ->avg('urgency');

        $topThemes = DB::table('themes')
            ->join('feedback_theme', 'themes.id', '=', 'feedback_theme.theme_id')
            ->join('feedback', 'feedback.id', '=', 'feedback_theme.feedback_id')
            ->where('themes.company_id', $company->id)
            ->whereBetween('feedback.created_at', [$weekStart, $weekEnd])
            ->selectRaw('themes.name, COUNT(*) as total')
            ->groupBy('themes.name')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        WeeklyRollup::updateOrCreate(
            ['company_id' => $company->id, 'week_start' => $weekStart->toDateString()],
            [
                'total_feedback' => $total,
                'avg_urgency' => $avgUrgency,
                'sentiment_breakdown' => collect(Sentiment::cases())
                    ->mapWithKeys(fn (Sentiment $s) => [$s->value => $sentimentBreakdown[$s->value] ?? 0]),
                'top_themes' => $topThemes,
                'generated_at' => now(),
            ]
        );
    }
}
