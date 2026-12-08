<?php

use App\Enums\SharePermission;
use App\Livewire\SharedPageView;
use App\Livewire\WorkspaceShell;
use App\Models\Page;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

it('lets the owner enable sharing, switch permissions, regenerate tokens, and revoke access', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $page = Page::factory()->for($workspace)->create([
        'title' => 'Public Roadmap',
        'content' => '# Public Roadmap',
    ]);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $page->id)
        ->call('openShareModal')
        ->assertSet('showShareModal', true)
        ->call('enableSharing', 'view');

    $page->refresh();
    $firstToken = $page->share_token;

    expect($page->isShared())->toBeTrue()
        ->and($page->share_permission)->toBe(SharePermission::View)
        ->and($firstToken)->not->toBeNull()
        ->and(strlen((string) $firstToken))->toBe(12);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $page->id)
        ->call('updateSharePermission', 'edit')
        ->call('regenerateShareToken');

    $page->refresh();
    $secondToken = $page->share_token;

    expect($page->share_permission)->toBe(SharePermission::Edit)
        ->and($secondToken)->not->toBe($firstToken)
        ->and(strlen((string) $secondToken))->toBe(12);

    $this->get(route('pages.shared', $firstToken))->assertNotFound();
    $this->get(route('pages.shared', $secondToken))->assertOk()->assertSee('Public Roadmap');

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $page->id)
        ->call('disableSharing');

    expect($page->fresh()->isShared())->toBeFalse();
    $this->get(route('pages.shared', $secondToken))->assertNotFound();
});

it('serves view-only shared notes safely without leaking private links or allowing edits', function (): void {
    $workspace = Workspace::factory()->create();
    $viewer = User::factory()->create();

    $publicTarget = Page::factory()->for($workspace)->create([
        'title' => 'Open Guide',
        'share_token' => 'open-guide-token-1234567890123456',
        'share_permission' => SharePermission::View,
    ]);

    Page::factory()->for($workspace)->create([
        'title' => 'Secret Salaries',
        'slug' => 'secret-salaries',
        'share_token' => null,
        'share_permission' => null,
    ]);

    $shared = Page::factory()->for($workspace)->create([
        'title' => 'Team Handbook',
        'content' => "See [[Open Guide]] and internal [[Secret Salaries]].\n\n- [ ] Read policy",
        'share_token' => 'handbook-token-123456789012345678',
        'share_permission' => SharePermission::View,
    ]);

    $this->get(route('pages.shared', $shared->share_token))
        ->assertOk()
        ->assertSee('Team Handbook')
        ->assertSee('View Only')
        ->assertSee(route('pages.shared', $publicTarget->share_token), false)
        ->assertDontSee('secret-salaries');

    // Even an authenticated user must receive 403 on a View-Only shared link.
    Livewire::actingAs($viewer)
        ->test(SharedPageView::class, ['token' => $shared->share_token])
        ->set('pageContent', 'Unauthorized overwrite')
        ->assertForbidden();

    expect($shared->fresh()->content)->not->toContain('Unauthorized overwrite');
});

it('requires sign-in before collaborative editing on Can Edit shared links and tracks last_edited_by', function (): void {
    $workspace = Workspace::factory()->create();
    $collaborator = User::factory()->create(['name' => 'Maya Collaborator']);

    $target = Page::factory()->for($workspace)->create([
        'title' => 'Design Tokens',
        'content' => '# Design Tokens',
    ]);

    $editable = Page::factory()->for($workspace)->create([
        'title' => 'Collaborative Draft',
        'content' => "- [ ] Review typography\n",
        'share_token' => 'collab-token-12345678901234567890',
        'share_permission' => SharePermission::Edit,
    ]);

    // Unauthenticated visitor sees Sign in to Edit prompt and gets 403 on edit attempts.
    $this->get(route('pages.shared', $editable->share_token))
        ->assertOk()
        ->assertSee('Sign in to Edit');

    Livewire::test(SharedPageView::class, ['token' => $editable->share_token])
        ->set('pageContent', 'Anonymous edit attempt')
        ->assertForbidden();

    // Authenticated collaborator can edit live and attribution is recorded.
    Livewire::actingAs($collaborator)
        ->test(SharedPageView::class, ['token' => $editable->share_token])
        ->call('toggleTaskCheckbox', 0)
        ->set('pageTitle', 'Collaborative Spec')
        ->set('pageContent', "- [x] Review typography\n\nLinked to [[Design Tokens]].");

    $editable->refresh();

    expect($editable->title)->toBe('Collaborative Spec')
        ->and($editable->last_edited_by)->toBe($collaborator->id)
        ->and($editable->content)->toContain('- [x] Review typography')
        ->and($editable->outgoingLinks()->where('target_page_id', $target->id)->exists())->toBeTrue();

    // Revoking sharing returns 404.
    $editable->update(['share_token' => null, 'share_permission' => null]);

    Livewire::actingAs($collaborator)
        ->test(SharedPageView::class, ['token' => 'collab-token-12345678901234567890'])
        ->assertNotFound();
});

it('keeps sub-pages private by default and optionally shares nested sub-pages with navigation links', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $parent = Page::factory()->for($workspace)->create([
        'title' => 'Course Overview',
        'content' => '# Course Overview',
    ]);

    $child = Page::factory()->for($workspace)->create([
        'parent_id' => $parent->id,
        'title' => 'Week 1 Lecture',
        'content' => '# Week 1 Lecture',
    ]);

    $grandChild = Page::factory()->for($workspace)->create([
        'parent_id' => $child->id,
        'title' => 'Week 1 Exercise',
        'content' => '# Week 1 Exercise',
    ]);

    // Default single-page share leaves sub-pages private
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $parent->id)
        ->call('openShareModal')
        ->assertSet('shareSubPagesCount', 2)
        ->assertSet('shareIncludeSubPages', false)
        ->call('enableSharing', 'view');

    $parent->refresh();
    expect($parent->isShared())->toBeTrue()
        ->and($child->fresh()->isShared())->toBeFalse()
        ->and($grandChild->fresh()->isShared())->toBeFalse();

    // Toggling Include Sub-Pages shares child and grandchild with short 12-char tokens
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $parent->id)
        ->call('openShareModal')
        ->call('toggleShareSubPages')
        ->assertSet('shareIncludeSubPages', true);

    $child->refresh();
    $grandChild->refresh();

    expect($child->isShared())->toBeTrue()
        ->and($grandChild->isShared())->toBeTrue()
        ->and(strlen((string) $child->share_token))->toBe(12)
        ->and($child->share_permission)->toBe(SharePermission::View);

    // Shared parent page lists shared sub-pages and child links back to parent
    $this->get(route('pages.shared', $parent->share_token))
        ->assertOk()
        ->assertSee('Sub-Pages')
        ->assertSee('Week 1 Lecture')
        ->assertSee(route('pages.shared', $child->share_token), false);

    $this->get(route('pages.shared', $child->share_token))
        ->assertOk()
        ->assertSee('Back to Course Overview')
        ->assertSee('Week 1 Exercise');

    // Stopping sharing with sub-pages enabled revokes parent and descendants
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $parent->id)
        ->call('openShareModal')
        ->assertSet('shareIncludeSubPages', true)
        ->call('disableSharing');

    expect($parent->fresh()->isShared())->toBeFalse()
        ->and($child->fresh()->isShared())->toBeFalse()
        ->and($grandChild->fresh()->isShared())->toBeFalse();
});
