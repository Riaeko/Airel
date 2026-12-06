<?php

use App\Models\Page;
use App\Models\PageLink;
use App\Models\Workspace;
use App\Services\WikiLinkSyncService;

it('syncs wiki-links case-insensitively with context snippets and prunes stale links', function (): void {
    $service = app(WikiLinkSyncService::class);
    $workspace = Workspace::factory()->create();
    $otherWorkspace = Workspace::factory()->create();

    $source = Page::factory()->for($workspace)->create([
        'title' => 'System Overview',
        'content' => <<<'MD'
# Overview

We route all inference through [[groq ai pipeline]] for sub-second latency.
Database lookups rely on [[MySQL Indexing]] and repeat [[MySQL Indexing]] cleanly.
Never link to [[System Overview]] itself, [[Missing Page]], or [[Foreign Workspace Note]].
Ignore code examples like `[[Code Only Page]]`.

```markdown
[[Code Only Page]]
```
MD,
    ]);

    $groq = Page::factory()->for($workspace)->create(['title' => 'Groq AI Pipeline']);
    $mysql = Page::factory()->for($workspace)->create(['title' => 'MySQL Indexing']);
    $codeOnly = Page::factory()->for($workspace)->create(['title' => 'Code Only Page']);
    Page::factory()->for($otherWorkspace)->create(['title' => 'Foreign Workspace Note']);

    $service->syncLinksForPage($source);

    $links = PageLink::query()
        ->where('source_page_id', $source->id)
        ->get()
        ->keyBy('target_page_id');

    expect($links)->toHaveCount(2)
        ->and($links->has($groq->id))->toBeTrue()
        ->and($links->has($mysql->id))->toBeTrue()
        ->and($links->has($codeOnly->id))->toBeFalse()
        ->and($links[$groq->id]->context_snippet)->toContain('[[groq ai pipeline]]')
        ->and($links[$mysql->id]->context_snippet)->toContain('[[MySQL Indexing]]');

    // Remove one link and edit the remaining sentence; sync should prune stale edge & update snippet.
    $source->update([
        'content' => 'Updated architecture connects directly to [[Groq AI Pipeline]] with streaming.',
    ]);

    $service->syncLinksForPage($source);

    $updatedLinks = PageLink::query()->where('source_page_id', $source->id)->get();

    expect($updatedLinks)->toHaveCount(1)
        ->and($updatedLinks->first()->target_page_id)->toBe($groq->id)
        ->and($updatedLinks->first()->context_snippet)->toBe('Updated architecture connects directly to [[Groq AI Pipeline]] with streaming.');
});

it('renders safe markdown html with resolved link pills and unresolved create buttons', function (): void {
    $service = app(WikiLinkSyncService::class);
    $workspace = Workspace::factory()->create();

    $target = Page::factory()->for($workspace)->create([
        'title' => 'AI & Agents',
        'slug' => 'ai-and-agents',
        'icon' => '🤖',
    ]);

    $page = Page::factory()->for($workspace)->create([
        'title' => 'Notes',
        'content' => <<<'MD'
Read [[ai & agents]] and [[AI & Agents|Agent Docs]] alongside [[Future Roadmap]].
Inline code `[[ai & agents]]` stays literal.
<script>alert('xss')</script>
MD,
    ]);

    $html = $service->renderHtmlWithLinks($page);

    expect($html)->not->toContain('<script>')
        ->and($html)->toContain('data-wiki-link="resolved"')
        ->and($html)->toContain('data-page-slug="'.$target->slug.'"')
        ->and($html)->toContain('Agent Docs')
        ->and($html)->toContain('data-wiki-link="unresolved"')
        ->and($html)->toContain('data-missing-title="Future Roadmap"')
        ->and($html)->toContain('<code>[[ai &amp; agents]]</code>');
});

it('builds graph data with accurate incoming/outgoing counts and orphan flags', function (): void {
    $service = app(WikiLinkSyncService::class);
    $workspace = Workspace::factory()->create();

    $hub = Page::factory()->for($workspace)->create([
        'title' => 'Hub Note',
        'content' => 'Connects to [[Spoke Note]].',
        'graph_x' => 300,
        'graph_y' => 150,
    ]);

    $spoke = Page::factory()->for($workspace)->create([
        'title' => 'Spoke Note',
        'content' => 'References [[Hub Note]].',
        'graph_x' => 600,
        'graph_y' => 350,
    ]);

    $orphan = Page::factory()->for($workspace)->create([
        'title' => 'Lonely Note',
        'content' => 'No wiki-links here.',
    ]);

    $service->syncLinksForPage($hub);
    $service->syncLinksForPage($spoke);
    $service->syncLinksForPage($orphan);

    $graph = $service->getGraphData($workspace);
    $nodesById = collect($graph['nodes'])->keyBy('id');

    expect($graph['edges'])->toHaveCount(2)
        ->and($nodesById[$hub->id]['outgoing_count'])->toBe(1)
        ->and($nodesById[$hub->id]['incoming_count'])->toBe(1)
        ->and($nodesById[$hub->id]['is_orphan'])->toBeFalse()
        ->and($nodesById[$hub->id]['graph_x'])->toBe(300)
        ->and($nodesById[$spoke->id]['outgoing_count'])->toBe(1)
        ->and($nodesById[$spoke->id]['incoming_count'])->toBe(1)
        ->and($nodesById[$spoke->id]['is_orphan'])->toBeFalse()
        ->and($nodesById[$orphan->id]['outgoing_count'])->toBe(0)
        ->and($nodesById[$orphan->id]['incoming_count'])->toBe(0)
        ->and($nodesById[$orphan->id]['is_orphan'])->toBeTrue();
});
