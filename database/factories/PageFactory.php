<?php

namespace Database\Factories;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    protected $model = Page::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->words(3, true));
        $categories = ['Engineering', 'AI & Agents', 'Database', 'Research', 'Presentation'];
        $icons = ['📄', '🧠', '🏗️', '🗄️', '⚡', '🔬', '🎯', '📝'];

        return [
            'workspace_id' => Workspace::factory(),
            'parent_id' => null,
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 9999),
            'icon' => fake()->randomElement($icons),
            'content' => "# {$title}\n\n".fake()->paragraphs(2, true),
            'status' => fake()->randomElement(PageStatus::cases()),
            'category' => fake()->randomElement($categories),
            'is_pinned' => false,
            'position' => fake()->numberBetween(0, 20),
            'graph_x' => fake()->numberBetween(100, 900),
            'graph_y' => fake()->numberBetween(100, 600),
            'last_edited_at' => fake()->dateTimeBetween('-14 days', 'now'),
        ];
    }

    public function pinned(): static
    {
        return $this->state(fn (): array => [
            'is_pinned' => true,
        ]);
    }

    public function withStatus(PageStatus $status): static
    {
        return $this->state(fn (): array => [
            'status' => $status,
        ]);
    }

    public function childOf(Page $parent): static
    {
        return $this->state(fn (): array => [
            'workspace_id' => $parent->workspace_id,
            'parent_id' => $parent->id,
        ]);
    }
}
