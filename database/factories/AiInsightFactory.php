<?php

namespace Database\Factories;

use App\Models\AiInsight;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiInsight>
 */
class AiInsightFactory extends Factory
{
    protected $model = AiInsight::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page_id' => Page::factory(),
            'summary' => fake()->paragraph(2),
            'key_concepts' => fake()->words(4),
            'suggested_links' => [
                [
                    'title' => fake()->words(3, true),
                    'reason' => fake()->sentence(10),
                ],
            ],
            'generated_at' => now(),
        ];
    }
}
