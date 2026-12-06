<?php

namespace App\Livewire;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Services\WikiLinkSyncService;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class SharedPageView extends Component
{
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
            ->with(['workspace:id,name', 'tags:id,name,color'])
            ->firstOrFail();

        $this->hydrateFromPage($page);
    }

    #[Computed]
    public function page(): ?Page
    {
        return Page::query()
            ->shared()
            ->where('share_token', $this->token)
            ->with(['workspace:id,name', 'tags:id,name,color'])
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
            interactiveChecklists: $page->canBeEditedByGuest(),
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
        ]);

        $syncService = app(WikiLinkSyncService::class);
        Page::query()
            ->where('workspace_id', $page->workspace_id)
            ->get()
            ->each(fn (Page $note) => $syncService->syncLinksForPage($note));

        $page->refresh();
        $this->lastSyncedAt = $page->last_edited_at?->toIso8601String();
        $this->saveIndicator = 'Saved '.now()->format('H:i');
        unset($this->page, $this->renderedHtml);
    }

    public function updatedPageContent(string $value): void
    {
        $page = $this->requireEditablePage();

        $page->update(['content' => $value]);
        app(WikiLinkSyncService::class)->syncLinksForPage($page);

        $page->refresh();
        $this->lastSyncedAt = $page->last_edited_at?->toIso8601String();
        $this->saveIndicator = 'Saved '.now()->format('H:i');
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

        $page->update(['content' => $updated]);
        $page->refresh();

        $this->pageContent = $updated;
        $this->lastSyncedAt = $page->last_edited_at?->toIso8601String();
        $this->saveIndicator = 'Saved '.now()->format('H:i');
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
            $this->saveIndicator = 'Synced '.now()->format('H:i');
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

        abort_unless($page->canBeEditedByGuest(), 403, 'This shared note is view only.');

        return $page;
    }

    private function hydrateFromPage(Page $page): void
    {
        $this->pageTitle = $page->title;
        $this->pageContent = (string) ($page->content ?? '');
        $this->lastSyncedAt = $page->last_edited_at?->toIso8601String();
    }
}
