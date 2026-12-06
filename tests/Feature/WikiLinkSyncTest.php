<?php

use App\Livewire\WorkspaceShell;
use App\Models\Page;
use App\Models\PageLink;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WikiLinkSyncService;
use Livewire\Livewire;

it('parses [[Target]] links, creates backlinks with context snippets, and prunes stale links on edit', function (): void {
    $service = app(WikiLinkSyncService::class);
    $workspace = Workspace::factory()->create();

    $source = Page::factory()->for($workspace)->create([
        'title' => 'Architecture Overview',
        'content' => 'The storage layer follows [[MySQL Indexing]] and delegates reasoning to [[groq ai pipeline]].',
    ]);

    $mysql = Page::factory()->for($workspace)->create(['title' => 'MySQL Indexing']);
    $groq = Page::factory()->for($workspace)->create(['title' => 'Groq AI Pipeline']);

    $service->syncLinksForPage($source);

    expect(PageLink::query()->where('source_page_id', $source->id)->count())->toBe(2)
        ->and($mysql->incomingLinks()->count())->toBe(1)
        ->and($mysql->incomingLinks()->first()->context_snippet)->toContain('[[MySQL Indexing]]')
        ->and($groq->incomingLinks()->count())->toBe(1);

    // Edit content to remove [[MySQL Indexing]] and verify stale link cleanup.
    $source->update([
        'content' => 'Updated flow routes directly into [[Groq AI Pipeline]] for structured synthesis.',
    ]);

    $service->syncLinksForPage($source);

    expect(PageLink::query()->where('source_page_id', $source->id)->count())->toBe(1)
        ->and($mysql->incomingLinks()->count())->toBe(0)
        ->and($groq->incomingLinks()->first()->context_snippet)->toBe('Updated flow routes directly into [[Groq AI Pipeline]] for structured synthesis.');
});

it('auto-creates and links an unresolved [[Missing Page]] when clicked in WorkspaceShell', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $origin = Page::factory()->for($workspace)->create([
        'title' => 'Launch Plan',
        'content' => 'Follow the [[Deployment Runbook]] before shipping.',
    ]);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $origin->id)
        ->call('createAndOpenMissingPage', 'Deployment Runbook')
        ->assertSet('pageTitle', 'Deployment Runbook')
        ->assertSet('viewMode', 'document');

    $created = Page::query()->inWorkspace($workspace)->where('title', 'Deployment Runbook')->first();

    expect($created)->not->toBeNull()
        ->and($origin->outgoingLinks()->where('target_page_id', $created->id)->exists())->toBeTrue()
        ->and($created->incomingLinks()->where('source_page_id', $origin->id)->exists())->toBeTrue();
});
