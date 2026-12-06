<?php

namespace Database\Factories;

use App\Models\Tag;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    protected $model = Tag::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $colors = ['#6366f1', '#10b981', '#f59e0b', '#ec4899', '#06b6d4', '#8b5cf6'];

        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->unique()->word().'-'.fake()->unique()->numberBetween(1, 999),
            'color' => fake()->randomElement($colors),
        ];
    }
}
