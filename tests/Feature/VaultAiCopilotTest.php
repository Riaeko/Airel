<?php

use App\Ai\Agents\VaultCopilotAgent;
use App\Livewire\WorkspaceShell;
use App\Models\AiInsight;
use App\Models\Page;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

it('synthesizes active page insights and caches structured output via VaultCopilotAgent::fake()', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create(['name' => 'Airel Test Vault']);

    $page = Page::factory()->for($workspace)->create([
        'title' => 'Vector Search Research',
        'category' => 'Research',
        'content' => 'Comparing BM25 lexical ranking with cosine similarity embeddings.',
    ]);

    $candidate = Page::factory()->for($workspace)->create([
        'title' => 'MySQL Indexing Strategy',
        'category' => 'Database',
        'content' => 'Composite B-Tree indexes speed up workspace queries.',
    ]);

    VaultCopilotAgent::fake([
        [
            'summary' => 'Explores hybrid retrieval combining lexical BM25 scores with dense vector similarity.',
            'key_concepts' => ['Hybrid Retrieval', 'BM25', 'Cosine Similarity'],
            'suggested_links' => [
                [
                    'title' => 'MySQL Indexing Strategy',
                    'reason' => 'Covers the lexical indexing foundation referenced in hybrid retrieval.',
                ],
                [
                    'title' => 'Non Existent Page Title',
                    'reason' => 'Should be filtered out because it does not exist in workspace.',
                ],
            ],
            'answer' => '',
        ],
    ]);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $page->id)
        ->call('synthesizeActivePage')
        ->assertSet('aiNoticeIsWarning', false);

    VaultCopilotAgent::assertPromptedTimes(1);

    $insight = AiInsight::query()->where('page_id', $page->id)->first();

    expect($insight)->not->toBeNull()
        ->and($insight->summary)->toBe('Explores hybrid retrieval combining lexical BM25 scores with dense vector similarity.')
        ->and($insight->key_concepts)->toBe(['Hybrid Retrieval', 'BM25', 'Cosine Similarity'])
        ->and($insight->suggested_links)->toHaveCount(1)
        ->and($insight->suggested_links[0]['title'])->toBe($candidate->title)
        ->and($insight->suggested_links[0]['slug'])->toBe($candidate->slug);
});

it('suggests missing wiki-links via VaultCopilotAgent::fake() and inserts them on click', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $orphan = Page::factory()->for($workspace)->create([
        'title' => 'Embedding Notes',
        'content' => 'Dense vectors help cluster related architecture notes.',
    ]);

    $target = Page::factory()->for($workspace)->create([
        'title' => 'Groq AI Pipeline',
        'content' => 'Runs fast structured inference over workspace notes.',
    ]);

    VaultCopilotAgent::fake([
        [
            'summary' => 'Overview of dense vector clustering.',
            'key_concepts' => ['Embeddings', 'Clustering'],
            'suggested_links' => [
                [
                    'title' => 'Groq AI Pipeline',
                    'reason' => 'Connects embedding retrieval with Groq inference.',
                ],
            ],
            'answer' => '',
        ],
    ]);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $orphan->id)
        ->call('suggestMissingLinks')
        ->assertCount('suggestedLinks', 1)
        ->call('insertSuggestedLink', 'Groq AI Pipeline')
        ->assertCount('suggestedLinks', 0);

    VaultCopilotAgent::assertPromptedTimes(1);

    expect($orphan->fresh()->content)->toContain('[[Groq AI Pipeline]]')
        ->and($orphan->outgoingLinks()->where('target_page_id', $target->id)->exists())->toBeTrue();
});

it('answers Ask Your Vault questions with clickable citations using VaultCopilotAgent::fake()', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $architecture = Page::factory()->for($workspace)->create([
        'title' => 'Airel Architecture',
        'slug' => 'airel-architecture',
        'content' => 'Uses MySQL composite indexes and Groq inference.',
    ]);

    VaultCopilotAgent::fake([
        [
            'summary' => 'Architecture summary.',
            'key_concepts' => ['Architecture'],
            'suggested_links' => [],
            'answer' => 'Airel uses MySQL composite indexes as described in [[Airel Architecture]].',
        ],
    ]);

    $component = Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->set('vaultQuestion', 'Which database indexes does Airel use?')
        ->call('askVault')
        ->assertSet('vaultQuestion', '');

    VaultCopilotAgent::assertPromptedTimes(1);

    $history = $component->get('chatHistory');
    expect($history)->toHaveCount(2)
        ->and($history[1]['role'])->toBe('assistant')
        ->and($history[1]['html'])->toContain('data-page-slug="'.$architecture->slug.'"');
});

it('falls back deterministically when Groq throws an exception', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $page = Page::factory()->for($workspace)->create([
        'title' => 'Offline Resilience',
        'category' => 'Engineering',
        'content' => "## Local Fallback\n\nAirel keeps working even when external LLM APIs time out.",
    ]);

    VaultCopilotAgent::fake(function (): never {
        throw new RuntimeException('Simulated Groq network timeout');
    });

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $page->id)
        ->call('synthesizeActivePage')
        ->assertSet('aiNoticeIsWarning', true);

    $insight = AiInsight::query()->where('page_id', $page->id)->first();
    expect($insight)->not->toBeNull()
        ->and($insight->summary)->toContain('Airel keeps working');
});
