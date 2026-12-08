<?php

use App\Livewire\WorkspaceShell;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WikiLinkSyncService;
use App\Services\WorkspaceCacheService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('hydrates deeply nested 3-level page trees without any N+1 lazy loading queries', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $root = Page::factory()->for($workspace)->create(['title' => 'Root Hub']);
    $child = Page::factory()->childOf($root)->create(['title' => 'Child Spec']);
    $grandchild = Page::factory()->childOf($child)->create(['title' => 'Grandchild Detail']);

    // Model::preventLazyLoading is active in testing; traversing 3 levels must throw zero LazyLoadingViolationException.
    $component = Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->assertOk()
        ->assertSee('Root Hub')
        ->assertSee('Child Spec')
        ->assertSee('Grandchild Detail');

    $tree = $component->instance()->rootPages;
    expect($tree)->toHaveCount(1)
        ->and($tree->first()->children)->toHaveCount(1)
        ->and($tree->first()->children->first()->children->first()->id)->toBe($grandchild->id);
});

it('caches rarely changing workspace metadata and invalidates cleanly on mutation', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();
    $cache = app(WorkspaceCacheService::class);

    Tag::factory()->for($workspace)->create(['name' => 'Backend']);
    Page::factory()->for($workspace)->create(['title' => 'Cached Note']);

    // Warm cache.
    expect($cache->workspaceTags($workspace->id))->toHaveCount(1)
        ->and($cache->workspaceStats($workspace->id)['pages'])->toBe(1)
        ->and($cache->workspacePageDirectory($workspace->id))->toHaveCount(1);

    // Second read should hit cache (0 SQL queries).
    DB::enableQueryLog();
    DB::flushQueryLog();
    $cache->workspaceTags($workspace->id);
    $cache->workspaceStats($workspace->id);
    $cache->workspacePageDirectory($workspace->id);
    $cache->userWorkspaces($user->id);
    $cachedQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($cachedQueries)->toBeLessThanOrEqual(1); // Only userWorkspaces hadn't been warmed yet

    // Mutating via WorkspaceShell must bust cache immediately.
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('createPage', null, 'Fresh Uncached Note');

    expect($cache->workspaceStats($workspace->id)['pages'])->toBe(2)
        ->and(collect($cache->workspacePageDirectory($workspace->id))->pluck('title')->all())
        ->toContain('Fresh Uncached Note');

    Cache::flush();
});

it('finds notes via indexed search including fulltext body terms', function (): void {
    $workspace = Workspace::factory()->create();

    Page::factory()->for($workspace)->create([
        'title' => 'Database Guide',
        'content' => 'MySQL InnoDB fulltext tokenization speeds up large knowledge vaults.',
    ]);

    Page::factory()->for($workspace)->create([
        'title' => 'Weekend Errands',
        'content' => 'Buy groceries and check motorcycle oil.',
    ]);

    $hits = Page::query()->inWorkspace($workspace)->search('tokenization')->get();
    expect($hits)->toHaveCount(1)
        ->and($hits->first()->title)->toBe('Database Guide');
});

it('lazy-loads embedded Markdown images below the fold while keeping the first image eager', function (): void {
    $workspace = Workspace::factory()->create();

    $page = Page::factory()->for($workspace)->create([
        'title' => 'Visual Notes',
        'content' => <<<'MD'
![Hero diagram](https://example.com/hero.png)

Some detailed architecture notes in between.

![Second diagram](https://example.com/second.png)
![Third diagram](https://example.com/third.png)
MD,
    ]);

    $html = app(WikiLinkSyncService::class)->renderHtmlWithLinks($page);

    expect($html)->toContain('src="https://example.com/hero.png" alt="Hero diagram" decoding="async"')
        ->and($html)->not->toContain('src="https://example.com/hero.png" alt="Hero diagram" decoding="async" loading="lazy"')
        ->and($html)->toContain('src="https://example.com/second.png" alt="Second diagram" decoding="async" loading="lazy"')
        ->and($html)->toContain('src="https://example.com/third.png" alt="Third diagram" decoding="async" loading="lazy"');
});

it('round-trips WorkspaceCacheService safely through database cache with serializable_classes disabled', function (): void {
    config()->set('cache.default', 'database');
    Cache::setDefaultDriver('database');

    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create(['name' => 'Serialized Vault']);
    Tag::factory()->for($workspace)->create(['name' => 'SafeTag', 'color' => '#111111']);
    Page::factory()->for($workspace)->create(['title' => 'Safe Note']);

    $cache = app(WorkspaceCacheService::class);

    // First call populates database cache; second call unserializes from MySQL.
    $cache->userWorkspaces($user->id);
    $cache->workspaceTags($workspace->id);
    $cache->workspaceStats($workspace->id);
    $cache->workspacePageDirectory($workspace->id);

    $workspaces = $cache->userWorkspaces($user->id);
    $tags = $cache->workspaceTags($workspace->id);

    expect($workspaces)->toHaveCount(1)
        ->and($workspaces->first())->toBeInstanceOf(Workspace::class)
        ->and($workspaces->first()->name)->toBe('Serialized Vault')
        ->and($tags)->toHaveCount(1)
        ->and($tags->first())->toBeInstanceOf(Tag::class)
        ->and($tags->first()->name)->toBe('SafeTag');

    Cache::clear();
});
