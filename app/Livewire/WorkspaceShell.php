<?php

namespace App\Livewire;

use App\Enums\PageStatus;
use App\Enums\SharePermission;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use App\Models\Workspace;
use App\Services\MarkdownPortabilityService;
use App\Services\PageTemplateService;
use App\Services\VaultChatStore;
use App\Services\VaultCopilotService;
use App\Services\WikiLinkSyncService;
use App\Services\WorkspaceCacheService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class WorkspaceShell extends Component
{
    use WithFileUploads;

    public Workspace $workspace;

    public ?int $activePageId = null;

    #[Url(as: 'page', history: true)]
    public ?string $pageSlug = null;

    #[Url(as: 'view', history: true)]
    public string $viewMode = 'document';

    public string $databaseLayout = 'kanban';

    public string $editorTab = 'split';

    public string $search = '';

    public string $pageSort = 'manual';

    public string $filterCategory = '';

    public string $filterTag = '';

    public string $filterStatus = '';

    public string $pageTitle = '';

    public string $pageIcon = '📄';

    public string $pageContent = '';

    public string $pageStatus = 'draft';

    public string $pageCategory = 'General';

    public string $pageParentId = '';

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

    public ?string $structuredDraft = null;

    /** @var list<array{question: string, answer: string}> */
    public array $flashcards = [];

    /**
     * @var list<array{
     *     orphan_id: int,
     *     orphan_title: string,
     *     orphan_icon: string,
     *     suggestions: list<array{title: string, slug: string, reason: string}>
     * }>
     */
    public array $orphanRescueProposals = [];

    public ?string $graphNotice = null;

    /** @var array<int, TemporaryUploadedFile> */
    public array $importFiles = [];

    /** @var array<int, TemporaryUploadedFile> */
    public array $subPageImportFiles = [];

    public ?string $importNotice = null;

    public ?int $confirmingDeletePageId = null;

    public string $confirmingDeletePageTitle = '';

    public bool $showShareModal = false;

    public bool $shareIncludeSubPages = false;

    public int $shareSubPagesCount = 0;

    public bool $showSettingsModal = false;

    public string $settingsTab = 'workspace';

    public string $settingsLocale = 'en';

    public string $settingsTheme = 'light';

    public string $settingsAccent = 'mono';

    public string $settingsEditorFont = 'sans';

    public string $settingsPageWidth = 'standard';

    public int $settingsIdleTimeout = 0;

    public string $settingsWorkspaceName = '';

    public string $settingsProfileName = '';

    public string $settingsProfileEmail = '';

    public string $settingsProfileCurrentPassword = '';

    public string $settingsCurrentPassword = '';

    public string $settingsNewPassword = '';

    public string $settingsNewPasswordConfirmation = '';

    public string $settingsNewTagName = '';

    public string $settingsNewTagColor = '#111111';

    public ?string $settingsNotice = null;

    public bool $settingsNoticeIsError = false;

    public bool $confirmingDeleteWorkspace = false;

    /** @var list<string> */
    public array $tagColorOptions = [
        '#111111',
        '#52525B',
        '#0F766E',
        '#B45309',
        '#4338CA',
        '#B91C1C',
    ];

    /** @var list<string> */
    public array $availableCategories = [
        'Engineering',
        'AI & Agents',
        'Database',
        'Research',
        'Presentation',
        'Daily',
        'General',
    ];

    /** @var list<string> */
    public array $availableIcons = [
        '📄', '🏗️', '🤖', '🧠', '🗄️', '🕸️', '⚡', '🎯', '🔬', '📝', '📅', '🗓️', '📘', '🧭',
    ];

    public function mount(?Workspace $workspace = null): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->settingsLocale = in_array($user->locale, ['en', 'id'], true)
            ? $user->locale
            : app()->getLocale();
        $this->hydrateUserPreferences($user);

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

        $this->loadPersistedChat();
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
            $this->structuredDraft = null;
            $this->flashcards = [];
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
        return app(WorkspaceCacheService::class)->userWorkspaces((int) Auth::id());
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
                'lastEditedBy:id,name',
                'outgoingLinks.targetPage:id,title,slug,icon',
                'incomingLinks.sourcePage:id,title,slug,icon,category',
            ])
            ->find($this->activePageId);
    }

    #[Computed]
    public function rootPages(): Collection
    {
        $columns = ['id', 'workspace_id', 'parent_id', 'title', 'slug', 'icon', 'status', 'is_pinned', 'position', 'last_edited_at'];

        $applySort = function ($query): void {
            match ($this->pageSort) {
                'title' => $query->orderByDesc('is_pinned')->orderBy('title')->orderBy('id'),
                'updated' => $query->orderByDesc('is_pinned')->orderByDesc('last_edited_at')->orderBy('title'),
                'status' => $query->orderByDesc('is_pinned')
                    ->orderByRaw("CASE status WHEN 'in_progress' THEN 1 WHEN 'in_review' THEN 2 WHEN 'draft' THEN 3 WHEN 'completed' THEN 4 ELSE 5 END")
                    ->orderBy('position')
                    ->orderBy('title'),
                default => $query->orderByDesc('is_pinned')->orderBy('position')->orderBy('id'),
            };
        };

        if (trim($this->search) !== '') {
            $query = Page::query()
                ->inWorkspace($this->workspace)
                ->search($this->search)
                ->withCount(['incomingLinks', 'outgoingLinks']);
            $applySort($query);
            $results = $query->get($columns);

            $results->each(fn (Page $page) => $page->setRelation('children', collect()));

            return $results;
        }

        // Load all workspace pages in ONE flat query (without longText content) and wire arbitrary-depth children in memory (zero N+1).
        $query = Page::query()
            ->inWorkspace($this->workspace)
            ->withCount(['incomingLinks', 'outgoingLinks']);
        $applySort($query);
        $allPages = $query->get($columns);

        $byParent = $allPages->groupBy('parent_id');

        foreach ($allPages as $page) {
            $page->setRelation('children', $byParent->get($page->id, collect())->values());
        }

        return $byParent->get(null, collect())->values();
    }

    /**
     * Valid parent page options for the active page (excludes self and descendants to prevent cycles).
     *
     * @return list<array{id: int, title: string, icon: string}>
     */
    #[Computed]
    public function availableParentPages(): array
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return [];
        }

        $blocked = array_flip([$page->id, ...$page->descendantIds()]);

        return array_values(array_filter(
            $this->workspacePageDirectory,
            fn (array $entry): bool => ! isset($blocked[$entry['id']]),
        ));
    }

    /**
     * Compact list of all workspace pages for [[ autocomplete and Ctrl+K command palette.
     *
     * @return list<array{id: int, title: string, slug: string, icon: string, category: string}>
     */
    #[Computed]
    public function workspacePageDirectory(): array
    {
        return app(WorkspaceCacheService::class)->workspacePageDirectory($this->workspace->id);
    }

    /**
     * @return list<array{key: string, label: string, description: string, icon: string, category: string}>
     */
    #[Computed]
    public function templates(): array
    {
        return app(PageTemplateService::class)->catalog();
    }

    #[Computed]
    public function workspaceTags(): Collection
    {
        return app(WorkspaceCacheService::class)->workspaceTags($this->workspace->id);
    }

    #[Computed]
    public function managedTags(): Collection
    {
        return Tag::query()
            ->inWorkspace($this->workspace)
            ->withCount('pages')
            ->orderBy('name')
            ->get(['id', 'workspace_id', 'name', 'color']);
    }

    #[Computed]
    public function sharedPages(): Collection
    {
        return Page::query()
            ->inWorkspace($this->workspace)
            ->shared()
            ->ordered()
            ->get(['id', 'workspace_id', 'title', 'slug', 'icon', 'share_token', 'share_permission', 'last_edited_at']);
    }

    #[Computed]
    public function trashedPages(): Collection
    {
        return Page::onlyTrashed()
            ->inWorkspace($this->workspace)
            ->orderByDesc('deleted_at')
            ->get(['id', 'workspace_id', 'title', 'icon', 'deleted_at']);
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
        return app(WorkspaceCacheService::class)->workspaceStats($this->workspace->id);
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
        $this->aiNotice = null;
        $this->structuredDraft = null;
        $this->flashcards = [];
        $this->orphanRescueProposals = [];
        $this->graphNotice = null;
        $this->importNotice = null;

        $firstPage = $this->workspace->pages()->ordered()->first();

        if ($firstPage instanceof Page) {
            $this->loadActivePage($firstPage);
        } else {
            $this->resetActivePageState();
        }

        $this->loadPersistedChat();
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
        $this->structuredDraft = null;
        $this->flashcards = [];
        $this->orphanRescueProposals = [];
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
        $this->structuredDraft = null;
        $this->flashcards = [];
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
        $this->createPageFromTemplate('blank', $parentId, $title);
    }

    public function createPageFromTemplate(string $templateKey, ?int $parentId = null, ?string $title = null): void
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

        $built = app(PageTemplateService::class)->build($templateKey, $title);
        $count = Page::query()->inWorkspace($this->workspace)->count();
        $maxSiblingPosition = (int) Page::query()
            ->inWorkspace($this->workspace)
            ->when(
                $parentId === null,
                fn ($q) => $q->whereNull('parent_id'),
                fn ($q) => $q->where('parent_id', $parentId),
            )
            ->max('position');

        $angle = $count * 1.15;
        $graphX = (int) round(560 + cos($angle) * (250 + ($count % 3) * 65));
        $graphY = (int) round(320 + sin($angle) * (150 + ($count % 2) * 65));

        $page = Page::query()->create([
            'workspace_id' => $this->workspace->id,
            'parent_id' => $parentId,
            'title' => $built['title'],
            'icon' => $built['icon'],
            'status' => PageStatus::Draft,
            'category' => $built['category'],
            'is_pinned' => false,
            'position' => $maxSiblingPosition + 1,
            'graph_x' => max(110, min(1010, $graphX)),
            'graph_y' => max(60, min(595, $graphY)),
            'content' => $built['content'],
        ]);

        app(WikiLinkSyncService::class)->syncLinksForPage($page);

        $this->loadActivePage($page);
        $this->viewMode = 'document';
        $this->structuredDraft = null;
        $this->flashcards = [];
        $this->flushComputedAndNotifyGraph();
    }

    public function openOrCreateDailyNote(): void
    {
        $todayTitle = now()->format('Y-m-d');

        $existing = Page::query()
            ->inWorkspace($this->workspace)
            ->where('title', $todayTitle)
            ->first();

        if ($existing instanceof Page) {
            $this->selectPage($existing->id);

            return;
        }

        $this->createPageFromTemplate('daily', null, $todayTitle);
    }

    public function updatedImportFiles(): void
    {
        $this->processMarkdownUploads($this->importFiles, null);
        $this->importFiles = [];
    }

    public function updatedSubPageImportFiles(): void
    {
        $parentId = $this->activePage instanceof Page ? $this->activePage->id : null;
        $this->processMarkdownUploads($this->subPageImportFiles, $parentId);
        $this->subPageImportFiles = [];
    }

    /**
     * @param  array<int, TemporaryUploadedFile>  $files
     */
    private function processMarkdownUploads(array $files, ?int $parentId): void
    {
        if ($files === []) {
            return;
        }

        $field = $parentId !== null ? 'subPageImportFiles.*' : 'importFiles.*';
        $this->validate([
            $field => ['file', 'max:2048'],
        ]);

        $portability = app(MarkdownPortabilityService::class);
        $syncService = app(WikiLinkSyncService::class);
        $imported = [];

        foreach ($files as $file) {
            $extension = strtolower($file->getClientOriginalExtension());

            if (! in_array($extension, ['md', 'markdown', 'txt'], true)) {
                continue;
            }

            $raw = $file->get();
            if (! is_string($raw)) {
                continue;
            }

            $imported[] = $portability->importMarkdownContent(
                $this->workspace,
                $file->getClientOriginalName(),
                $raw,
                $parentId,
            );
        }

        if ($imported === []) {
            $this->importNotice = 'Please upload .md or .txt Markdown files.';

            return;
        }

        // Re-sync links across workspace in a single preloaded pass (zero N+1).
        $syncService->syncLinksForWorkspace($this->workspace);

        $this->loadActivePage($imported[0]->fresh());
        $this->viewMode = 'document';
        $this->importNotice = $parentId !== null
            ? 'Imported '.count($imported).' sub-page(s).'
            : 'Imported '.count($imported).' Markdown note(s).';
        $this->flushComputedAndNotifyGraph();
    }

    public function updatedPageParentId(string $value): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return;
        }

        $trimmed = trim($value);
        $newParentId = $trimmed === '' ? null : (int) $trimmed;

        if ($newParentId !== null) {
            $blocked = [$page->id, ...$page->descendantIds()];
            $parentExists = Page::query()
                ->inWorkspace($this->workspace)
                ->whereKey($newParentId)
                ->exists();

            if (! $parentExists || in_array($newParentId, $blocked, true)) {
                $this->pageParentId = $page->parent_id !== null ? (string) $page->parent_id : '';

                return;
            }
        }

        if ($page->parent_id === $newParentId) {
            return;
        }

        $maxPosition = (int) Page::query()
            ->inWorkspace($this->workspace)
            ->when(
                $newParentId === null,
                fn ($q) => $q->whereNull('parent_id'),
                fn ($q) => $q->where('parent_id', $newParentId),
            )
            ->whereKeyNot($page->id)
            ->max('position');

        $page->update([
            'parent_id' => $newParentId,
            'position' => $maxPosition + 1,
        ]);

        $this->pageParentId = $newParentId !== null ? (string) $newParentId : '';
        $this->saveIndicator = 'Saved '.now()->format('H:i');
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

        $syncService = app(WikiLinkSyncService::class);

        $referencingPages = Page::query()
            ->inWorkspace($this->workspace)
            ->where('content', 'like', '%[['.$cleanTitle.']]%')
            ->get(['id', 'workspace_id', 'content']);

        if ($originPage instanceof Page && ! $referencingPages->contains('id', $originPage->id)) {
            $referencingPages->push($originPage->fresh() ?? $originPage);
        }

        $syncService->syncLinksForWorkspace($this->workspace, $referencingPages);

        $this->flushComputedAndNotifyGraph();
    }

    public function openSettingsModal(string $tab = 'workspace'): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->settingsTab = in_array($tab, ['workspace', 'appearance', 'sharing', 'tags', 'trash', 'account'], true) ? $tab : 'workspace';
        $this->settingsLocale = in_array($user->locale, ['en', 'id'], true) ? $user->locale : app()->getLocale();
        $this->hydrateUserPreferences($user);
        $this->settingsWorkspaceName = $this->workspace->name;
        $this->settingsProfileName = $user->name;
        $this->settingsProfileEmail = $user->email;
        $this->settingsProfileCurrentPassword = '';
        $this->settingsCurrentPassword = '';
        $this->settingsNewPassword = '';
        $this->settingsNewPasswordConfirmation = '';
        $this->settingsNewTagName = '';
        $this->settingsNotice = null;
        $this->settingsNoticeIsError = false;
        $this->confirmingDeleteWorkspace = false;
        $this->resetValidation();
        $this->showSettingsModal = true;
    }

    public function closeSettingsModal(): void
    {
        $this->showSettingsModal = false;
        $this->confirmingDeleteWorkspace = false;
        $this->settingsNotice = null;
        $this->resetValidation();
    }

    public function setSettingsTab(string $tab): void
    {
        if (in_array($tab, ['workspace', 'appearance', 'sharing', 'tags', 'trash', 'account'], true)) {
            $this->settingsTab = $tab;
            $this->settingsNotice = null;
            $this->confirmingDeleteWorkspace = false;
            $this->resetValidation();
        }
    }

    public function updateAppearance(string $field, string $value): void
    {
        $allowed = [
            'theme' => ['light', 'dark', 'sepia'],
            'accent' => ['mono', 'indigo', 'emerald', 'amber', 'rose'],
            'editor_font' => ['sans', 'serif', 'mono'],
            'page_width' => ['focused', 'standard', 'wide'],
        ];

        if (! isset($allowed[$field]) || ! in_array($value, $allowed[$field], true)) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $user->update([$field => $value]);

        match ($field) {
            'theme' => $this->settingsTheme = $value,
            'accent' => $this->settingsAccent = $value,
            'editor_font' => $this->settingsEditorFont = $value,
            'page_width' => $this->settingsPageWidth = $value,
        };

        $this->settingsNotice = __('Appearance updated.');
        $this->settingsNoticeIsError = false;
        $this->dispatchAppearanceEvent();
    }

    public function cycleTheme(): void
    {
        $order = ['light', 'dark', 'sepia'];
        $currentIndex = array_search($this->settingsTheme, $order, true);
        $next = $order[(($currentIndex === false ? 0 : $currentIndex) + 1) % count($order)];

        $this->updateAppearance('theme', $next);
    }

    public function updateIdleTimeout(int $minutes): void
    {
        if (! in_array($minutes, [0, 15, 30, 60], true)) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $user->update(['idle_timeout_minutes' => $minutes]);

        $this->settingsIdleTimeout = $minutes;
        $this->settingsNotice = $minutes > 0
            ? __('Auto-logout set to :minutes minutes of inactivity.', ['minutes' => $minutes])
            : __('Auto-logout disabled.');
        $this->settingsNoticeIsError = false;
        $this->dispatch('idle-timeout-updated', minutes: $minutes);
    }

    public function updateLocale(string $locale): void
    {
        if (! in_array($locale, ['en', 'id'], true)) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $user->update(['locale' => $locale]);
        session(['locale' => $locale]);

        App::setLocale($locale);
        Carbon::setLocale($locale);

        $this->settingsLocale = $locale;
        $this->saveIndicator = __('Saved');
        $this->settingsNotice = __('Language updated.');
        $this->settingsNoticeIsError = false;
        $this->flushComputedAndNotifyGraph();
    }

    public function renameWorkspace(): void
    {
        $validated = $this->validate([
            'settingsWorkspaceName' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $newName = trim($validated['settingsWorkspaceName']);
        $this->workspace->update([
            'name' => $newName,
        ]);
        $this->workspace->refresh();

        $this->settingsNotice = "Workspace renamed to \"{$newName}\".";
        $this->settingsNoticeIsError = false;
        app(WorkspaceCacheService::class)->forgetUserWorkspaces((int) Auth::id());
        unset($this->workspaces);
    }

    public function deleteCurrentWorkspace(): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->workspaces()->count() <= 1) {
            $this->settingsNotice = 'You must keep at least one workspace.';
            $this->settingsNoticeIsError = true;
            $this->confirmingDeleteWorkspace = false;

            return;
        }

        $deletedId = $this->workspace->id;
        $this->workspace->delete();

        $cache = app(WorkspaceCacheService::class);
        $cache->forgetWorkspace($deletedId);
        $cache->forgetUserWorkspaces($user->id);

        $fallback = $user->workspaces()->whereKeyNot($deletedId)->orderBy('id')->firstOrFail();

        $this->confirmingDeleteWorkspace = false;
        $this->showSettingsModal = false;
        $this->switchWorkspace($fallback->id);
    }

    public function updatePageSharePermission(int $pageId, string $permission): void
    {
        $perm = SharePermission::tryFrom($permission);
        $page = Page::query()->inWorkspace($this->workspace)->shared()->find($pageId);

        if (! $perm instanceof SharePermission || ! $page instanceof Page) {
            return;
        }

        $page->update(['share_permission' => $perm]);
        $this->settingsNotice = "Updated \"{$page->title}\" to {$perm->label()}.";
        $this->settingsNoticeIsError = false;
        unset($this->sharedPages, $this->activePage);
    }

    public function revokePageShare(int $pageId): void
    {
        $page = Page::query()->inWorkspace($this->workspace)->shared()->find($pageId);

        if (! $page instanceof Page) {
            return;
        }

        $page->update([
            'share_token' => null,
            'share_permission' => null,
        ]);

        $this->settingsNotice = "Stopped sharing \"{$page->title}\".";
        $this->settingsNoticeIsError = false;
        unset($this->sharedPages, $this->activePage);
    }

    public function revokeAllSharedLinks(): void
    {
        $count = Page::query()
            ->inWorkspace($this->workspace)
            ->shared()
            ->update([
                'share_token' => null,
                'share_permission' => null,
            ]);

        $this->settingsNotice = $count > 0
            ? "Revoked {$count} shared link(s)."
            : 'No active shared links to revoke.';
        $this->settingsNoticeIsError = false;
        unset($this->sharedPages, $this->activePage);
    }

    public function createWorkspaceTag(): void
    {
        $validated = $this->validate([
            'settingsNewTagName' => ['required', 'string', 'min:1', 'max:60'],
            'settingsNewTagColor' => ['required', 'string', 'max:32'],
        ]);

        $name = trim($validated['settingsNewTagName']);
        $color = in_array($validated['settingsNewTagColor'], $this->tagColorOptions, true)
            ? $validated['settingsNewTagColor']
            : '#111111';

        $tag = Tag::query()->firstOrCreate(
            ['workspace_id' => $this->workspace->id, 'name' => $name],
            ['color' => $color]
        );

        if (! $tag->wasRecentlyCreated) {
            $tag->update(['color' => $color]);
        }

        $this->settingsNewTagName = '';
        $this->settingsNotice = "Saved tag \"{$name}\".";
        $this->settingsNoticeIsError = false;
        $this->flushComputedAndNotifyGraph();
    }

    public function deleteWorkspaceTag(int $tagId): void
    {
        $tag = Tag::query()->inWorkspace($this->workspace)->find($tagId);

        if (! $tag instanceof Tag) {
            return;
        }

        $name = $tag->name;
        $tag->delete();

        if ($this->filterTag === (string) $tagId) {
            $this->filterTag = '';
        }

        $this->settingsNotice = "Deleted tag \"{$name}\".";
        $this->settingsNoticeIsError = false;
        $this->flushComputedAndNotifyGraph();
    }

    public function updateAccountProfile(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $this->validate([
            'settingsProfileName' => ['required', 'string', 'min:2', 'max:120'],
            'settingsProfileEmail' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ]);

        $newName = trim($validated['settingsProfileName']);
        $newEmail = trim($validated['settingsProfileEmail']);
        $emailChanged = strtolower($newEmail) !== strtolower($user->email);

        if ($emailChanged) {
            if ($this->settingsProfileCurrentPassword === '') {
                $this->addError('settingsProfileCurrentPassword', __('Enter your current password to change your email address.'));

                return;
            }

            if (! Hash::check($this->settingsProfileCurrentPassword, $user->password)) {
                $this->addError('settingsProfileCurrentPassword', __('The current password is incorrect.'));

                return;
            }
        }

        $user->forceFill([
            'name' => $newName,
            'email' => $newEmail,
            'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
        ])->save();

        $this->settingsProfileCurrentPassword = '';

        if ($emailChanged && (bool) config('app.email_verification_required')) {
            $user->sendEmailVerificationNotification();
            $this->redirectRoute('verification.notice');

            return;
        }

        $this->settingsNotice = $emailChanged
            ? 'Profile updated. Please verify your new email address.'
            : 'Profile updated.';
        $this->settingsNoticeIsError = false;
    }

    public function sendAccountEmailVerification(): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->settingsNotice = 'Your email address is already verified.';
            $this->settingsNoticeIsError = false;

            return;
        }

        $throttleKey = 'verify-email:'.$user->id;
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $this->settingsNotice = 'Please wait a moment before requesting another verification email.';
            $this->settingsNoticeIsError = true;

            return;
        }

        RateLimiter::hit($throttleKey, 60);
        $user->sendEmailVerificationNotification();

        $this->settingsNotice = 'A new verification link has been sent to your email address.';
        $this->settingsNoticeIsError = false;
    }

    public function updateAccountPassword(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $this->validate([
            'settingsCurrentPassword' => ['required', 'string'],
            'settingsNewPassword' => ['required', 'string', Password::min(8), 'same:settingsNewPasswordConfirmation'],
            'settingsNewPasswordConfirmation' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['settingsCurrentPassword'], $user->password)) {
            $this->addError('settingsCurrentPassword', 'The current password is incorrect.');

            return;
        }

        $user->forceFill([
            'password' => Hash::make($validated['settingsNewPassword']),
        ])->save();

        $currentSessionId = null;
        if (request()->hasSession()) {
            request()->session()->regenerate();
            $currentSessionId = request()->session()->getId();
        } elseif (session()->isStarted()) {
            session()->regenerate();
            $currentSessionId = session()->getId();
        }

        $user->revokeSessions($currentSessionId);

        $this->settingsCurrentPassword = '';
        $this->settingsNewPassword = '';
        $this->settingsNewPasswordConfirmation = '';
        $this->settingsNotice = 'Password updated. Other devices have been signed out.';
        $this->settingsNoticeIsError = false;
    }

    public function signOutOtherSessions(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $currentSessionId = request()->hasSession()
            ? request()->session()->getId()
            : (session()->isStarted() ? session()->getId() : null);

        $user->revokeSessions($currentSessionId);

        $this->settingsNotice = 'All other devices have been signed out.';
        $this->settingsNoticeIsError = false;
    }

    public function openShareModal(): void
    {
        $page = $this->activePage;

        if ($page instanceof Page) {
            $descendantIds = $page->descendantIds();
            $this->shareSubPagesCount = count($descendantIds);
            $this->shareIncludeSubPages = $this->shareSubPagesCount > 0
                && Page::query()
                    ->where('workspace_id', $this->workspace->id)
                    ->whereIn('id', $descendantIds)
                    ->shared()
                    ->count() === $this->shareSubPagesCount;

            $this->showShareModal = true;
        }
    }

    public function closeShareModal(): void
    {
        $this->showShareModal = false;
    }

    public function enableSharing(string $permission = 'view'): void
    {
        $page = $this->activePage;
        $perm = SharePermission::tryFrom($permission) ?? SharePermission::View;

        if (! $page instanceof Page) {
            return;
        }

        $page->update([
            'share_token' => $page->share_token ?: Page::generateShareToken(),
            'share_permission' => $perm,
        ]);

        if ($this->shareIncludeSubPages) {
            $this->syncSubPagesSharing($page, $perm);
        }

        unset($this->activePage);
    }

    public function updateSharePermission(string $permission): void
    {
        $this->enableSharing($permission);
    }

    public function toggleShareSubPages(): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return;
        }

        $this->shareIncludeSubPages = ! $this->shareIncludeSubPages;

        if (! $page->isShared()) {
            return;
        }

        if ($this->shareIncludeSubPages) {
            $this->syncSubPagesSharing($page, $page->share_permission ?? SharePermission::View);
        } else {
            $descendantIds = $page->descendantIds();
            if ($descendantIds !== []) {
                Page::query()
                    ->where('workspace_id', $this->workspace->id)
                    ->whereIn('id', $descendantIds)
                    ->update([
                        'share_token' => null,
                        'share_permission' => null,
                    ]);
            }
        }

        unset($this->activePage);
    }

    public function regenerateShareToken(): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page || ! $page->isShared()) {
            return;
        }

        $page->update([
            'share_token' => Page::generateShareToken(),
        ]);

        unset($this->activePage);
    }

    public function disableSharing(): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return;
        }

        $page->update([
            'share_token' => null,
            'share_permission' => null,
        ]);

        if ($this->shareIncludeSubPages) {
            $descendantIds = $page->descendantIds();
            if ($descendantIds !== []) {
                Page::query()
                    ->where('workspace_id', $this->workspace->id)
                    ->whereIn('id', $descendantIds)
                    ->update([
                        'share_token' => null,
                        'share_permission' => null,
                    ]);
            }
            $this->shareIncludeSubPages = false;
        }

        unset($this->activePage);
    }

    private function syncSubPagesSharing(Page $parent, SharePermission $permission): void
    {
        $descendantIds = $parent->descendantIds();

        if ($descendantIds === []) {
            return;
        }

        $subPages = Page::query()
            ->where('workspace_id', $this->workspace->id)
            ->whereIn('id', $descendantIds)
            ->get(['id', 'share_token', 'share_permission']);

        foreach ($subPages as $subPage) {
            $subPage->update([
                'share_token' => $subPage->share_token ?: Page::generateShareToken(),
                'share_permission' => $permission,
            ]);
        }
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

    public function requestDeletePage(?int $pageId = null): void
    {
        $targetId = $pageId ?? $this->activePageId;

        if ($targetId === null) {
            return;
        }

        $page = Page::query()->inWorkspace($this->workspace)->find($targetId);

        if (! $page instanceof Page) {
            return;
        }

        $this->confirmingDeletePageId = $page->id;
        $this->confirmingDeletePageTitle = $page->title;
    }

    public function cancelDeletePage(): void
    {
        $this->confirmingDeletePageId = null;
        $this->confirmingDeletePageTitle = '';
    }

    public function confirmDeletePage(): void
    {
        if ($this->confirmingDeletePageId === null) {
            return;
        }

        $targetId = $this->confirmingDeletePageId;
        $this->confirmingDeletePageId = null;
        $this->confirmingDeletePageTitle = '';

        $this->deletePage($targetId);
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

        $this->aiNotice = null;
        $this->structuredDraft = null;
        $this->flashcards = [];
        unset($this->trashedPages);
        $this->flushComputedAndNotifyGraph();
    }

    public function restoreTrashedPage(int $pageId): void
    {
        $page = Page::onlyTrashed()
            ->inWorkspace($this->workspace)
            ->find($pageId);

        if (! $page instanceof Page) {
            return;
        }

        $page->restore();
        app(WikiLinkSyncService::class)->syncLinksForWorkspace($this->workspace);

        if ($this->activePageId === null) {
            $this->loadActivePage($page->fresh());
        }

        $this->settingsNotice = 'Page restored from Trash.';
        $this->settingsNoticeIsError = false;
        unset($this->trashedPages);
        $this->flushComputedAndNotifyGraph();
    }

    public function forceDeleteTrashedPage(int $pageId): void
    {
        $page = Page::onlyTrashed()
            ->inWorkspace($this->workspace)
            ->find($pageId);

        if (! $page instanceof Page) {
            return;
        }

        $page->forceDelete();

        $this->settingsNotice = 'Page permanently deleted.';
        $this->settingsNoticeIsError = false;
        unset($this->trashedPages);
    }

    public function emptyTrash(): void
    {
        $trashed = Page::onlyTrashed()
            ->inWorkspace($this->workspace)
            ->get(['id']);

        foreach ($trashed as $page) {
            $page->forceDelete();
        }

        $this->settingsNotice = 'Trash emptied.';
        $this->settingsNoticeIsError = false;
        unset($this->trashedPages);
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
            'last_edited_by' => Auth::id(),
        ]);
        $this->pageSlug = $newSlug;

        // Only re-sync pages that actually contain wiki-links in one preloaded pass.
        $syncService = app(WikiLinkSyncService::class);
        $linkedNotes = Page::query()
            ->inWorkspace($this->workspace)
            ->where('content', 'like', '%[[%')
            ->get(['id', 'workspace_id', 'content']);

        $syncService->syncLinksForWorkspace($this->workspace, $linkedNotes);

        $this->saveIndicator = __('Saved').' '.now()->format('H:i');
        $this->flushComputedAndNotifyGraph();
    }

    public function updatedPageContent(string $value): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return;
        }

        $page->update([
            'content' => $value,
            'last_edited_by' => Auth::id(),
        ]);
        app(WikiLinkSyncService::class)->syncLinksForPage($page);
        app(WorkspaceCacheService::class)->forgetStats($this->workspace->id);

        $this->saveIndicator = __('Saved').' '.now()->format('H:i');
        unset($this->activePage, $this->renderedPreviewHtml, $this->workspaceStats, $this->graphData);
    }

    public function toggleTaskCheckbox(int $taskIndex): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            return;
        }

        $syncService = app(WikiLinkSyncService::class);
        $updated = $syncService->toggleTaskAtIndex((string) ($page->content ?? ''), $taskIndex);

        if ($updated === (string) $page->content) {
            return;
        }

        $page->update([
            'content' => $updated,
            'last_edited_by' => Auth::id(),
        ]);
        $this->pageContent = $updated;
        $this->saveIndicator = __('Saved').' '.now()->format('H:i');
        unset($this->activePage, $this->renderedPreviewHtml);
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

    public function setPageSort(string $sort): void
    {
        if (in_array($sort, ['manual', 'title', 'updated', 'status'], true)) {
            $this->pageSort = $sort;
            unset($this->rootPages);
        }
    }

    public function movePageOrder(int $pageId, string $direction): void
    {
        if (! in_array($direction, ['up', 'down'], true)) {
            return;
        }

        $page = Page::query()->inWorkspace($this->workspace)->find($pageId);
        if (! $page instanceof Page) {
            return;
        }

        $siblings = Page::query()
            ->inWorkspace($this->workspace)
            ->when(
                $page->parent_id === null,
                fn ($q) => $q->whereNull('parent_id'),
                fn ($q) => $q->where('parent_id', $page->parent_id),
            )
            ->where('is_pinned', (bool) $page->is_pinned)
            ->orderBy('position')
            ->orderBy('id')
            ->get(['id', 'position']);

        $ids = $siblings->pluck('id')->values()->all();
        $index = array_search($page->id, $ids, true);

        if ($index === false) {
            return;
        }

        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if (! isset($ids[$swapIndex])) {
            return;
        }

        [$ids[$index], $ids[$swapIndex]] = [$ids[$swapIndex], $ids[$index]];

        foreach ($ids as $pos => $id) {
            Page::query()
                ->inWorkspace($this->workspace)
                ->whereKey($id)
                ->update(['position' => $pos + 1]);
        }

        $this->pageSort = 'manual';
        $this->flushComputedAndNotifyGraph();
    }

    public function reorderPage(int $draggedPageId, int $targetPageId, string $placement = 'before'): void
    {
        if ($draggedPageId === $targetPageId) {
            return;
        }

        $dragged = Page::query()->inWorkspace($this->workspace)->find($draggedPageId);
        $target = Page::query()->inWorkspace($this->workspace)->find($targetPageId);

        if (! $dragged instanceof Page || ! $target instanceof Page) {
            return;
        }

        // Prevent moving a parent page under one of its own descendants.
        if (in_array($target->id, $dragged->descendantIds(), true)) {
            return;
        }

        if ($placement === 'inside') {
            $maxChildPosition = (int) Page::query()
                ->inWorkspace($this->workspace)
                ->where('parent_id', $target->id)
                ->whereKeyNot($dragged->id)
                ->max('position');

            $dragged->update([
                'parent_id' => $target->id,
                'is_pinned' => false,
                'position' => $maxChildPosition + 1,
            ]);

            $this->pageSort = 'manual';
            if ($this->activePageId === $dragged->id) {
                $this->pageParentId = (string) $target->id;
            }
            $this->flushComputedAndNotifyGraph();

            return;
        }

        $targetParentId = $target->parent_id;
        $targetPinned = (bool) $target->is_pinned;

        $siblings = Page::query()
            ->inWorkspace($this->workspace)
            ->when(
                $targetParentId === null,
                fn ($q) => $q->whereNull('parent_id'),
                fn ($q) => $q->where('parent_id', $targetParentId),
            )
            ->where('is_pinned', $targetPinned)
            ->whereKeyNot($dragged->id)
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id')
            ->values()
            ->all();

        $targetIndex = array_search($target->id, $siblings, true);
        if ($targetIndex === false) {
            $siblings[] = $dragged->id;
        } else {
            $insertAt = $placement === 'after' ? $targetIndex + 1 : $targetIndex;
            array_splice($siblings, $insertAt, 0, [$dragged->id]);
        }

        $dragged->update([
            'parent_id' => $targetParentId,
            'is_pinned' => $targetPinned,
        ]);

        foreach ($siblings as $pos => $id) {
            Page::query()
                ->inWorkspace($this->workspace)
                ->whereKey($id)
                ->update(['position' => $pos + 1]);
        }

        $this->pageSort = 'manual';
        $this->flushComputedAndNotifyGraph();
    }

    public function updatePagePosition(int $pageId, int $x, int $y): void
    {
        $page = Page::query()->inWorkspace($this->workspace)->find($pageId);

        if (! $page instanceof Page) {
            return;
        }

        $page->update([
            'graph_x' => max(80, min(1040, $x)),
            'graph_y' => max(45, min(620, $y)),
        ]);

        unset($this->graphData);
    }

    /**
     * Persist multiple graph node positions in a single Livewire roundtrip.
     *
     * @param  list<array{id: int, x: int, y: int}>  $positions
     */
    public function updateGraphPositions(array $positions): void
    {
        $validIds = Page::query()
            ->inWorkspace($this->workspace)
            ->pluck('id')
            ->flip();

        foreach ($positions as $item) {
            $id = (int) ($item['id'] ?? 0);
            if (! $validIds->has($id)) {
                continue;
            }

            Page::query()
                ->inWorkspace($this->workspace)
                ->whereKey($id)
                ->update([
                    'graph_x' => max(80, min(1040, (int) ($item['x'] ?? 560))),
                    'graph_y' => max(45, min(620, (int) ($item['y'] ?? 320))),
                ]);
        }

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

        if (! $this->consumeAiRateLimit()) {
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

        if (! $this->consumeAiRateLimit()) {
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

    public function structureActiveNote(): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            $this->aiNotice = 'Select a note first to structure its content.';
            $this->aiNoticeIsWarning = true;

            return;
        }

        if (! $this->consumeAiRateLimit()) {
            return;
        }

        $result = app(VaultCopilotService::class)->structureNote($page);

        $this->structuredDraft = $result['markdown'];
        $this->aiNotice = $result['message'];
        $this->aiNoticeIsWarning = $result['used_fallback'];
    }

    public function applyStructuredDraft(string $mode = 'replace'): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page || blank($this->structuredDraft)) {
            return;
        }

        $updated = $mode === 'append'
            ? rtrim((string) $page->content)."\n\n".$this->structuredDraft
            : $this->structuredDraft;

        $page->update(['content' => $updated]);
        $this->pageContent = $updated;
        $this->structuredDraft = null;

        app(WikiLinkSyncService::class)->syncLinksForPage($page);

        $this->saveIndicator = 'Structured '.now()->format('H:i');
        $this->aiNotice = 'Applied structured Markdown to your note.';
        $this->aiNoticeIsWarning = false;
        $this->flushComputedAndNotifyGraph();
    }

    public function dismissStructuredDraft(): void
    {
        $this->structuredDraft = null;
    }

    public function generateStudyFlashcards(): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page) {
            $this->aiNotice = 'Select a note first to generate flashcards.';
            $this->aiNoticeIsWarning = true;

            return;
        }

        if (! $this->consumeAiRateLimit()) {
            return;
        }

        $result = app(VaultCopilotService::class)->generateFlashcards($page);

        $this->flashcards = $result['cards'];
        $this->aiNotice = $result['message'];
        $this->aiNoticeIsWarning = $result['used_fallback'];
    }

    public function appendFlashcardsToNote(): void
    {
        $page = $this->activePage;

        if (! $page instanceof Page || $this->flashcards === []) {
            return;
        }

        $lines = ["\n\n## Study Flashcards"];

        foreach ($this->flashcards as $index => $card) {
            $num = $index + 1;
            $lines[] = "\n**Q{$num}: {$card['question']}**\n{$card['answer']}";
        }

        $updated = rtrim((string) $page->content).implode("\n", $lines);
        $page->update(['content' => $updated]);
        $this->pageContent = $updated;

        app(WikiLinkSyncService::class)->syncLinksForPage($page);

        $this->saveIndicator = 'Saved '.now()->format('H:i');
        $this->aiNotice = 'Appended '.count($this->flashcards).' flashcards to the note.';
        $this->aiNoticeIsWarning = false;
        $this->flushComputedAndNotifyGraph();
    }

    public function dismissFlashcards(): void
    {
        $this->flashcards = [];
    }

    public function runBatchOrphanRescue(): void
    {
        if (! $this->consumeAiRateLimit()) {
            return;
        }

        $result = app(VaultCopilotService::class)->rescueOrphans($this->workspace);

        $this->orphanRescueProposals = $result['proposals'];
        $this->graphNotice = $result['message'];
        $this->viewMode = 'graph';
        $this->flushComputedAndNotifyGraph();
    }

    public function linkOrphanPage(int $orphanId, string $targetTitle): void
    {
        $orphan = Page::query()->inWorkspace($this->workspace)->find($orphanId);
        $cleanTitle = trim($targetTitle);

        if (! $orphan instanceof Page || $cleanTitle === '') {
            return;
        }

        $this->appendWikiLinkToPage($orphan, $cleanTitle);

        if ($this->activePageId === $orphan->id) {
            $this->pageContent = (string) $orphan->fresh()->content;
        }

        $this->orphanRescueProposals = collect($this->orphanRescueProposals)
            ->reject(fn (array $proposal): bool => $proposal['orphan_id'] === $orphanId)
            ->values()
            ->all();

        $this->graphNotice = "Connected {$orphan->title} to [[{$cleanTitle}]].";
        $this->flushComputedAndNotifyGraph();
    }

    public function linkAllOrphans(): void
    {
        $linkedCount = 0;

        foreach ($this->orphanRescueProposals as $proposal) {
            $topSuggestion = $proposal['suggestions'][0] ?? null;

            if (! is_array($topSuggestion)) {
                continue;
            }

            $orphan = Page::query()->inWorkspace($this->workspace)->find($proposal['orphan_id']);

            if (! $orphan instanceof Page) {
                continue;
            }

            $this->appendWikiLinkToPage($orphan, $topSuggestion['title']);
            $linkedCount++;

            if ($this->activePageId === $orphan->id) {
                $this->pageContent = (string) $orphan->fresh()->content;
            }
        }

        $this->orphanRescueProposals = [];
        $this->graphNotice = $linkedCount > 0
            ? "Connected {$linkedCount} orphan note(s) into your Knowledge Graph."
            : 'No orphan notes were updated.';

        $this->flushComputedAndNotifyGraph();
    }

    public function dismissOrphanRescue(): void
    {
        $this->orphanRescueProposals = [];
        $this->graphNotice = null;
    }

    public function insertSuggestedLink(string $targetTitle): void
    {
        $page = $this->activePage;
        $cleanTitle = trim($targetTitle);

        if (! $page instanceof Page || $cleanTitle === '') {
            return;
        }

        $this->appendWikiLinkToPage($page, $cleanTitle);
        $this->pageContent = (string) $page->fresh()->content;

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

        if (! $this->consumeAiRateLimit()) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $chatStore = app(VaultChatStore::class);
        $service = app(VaultCopilotService::class);

        $chatStore->appendMessage($this->workspace, $user, 'user', $question, false);

        $this->chatHistory[] = [
            'role' => 'user',
            'text' => $question,
            'html' => nl2br(e($question)),
            'used_fallback' => false,
        ];

        $result = $service->askVault($this->workspace, $question, $this->activePage);

        $chatStore->appendMessage($this->workspace, $user, 'assistant', $result['answer'], $result['used_fallback']);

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
        /** @var User $user */
        $user = Auth::user();
        app(VaultChatStore::class)->clearConversation($this->workspace, $user);

        $this->chatHistory = [];
        $this->aiNotice = null;
    }

    public function render(): View
    {
        return view('livewire.workspace-shell', [
            'statuses' => PageStatus::cases(),
        ])->title($this->activePage ? "{$this->activePage->title} | Airel" : "{$this->workspace->name} | Airel");
    }

    private function appendWikiLinkToPage(Page $page, string $targetTitle): void
    {
        $wikiToken = "[[{$targetTitle}]]";
        $current = rtrim((string) ($page->content ?? ''));

        if (! str_contains(mb_strtolower($current, 'UTF-8'), mb_strtolower($wikiToken, 'UTF-8'))) {
            $addition = str_contains($current, '## Related Notes')
                ? "\n- Related context: {$wikiToken}"
                : "\n\n## Related Notes\n\n- Related context: {$wikiToken}";

            $page->update(['content' => $current.$addition]);
            app(WikiLinkSyncService::class)->syncLinksForPage($page);
        }
    }

    private function hydrateUserPreferences(User $user): void
    {
        $this->settingsTheme = in_array($user->theme, ['light', 'dark', 'sepia'], true) ? $user->theme : 'light';
        $this->settingsAccent = in_array($user->accent, ['mono', 'indigo', 'emerald', 'amber', 'rose'], true) ? $user->accent : 'mono';
        $this->settingsEditorFont = in_array($user->editor_font, ['sans', 'serif', 'mono'], true) ? $user->editor_font : 'sans';
        $this->settingsPageWidth = in_array($user->page_width, ['focused', 'standard', 'wide'], true) ? $user->page_width : 'standard';
        $this->settingsIdleTimeout = in_array((int) $user->idle_timeout_minutes, [0, 15, 30, 60], true) ? (int) $user->idle_timeout_minutes : 0;
    }

    private function dispatchAppearanceEvent(): void
    {
        $this->dispatch(
            'appearance-updated',
            theme: $this->settingsTheme,
            accent: $this->settingsAccent,
            editorFont: $this->settingsEditorFont,
            pageWidth: $this->settingsPageWidth,
        );
    }

    private function loadPersistedChat(): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user instanceof User) {
            $this->chatHistory = [];

            return;
        }

        $this->chatHistory = app(VaultChatStore::class)->loadMessages(
            $this->workspace,
            $user,
            app(VaultCopilotService::class),
        );
    }

    private function consumeAiRateLimit(): bool
    {
        $limit = max(1, (int) config('app.ai_rate_limit_per_hour', 30));
        $key = 'ai-copilot:'.(int) Auth::id();

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
            $message = __('AI usage limit reached (:limit/hour). Try again in about :minutes min.', [
                'limit' => $limit,
                'minutes' => $minutes,
            ]);
            $this->aiNotice = $message;
            $this->aiNoticeIsWarning = true;
            $this->graphNotice = $message;

            return false;
        }

        RateLimiter::hit($key, 3600);

        return true;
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
        $this->pageParentId = $page->parent_id !== null ? (string) $page->parent_id : '';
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
        $this->pageParentId = '';
        $this->suggestedLinks = [];
    }

    private function flushComputedAndNotifyGraph(): void
    {
        $cache = app(WorkspaceCacheService::class);
        $cache->forgetWorkspace($this->workspace->id);

        if (Auth::check()) {
            $cache->forgetUserWorkspaces((int) Auth::id());
        }

        unset(
            $this->activePage,
            $this->rootPages,
            $this->workspacePageDirectory,
            $this->filteredPages,
            $this->renderedPreviewHtml,
            $this->graphData,
            $this->workspaceStats,
            $this->workspaceTags,
            $this->managedTags,
            $this->sharedPages,
            $this->workspaces,
        );

        $this->dispatch('page-directory-updated', pages: $this->workspacePageDirectory);

        if ($this->viewMode === 'graph') {
            $this->dispatch('graph-data-updated', graph: $this->graphData, activePageId: $this->activePageId);
        }
    }
}
