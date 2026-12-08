<?php

use App\Enums\PageStatus;
use App\Livewire\WorkspaceShell;
use App\Models\Page;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

it('reorders pages with move up/down and drag-and-drop while preventing circular drops', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $first = Page::factory()->for($workspace)->create(['title' => 'Phase 1', 'position' => 1, 'is_pinned' => false]);
    $second = Page::factory()->for($workspace)->create(['title' => 'Phase 2', 'position' => 2, 'is_pinned' => false]);
    $third = Page::factory()->for($workspace)->create(['title' => 'Phase 3', 'position' => 3, 'is_pinned' => false]);
    $childOfFirst = Page::factory()->for($workspace)->create([
        'parent_id' => $first->id,
        'title' => 'Phase 1.1',
        'position' => 1,
        'is_pinned' => false,
    ]);

    // Move Phase 3 up -> order becomes Phase 1, Phase 3, Phase 2
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('movePageOrder', $third->id, 'up');

    expect($first->fresh()->position)->toBe(1)
        ->and($third->fresh()->position)->toBe(2)
        ->and($second->fresh()->position)->toBe(3);

    // Drag Phase 2 before Phase 1 -> order becomes Phase 2, Phase 1, Phase 3
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('reorderPage', $second->id, $first->id, 'before');

    expect($second->fresh()->position)->toBe(1)
        ->and($first->fresh()->position)->toBe(2)
        ->and($third->fresh()->position)->toBe(3);

    // Attempting to drop parent (Phase 1) onto its own child must be safely ignored
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('reorderPage', $first->id, $childOfFirst->id, 'before');

    expect($first->fresh()->parent_id)->toBeNull();
});

it('sorts workspace pages by custom order, title, recently updated, and status', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    Page::factory()->for($workspace)->create([
        'title' => 'Zebra Done',
        'position' => 1,
        'status' => PageStatus::Completed,
        'last_edited_at' => now()->subHours(5),
        'is_pinned' => false,
    ]);

    Page::factory()->for($workspace)->create([
        'title' => 'Alpha Active',
        'position' => 2,
        'status' => PageStatus::InProgress,
        'last_edited_at' => now()->subMinutes(5),
        'is_pinned' => false,
    ]);

    Page::factory()->for($workspace)->create([
        'title' => 'Middle Draft',
        'position' => 3,
        'status' => PageStatus::Draft,
        'last_edited_at' => now()->subHours(2),
        'is_pinned' => false,
    ]);

    $component = Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace]);

    // Default manual order
    expect($component->instance()->rootPages->pluck('title')->all())
        ->toBe(['Zebra Done', 'Alpha Active', 'Middle Draft']);

    // Title A-Z
    $component->call('setPageSort', 'title');
    expect($component->instance()->rootPages->pluck('title')->all())
        ->toBe(['Alpha Active', 'Middle Draft', 'Zebra Done']);

    // Recently updated
    $component->call('setPageSort', 'updated');
    expect($component->instance()->rootPages->pluck('title')->all())
        ->toBe(['Alpha Active', 'Middle Draft', 'Zebra Done']);

    // By status (In Progress -> In Review -> Draft -> Completed)
    $component->call('setPageSort', 'status');
    expect($component->instance()->rootPages->pluck('title')->all())
        ->toBe(['Alpha Active', 'Middle Draft', 'Zebra Done']);
});

it('batch updates graph node positions only for pages in the active workspace', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();
    $otherWorkspace = Workspace::factory()->create();

    $pageA = Page::factory()->for($workspace)->create(['graph_x' => 200, 'graph_y' => 200]);
    $pageB = Page::factory()->for($workspace)->create(['graph_x' => 210, 'graph_y' => 210]);
    $foreignPage = Page::factory()->for($otherWorkspace)->create(['graph_x' => 300, 'graph_y' => 300]);

    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('updateGraphPositions', [
            ['id' => $pageA->id, 'x' => 180, 'y' => 140],
            ['id' => $pageB->id, 'x' => 760, 'y' => 420],
            ['id' => $foreignPage->id, 'x' => 999, 'y' => 555],
        ]);

    expect($pageA->fresh()->graph_x)->toBe(180)
        ->and($pageA->fresh()->graph_y)->toBe(140)
        ->and($pageB->fresh()->graph_x)->toBe(760)
        ->and($pageB->fresh()->graph_y)->toBe(420)
        ->and($foreignPage->fresh()->graph_x)->toBe(300)
        ->and($foreignPage->fresh()->graph_y)->toBe(300);
});

it('imports markdown files directly as sub-pages and allows nesting or unnesting via parent selector and drag-drop', function (): void {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->for($user)->create();

    $parent = Page::factory()->for($workspace)->create([
        'title' => 'Master Blueprint',
        'position' => 1,
    ]);

    $standalone = Page::factory()->for($workspace)->create([
        'title' => 'Security Spec',
        'position' => 2,
    ]);

    $file = UploadedFile::fake()->createWithContent(
        'phase-one.md',
        "---\ntitle: \"Phase 1 Migration\"\nstatus: in_progress\n---\n\nLinks back to [[Master Blueprint]].\n"
    );

    // Import .md directly under active parent page
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $parent->id)
        ->set('subPageImportFiles', [$file]);

    $importedSub = Page::query()->inWorkspace($workspace)->where('title', 'Phase 1 Migration')->firstOrFail();

    expect($importedSub->parent_id)->toBe($parent->id)
        ->and($importedSub->status)->toBe(PageStatus::InProgress);

    // Nest standalone page inside Master Blueprint via drag-and-drop 'inside'
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('reorderPage', $standalone->id, $parent->id, 'inside');

    expect($standalone->fresh()->parent_id)->toBe($parent->id);

    // Move imported sub-page back to Top Level via Parent selector
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $importedSub->id)
        ->set('pageParentId', '');

    expect($importedSub->fresh()->parent_id)->toBeNull();

    // Circular parent assignment (nesting parent under its own child) must be rejected
    Livewire::actingAs($user)
        ->test(WorkspaceShell::class, ['workspace' => $workspace])
        ->call('selectPage', $parent->id)
        ->set('pageParentId', (string) $standalone->id);

    expect($parent->fresh()->parent_id)->toBeNull();
});
