<div
    x-data="{
        mobileNavOpen: false,
        mobileAiOpen: false,
        leftSidebarOpen: localStorage.getItem('airel.leftSidebar') !== 'closed',
        rightSidebarOpen: localStorage.getItem('airel.rightSidebar') !== 'closed',
        templateMenuOpen: false,
        optimisticTheme: document.documentElement.dataset.theme || 'light',
        cycleThemeOptimistic() {
            const order = ['light', 'dark', 'sepia'];
            const next = order[(order.indexOf(this.optimisticTheme) + 1) % order.length];
            this.optimisticTheme = next;
            window.dispatchEvent(new CustomEvent('appearance-updated', { detail: { theme: next } }));
            $wire.updateAppearance('theme', next);
        },
        toggleLeftSidebar() {
            if (window.innerWidth < 1024) {
                this.mobileNavOpen = !this.mobileNavOpen;
                if (this.mobileNavOpen) this.mobileAiOpen = false;
                return;
            }
            this.leftSidebarOpen = !this.leftSidebarOpen;
            localStorage.setItem('airel.leftSidebar', this.leftSidebarOpen ? 'open' : 'closed');
        },
        toggleRightSidebar() {
            if (window.innerWidth < 1280) {
                this.mobileAiOpen = !this.mobileAiOpen;
                if (this.mobileAiOpen) this.mobileNavOpen = false;
                return;
            }
            this.rightSidebarOpen = !this.rightSidebarOpen;
            localStorage.setItem('airel.rightSidebar', this.rightSidebarOpen ? 'open' : 'closed');
        },
        toggleFocusMode() {
            const shouldHide = this.leftSidebarOpen || this.rightSidebarOpen;
            this.leftSidebarOpen = !shouldHide;
            this.rightSidebarOpen = !shouldHide;
            this.mobileNavOpen = false;
            this.mobileAiOpen = false;
            localStorage.setItem('airel.leftSidebar', this.leftSidebarOpen ? 'open' : 'closed');
            localStorage.setItem('airel.rightSidebar', this.rightSidebarOpen ? 'open' : 'closed');
        },
        handleKeydown(event) {
            if (event.key === 'Escape') {
                this.mobileNavOpen = false;
                this.mobileAiOpen = false;
                this.templateMenuOpen = false;
                return;
            }
            if ((event.ctrlKey || event.metaKey) && event.key === '\\') {
                event.preventDefault();
                if (event.shiftKey) {
                    this.toggleRightSidebar();
                } else {
                    this.toggleLeftSidebar();
                }
                return;
            }
            const tag = document.activeElement?.tagName;
            if (event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) && !document.activeElement?.isContentEditable) {
                event.preventDefault();
                if (window.innerWidth < 1024) {
                    this.mobileNavOpen = true;
                } else if (!this.leftSidebarOpen) {
                    this.leftSidebarOpen = true;
                    localStorage.setItem('airel.leftSidebar', 'open');
                }
                this.$nextTick(() => this.$refs.quickSearch?.focus());
            }
        },
        handleWikiClick(event) {
            const resolved = event.target.closest('[data-wiki-link=&quot;resolved&quot;]');
            if (resolved) {
                event.preventDefault();
                const slug = resolved.getAttribute('data-page-slug');
                if (slug) {
                    $wire.selectPageBySlug(slug);
                    this.mobileNavOpen = false;
                    this.mobileAiOpen = false;
                }
                return;
            }
            const unresolved = event.target.closest('[data-wiki-link=&quot;unresolved&quot;]');
            if (unresolved) {
                event.preventDefault();
                const title = unresolved.getAttribute('data-missing-title');
                if (title) {
                    $wire.createAndOpenMissingPage(title);
                }
            }
        }
    }"
    @keydown.window="handleKeydown($event)"
    @toggle-left-sidebar.window="toggleLeftSidebar()"
    @toggle-right-sidebar.window="toggleRightSidebar()"
    @toggle-focus-mode.window="toggleFocusMode()"
    @click="handleWikiClick($event)"
    class="flex h-[100dvh] w-full overflow-hidden bg-[#FFFFFF] text-[#111111]"
>
    {{-- Mobile Backdrop --}}
    <div
        x-show="mobileNavOpen || mobileAiOpen"
        x-cloak
        @click="mobileNavOpen = false; mobileAiOpen = false"
        class="fixed inset-0 z-30 bg-[#111111]/40 backdrop-blur-[1px] xl:hidden"
        aria-hidden="true"
    ></div>

    {{-- LEFT SIDEBAR (Responsive Mobile Sheet / 272px Desktop Rail) --}}
    <aside
        aria-label="Workspace navigation"
        :class="[
            mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            leftSidebarOpen ? 'lg:flex' : 'lg:hidden'
        ]"
        class="fixed inset-y-0 left-0 z-40 flex w-[88vw] max-w-[340px] shrink-0 flex-col border-r border-[#EBEBEA] bg-[#FBFBFA] shadow-2xl transition-transform duration-200 ease-out lg:static lg:w-[272px] lg:max-w-none lg:shadow-none"
    >
        {{-- Brand & Workspace Switcher --}}
        <div class="border-b border-[#EBEBEA] px-4 py-3.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#111111] font-mono text-xs font-semibold text-[#FFFFFF]" aria-hidden="true">A</span>
                    <span class="truncate text-sm font-semibold tracking-tight text-[#111111]">Airel</span>
                </div>

                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        wire:click="$toggle('showNewWorkspaceForm')"
                        aria-label="Create new workspace"
                        title="New workspace"
                        class="flex h-10 w-10 items-center justify-center rounded-lg text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111] lg:h-7 lg:w-7"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M8 3.5v9M3.5 8h9" stroke-linecap="round" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        @click="toggleLeftSidebar()"
                        aria-label="{{ __('Close') }}"
                        title="Hide sidebar (Ctrl+\)"
                        class="flex h-10 w-10 items-center justify-center rounded-lg text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111] lg:h-7 lg:w-7"
                    >
                        <svg class="h-4 w-4 lg:hidden" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="M4 4l8 8M12 4l-8 8" stroke-linecap="round" />
                        </svg>
                        <svg class="hidden h-4 w-4 lg:block" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path d="M9.5 4.5L6 8l3.5 3.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Workspace Selector --}}
            <div class="mt-3">
                <label for="workspace-switcher" class="sr-only">Active workspace</label>
                <select
                    id="workspace-switcher"
                    wire:change="switchWorkspace($event.target.value)"
                    class="w-full rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1.5 text-xs font-medium text-[#111111] transition hover:border-[#D4D4D8] focus:border-[#111111]"
                >
                    @foreach ($this->workspaces as $ws)
                        <option value="{{ $ws->id }}" @selected($ws->id === $workspace->id)>{{ $ws->name }}</option>
                    @endforeach
                </select>
            </div>

            @if ($showNewWorkspaceForm)
                <form wire:submit="createWorkspace" class="mt-2.5 space-y-2 rounded-md border border-[#EBEBEA] bg-[#FFFFFF] p-2.5">
                    <label for="new-workspace-name" class="block text-[11px] font-medium text-[#52525B]">{{ __('New workspace name') }}</label>
                    <input
                        id="new-workspace-name"
                        type="text"
                        wire:model="newWorkspaceName"
                        placeholder="Research Vault"
                        class="w-full rounded border border-[#EBEBEA] px-2 py-1 text-xs text-[#111111] placeholder:text-[#71717A] focus:border-[#111111]"
                    >
                    @error('newWorkspaceName')
                        <p class="text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                    @enderror
                    <div class="flex items-center justify-end gap-1.5">
                        <button
                            type="button"
                            wire:click="$set('showNewWorkspaceForm', false)"
                            class="rounded px-2 py-1 text-[11px] text-[#52525B] hover:bg-[#F4F4F5]"
                        >{{ __('Cancel') }}</button>
                        <button
                            type="submit"
                            class="rounded bg-[#111111] px-2.5 py-1 text-[11px] font-medium text-[#FFFFFF] hover:bg-[#27272A]"
                        >{{ __('Create') }}</button>
                    </div>
                </form>
            @endif
        </div>

        {{-- Quick Search (/ shortcut) + Command Palette & Daily Note --}}
        <div class="space-y-2 px-3 pt-3">
            <label for="quick-search-input" class="sr-only">{{ __('Search notes...') }}</label>
            <div class="relative flex items-center">
                <input
                    id="quick-search-input"
                    x-ref="quickSearch"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="{{ __('Search notes...') }}"
                    class="w-full rounded-md border border-[#EBEBEA] bg-[#FFFFFF] py-1.5 pl-2.5 pr-8 text-xs text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111]"
                >
                <kbd class="pointer-events-none absolute right-2 rounded border border-[#EBEBEA] bg-[#FBFBFA] px-1 py-0.5 font-mono text-[10px] text-[#71717A]">/</kbd>
            </div>

            <div class="grid grid-cols-2 gap-1.5">
                <button
                    type="button"
                    wire:click="openOrCreateDailyNote"
                    @click="mobileNavOpen = false"
                    class="flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1.5 text-xs font-medium text-[#111111] transition hover:border-[#111111] hover:bg-[#F4F4F5] lg:min-h-[32px] lg:text-[11px]"
                >
                    <svg class="h-3.5 w-3.5 shrink-0 text-[#52525B]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <rect x="2.5" y="3.5" width="11" height="10" rx="1.5" />
                        <path d="M5.5 2v2.5M10.5 2v2.5M2.5 6.5h11" stroke-linecap="round" />
                    </svg>
                    <span class="truncate">{{ __("Today's Note") }}</span>
                </button>
                <button
                    type="button"
                    @click="$dispatch('open-command-palette'); mobileNavOpen = false"
                    class="flex min-h-[38px] items-center justify-center gap-1.5 rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1.5 text-xs font-medium text-[#52525B] transition hover:border-[#111111] hover:text-[#111111] lg:min-h-[32px] lg:text-[11px]"
                >
                    <span class="truncate">{{ __('Commands') }}</span>
                    <kbd class="hidden font-mono text-[9px] text-[#71717A] sm:inline">^K</kbd>
                </button>
            </div>
        </div>

        {{-- View Mode Switcher --}}
        <nav aria-label="Workspace view modes" class="px-3 pt-3">
            <p class="mb-1.5 px-1.5 font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Views') }}</p>
            <div class="space-y-0.5" role="tablist" aria-label="Workspace view mode">
                @php
                    $modes = [
                        ['id' => 'document', 'label' => __('Document Editor'), 'count' => null],
                        ['id' => 'graph', 'label' => __('Knowledge Graph'), 'count' => $this->workspaceStats['links']],
                        ['id' => 'database', 'label' => __('Database & Kanban'), 'count' => $this->workspaceStats['pages']],
                    ];
                @endphp
                @foreach ($modes as $mode)
                    @php $isActiveMode = $viewMode === $mode['id']; @endphp
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $isActiveMode ? 'true' : 'false' }}"
                        wire:click="setViewMode('{{ $mode['id'] }}')"
                        @click="mobileNavOpen = false"
                        class="flex min-h-[40px] w-full items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs font-medium transition lg:min-h-[32px] {{ $isActiveMode ? 'bg-[#EBEBEA] text-[#111111]' : 'text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111111]' }}"
                    >
                        <span class="flex min-w-0 items-center gap-2">
                            @if ($mode['id'] === 'document')
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <rect x="3" y="2" width="10" height="12" rx="1.5" />
                                    <path d="M5.5 5.5h5M5.5 8.5h5M5.5 11h3" stroke-linecap="round" />
                                </svg>
                            @elseif ($mode['id'] === 'graph')
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <circle cx="4" cy="4" r="1.6" />
                                    <circle cx="12" cy="5" r="1.6" />
                                    <circle cx="8" cy="12" r="1.6" />
                                    <path d="M5.5 4.4l4.8.4M4.8 5.5l2.4 4.8M11.2 6.5l-2.3 4" />
                                </svg>
                            @else
                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <rect x="2" y="2.5" width="3.5" height="11" rx="1" />
                                    <rect x="6.25" y="2.5" width="3.5" height="8" rx="1" />
                                    <rect x="10.5" y="2.5" width="3.5" height="10" rx="1" />
                                </svg>
                            @endif
                            <span class="truncate">{{ $mode['label'] }}</span>
                        </span>
                        @if ($mode['count'] !== null)
                            <span class="font-mono text-[11px] tabular-nums {{ $isActiveMode ? 'text-[#111111]' : 'text-[#71717A]' }}">{{ $mode['count'] }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </nav>

        {{-- Nested Page Tree + Templates --}}
        <div class="mt-3 flex flex-1 flex-col overflow-hidden border-t border-[#EBEBEA]">
            <div class="relative flex items-center justify-between px-4 pb-1.5 pt-2.5">
                <span class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">
                    {{ __('Pages') }} ({{ $this->workspaceStats['pages'] }})
                </span>
                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        wire:click="createPage"
                        class="rounded px-2 py-1 text-[11px] font-medium text-[#111111] transition hover:bg-[#F4F4F5]"
                    >
                        {{ __('+ New') }}
                    </button>
                    <button
                        type="button"
                        @click="templateMenuOpen = !templateMenuOpen"
                        aria-label="{{ __('Note Templates') }}"
                        title="{{ __('Note Templates') }}"
                        class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-1.5 py-0.5 font-mono text-[10px] text-[#52525B] transition hover:border-[#111111] hover:text-[#111111]"
                    >
                        {{ __('Tpl') }}
                    </button>
                </div>

                {{-- Template Chooser Popover --}}
                <div
                    x-show="templateMenuOpen"
                    x-cloak
                    @click.outside="templateMenuOpen = false"
                    class="absolute right-3 top-10 z-30 w-56 rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] p-1.5"
                >
                    <p class="px-2 py-1 font-mono text-[10px] uppercase tracking-wider text-[#71717A]">{{ __('Note Templates') }}</p>
                    @foreach ($this->templates as $tpl)
                        <button
                            type="button"
                            wire:click="createPageFromTemplate('{{ $tpl['key'] }}')"
                            @click="templateMenuOpen = false; mobileNavOpen = false"
                            class="flex w-full items-start gap-2 rounded-md px-2 py-1.5 text-left transition hover:bg-[#F4F4F5]"
                        >
                            <span class="pt-0.5 text-xs" aria-hidden="true">{{ $tpl['icon'] }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-xs font-medium text-[#111111]">{{ $tpl['label'] }}</span>
                                <span class="block truncate text-[10px] text-[#71717A]">{{ $tpl['description'] }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 px-3 pb-2">
                <label for="sidebar-page-sort" class="font-mono text-[10px] text-[#71717A]">{{ __('Sort') }}</label>
                <select
                    id="sidebar-page-sort"
                    wire:model.live="pageSort"
                    class="min-w-0 flex-1 rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[11px] font-medium text-[#111111] focus:border-[#111111]"
                >
                    <option value="manual">{{ __('Custom Order') }}</option>
                    <option value="title">{{ __('Title A-Z') }}</option>
                    <option value="updated">{{ __('Recently Updated') }}</option>
                    <option value="status">{{ __('By Status') }}</option>
                </select>
            </div>

            <div class="flex-1 overflow-y-auto px-2 pb-4">
                @if ($this->rootPages->isEmpty())
                    <div class="mx-2 rounded-md border border-dashed border-[#EBEBEA] bg-[#FFFFFF] px-3 py-4 text-center">
                        <p class="text-xs font-medium text-[#111111]">
                            {{ trim($search) !== '' ? __('No matching notes') : __('No pages yet') }}
                        </p>
                        <p class="mt-1 text-[11px] text-[#71717A]">
                            {{ trim($search) !== '' ? __('Try a different keyword or clear search.') : __('Create your first page to start linking ideas.') }}
                        </p>
                        @if (trim($search) !== '')
                            <button
                                type="button"
                                wire:click="$set('search', '')"
                                class="mt-2 rounded border border-[#EBEBEA] px-2.5 py-1 text-[11px] font-medium text-[#111111] hover:bg-[#F4F4F5]"
                            >{{ __('Clear search') }}</button>
                        @else
                            <button
                                type="button"
                                wire:click="createPage"
                                class="mt-2 rounded bg-[#111111] px-2.5 py-1 text-[11px] font-medium text-[#FFFFFF] hover:bg-[#27272A]"
                            >{{ __('+ New Page') }}</button>
                        @endif
                    </div>
                @else
                    <ul
                        x-data="{ draggingId: null, dropTargetId: null, dropPosition: 'before' }"
                        class="space-y-0.5"
                        role="tree"
                        aria-label="Workspace pages"
                    >
                        @foreach ($this->rootPages as $treePage)
                            @include('livewire.partials.page-tree-item', [
                                'node' => $treePage,
                                'depth' => 0,
                                'isSearchMode' => trim($search) !== '',
                                'siblingIndex' => $loop->index,
                                'siblingCount' => $loop->count,
                            ])
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        {{-- Markdown Portability Bar (Import .md / Export .zip) --}}
        <div class="border-t border-[#EBEBEA] px-3 py-2">
            @if ($importNotice)
                <p class="mb-1.5 rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[10px] text-[#52525B]" role="status">
                    {{ $importNotice }}
                </p>
            @endif
            <div class="grid grid-cols-2 gap-1.5">
                <label
                    for="markdown-import-input"
                    class="flex items-center justify-center rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[11px] font-medium text-[#52525B] transition hover:border-[#111111] hover:text-[#111111]"
                >
                    <span wire:loading.remove wire:target="importFiles">{{ __('Import .md') }}</span>
                    <span wire:loading wire:target="importFiles">{{ __('Importing...') }}</span>
                    <input
                        id="markdown-import-input"
                        type="file"
                        wire:model="importFiles"
                        accept=".md,.markdown,.txt"
                        multiple
                        class="sr-only"
                    >
                </label>

                <a
                    href="{{ route('workspace.export', $workspace) }}"
                    class="flex items-center justify-center rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[11px] font-medium text-[#52525B] transition hover:border-[#111111] hover:text-[#111111]"
                >
                    {{ __('Export .zip') }}
                </a>
            </div>
        </div>

        {{-- Account Footer --}}
        <footer class="border-t border-[#EBEBEA] px-3.5 py-2.5">
            <div class="min-w-0">
                <p class="truncate text-xs font-medium text-[#111111]">{{ auth()->user()->name }}</p>
                <p class="truncate font-mono text-[10px] text-[#71717A]">{{ auth()->user()->email }}</p>
            </div>
            <div class="mt-2 grid grid-cols-2 gap-1.5">
                <button
                    type="button"
                    wire:click="openSettingsModal('workspace')"
                    @click="mobileNavOpen = false"
                    class="rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[11px] font-medium text-[#111111] transition hover:border-[#111111] hover:bg-[#F4F4F5]"
                >
                    {{ __('Settings') }}
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[11px] font-medium text-[#52525B] transition hover:border-[#111111] hover:text-[#111111]"
                    >
                        {{ __('Sign out') }}
                    </button>
                </form>
            </div>
        </footer>
    </aside>

    {{-- CENTER CANVAS (#FFFFFF) --}}
    <div class="flex min-w-0 flex-1 flex-col bg-[#FFFFFF]">
        {{-- Top Utility Bar --}}
        <header class="flex h-14 shrink-0 items-center justify-between gap-2 border-b border-[#EBEBEA] px-3 sm:px-4 lg:h-12">
            <div class="flex min-w-0 items-center gap-2">
                <button
                    type="button"
                    @click="toggleLeftSidebar()"
                    :aria-expanded="leftSidebarOpen ? 'true' : 'false'"
                    aria-label="Toggle left sidebar"
                    title="Toggle sidebar (Ctrl+\)"
                    class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] text-[#52525B] transition hover:border-[#111111] hover:bg-[#F4F4F5] hover:text-[#111111] lg:flex"
                >
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                        <rect x="2" y="2.5" width="12" height="11" rx="1.75" />
                        <line x1="6" y1="2.5" x2="6" y2="13.5" />
                    </svg>
                </button>

                {{-- Mobile Page Switcher Trigger in Header --}}
                <button
                    type="button"
                    @click="mobileNavOpen = true; mobileAiOpen = false"
                    aria-label="{{ __('Pages') }}"
                    class="flex min-h-[40px] min-w-0 items-center gap-1.5 rounded-lg px-1.5 text-left text-sm font-semibold text-[#111111] transition hover:bg-[#F4F4F5] lg:hidden"
                >
                    <span class="truncate">
                        @if ($viewMode === 'document')
                            {{ $this->activePage?->title ?? __('No Page Selected') }}
                        @elseif ($viewMode === 'graph')
                            {{ __('Knowledge Graph') }}
                        @else
                            {{ __('Database & Kanban') }}
                        @endif
                    </span>
                    <svg class="h-3.5 w-3.5 shrink-0 text-[#71717A]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M4.5 6.5L8 10l3.5-3.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>

                {{-- Desktop Breadcrumb --}}
                <div class="hidden min-w-0 items-center gap-1.5 text-xs text-[#71717A] lg:flex">
                    <span class="truncate">{{ $workspace->name }}</span>
                    <span aria-hidden="true">/</span>
                    <span class="truncate font-medium text-[#111111]">
                        @if ($viewMode === 'document')
                            {{ $this->activePage?->title ?? __('No Page Selected') }}
                        @elseif ($viewMode === 'graph')
                            {{ __('Knowledge Graph') }}
                        @else
                            {{ __('Database & Kanban') }}
                        @endif
                    </span>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                @if ($viewMode === 'document' && $this->activePage)
                    <span class="hidden font-mono text-[11px] text-[#71717A] md:inline" wire:loading.remove wire:target="pageTitle,pageContent">
                        {{ $saveIndicator }}
                    </span>
                    <span class="hidden font-mono text-[11px] text-[#111111] md:inline" wire:loading wire:target="pageTitle,pageContent">
                        {{ __('Saving...') }}
                    </span>

                    <div class="flex shrink-0 items-center rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-0.5" role="group" aria-label="Editor layout">
                        @foreach (['write' => __('Write'), 'split' => __('Split'), 'preview' => __('Preview')] as $tabKey => $tabLabel)
                            <button
                                type="button"
                                wire:click="setEditorTab('{{ $tabKey }}')"
                                class="min-h-[34px] whitespace-nowrap rounded-md px-2.5 py-1 text-xs font-medium transition lg:min-h-[26px] lg:px-2 lg:text-[11px] {{ $tabKey === 'split' ? 'hidden lg:inline-flex' : 'inline-flex items-center' }} {{ $editorTab === $tabKey ? 'border border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] shadow-2xs' : 'text-[#52525B] hover:text-[#111111]' }}"
                            >{{ $tabLabel }}</button>
                        @endforeach
                    </div>
                @endif

                <button
                    type="button"
                    @click="cycleThemeOptimistic()"
                    aria-label="{{ __('Theme') }}"
                    title="{{ __('Theme') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] text-[#52525B] transition hover:border-[#111111] hover:bg-[#F4F4F5] hover:text-[#111111] lg:h-8 lg:w-8"
                >
                    <svg x-show="optimisticTheme === 'light'" class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <circle cx="10" cy="10" r="3.5" />
                        <path d="M10 2.5v2M10 15.5v2M2.5 10h2M15.5 10h2M4.7 4.7l1.4 1.4M13.9 13.9l1.4 1.4M15.3 4.7l-1.4 1.4M6.1 13.9l-1.4 1.4" stroke-linecap="round" />
                    </svg>
                    <svg x-show="optimisticTheme === 'dark'" x-cloak class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M15.8 12.6A6.5 6.5 0 0 1 7.4 4.2a6.5 6.5 0 1 0 8.4 8.4Z" stroke-linejoin="round" />
                    </svg>
                    <svg x-show="optimisticTheme === 'sepia'" x-cloak class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M4 4.5h5a2 2 0 0 1 2 2v9.5H5.5A1.5 1.5 0 0 1 4 14.5v-10ZM16 4.5h-5a2 2 0 0 0-2 2v9.5h5.5a1.5 1.5 0 0 0 1.5-1.5v-10Z" stroke-linejoin="round" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="toggleRightSidebar()"
                    :aria-expanded="rightSidebarOpen ? 'true' : 'false'"
                    aria-label="{{ __('Vault AI') }}"
                    title="Toggle Vault AI sidebar (Ctrl+Shift+\)"
                    :class="rightSidebarOpen ? 'border-[#EBEBEA] bg-[#FBFBFA] text-[#52525B] hover:border-[#111111] hover:text-[#111111]' : 'border-[#111111] bg-[#FFFFFF] text-[#111111] hover:bg-[#F4F4F5]'"
                    class="hidden h-8 shrink-0 items-center gap-1.5 rounded-lg border px-2.5 text-xs font-medium transition lg:flex"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                        <rect x="2" y="2.5" width="12" height="11" rx="1.75" />
                        <line x1="10" y1="2.5" x2="10" y2="13.5" />
                    </svg>
                    <span class="hidden sm:inline">{{ __('Vault AI') }}</span>
                </button>
            </div>
        </header>

        {{-- Active Mode Content --}}
        <main class="flex-1 overflow-y-auto pb-24 lg:pb-0">
            @if ($viewMode === 'document')
                @include('livewire.partials.document-view')
            @elseif ($viewMode === 'graph')
                @include('livewire.partials.graph-view')
            @else
                @include('livewire.partials.database-view')
            @endif
        </main>

        {{-- Mobile Bottom Navigation Bar (Thumb-friendly native app feel) --}}
        <nav
            aria-label="Mobile workspace navigation"
            class="pb-safe fixed inset-x-0 bottom-0 z-30 border-t border-[#EBEBEA] bg-[#FBFBFA]/95 backdrop-blur-xs lg:hidden"
        >
            <div class="grid h-[60px] grid-cols-5">
                <button
                    type="button"
                    @click="mobileNavOpen = !mobileNavOpen; mobileAiOpen = false"
                    :aria-pressed="mobileNavOpen ? 'true' : 'false'"
                    :class="mobileNavOpen ? 'text-[#111111] font-semibold' : 'text-[#71717A]'"
                    class="relative flex flex-col items-center justify-center gap-1 text-[11px] transition active:bg-[#F4F4F5]"
                >
                    <span x-show="mobileNavOpen" x-cloak class="absolute top-0 h-0.5 w-8 rounded-full bg-[#111111]" aria-hidden="true"></span>
                    <svg class="h-5 w-5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path d="M2.5 4h11M2.5 8h11M2.5 12h7" stroke-linecap="round" />
                    </svg>
                    <span class="whitespace-nowrap leading-none">{{ __('Pages') }}</span>
                </button>

                <button
                    type="button"
                    wire:click="setViewMode('document')"
                    @click="mobileNavOpen = false; mobileAiOpen = false"
                    aria-current="{{ $viewMode === 'document' ? 'page' : 'false' }}"
                    class="relative flex flex-col items-center justify-center gap-1 text-[11px] transition active:bg-[#F4F4F5] {{ $viewMode === 'document' ? 'font-semibold text-[#111111]' : 'text-[#71717A]' }}"
                >
                    @if ($viewMode === 'document')
                        <span class="absolute top-0 h-0.5 w-8 rounded-full bg-[#111111]" aria-hidden="true"></span>
                    @endif
                    <svg class="h-5 w-5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <rect x="3" y="2" width="10" height="12" rx="1.5" />
                        <path d="M5.5 5.5h5M5.5 8.5h5M5.5 11h3" stroke-linecap="round" />
                    </svg>
                    <span class="whitespace-nowrap leading-none">{{ __('Editor') }}</span>
                </button>

                <button
                    type="button"
                    wire:click="setViewMode('graph')"
                    @click="mobileNavOpen = false; mobileAiOpen = false"
                    aria-current="{{ $viewMode === 'graph' ? 'page' : 'false' }}"
                    class="relative flex flex-col items-center justify-center gap-1 text-[11px] transition active:bg-[#F4F4F5] {{ $viewMode === 'graph' ? 'font-semibold text-[#111111]' : 'text-[#71717A]' }}"
                >
                    @if ($viewMode === 'graph')
                        <span class="absolute top-0 h-0.5 w-8 rounded-full bg-[#111111]" aria-hidden="true"></span>
                    @endif
                    <svg class="h-5 w-5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <circle cx="4" cy="4" r="1.75" />
                        <circle cx="12" cy="5" r="1.75" />
                        <circle cx="8" cy="12" r="1.75" />
                        <path d="M5.6 4.4l4.7.4M4.8 5.5l2.4 4.8M11.2 6.5l-2.3 4" />
                    </svg>
                    <span class="whitespace-nowrap leading-none">{{ __('Graph') }}</span>
                </button>

                <button
                    type="button"
                    wire:click="setViewMode('database')"
                    @click="mobileNavOpen = false; mobileAiOpen = false"
                    aria-current="{{ $viewMode === 'database' ? 'page' : 'false' }}"
                    class="relative flex flex-col items-center justify-center gap-1 text-[11px] transition active:bg-[#F4F4F5] {{ $viewMode === 'database' ? 'font-semibold text-[#111111]' : 'text-[#71717A]' }}"
                >
                    @if ($viewMode === 'database')
                        <span class="absolute top-0 h-0.5 w-8 rounded-full bg-[#111111]" aria-hidden="true"></span>
                    @endif
                    <svg class="h-5 w-5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <rect x="2" y="2.5" width="3.5" height="11" rx="1" />
                        <rect x="6.25" y="2.5" width="3.5" height="8" rx="1" />
                        <rect x="10.5" y="2.5" width="3.5" height="10" rx="1" />
                    </svg>
                    <span class="whitespace-nowrap leading-none">{{ __('Board') }}</span>
                </button>

                <button
                    type="button"
                    @click="mobileAiOpen = !mobileAiOpen; mobileNavOpen = false"
                    :aria-pressed="mobileAiOpen ? 'true' : 'false'"
                    :class="mobileAiOpen ? 'text-[#111111] font-semibold' : 'text-[#71717A]'"
                    class="relative flex flex-col items-center justify-center gap-1 text-[11px] transition active:bg-[#F4F4F5]"
                >
                    <span x-show="mobileAiOpen" x-cloak class="absolute top-0 h-0.5 w-8 rounded-full bg-[#111111]" aria-hidden="true"></span>
                    <svg class="h-5 w-5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <circle cx="8" cy="8" r="5.5" />
                        <circle cx="8" cy="8" r="1.75" fill="currentColor" />
                    </svg>
                    <span class="whitespace-nowrap leading-none">{{ __('AI') }}</span>
                </button>
            </div>
        </nav>
    </div>

    {{-- RIGHT SIDEBAR (Responsive Mobile Sheet / 328px Desktop Rail): Groq AI Vault Intelligence --}}
    <aside
        aria-label="Groq AI Vault Intelligence"
        :class="[
            mobileAiOpen ? 'translate-x-0' : 'translate-x-full xl:translate-x-0',
            rightSidebarOpen ? 'xl:flex' : 'xl:hidden'
        ]"
        class="fixed inset-y-0 right-0 z-40 flex w-[90vw] max-w-[380px] shrink-0 flex-col border-l border-[#EBEBEA] bg-[#FBFBFA] shadow-2xl transition-transform duration-200 ease-out xl:static xl:w-[328px] xl:max-w-none xl:shadow-none"
    >
        @include('livewire.partials.ai-sidebar')
    </aside>

    {{-- Global Ctrl+K Command Palette --}}
    @include('livewire.partials.command-palette')

    {{-- Minimalist Settings Modal --}}
    @include('livewire.partials.settings-modal')

    {{-- Minimalist Share Note Modal --}}
    @if ($showShareModal && $this->activePage)
        @php $sharedPage = $this->activePage; @endphp
        <div
            x-data="{
                copied: false,
                copyLink(url) {
                    if (!url) return;
                    navigator.clipboard?.writeText(url).then(() => {
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2000);
                    });
                }
            }"
            role="dialog"
            aria-modal="true"
            aria-labelledby="share-modal-title"
            @keydown.escape.window="$wire.closeShareModal()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#111111]/25 px-4"
            wire:click.self="closeShareModal"
        >
            <div class="w-full max-w-[460px] rounded-xl border border-[#EBEBEA] bg-[#FFFFFF] p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="share-modal-title" class="truncate text-sm font-semibold text-[#111111]">
                            {{ __('Share ":title"', ['title' => $sharedPage->title]) }}
                        </h2>
                        <p class="mt-1 text-xs text-[#71717A]">
                            {{ $sharedPage->isShared() ? __('Anyone with this link can access this note.') : __('This note is currently private to your workspace.') }}
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeShareModal"
                        aria-label="{{ __('Close') }}"
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111111]"
                    >
                        <span aria-hidden="true">✕</span>
                    </button>
                </div>

                @if ($shareSubPagesCount > 0)
                    <label
                        for="share-include-subpages"
                        class="mt-4 flex cursor-pointer items-start gap-2.5 rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] px-3 py-2.5"
                    >
                        <input
                            id="share-include-subpages"
                            type="checkbox"
                            wire:click="toggleShareSubPages"
                            @checked($shareIncludeSubPages)
                            class="mt-0.5 h-4 w-4 rounded border-[#D4D4D8] text-[#111111]"
                        >
                        <span class="min-w-0 flex-1">
                            <span class="block text-xs font-medium text-[#111111]">
                                {{ __('Also share sub-pages (:count)', ['count' => $shareSubPagesCount]) }}
                            </span>
                            <span class="mt-0.5 block text-[11px] text-[#71717A]">
                                {{ __('Share nested child pages with the same permission.') }}
                            </span>
                        </span>
                    </label>
                @endif

                @if (! $sharedPage->isShared())
                    <div class="mt-5 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <button
                            type="button"
                            wire:click="enableSharing('view')"
                            class="flex flex-col rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3.5 text-left transition hover:border-[#111111] hover:bg-[#FFFFFF]"
                        >
                            <span class="text-xs font-semibold text-[#111111]">{{ __('Share as View Only') }}</span>
                            <span class="mt-1 text-[11px] leading-relaxed text-[#71717A]">{{ __('Readers can view formatted Markdown and shared links.') }}</span>
                        </button>

                        <button
                            type="button"
                            wire:click="enableSharing('edit')"
                            class="flex flex-col rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3.5 text-left transition hover:border-[#111111] hover:bg-[#FFFFFF]"
                        >
                            <span class="text-xs font-semibold text-[#111111]">{{ __('Share as Editable') }}</span>
                            <span class="mt-1 text-[11px] leading-relaxed text-[#71717A]">{{ __('Collaborators can edit title, Markdown, and checklists live.') }}</span>
                        </button>
                    </div>
                @else
                    {{-- Permission Selector --}}
                    <div class="mt-5">
                        <p class="mb-2 font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Link Permission') }}</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                wire:click="updateSharePermission('view')"
                                aria-pressed="{{ $sharedPage->share_permission?->value === 'view' ? 'true' : 'false' }}"
                                class="rounded-lg border px-3 py-2 text-left transition {{ $sharedPage->share_permission?->value === 'view' ? 'border-[#111111] bg-[#111111] text-[#FFFFFF]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] hover:bg-[#F4F4F5]' }}"
                            >
                                <span class="block text-xs font-semibold">{{ __('Can View') }}</span>
                                <span class="mt-0.5 block text-[10px] {{ $sharedPage->share_permission?->value === 'view' ? 'text-[#E4E4E7]' : 'text-[#71717A]' }}">{{ __('Read-only access') }}</span>
                            </button>

                            <button
                                type="button"
                                wire:click="updateSharePermission('edit')"
                                aria-pressed="{{ $sharedPage->share_permission?->value === 'edit' ? 'true' : 'false' }}"
                                class="rounded-lg border px-3 py-2 text-left transition {{ $sharedPage->share_permission?->value === 'edit' ? 'border-[#111111] bg-[#111111] text-[#FFFFFF]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] hover:bg-[#F4F4F5]' }}"
                            >
                                <span class="block text-xs font-semibold">{{ __('Can Edit') }}</span>
                                <span class="mt-0.5 block text-[10px] {{ $sharedPage->share_permission?->value === 'edit' ? 'text-[#E4E4E7]' : 'text-[#71717A]' }}">{{ __('Live collaborative edit') }}</span>
                            </button>
                        </div>
                    </div>

                    {{-- Share URL + Copy --}}
                    <div class="mt-4">
                        <label for="share-link-input" class="mb-1.5 block font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Public Share Link') }}</label>
                        <div class="flex items-center gap-1.5">
                            <input
                                id="share-link-input"
                                type="text"
                                readonly
                                value="{{ $sharedPage->shareUrl() }}"
                                onfocus="this.select()"
                                class="min-h-[38px] min-w-0 flex-1 rounded-md border border-[#EBEBEA] bg-[#FBFBFA] px-2.5 py-1.5 font-mono text-[11px] text-[#111111]"
                            >
                            <button
                                type="button"
                                @click="copyLink(@js($sharedPage->shareUrl()))"
                                class="min-h-[38px] shrink-0 rounded-md bg-[#111111] px-3 py-1.5 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                                x-text="copied ? @js(__('Copied')) : @js(__('Copy'))"
                            >
                                {{ __('Copy') }}
                            </button>
                        </div>
                    </div>

                    {{-- Open / Regenerate / Revoke --}}
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-[#EBEBEA] pt-4">
                        <div class="flex items-center gap-2">
                            <a
                                href="{{ $sharedPage->shareUrl() }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1.5 text-xs font-medium text-[#111111] transition hover:border-[#111111] hover:bg-[#F4F4F5]"
                            >
                                {{ __('Open Link') }}
                            </a>
                            <button
                                type="button"
                                wire:click="regenerateShareToken"
                                class="rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1.5 text-xs font-medium text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111]"
                            >
                                {{ __('Regenerate') }}
                            </button>
                        </div>

                        <button
                            type="button"
                            wire:click="disableSharing"
                            class="rounded-md border border-[#EBEBEA] px-2.5 py-1.5 text-xs font-medium text-[#B91C1C] transition hover:border-[#B91C1C] hover:bg-[#FEE2E2]"
                        >
                            {{ __('Stop Sharing') }}
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Minimalist Delete Confirmation Dialog --}}
    @if ($confirmingDeletePageId !== null)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-page-modal-title"
            @keydown.escape.window="$wire.cancelDeletePage()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#111111]/25 px-4"
            wire:click.self="cancelDeletePage"
        >
            <div class="w-full max-w-[400px] rounded-xl border border-[#EBEBEA] bg-[#FFFFFF] p-6">
                <h2 id="delete-page-modal-title" class="text-sm font-semibold text-[#111111]">
                    {{ __('Delete ":title"?', ['title' => $confirmingDeletePageTitle]) }}
                </h2>
                <p class="mt-2 text-xs leading-relaxed text-[#52525B]">
                    {{ __('This moves the note to Trash (you can restore it anytime from Settings > Trash) and disables any public share link. Nested sub-pages will be kept as top-level notes.') }}
                </p>
                <div class="mt-5 flex items-center justify-end gap-2">
                    <button
                        type="button"
                        wire:click="cancelDeletePage"
                        class="min-h-[38px] rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3.5 py-1.5 text-xs font-medium text-[#111111] transition hover:bg-[#F4F4F5]"
                    >
                        {{ __('Cancel') }}
                    </button>
                    <button
                        type="button"
                        wire:click="confirmDeletePage"
                        class="min-h-[38px] rounded-lg bg-[#B91C1C] px-3.5 py-1.5 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#991B1B]"
                    >
                        {{ __('Delete Page') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
