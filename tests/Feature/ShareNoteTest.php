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
        ->and($firstToken)->not->toBeNull();

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $page->id)
        ->call('updateSharePermission', 'edit')
        ->call('regenerateShareToken');

    $page->refresh();
    $secondToken = $page->share_token;

    expect($page->share_permission)->toBe(SharePermission::Edit)
        ->and($secondToken)->not->toBe($firstToken);

    // Old token must 404, new token must load.
    $this->get(route('pages.shared', $firstToken))->assertNotFound();
    $this->get(route('pages.shared', $secondToken))->assertOk()->assertSee('Public Roadmap');

    // Disabling sharing revokes access immediately.
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $page->id)
        ->call('disableSharing');

    expect($page->fresh()->isShared())->toBeFalse();
    $this->get(route('pages.shared', $secondToken))->assertNotFound();
});

it('serves view-only shared notes safely without leaking private links or allowing edits', function (): void {
    $workspace = Workspace::factory()->create();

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

    // View-only guests must receive 403 on any edit mutation.
    Livewire::test(SharedPageView::class, ['token' => $shared->share_token])
        ->set('pageContent', 'Unauthorized overwrite')
        ->assertForbidden();

    expect($shared->fresh()->content)->not->toContain('Unauthorized overwrite');
});

it('allows unauthenticated collaborators to edit Can Edit shared notes and syncs wiki-links', function (): void {
    $workspace = Workspace::factory()->create();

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

    $this->get(route('pages.shared', $editable->share_token))
        ->assertOk()
        ->assertSee('Can Edit');

    Livewire::test(SharedPageView::class, ['token' => $editable->share_token])
        ->call('toggleTaskCheckbox', 0)
        ->set('pageTitle', 'Collaborative Spec')
        ->set('pageContent', "- [x] Review typography\n\nLinked to [[Design Tokens]].");

    $editable->refresh();

    expect($editable->title)->toBe('Collaborative Spec')
        ->and($editable->content)->toContain('- [x] Review typography')
        ->and($editable->outgoingLinks()->where('target_page_id', $target->id)->exists())->toBeTrue();

    // If owner revokes while collaborator is connected, poll marks it revoked.
    $editable->update(['share_token' => null, 'share_permission' => null]);

    Livewire::test(SharedPageView::class, ['token' => 'collab-token-12345678901234567890'])
        ->assertNotFound();
});
