<?php

namespace App\Livewire;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use App\Models\Workspace;
use App\Services\VaultCopilotService;
use App\Services\WikiLinkSyncService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class WorkspaceShell extends Component
{
    public Workspace $workspace;

    public ?int $activePageId = null;

    #[Url(as: 'page', history: true)]
    public ?string $pageSlug = null;

    #[Url(as: 'view', history: true)]
    public string $viewMode = 'document';

    public string $databaseLayout = 'kanban';

    public string $editorTab = 'split';

    public string $search = '';

    public string $filterCategory = '';

    public string $filterTag = '';

    public string $filterStatus = '';

    public string $pageTitle = '';

    public string $pageIcon = '📄';

    public string $pageContent = '';

    public string $pageStatus = 'draft';

    public string $pageCategory = 'General';

    public string $saveIndicator = 'Saved';

    public string $newWorkspaceName = '';

    public bool $showNewWorkspaceForm = false;

    public string $newTagName = '';

    public string $vaultQuestion = '';

    /** @var list<array{role: string, text: string, html: string, used_fallback: bool}> */
    public array $chatHistory = [];

    /** @var list<array{title: string, slug: string, reason: string}> */
    public array $suggestedLinks = [];

    public ?string $aiNotice = null;

    public bool $aiNoticeIsWarning = false;

    /** @var list<string> */
    public array $availableCategories = [
        'Engineering',
        'AI & Agents',
        'Database',
        'Research',
        'Presentation',
        'General',
    ];

    /** @var list<string> */
    public array $availableIcons = [
        '📄', '🏗️', '🤖', '🧠', '🗄️', '🕸️', '⚡', '🎯', '🔬', '📝', '📌', '📐',
    ];

    public function mount(?Workspace $workspace = null): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($workspace instanceof Workspace && $workspace->exists && $workspace->user_id === $user->id) {
            $this->workspace = $workspace;
        } else {
            $this->workspace = $user->workspaces()->orderBy('id')->first()
                ?? Workspace::query()->create([
                    'user_id' => $user->id,
                    'name' => 'Personal Knowledge OS',
                ]);
        }

        if (! in_array($this->viewMode, ['document', 'graph', 'database'], true)) {
            $this->viewMode = 'document';
        }

        $initialPage = null;

        if (filled($this->pageSlug)) {
            $initialPage = $this->workspace->pages()->where('slug', $this->pageSlug)->first();
        }

        $initialPage ??= $this->workspace->pages()->ordered()->first();

        if ($initialPage instanceof Page) {
            $this->loadActivePage($initialPage);
        }
    }

    public function updatedPageSlug(?string $slug): void
    {
        if (blank($slug)) {
            return;
        }

        $page = Page::query()
            ->inWorkspace($this->workspace)
            ->where('slug', $slug)
            ->first();

        if ($page instanceof Page && $page->id !== $this->activePageId) {
            $this->loadActivePage($page);
            $this->aiNotice = null;
            unset($this->activePage, $this->renderedPreviewHtml);
        }
    }

    public function updatedViewMode(string $mode): void
    {
        if (! in_array($mode, ['document', 'graph', 'database'], true)) {
            $this->viewMode = 'document';

            return;
        }

        if ($mode === 'graph') {
            $this->dispatch('graph-data-updated', graph: $this->graphData, activePageId: $this->activePageId);
        }
    }

    #[Computed]
    public function workspaces(): Collection
    {
        return Workspace::query()
            ->forUser((int) Auth::id())
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
    }

    #[Computed]
    public function activePage(): ?Page
    {
        if ($this->activePageId === null) {
            return null;
        }

        return Page::query()
            ->inWorkspace($this->workspace)
            ->with([
                'tags:id,name,color',
                'aiInsight',
                'outgoingLinks.targetPage:id,title,slug,icon',
                'incomingLinks.sourcePage:id,title,slug,icon,category',
            ])
            ->find($this->activePageId);
    }

    #[Computed]
    public function rootPages(): Collection
    {
        $query = Page::query()
            ->inWorkspace($this->workspace)
            ->with([
                'children' => fn ($childQuery) => $childQuery->withCount(['incomingLinks', 'outgoingLinks'])->ordered(),
            ])
            ->withCount(['incomingLinks', 'outgoingLinks']);

        if (trim($this->search) !== '') {
            return $query->search($this->search)->ordered()->get();
        }

        return $query->root()->ordered()->get();
    }

    #[Computed]
    public function workspaceTags(): Collection
    {
        return Tag::query()
            ->inWorkspace($this->workspace)
            ->orderBy('name')
            ->get(['id', 'workspace_id', 'name', 'color']);
    }

    #[Computed]
    public function filteredPages(): Collection
    {
        return Page::query()
            ->inWorkspace($this->workspace)
            ->with('tags:id,name,color')
            ->withCount(['incomingLinks', 'outgoingLinks'])
            ->when(trim($this->search) !== '', fn ($q) => $q->search($this->search))
            ->when($this->filterCategory !== '', fn ($q) => $q->inCategory($this->filterCategory))
            ->when($this->filterStatus !== '', fn ($q) => $q->withStatus($this->filterStatus))
            ->when($this->filterTag !== '', function ($q): void {
                $q->whereHas('tags', fn ($tagQ) => $tagQ->where('tags.id', (int) $this->filterTag));
            })
            ->ordered()
            ->get();
    }

    #[Computed]
    public function renderedPreviewHtml(): string
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return '';
        }

        return app(WikiLinkSyncService::class)->renderHtmlWithLinks($page);
    }

    #[Computed]
    public function graphData(): array
    {
        return app(WikiLinkSyncService::class)->getGraphData($this->workspace);
    }

    #[Computed]
    public function workspaceStats(): array
    {
        $graph = $this->graphData;
        $nodes = collect($graph['nodes']);

        return [
            'pages' => $nodes->count(),
            'links' => count($graph['edges']),
            'orphans' => $nodes->where('is_orphan', true)->count(),
        ];
    }

    public function switchWorkspace(int $workspaceId): void
    {
        $target = Workspace::query()
            ->forUser((int) Auth::id())
            ->find($workspaceId);

        if (! $target instanceof Workspace) {
            return;
        }

        $this->workspace = $target;
        $this->search = '';
        $this->filterCategory = '';
        $this->filterTag = '';
        $this->filterStatus = '';
        $this->chatHistory = [];
        $this->aiNotice = null;

        $firstPage = $this->workspace->pages()->ordered()->first();

        if ($firstPage instanceof Page) {
            $this->loadActivePage($firstPage);
        } else {
            $this->resetActivePageState();
        }

        $this->flushComputedAndNotifyGraph();
    }

    public function createWorkspace(): void
    {
        $validated = $this->validate([
            'newWorkspaceName' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $workspace = Workspace::query()->create([
            'user_id' => (int) Auth::id(),
            'name' => trim($validated['newWorkspaceName']),
        ]);

        $starter = Page::query()->create([
            'workspace_id' => $workspace->id,
            'title' => 'Workspace Home',
            'icon' => '📄',
            'status' => PageStatus::Draft,
            'category' => 'General',
            'is_pinned' => true,
            'position' => 1,
            'graph_x' => 400,
            'graph_y' => 240,
            'content' => "# {$workspace->name}\n\nCapture notes here and link concepts using `[[Page Title]]`.\n",
        ]);

        $this->newWorkspaceName = '';
        $this->showNewWorkspaceForm = false;
        $this->workspace = $workspace;
        $this->chatHistory = [];
        $this->loadActivePage($starter);
        $this->flushComputedAndNotifyGraph();
    }

    public function setViewMode(string $mode): void
    {
        if (! in_array($mode, ['document', 'graph', 'database'], true)) {
            return;
        }

        $this->viewMode = $mode;

        if ($mode === 'graph') {
            $this->dispatch('graph-data-updated', graph: $this->graphData, activePageId: $this->activePageId);
        }
    }

    public function setDatabaseLayout(string $layout): void
    {
        if (in_array($layout, ['kanban', 'table'], true)) {
            $this->databaseLayout = $layout;
        }
    }

    public function setEditorTab(string $tab): void
    {
        if (in_array($tab, ['split', 'write', 'preview'], true)) {
            $this->editorTab = $tab;
        }
    }

    public function selectPage(int $pageId): void
    {
        $page = Page::query()
            ->inWorkspace($this->workspace)
            ->find($pageId);

        if (! $page instanceof Page) {
            return;
        }

        $this->loadActivePage($page);
        $this->viewMode = 'document';
        $this->aiNotice = null;
        unset($this->activePage, $this->renderedPreviewHtml);
    }

    public function selectPageBySlug(string $slug): void
    {
        $page = Page::query()
            ->inWorkspace($this->workspace)
            ->where('slug', $slug)
            ->first();

        if ($page instanceof Page) {
            $this->selectPage($page->id);
        }
    }

    public function createPage(?int $parentId = null, ?string $title = null): void
    {
        if ($parentId !== null) {
            $parentExists = Page::query()
                ->inWorkspace($this->workspace)
                ->whereKey($parentId)
                ->exists();

            if (! $parentExists) {
                $parentId = null;
            }
        }

        $resolvedTitle = trim((string) $title) !== '' ? trim((string) $title) : 'Untitled Note';
        $count = Page::query()->inWorkspace($this->workspace)->count();

        $angle = ($count * 1.15);
        $graphX = (int) round(460 + cos($angle) * (140 + ($count % 3) * 55));
        $graphY = (int) round(290 + sin($angle) * (110 + ($count % 2) * 55));

        $page = Page::query()->create([
            'workspace_id' => $this->workspace->id,
            'parent_id' => $parentId,
            'title' => $resolvedTitle,
            'icon' => '📄',
            'status' => PageStatus::Draft,
            'category' => 'General',
            'is_pinned' => false,
            'position' => $count + 1,
            'graph_x' => max(80, min(860, $graphX)),
            'graph_y' => max(70, min(520, $graphY)),
            'content' => "# {$resolvedTitle}\n\n",
        ]);

        $this->loadActivePage($page);
        $this->viewMode = 'document';
        $this->flushComputedAndNotifyGraph();
    }

    public function createAndOpenMissingPage(string $title): void
    {
        $cleanTitle = trim($title);

        if ($cleanTitle === '') {
            return;
        }

        $existing = Page::query()
            ->inWorkspace($this->workspace)
            ->whereRaw('LOWER(title) = ?', [mb_strtolower($cleanTitle, 'UTF-8')])
            ->first();

        if ($existing instanceof Page) {
            $this->selectPage($existing->id);

            return;
        }

        $originPage = $this->activePage;
        $this->createPage(null, $cleanTitle);

        // Re-sync the originating page (and any other note referencing this title) so the new bidirectional link activates immediately.
        $syncService = app(WikiLinkSyncService::class);

        if ($originPage instanceof Page) {
            $syncService->syncLinksForPage($originPage->fresh());
        }

        Page::query()
            ->inWorkspace($this->workspace)
            ->where('content', 'like', '%[['.$cleanTitle.']]%')
            ->get()
            ->each(fn (Page $referencing) => $syncService->syncLinksForPage($referencing));

        $this->flushComputedAndNotifyGraph();
    }

    public function togglePin(int $pageId): void
    {
        $page = Page::query()->inWorkspace($this->workspace)->find($pageId);

        if (! $page instanceof Page) {
            return;
        }

        $page->update(['is_pinned' => ! $page->is_pinned]);
        $this->flushComputedAndNotifyGraph();
    }

    public function deletePage(int $pageId): void
    {
        $page = Page::query()->inWorkspace($this->workspace)->find($pageId);

        if (! $page instanceof Page) {
            return;
        }

        $wasActive = $this->activePageId === $page->id;
        $page->delete();

        if ($wasActive) {
            $next = Page::query()->inWorkspace($this->workspace)->ordered()->first();

            if ($next instanceof Page) {
                $this->loadActivePage($next);
            } else {
                $this->resetActivePageState();
            }
        }

        $this->flushComputedAndNotifyGraph();
    }

    public function updatedPageTitle(string $value): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return;
        }

        $cleanTitle = trim($value) !== '' ? trim($value) : 'Untitled Note';
        $newSlug = Page::generateUniqueSlug($this->workspace->id, $cleanTitle, $page->id);
        $page->update([
            'title' => $cleanTitle,
            'slug' => $newSlug,
        ]);
        $this->pageSlug = $newSlug;

        // Re-sync workspace links so renamed pages reconnect accurately.
        $syncService = app(WikiLinkSyncService::class);
        Page::query()
            ->inWorkspace($this->workspace)
            ->get()
            ->each(fn (Page $note) => $syncService->syncLinksForPage($note));

        $this->saveIndicator = 'Saved '.now()->format('H:i');
        $this->flushComputedAndNotifyGraph();
    }

    public function updatedPageContent(string $value): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return;
        }

        $page->update(['content' => $value]);
        app(WikiLinkSyncService::class)->syncLinksForPage($page);

        $this->saveIndicator = 'Saved '.now()->format('H:i');
        $this->flushComputedAndNotifyGraph();
    }

    public function updatedPageIcon(string $value): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return;
        }

        $page->update(['icon' => trim($value) ?: '📄']);
        $this->flushComputedAndNotifyGraph();
    }

    public function updatedPageStatus(string $value): void
    {
        if ($this->activePageId === null) {
            return;
        }

        $this->updatePageStatus($this->activePageId, $value);
    }

    public function updatedPageCategory(string $value): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return;
        }

        $cleanCategory = trim($value) !== '' ? trim($value) : 'General';
        $page->update(['category' => $cleanCategory]);
        $this->flushComputedAndNotifyGraph();
    }

    public function updatePageStatus(int $pageId, string $status): void
    {
        $enum = PageStatus::tryFrom($status);

        if (! $enum instanceof PageStatus) {
            return;
        }

        $page = Page::query()->inWorkspace($this->workspace)->find($pageId);

        if (! $page instanceof Page) {
            return;
        }

        $page->update(['status' => $enum]);

        if ($this->activePageId === $page->id) {
            $this->pageStatus = $enum->value;
        }

        $this->flushComputedAndNotifyGraph();
    }

    public function togglePageTag(int $tagId): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return;
        }

        $tag = Tag::query()->inWorkspace($this->workspace)->find($tagId);

        if (! $tag instanceof Tag) {
            return;
        }

        $page->tags()->toggle($tag->id);
        $this->flushComputedAndNotifyGraph();
    }

    public function createAndAttachTag(): void
    {
        $page = $this->activePage;
        $name = trim($this->newTagName);

        if (! $page instanceof Page || $name === '') {
            return;
        }

        $palette = ['#111111', '#52525B', '#0F766E', '#B45309', '#4338CA'];
        $color = $palette[$this->workspace->tags()->count() % count($palette)];

        $tag = Tag::query()->firstOrCreate(
            ['workspace_id' => $this->workspace->id, 'name' => $name],
            ['color' => $color]
        );

        $page->tags()->syncWithoutDetaching([$tag->id]);
        $this->newTagName = '';
        $this->flushComputedAndNotifyGraph();
    }

    public function updatePagePosition(int $pageId, int $x, int $y): void
    {
        $page = Page::query()->inWorkspace($this->workspace)->find($pageId);

        if (! $page instanceof Page) {
            return;
        }

        $page->update([
            'graph_x' => max(40, min(1160, $x)),
            'graph_y' => max(40, min(720, $y)),
        ]);

        unset($this->graphData);
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->filterCategory = '';
        $this->filterTag = '';
        $this->filterStatus = '';
    }

    public function synthesizeActivePage(): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            $this->aiNotice = 'Select or create a page before running synthesis.';
            $this->aiNoticeIsWarning = true;

            return;
        }

        $result = app(VaultCopilotService::class)->synthesizePage($page);

        $this->suggestedLinks = $result['insight']->suggested_links ?? [];
        $this->aiNotice = $result['message'] ?? 'Synthesis updated and cached.';
        $this->aiNoticeIsWarning = $result['used_fallback'];

        unset($this->activePage);
    }

    public function suggestMissingLinks(): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            $this->aiNotice = 'Select a page first to scan for missing links.';
            $this->aiNoticeIsWarning = true;

            return;
        }

        $result = app(VaultCopilotService::class)->suggestMissingLinks($page);

        $this->suggestedLinks = $result['suggestions'];
        $this->aiNotice = $result['message']
            ?? (count($this->suggestedLinks) > 0
                ? 'Found '.count($this->suggestedLinks).' suggested link(s).'
                : 'No additional link candidates found.');
        $this->aiNoticeIsWarning = $result['used_fallback'];

        unset($this->activePage);
    }

    public function insertSuggestedLink(string $targetTitle): void
    {
        $page = $this->activePage;
        $cleanTitle = trim($targetTitle);

        if (! $page instanceof Page || $cleanTitle === '') {
            return;
        }

        $wikiToken = "[[{$cleanTitle}]]";
        $current = rtrim((string) $page->content);

        if (! str_contains(mb_strtolower($current, 'UTF-8'), mb_strtolower($wikiToken, 'UTF-8'))) {
            $addition = str_contains($current, '## Related Notes')
                ? "\n- Related context: {$wikiToken}"
                : "\n\n## Related Notes\n\n- Related context: {$wikiToken}";

            $updatedContent = $current.$addition;
            $page->update(['content' => $updatedContent]);
            $this->pageContent = $updatedContent;

            app(WikiLinkSyncService::class)->syncLinksForPage($page);
        }

        $this->suggestedLinks = collect($this->suggestedLinks)
            ->reject(fn (array $item): bool => mb_strtolower($item['title'], 'UTF-8') === mb_strtolower($cleanTitle, 'UTF-8'))
            ->values()
            ->all();

        if ($page->aiInsight) {
            $page->aiInsight->update(['suggested_links' => $this->suggestedLinks]);
        }

        $this->saveIndicator = 'Linked '.now()->format('H:i');
        $this->aiNotice = "Inserted [[{$cleanTitle}]] into {$page->title}.";
        $this->aiNoticeIsWarning = false;

        $this->flushComputedAndNotifyGraph();
    }

    public function askVault(): void
    {
        $question = trim($this->vaultQuestion);

        if ($question === '') {
            return;
        }

        $this->chatHistory[] = [
            'role' => 'user',
            'text' => $question,
            'html' => e($question),
            'used_fallback' => false,
        ];

        $service = app(VaultCopilotService::class);
        $result = $service->askVault($this->workspace, $question, $this->activePage);

        $this->chatHistory[] = [
            'role' => 'assistant',
            'text' => $result['answer'],
            'html' => $service->renderAnswerWithCitations($this->workspace, $result['answer']),
            'used_fallback' => $result['used_fallback'],
        ];

        $this->vaultQuestion = '';
        $this->aiNotice = $result['message'];
        $this->aiNoticeIsWarning = $result['used_fallback'];
        $this->dispatch('vault-chat-updated');
    }

    public function clearChat(): void
    {
        $this->chatHistory = [];
        $this->aiNotice = null;
    }

    public function render(): View
    {
        return view('livewire.workspace-shell', [
            'statuses' => PageStatus::cases(),
        ])->title($this->activePage ? "{$this->activePage->title} | Airel" : "{$this->workspace->name} | Airel");
    }

    private function loadActivePage(Page $page): void
    {
        $page->loadMissing('aiInsight');

        $this->activePageId = $page->id;
        $this->pageSlug = $page->slug;
        $this->pageTitle = $page->title;
        $this->pageIcon = $page->icon ?: '📄';
        $this->pageContent = (string) ($page->content ?? '');
        $this->pageStatus = $page->status instanceof PageStatus ? $page->status->value : (string) $page->status;
        $this->pageCategory = $page->category ?: 'General';
        $this->suggestedLinks = $page->aiInsight?->suggested_links ?? [];
        $this->saveIndicator = 'Saved';
    }

    private function resetActivePageState(): void
    {
        $this->activePageId = null;
        $this->pageSlug = null;
        $this->pageTitle = '';
        $this->pageIcon = '📄';
        $this->pageContent = '';
        $this->pageStatus = PageStatus::Draft->value;
        $this->pageCategory = 'General';
        $this->suggestedLinks = [];
    }

    private function flushComputedAndNotifyGraph(): void
    {
        unset(
            $this->activePage,
            $this->rootPages,
            $this->filteredPages,
            $this->renderedPreviewHtml,
            $this->graphData,
            $this->workspaceStats,
            $this->workspaceTags,
            $this->workspaces,
        );

        if ($this->viewMode === 'graph') {
            $this->dispatch('graph-data-updated', graph: $this->graphData, activePageId: $this->activePageId);
        }
    }
}
