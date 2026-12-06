<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\PageLink;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageLink>
 */
class PageLinkFactory extends Factory
{
    protected $model = PageLink::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $workspace = Workspace::factory();

        return [
            'workspace_id' => $workspace,
            'source_page_id' => Page::factory()->for($workspace),
            'target_page_id' => Page::factory()->for($workspace),
            'context_snippet' => fake()->sentence(12),
        ];
    }
}
