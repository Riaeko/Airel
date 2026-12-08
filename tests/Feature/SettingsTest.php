<?php

use App\Enums\SharePermission;
use App\Livewire\WorkspaceShell;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

it('renames a workspace and prevents deleting the only remaining workspace while allowing deletion when multiple exist', function (): void {
    $user = User::factory()->create();
    $primary = Workspace::factory()->for($user)->create(['name' => 'Initial Vault']);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $primary])
        ->call('openSettingsModal', 'workspace')
        ->assertSet('showSettingsModal', true)
        ->set('settingsWorkspaceName', 'Engineering Vault')
        ->call('renameWorkspace')
        ->assertSet('settingsNoticeIsError', false)
        // Attempting to delete only workspace must fail safely
        ->call('deleteCurrentWorkspace')
        ->assertSet('settingsNoticeIsError', true);

    expect($primary->fresh()->name)->toBe('Engineering Vault')
        ->and(Workspace::query()->whereKey($primary->id)->exists())->toBeTrue();

    // Add second workspace and confirm deleting primary switches cleanly to secondary.
    $secondary = Workspace::factory()->for($user)->create(['name' => 'Backup Vault']);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $primary])
        ->call('openSettingsModal', 'workspace')
        ->call('deleteCurrentWorkspace')
        ->assertSet('showSettingsModal', false);

    expect(Workspace::query()->whereKey($primary->id)->exists())->toBeFalse()
        ->and(Workspace::query()->whereKey($secondary->id)->exists())->toBeTrue();
});

it('manages shared links and workspace tags from the Settings modal', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $sharedOne = Page::factory()->for($workspace)->create([
        'title' => 'Shared Spec',
        'share_token' => 'shared-spec-token-12345678901234',
        'share_permission' => SharePermission::View,
    ]);

    $sharedTwo = Page::factory()->for($workspace)->create([
        'title' => 'Shared Deck',
        'share_token' => 'shared-deck-token-12345678901234',
        'share_permission' => SharePermission::Edit,
    ]);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('openSettingsModal', 'sharing')
        ->call('updatePageSharePermission', $sharedOne->id, 'edit')
        ->call('revokePageShare', $sharedTwo->id)
        ->call('setSettingsTab', 'tags')
        ->set('settingsNewTagName', 'Security')
        ->set('settingsNewTagColor', '#0F766E')
        ->call('createWorkspaceTag');

    $tag = Tag::query()->inWorkspace($workspace)->where('name', 'Security')->firstOrFail();

    expect($sharedOne->fresh()->share_permission)->toBe(SharePermission::Edit)
        ->and($sharedTwo->fresh()->isShared())->toBeFalse()
        ->and($tag->color)->toBe('#0F766E');

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('openSettingsModal', 'sharing')
        ->call('revokeAllSharedLinks')
        ->call('setSettingsTab', 'tags')
        ->call('deleteWorkspaceTag', $tag->id);

    expect($sharedOne->fresh()->isShared())->toBeFalse()
        ->and(Tag::query()->whereKey($tag->id)->exists())->toBeFalse();
});

it('updates account profile and password with current password verification', function (): void {
    $user = User::factory()->create([
        'name' => 'Old Name',
        'email' => 'old@airel.test',
        'password' => Hash::make('old-password-123'),
    ]);
    $workspace = Workspace::factory()->for($user)->create();

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('openSettingsModal', 'account')
        ->set('settingsProfileName', 'Ariela Architect')
        ->set('settingsProfileEmail', 'ariela@airel.test')
        // Changing email without current password must be rejected
        ->call('updateAccountProfile')
        ->assertHasErrors(['settingsProfileCurrentPassword'])
        // Providing current password allows email change
        ->set('settingsProfileCurrentPassword', 'old-password-123')
        ->call('updateAccountProfile')
        ->assertHasNoErrors()
        // Wrong current password should fail validation
        ->set('settingsCurrentPassword', 'wrong-password')
        ->set('settingsNewPassword', 'new-secure-pass1')
        ->set('settingsNewPasswordConfirmation', 'new-secure-pass1')
        ->call('updateAccountPassword')
        ->assertHasErrors(['settingsCurrentPassword'])
        // Correct current password should update hash
        ->set('settingsCurrentPassword', 'old-password-123')
        ->call('updateAccountPassword')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toBe('Ariela Architect')
        ->and($user->email)->toBe('ariela@airel.test')
        ->and(Hash::check('new-secure-pass1', $user->password))->toBeTrue();
});

it('switches application language between English and Bahasa Indonesia persistently', function (): void {
    // Guest switching language on login page
    $this->post(route('locale.switch'), ['locale' => 'id'])
        ->assertRedirect();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Masuk ke ruang catatan Anda');

    // Authenticated user switching locale inside Settings
    $user = User::factory()->create(['locale' => 'en']);
    $workspace = Workspace::factory()->for($user)->create();

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('openSettingsModal', 'workspace')
        ->call('updateLocale', 'id')
        ->assertSet('settingsLocale', 'id')
        ->assertSee('Peta Catatan')
        ->assertSee('Tabel & Kanban');

    expect($user->fresh()->locale)->toBe('id');

    // Fresh HTTP load must respect persisted user locale via SetLocale middleware
    $this->actingAs($user->fresh())
        ->get(route('workspace'))
        ->assertOk()
        ->assertSee('Peta Catatan')
        ->assertSee('Pengaturan');
});
