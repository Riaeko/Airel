<?php

use App\Enums\PageStatus;
use App\Models\AiInsight;
use App\Models\Page;
use App\Models\PageLink;
use App\Models\Tag;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WikiLinkSyncService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

it('configures groq as the default laravel ai provider', function (): void {
    expect(config('ai.default'))->toBe('groq')
        ->and(config('ai.providers.groq.driver'))->toBe('groq');
});

it('supports full relational graph, casts, scopes, and foreign key cascades', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $parent = Page::factory()->for($workspace)->pinned()->create([
        'title' => 'Root Architecture',
        'status' => PageStatus::Completed,
        'category' => 'Engineering',
    ]);

    $child = Page::factory()->childOf($parent)->create([
        'title' => 'Sub Component',
        'status' => PageStatus::InProgress,
        'category' => 'Engineering',
    ]);

    $tag = Tag::factory()->for($workspace)->create(['name' => 'Core', 'color' => '#6366f1']);
    $parent->tags()->attach($tag);

    $insight = AiInsight::factory()->for($parent)->create([
        'key_concepts' => ['Laravel', 'Graph'],
        'suggested_links' => [['title' => 'Sub Component', 'reason' => 'Related']],
    ]);

    expect($user->workspaces)->toHaveCount(1)
        ->and($parent->status)->toBe(PageStatus::Completed)
        ->and($parent->is_pinned)->toBeTrue()
        ->and($parent->children)->toHaveCount(1)
        ->and($child->parent->is($parent))->toBeTrue()
        ->and($parent->tags)->toHaveCount(1)
        ->and($parent->aiInsight->is($insight))->toBeTrue()
        ->and($insight->key_concepts)->toBe(['Laravel', 'Graph'])
        ->and(Page::inWorkspace($workspace)->pinned()->count())->toBe(1)
        ->and(Page::inWorkspace($workspace)->withStatus(PageStatus::InProgress)->count())->toBe(1)
        ->and(Page::inWorkspace($workspace)->inCategory('Engineering')->count())->toBe(2)
        ->and(Page::inWorkspace($workspace)->root()->count())->toBe(1);

    // Permanently deleting parent must nullOnDelete child.parent_id and cascadeDelete ai_insight.
    $parent->forceDelete();

    expect($child->fresh()->parent_id)->toBeNull()
        ->and(AiInsight::query()->whereKey($insight->id)->exists())->toBeFalse();
});

it('seeds the demo workspace with 4 tags, 8 pages, synced links, and 1 intentional orphan', function (): void {
    $this->seed(DatabaseSeeder::class);

    $user = User::query()->where('email', 'demo@airel.test')->firstOrFail();
    expect(Hash::check('password', $user->password))->toBeTrue();

    $workspace = $user->workspaces()->where('name', 'Airel Knowledge OS')->firstOrFail();
    expect($workspace->tags()->count())->toBe(4)
        ->and($workspace->pages()->count())->toBe(8);

    $statuses = $workspace->pages()->pluck('status')->map->value->unique()->values()->all();
    expect($statuses)->toContain('draft', 'in_progress', 'review', 'completed');

    $categories = $workspace->pages()->pluck('category')->unique()->values()->all();
    expect($categories)->toContain('Engineering', 'AI & Agents', 'Database', 'Research', 'Presentation');

    $graph = app(WikiLinkSyncService::class)->getGraphData($workspace);
    $orphans = collect($graph['nodes'])->where('is_orphan', true)->values();

    expect($graph['nodes'])->toHaveCount(8)
        ->and(count($graph['edges']))->toBeGreaterThanOrEqual(15)
        ->and($orphans)->toHaveCount(1)
        ->and($orphans->first()['title'])->toBe('Vector Embeddings & Hybrid Search Notes')
        ->and(PageLink::query()->where('workspace_id', $workspace->id)->whereNull('context_snippet')->count())->toBe(0);
});
