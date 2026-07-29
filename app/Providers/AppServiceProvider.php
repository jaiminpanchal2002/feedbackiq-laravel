<?php

namespace App\Providers;

use App\Models\Feedback;
use App\Models\Project;
use App\Models\Theme;
use App\Policies\FeedbackPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\ThemePolicy;
use App\Services\Llm\GeminiClassifier;
use App\Services\Llm\LlmClassifier;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LlmClassifier::class, function () {
            $config = config('services.gemini');

            return new GeminiClassifier(
                apiKey: $config['api_key'] ?? '',
                model: $config['model'],
                baseUrl: $config['base_url'],
                timeout: $config['timeout'],
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Theme::class, ThemePolicy::class);
        Gate::policy(Feedback::class, FeedbackPolicy::class);

        RateLimiter::for('feedback-ingest', function ($request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('api', function ($request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });
    }
}
