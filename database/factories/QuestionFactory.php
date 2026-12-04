<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\QuestionPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question_package_id' => QuestionPackage::factory(),
            'content' => fake()->sentence(),
            'points' => 1,
            'position' => 0,
        ];
    }
}
