<?php

namespace Database\Factories;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Tag;
use App\Services\Search\DTO\QuestionSearchFilter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    protected $model = Question::class;

    public function definition(): array
    {
        return [
            'author' => fake()->userName(),
            'title' => rtrim(fake()->sentence(6), '.').'?',
            'description' => '<p>'.fake()->paragraph().'</p>',
            'posted_at' => fake()->dateTimeBetween('-5 years'),
            'view_count' => fake()->numberBetween(0, 5000),
            'subscribers_count' => fake()->numberBetween(0, 50),
            'complexity' => fake()->randomElement(QuestionSearchFilter::COMPLEXITIES),
            'complexity_votes' => fake()->numberBetween(0, 100),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Question $question): void {
            $tagIds = Tag::query()
                ->inRandomOrder()
                ->limit(fake()->numberBetween(1, 3))
                ->pluck('id');

            if ($tagIds->isEmpty()) {
                $tagIds = collect([
                    Tag::query()->create(['name' => 'random-'.fake()->unique()->numberBetween(1, 1000000)])->id,
                ]);
            }

            $question->tags()->sync($tagIds->all());

            $answersCount = fake()->numberBetween(0, 3);

            if ($answersCount === 0) {
                return;
            }

            $answers = Answer::factory()
                ->count($answersCount)
                ->for($question)
                ->create();

            if (fake()->boolean() && $answers->isNotEmpty()) {
                $answers->random()->update(['accepted' => true]);
            }
        });
    }
}
