<?php

use App\Enums\PageStatus;
use App\Livewire\WorkspaceShell;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WikiLinkSyncService;
use Livewire\Livewire;

it('detects orphan notes accurately in graph data and updates when a link is added', function (): void {
    $service = app(WikiLinkSyncService::class);
    $workspace = Workspace::factory()->create();

    $hub = Page::factory()->for($workspace)->create([
        'title' => 'Core Architecture',
        'content' => 'See [[Indexing Guide]] for SQL details.',
    ]);

    $linked = Page::factory()->for($workspace)->create([
        'title' => 'Indexing Guide',
        'content' => 'Supports [[Core Architecture]].',
    ]);

    $orphan = Page::factory()->for($workspace)->create([
        'title' => 'Isolated Research Note',
        'content' => 'Unconnected scratchpad notes.',
    ]);

    $service->syncLinksForPage($hub);
    $service->syncLinksForPage($linked);
    $service->syncLinksForPage($orphan);

    $graph = $service->getGraphData($workspace);
    $nodes = collect($graph['nodes'])->keyBy('id');

    expect($graph['edges'])->toHaveCount(2)
        ->and($nodes[$hub->id]['is_orphan'])->toBeFalse()
        ->and($nodes[$linked->id]['is_orphan'])->toBeFalse()
        ->and($nodes[$orphan->id]['is_orphan'])->toBeTrue()
        ->and($nodes[$orphan->id]['incoming_count'])->toBe(0)
        ->and($nodes[$orphan->id]['outgoing_count'])->toBe(0);

    // Connect orphan to hub and confirm it is no longer an orphan.
    $orphan->update(['content' => 'Connects back to [[Core Architecture]].']);
    $service->syncLinksForPage($orphan);

    $refreshedNodes = collect($service->getGraphData($workspace)['nodes'])->keyBy('id');
    expect($refreshedNodes[$orphan->id]['is_orphan'])->toBeFalse()
        ->and($refreshedNodes[$orphan->id]['outgoing_count'])->toBe(1)
        ->and($refreshedNodes[$hub->id]['incoming_count'])->toBe(2);
});

it('updates page status and filters by category and tag in the Database and Kanban view', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $tag = Tag::factory()->for($workspace)->create(['name' => 'Backend', 'color' => '#111111']);

    $draftPage = Page::factory()->for($workspace)->create([
        'title' => 'Queue Worker Spec',
        'status' => PageStatus::Draft,
        'category' => 'Engineering',
    ]);
    $draftPage->tags()->attach($tag);

    $otherPage = Page::factory()->for($workspace)->create([
        'title' => 'Slide Deck Notes',
        'status' => PageStatus::Review,
        'category' => 'Presentation',
    ]);

    $component = Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('setViewMode', 'database')
        ->assertSet('viewMode', 'database')
        ->call('updatePageStatus', $draftPage->id, PageStatus::Completed->value)
        ->set('filterCategory', 'Engineering')
        ->set('filterTag', (string) $tag->id);

    expect($draftPage->fresh()->status)->toBe(PageStatus::Completed)
        ->and($component->instance()->filteredPages->pluck('id')->all())->toBe([$draftPage->id])
        ->and($otherPage->fresh()->status)->toBe(PageStatus::Review);
});

it('syncs active page slug and view mode with browser URL history for back/forward navigation', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $first = Page::factory()->for($workspace)->create([
        'title' => 'First Note',
        'slug' => 'first-note',
        'position' => 1,
    ]);

    $second = Page::factory()->for($workspace)->create([
        'title' => 'Second Note',
        'slug' => 'second-note',
        'position' => 2,
    ]);

    Livewire::actingAs($user)
        ->withQueryParams(['view' => 'graph', 'page' => 'second-note'])
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->assertSet('viewMode', 'graph')
        ->assertSet('pageSlug', 'second-note')
        ->assertSet('activePageId', $second->id)
        // Simulate browser Back button popping page query param back to first-note
        ->set('pageSlug', 'first-note')
        ->assertSet('activePageId', $first->id)
        ->assertSet('pageTitle', 'First Note');
});
