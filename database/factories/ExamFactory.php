<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\QuestionPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->subMinute();

        return [
            'question_package_id' => QuestionPackage::factory(),
            'title' => fake()->sentence(4),
            'instructions' => fake()->optional()->paragraph(),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(2),
            'duration_minutes' => 60,
            'max_attempts' => 1,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'results_visible' => false,
            'status' => 'published',
        ];
    }
}
