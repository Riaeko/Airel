<?php

use App\Enums\SharePermission;
use App\Livewire\WorkspaceShell;
use App\Models\Page;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

it('moves deleted pages to Trash, revokes sharing, restores with links intact, and empties Trash safely', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();
    $otherWorkspace = Workspace::factory()->create();

    $target = Page::factory()->for($workspace)->create(['title' => 'Core Spec']);
    $page = Page::factory()->for($workspace)->create([
        'title' => 'Important Plan',
        'content' => 'Depends on [[Core Spec]].',
        'share_token' => 'trash-test-12',
        'share_permission' => SharePermission::View,
    ]);
    $child = Page::factory()->childOf($page)->create(['title' => 'Child Task']);
    $foreignTrashed = Page::factory()->for($otherWorkspace)->create(['title' => 'Foreign Trash']);
    $foreignTrashed->delete();

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('deletePage', $page->id);

    expect(Page::query()->whereKey($page->id)->exists())->toBeFalse()
        ->and(Page::onlyTrashed()->whereKey($page->id)->exists())->toBeTrue()
        ->and(Page::onlyTrashed()->find($page->id)->share_token)->toBeNull()
        ->and($child->fresh()->parent_id)->toBeNull();

    // Shared link must return 404 while in Trash
    $this->get(route('pages.shared', 'trash-test-12'))->assertNotFound();

    // Restore from Settings -> Trash
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('openSettingsModal', 'trash')
        ->call('restoreTrashedPage', $page->id);

    expect(Page::query()->whereKey($page->id)->exists())->toBeTrue()
        ->and($page->fresh()->outgoingLinks()->where('target_page_id', $target->id)->exists())->toBeTrue();

    // Delete again and empty Trash (must not touch foreign workspace's Trash)
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('deletePage', $page->id)
        ->call('openSettingsModal', 'trash')
        ->call('emptyTrash');

    expect(Page::withTrashed()->whereKey($page->id)->exists())->toBeFalse()
        ->and(Page::onlyTrashed()->whereKey($foreignTrashed->id)->exists())->toBeTrue();
});

it('enforces per-user hourly AI rate limit without affecting other users', function (): void {
    config(['app.ai_rate_limit_per_hour' => 2]);
    config(['ai.providers.groq.key' => null]);

    $userA = User::factory()->create();
    $wsA = Workspace::factory()->for($userA)->create();
    $pageA = Page::factory()->for($wsA)->create(['title' => 'Note A', 'content' => '# Note A']);

    $userB = User::factory()->create();
    $wsB = Workspace::factory()->for($userB)->create();
    $pageB = Page::factory()->for($wsB)->create(['title' => 'Note B', 'content' => '# Note B']);

    RateLimiter::clear('ai-copilot:'.$userA->id);
    RateLimiter::clear('ai-copilot:'.$userB->id);

    // First 2 AI calls succeed for user A, 3rd hits per-user rate limit
    Livewire::actingAs($userA)
        ->test(WorkspaceShell::class, ['workspace' => $wsA])
        ->call('selectPage', $pageA->id)
        ->call('synthesizeActivePage')
        ->call('suggestMissingLinks')
        ->call('generateStudyFlashcards')
        ->assertSet('aiNoticeIsWarning', true)
        ->assertSee('AI usage limit reached (2/hour)');

    // User B still has full quota
    Livewire::actingAs($userB)
        ->test(WorkspaceShell::class, ['workspace' => $wsB])
        ->call('selectPage', $pageB->id)
        ->call('synthesizeActivePage')
        ->assertDontSee('AI usage limit reached');
});
