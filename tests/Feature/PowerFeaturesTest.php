<?php

use App\Ai\Agents\VaultCopilotAgent;
use App\Livewire\WorkspaceShell;
use App\Models\Page;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WikiLinkSyncService;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

it('opens or creates today daily note idempotently and supports note templates', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();
    $today = now()->format('Y-m-d');

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('openOrCreateDailyNote')
        ->assertSet('pageTitle', $today)
        ->assertSet('pageCategory', 'Daily')
        ->call('openOrCreateDailyNote')
        ->assertSet('pageTitle', $today)
        ->call('createPageFromTemplate', 'rfc')
        ->assertSet('pageTitle', 'Architecture RFC')
        ->assertSet('pageCategory', 'Engineering');

    expect(Page::query()->inWorkspace($workspace)->where('title', $today)->count())->toBe(1)
        ->and(Page::query()->inWorkspace($workspace)->where('title', 'Architecture RFC')->exists())->toBeTrue();
});

it('toggles interactive Markdown checklist checkboxes without touching fenced code blocks', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $page = Page::factory()->for($workspace)->create([
        'title' => 'Sprint Tasks',
        'content' => <<<'MD'
# Sprint Tasks

```markdown
- [ ] Code example task
```

- [ ] First real task
- [x] Second completed task
MD,
    ]);

    $html = app(WikiLinkSyncService::class)->renderHtmlWithLinks($page);
    expect($html)->toContain('data-task-index="0"')
        ->and($html)->toContain('data-task-index="1"');

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $page->id)
        ->call('toggleTaskCheckbox', 0);

    $updated = $page->fresh()->content;
    expect($updated)->toContain("```markdown\n- [ ] Code example task\n```")
        ->and($updated)->toContain('- [x] First real task')
        ->and($updated)->toContain('- [x] Second completed task');
});

it('exports single page markdown, exports workspace zip, and imports markdown files with wiki-links', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create(['slug' => 'demo-portability']);

    $page = Page::factory()->for($workspace)->create([
        'title' => 'Alpha Spec',
        'slug' => 'alpha-spec',
        'content' => "# Alpha Spec\n\nReferences [[Imported Note]].",
    ]);

    $this->actingAs($user)
        ->get(route('page.export', [$workspace, $page]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
        ->assertSee('title: "Alpha Spec"', false)
        ->assertSee('References [[Imported Note]].', false);

    $this->actingAs($user)
        ->get(route('workspace.export', $workspace))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/zip');

    $uploaded = UploadedFile::fake()->createWithContent(
        'imported-note.md',
        "---\ntitle: \"Imported Note\"\ncategory: \"Research\"\ntags: [Obsidian, Portable]\n---\n\n# Imported Note\n\nLinks back to [[Alpha Spec]].\n"
    );

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->set('importFiles', [$uploaded])
        ->assertSet('pageTitle', 'Imported Note')
        ->assertSet('pageCategory', 'Research');

    $imported = Page::query()->inWorkspace($workspace)->where('title', 'Imported Note')->firstOrFail();

    expect($imported->tags()->pluck('name')->all())->toContain('Obsidian', 'Portable')
        ->and($imported->outgoingLinks()->where('target_page_id', $page->id)->exists())->toBeTrue()
        ->and($page->outgoingLinks()->where('target_page_id', $imported->id)->exists())->toBeTrue();
});

it('persists Ask Your Vault chat history across component reloads and clears on demand', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    Page::factory()->for($workspace)->create([
        'title' => 'Caching Policy',
        'slug' => 'caching-policy',
        'content' => 'Insights are cached in MySQL.',
    ]);

    VaultCopilotAgent::fake([
        [
            'summary' => 'Caching overview.',
            'key_concepts' => ['MySQL Cache'],
            'suggested_links' => [],
            'answer' => 'Insights are cached in MySQL per [[Caching Policy]].',
            'flashcards' => [],
        ],
    ]);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->set('vaultQuestion', 'Where are insights cached?')
        ->call('askVault')
        ->assertCount('chatHistory', 2);

    // Mount a fresh component instance (simulating browser refresh) and verify history persists.
    $reloaded = Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->assertCount('chatHistory', 2);

    expect($reloaded->get('chatHistory')[0]['text'])->toBe('Where are insights cached?')
        ->and($reloaded->get('chatHistory')[1]['html'])->toContain('data-page-slug="caching-policy"');

    $reloaded->call('clearChat')->assertCount('chatHistory', 0);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->assertCount('chatHistory', 0);
});

it('structures rough notes, generates interactive flashcards, and rescues orphans in batch', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $hub = Page::factory()->for($workspace)->create([
        'title' => 'System Hub',
        'content' => 'Main hub referencing [[Queue Guide]].',
    ]);
    $queue = Page::factory()->for($workspace)->create([
        'title' => 'Queue Guide',
        'content' => 'Back to [[System Hub]].',
    ]);
    $orphan = Page::factory()->for($workspace)->create([
        'title' => 'Rough Ideas',
        'content' => 'messy note about queues and retries',
    ]);

    app(WikiLinkSyncService::class)->syncLinksForPage($hub);
    app(WikiLinkSyncService::class)->syncLinksForPage($queue);
    app(WikiLinkSyncService::class)->syncLinksForPage($orphan);

    VaultCopilotAgent::fake([
        // 1. structureActiveNote
        [
            'summary' => 'Structured rough ideas.',
            'key_concepts' => ['Queues', 'Retries'],
            'suggested_links' => [],
            'answer' => "# Rough Ideas\n\n## Reliability\n\n- [ ] Configure queue retry backoff",
            'flashcards' => [],
        ],
        // 2. generateStudyFlashcards
        [
            'summary' => 'Flashcards ready.',
            'key_concepts' => ['Backoff'],
            'suggested_links' => [],
            'answer' => '',
            'flashcards' => [
                ['question' => 'Why use exponential backoff?', 'answer' => 'It prevents retry storms when downstream services recover.'],
            ],
        ],
        // 3. runBatchOrphanRescue -> suggestMissingLinks(orphan)
        [
            'summary' => 'Queue reliability notes.',
            'key_concepts' => ['Queues'],
            'suggested_links' => [
                ['title' => 'Queue Guide', 'reason' => 'Directly covers queue retry configuration.'],
            ],
            'answer' => '',
            'flashcards' => [],
        ],
    ]);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $orphan->id)
        ->call('structureActiveNote')
        ->assertSet('structuredDraft', "# Rough Ideas\n\n## Reliability\n\n- [ ] Configure queue retry backoff")
        ->call('applyStructuredDraft', 'replace')
        ->assertSet('structuredDraft', null)
        ->call('generateStudyFlashcards')
        ->assertCount('flashcards', 1)
        ->call('appendFlashcardsToNote')
        ->call('runBatchOrphanRescue')
        ->assertCount('orphanRescueProposals', 1)
        ->call('linkAllOrphans')
        ->assertCount('orphanRescueProposals', 0);

    expect($orphan->fresh()->content)
        ->toContain('Configure queue retry backoff')
        ->toContain('## Study Flashcards')
        ->toContain('[[Queue Guide]]');

    $graph = app(WikiLinkSyncService::class)->getGraphData($workspace);
    expect(collect($graph['nodes'])->where('is_orphan', true)->count())->toBe(0);
});

it('confirms and deletes a page safely while preserving child pages and switching active page', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $parent = Page::factory()->for($workspace)->create([
        'title' => 'Delete Me',
        'position' => 1,
    ]);

    $child = Page::factory()->childOf($parent)->create([
        'title' => 'Kept Child Note',
        'position' => 2,
    ]);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $parent->id)
        ->call('requestDeletePage', $parent->id)
        ->assertSet('confirmingDeletePageId', $parent->id)
        ->assertSet('confirmingDeletePageTitle', 'Delete Me')
        ->call('cancelDeletePage')
        ->assertSet('confirmingDeletePageId', null)
        ->call('requestDeletePage', $parent->id)
        ->call('confirmDeletePage')
        ->assertSet('confirmingDeletePageId', null)
        ->assertSet('activePageId', $child->id)
        ->assertSet('pageTitle', 'Kept Child Note');

    expect(Page::query()->whereKey($parent->id)->exists())->toBeFalse()
        ->and($child->fresh()->parent_id)->toBeNull();
});
