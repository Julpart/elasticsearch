<?php

namespace Database\Factories;

use App\Models\Answer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Answer>
 */
class AnswerFactory extends Factory
{
    protected $model = Answer::class;

    public function definition(): array
    {
        return [
            'author' => fake()->userName(),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'posted_at' => fake()->dateTimeBetween('-5 years'),
            'accepted' => false,
            'upvote_count' => fake()->numberBetween(0, 50),
        ];
    }
}
