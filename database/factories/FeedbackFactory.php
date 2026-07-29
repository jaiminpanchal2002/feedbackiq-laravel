<?php

namespace Database\Factories;

use App\Enums\FeedbackSource;
use App\Enums\FeedbackStatus;
use App\Enums\Sentiment;
use App\Models\Company;
use App\Models\Feedback;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feedback>
 */
class FeedbackFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $source = fake()->randomElement(FeedbackSource::cases());

        return [
            'company_id' => Company::factory(),
            'project_id' => Project::factory(),
            'source' => $source,
            'content' => fake()->paragraph(),
            'rating' => in_array($source, [FeedbackSource::Review, FeedbackSource::Nps])
                ? fake()->numberBetween(1, 5)
                : null,
            'external_id' => fake()->optional()->uuid(),
            'submitted_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'status' => FeedbackStatus::Pending,
        ];
    }

    public function classified(): static
    {
        return $this->state(fn () => [
            'status' => FeedbackStatus::Classified,
            'sentiment' => fake()->randomElement(Sentiment::cases()),
            'urgency' => fake()->numberBetween(1, 5),
            'summary' => fake()->sentence(),
            'classified_at' => now(),
        ]);
    }
}
