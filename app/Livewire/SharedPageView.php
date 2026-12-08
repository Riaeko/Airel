<?php

namespace App\Livewire;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Services\WikiLinkSyncService;
use App\Services\WorkspaceCacheService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class SharedPageView extends Component
{
    #[Locked]
    public string $token = '';

    public string $pageTitle = '';

    public string $pageContent = '';

    public string $editorTab = 'split';

    public string $saveIndicator = 'Synced';

    public ?string $lastSyncedAt = null;

    public bool $isRevoked = false;

    public function mount(string $token): void
    {
        $this->token = $token;

        $page = Page::query()
            ->shared()
            ->where('share_token', $token)
            ->with([
                'workspace:id,name',
                'tags:id,name,color',
                'lastEditedBy:id,name',
                'parent:id,title,icon,share_token,share_permission',
                'children' => fn ($query) => $query
                    ->shared()
                    ->select(['id', 'parent_id', 'title', 'icon', 'share_token', 'share_permission', 'position']),
            ])
            ->firstOrFail();

        $this->hydrateFromPage($page);
    }

    #[Computed]
    public function page(): ?Page
    {
        return Page::query()
            ->shared()
            ->where('share_token', $this->token)
            ->with([
                'workspace:id,name',
                'tags:id,name,color',
                'lastEditedBy:id,name',
                'parent:id,title,icon,share_token,share_permission',
                'children' => fn ($query) => $query
                    ->shared()
                    ->select(['id', 'parent_id', 'title', 'icon', 'share_token', 'share_permission', 'position']),
            ])
            ->first();
    }

    #[Computed]
    public function renderedHtml(): string
    {
        $page = $this->page;

        if (! $page instanceof Page) {
            return '';
        }

        return app(WikiLinkSyncService::class)->renderSharedHtml(
            $page,
            interactiveChecklists: $page->canBeEditedBy(Auth::user()),
        );
    }

    public function setEditorTab(string $tab): void
    {
        if (in_array($tab, ['write', 'split', 'preview'], true)) {
            $this->editorTab = $tab;
        }
    }

    public function updatedPageTitle(string $value): void
    {
        $page = $this->requireEditablePage();

        $cleanTitle = trim($value) !== '' ? trim($value) : 'Untitled Note';
        $page->update([
            'title' => $cleanTitle,
            'slug' => Page::generateUniqueSlug($page->workspace_id, $cleanTitle, $page->id),
            'last_edited_by' => Auth::id(),
        ]);

        $syncService = app(WikiLinkSyncService::class);
        $referencingPages = Page::query()
            ->where('workspace_id', $page->workspace_id)
            ->where('content', 'like', '%[[%')
            ->get(['id', 'workspace_id', 'content']);

        $syncService->syncLinksForWorkspace($page->workspace_id, $referencingPages);
        app(WorkspaceCacheService::class)->forgetWorkspace($page->workspace_id);

        $page->refresh();
        $this->lastSyncedAt = $page->last_edited_at?->toIso8601String();
        $this->saveIndicator = __('Saved').' '.now()->format('H:i');
        unset($this->page, $this->renderedHtml);
    }

    public function updatedPageContent(string $value): void
    {
        $page = $this->requireEditablePage();

        $page->update([
            'content' => $value,
            'last_edited_by' => Auth::id(),
        ]);
        app(WikiLinkSyncService::class)->syncLinksForPage($page);
        app(WorkspaceCacheService::class)->forgetStats($page->workspace_id);

        $page->refresh();
        $this->lastSyncedAt = $page->last_edited_at?->toIso8601String();
        $this->saveIndicator = __('Saved').' '.now()->format('H:i');
        unset($this->page, $this->renderedHtml);
    }

    public function toggleTaskCheckbox(int $taskIndex): void
    {
        $page = $this->requireEditablePage();

        $updated = app(WikiLinkSyncService::class)->toggleTaskAtIndex(
            (string) ($page->content ?? ''),
            $taskIndex,
        );

        if ($updated === (string) $page->content) {
            return;
        }

        $page->update([
            'content' => $updated,
            'last_edited_by' => Auth::id(),
        ]);
        $page->refresh();

        $this->pageContent = $updated;
        $this->lastSyncedAt = $page->last_edited_at?->toIso8601String();
        $this->saveIndicator = __('Saved').' '.now()->format('H:i');
        unset($this->page, $this->renderedHtml);
    }

    public function syncExternalChanges(): void
    {
        unset($this->page, $this->renderedHtml);

        $page = $this->page;

        if (! $page instanceof Page) {
            $this->isRevoked = true;

            return;
        }

        $serverTimestamp = $page->last_edited_at?->toIso8601String();

        if ($serverTimestamp !== $this->lastSyncedAt) {
            $this->hydrateFromPage($page);
            $this->saveIndicator = __('Saved').' '.now()->format('H:i');
        }
    }

    public function render(): View
    {
        $page = $this->page;

        if (! $page instanceof Page) {
            $this->isRevoked = true;
        }

        return view('livewire.shared-page-view', [
            'statusLabel' => $page?->status instanceof PageStatus
                ? $page->status->label()
                : ucfirst((string) ($page?->status ?? 'Draft')),
        ])->title($page ? "{$page->title} | Shared on Airel" : 'Link Unavailable | Airel');
    }

    private function requireEditablePage(): Page
    {
        $page = $this->page;

        if (! $page instanceof Page) {
            $this->isRevoked = true;
            abort(404);
        }

        abort_unless($page->canBeEditedBy(Auth::user()), 403, 'Sign in to edit this collaborative note.');

        return $page;
    }

    private function hydrateFromPage(Page $page): void
    {
        $this->pageTitle = $page->title;
        $this->pageContent = (string) ($page->content ?? '');
        $this->lastSyncedAt = $page->last_edited_at?->toIso8601String();
    }
}
