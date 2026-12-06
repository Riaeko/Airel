<div
    x-data="{
        mobileNavOpen: false,
        mobileAiOpen: false,
        handleKeydown(event) {
            if (event.key === 'Escape') {
                this.mobileNavOpen = false;
                this.mobileAiOpen = false;
                return;
            }
            const tag = document.activeElement?.tagName;
            if (event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) && !document.activeElement?.isContentEditable) {
                event.preventDefault();
                this.mobileNavOpen = true;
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
    @click="handleWikiClick($event)"
    class="flex h-screen w-full overflow-hidden bg-[#FFFFFF] text-[#111111]"
>
    {{-- Mobile Backdrop --}}
    <div
        x-show="mobileNavOpen || mobileAiOpen"
        x-cloak
        @click="mobileNavOpen = false; mobileAiOpen = false"
        class="fixed inset-0 z-30 bg-[#111111]/20 lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- LEFT SIDEBAR (260px, #FBFBFA) --}}
    <aside
        aria-label="Workspace navigation"
        :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed inset-y-0 left-0 z-40 flex w-[260px] shrink-0 flex-col border-r border-[#EBEBEA] bg-[#FBFBFA] transition-transform duration-150 lg:static"
    >
        {{-- Brand & Workspace Switcher --}}
        <div class="border-b border-[#EBEBEA] px-4 py-3.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-[#111111] font-mono text-xs font-semibold text-[#FFFFFF]" aria-hidden="true">A</span>
                    <span class="truncate text-sm font-semibold tracking-tight text-[#111111]">Airel</span>
                </div>

                <div class="flex items-center gap-1">
                    <button
                        type="button"
                        wire:click="$toggle('showNewWorkspaceForm')"
                        aria-label="Create new workspace"
                        title="New workspace"
                        class="flex h-7 w-7 items-center justify-center rounded-md text-sm text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111]"
                    >
                        <span aria-hidden="true">+</span>
                    </button>
                    <button
                        type="button"
                        @click="mobileNavOpen = false"
                        aria-label="Close navigation sidebar"
                        class="flex h-7 w-7 items-center justify-center rounded-md text-xs text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111111] lg:hidden"
                    >
                        <span aria-hidden="true">✕</span>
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
                    <label for="new-workspace-name" class="block text-[11px] font-medium text-[#52525B]">New workspace name</label>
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
                        >Cancel</button>
                        <button
                            type="submit"
                            class="rounded bg-[#111111] px-2.5 py-1 text-[11px] font-medium text-[#FFFFFF] hover:bg-[#27272A]"
                        >Create</button>
                    </div>
                </form>
            @endif
        </div>

        {{-- Quick Search (/ shortcut) --}}
        <div class="px-3 pt-3">
            <label for="quick-search-input" class="sr-only">Search pages in workspace</label>
            <div class="relative flex items-center">
                <input
                    id="quick-search-input"
                    x-ref="quickSearch"
                    type="search"
                    wire:model.live.debounce.250ms="search"
                    placeholder="Search notes..."
                    class="w-full rounded-md border border-[#EBEBEA] bg-[#FFFFFF] py-1.5 pl-2.5 pr-8 text-xs text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111]"
                >
                <kbd class="pointer-events-none absolute right-2 rounded border border-[#EBEBEA] bg-[#FBFBFA] px-1 py-0.5 font-mono text-[10px] text-[#71717A]">/</kbd>
            </div>
        </div>

        {{-- View Mode Switcher --}}
        <nav aria-label="Workspace view modes" class="px-3 pt-3">
            <p class="mb-1.5 px-1.5 font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">Views</p>
            <div class="space-y-0.5" role="tablist" aria-label="Workspace view mode">
                @php
                    $modes = [
                        ['id' => 'document', 'label' => 'Document Editor', 'count' => null],
                        ['id' => 'graph', 'label' => 'Knowledge Graph', 'count' => $this->workspaceStats['links']],
                        ['id' => 'database', 'label' => 'Database & Kanban', 'count' => $this->workspaceStats['pages']],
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
                        class="flex w-full items-center justify-between rounded-md px-2.5 py-1.5 text-left text-xs font-medium transition {{ $isActiveMode ? 'bg-[#EBEBEA] text-[#111111]' : 'text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111111]' }}"
                    >
                        <span>{{ $mode['label'] }}</span>
                        @if ($mode['count'] !== null)
                            <span class="font-mono text-[11px] {{ $isActiveMode ? 'text-[#111111]' : 'text-[#71717A]' }}">{{ $mode['count'] }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </nav>

        {{-- Nested Page Tree --}}
        <div class="mt-4 flex flex-1 flex-col overflow-hidden border-t border-[#EBEBEA]">
            <div class="flex items-center justify-between px-4 py-2.5">
                <span class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">
                    Pages ({{ $this->workspaceStats['pages'] }})
                </span>
                <button
                    type="button"
                    wire:click="createPage"
                    class="rounded px-2 py-1 text-[11px] font-medium text-[#111111] transition hover:bg-[#F4F4F5]"
                >
                    + New Page
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-2 pb-4">
                @if ($this->rootPages->isEmpty())
                    <div class="mx-2 rounded-md border border-dashed border-[#EBEBEA] bg-[#FFFFFF] px-3 py-4 text-center">
                        <p class="text-xs font-medium text-[#111111]">
                            {{ trim($search) !== '' ? 'No matching notes' : 'No pages yet' }}
                        </p>
                        <p class="mt-1 text-[11px] text-[#71717A]">
                            {{ trim($search) !== '' ? 'Try a different keyword or clear search.' : 'Create your first page to start linking ideas.' }}
                        </p>
                        @if (trim($search) !== '')
                            <button
                                type="button"
                                wire:click="$set('search', '')"
                                class="mt-2 rounded border border-[#EBEBEA] px-2.5 py-1 text-[11px] font-medium text-[#111111] hover:bg-[#F4F4F5]"
                            >Clear search</button>
                        @else
                            <button
                                type="button"
                                wire:click="createPage"
                                class="mt-2 rounded bg-[#111111] px-2.5 py-1 text-[11px] font-medium text-[#FFFFFF] hover:bg-[#27272A]"
                            >+ New Page</button>
                        @endif
                    </div>
                @else
                    <ul class="space-y-0.5" role="tree" aria-label="Workspace pages">
                        @foreach ($this->rootPages as $treePage)
                            @include('livewire.partials.page-tree-item', [
                                'node' => $treePage,
                                'depth' => 0,
                                'isSearchMode' => trim($search) !== '',
                            ])
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        {{-- Account Footer --}}
        <footer class="flex items-center justify-between border-t border-[#EBEBEA] px-4 py-2.5">
            <div class="min-w-0">
                <p class="truncate text-xs font-medium text-[#111111]">{{ auth()->user()->name }}</p>
                <p class="truncate font-mono text-[10px] text-[#71717A]">{{ auth()->user()->email }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="rounded-md px-2 py-1 text-[11px] font-medium text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111]"
                >
                    Sign out
                </button>
            </form>
        </footer>
    </aside>

    {{-- CENTER CANVAS (#FFFFFF) --}}
    <div class="flex min-w-0 flex-1 flex-col bg-[#FFFFFF]">
        {{-- Top Utility Bar --}}
        <header class="flex h-12 shrink-0 items-center justify-between border-b border-[#EBEBEA] px-4">
            <div class="flex min-w-0 items-center gap-2">
                <button
                    type="button"
                    @click="mobileNavOpen = !mobileNavOpen; mobileAiOpen = false"
                    aria-label="Toggle workspace navigation"
                    class="flex h-8 w-8 items-center justify-center rounded-md border border-[#EBEBEA] text-xs text-[#111111] hover:bg-[#F4F4F5] lg:hidden"
                >
                    <span aria-hidden="true">☰</span>
                </button>

                <div class="flex min-w-0 items-center gap-1.5 text-xs text-[#71717A]">
                    <span class="truncate">{{ $workspace->name }}</span>
                    <span aria-hidden="true">/</span>
                    <span class="truncate font-medium text-[#111111]">
                        @if ($viewMode === 'document')
                            {{ $this->activePage?->title ?? 'No Page Selected' }}
                        @elseif ($viewMode === 'graph')
                            Knowledge Graph
                        @else
                            Database & Kanban
                        @endif
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if ($viewMode === 'document' && $this->activePage)
                    <span class="hidden font-mono text-[11px] text-[#71717A] sm:inline" wire:loading.remove wire:target="pageTitle,pageContent">
                        {{ $saveIndicator }}
                    </span>
                    <span class="hidden font-mono text-[11px] text-[#111111] sm:inline" wire:loading wire:target="pageTitle,pageContent">
                        Saving...
                    </span>

                    <div class="flex items-center rounded-md border border-[#EBEBEA] bg-[#FBFBFA] p-0.5" role="group" aria-label="Editor layout">
                        @foreach (['write' => 'Write', 'split' => 'Split', 'preview' => 'Preview'] as $tabKey => $tabLabel)
                            <button
                                type="button"
                                wire:click="setEditorTab('{{ $tabKey }}')"
                                class="rounded px-2 py-1 text-[11px] font-medium transition {{ $editorTab === $tabKey ? 'bg-[#FFFFFF] text-[#111111] border border-[#EBEBEA]' : 'text-[#52525B] hover:text-[#111111]' }}"
                            >{{ $tabLabel }}</button>
                        @endforeach
                    </div>
                @endif

                <button
                    type="button"
                    @click="mobileAiOpen = !mobileAiOpen; mobileNavOpen = false"
                    aria-label="Toggle Groq AI Vault panel"
                    class="flex h-8 items-center gap-1.5 rounded-md border border-[#EBEBEA] px-2.5 text-xs font-medium text-[#111111] hover:bg-[#F4F4F5] xl:hidden"
                >
                    <span>Vault AI</span>
                </button>
            </div>
        </header>

        {{-- Active Mode Content --}}
        <main class="flex-1 overflow-y-auto">
            @if ($viewMode === 'document')
                @include('livewire.partials.document-view')
            @elseif ($viewMode === 'graph')
                @include('livewire.partials.graph-view')
            @else
                @include('livewire.partials.database-view')
            @endif
        </main>
    </div>

    {{-- RIGHT SIDEBAR (320px, #FBFBFA): Groq AI Vault Intelligence --}}
    <aside
        aria-label="Groq AI Vault Intelligence"
        :class="mobileAiOpen ? 'translate-x-0' : 'translate-x-full xl:translate-x-0'"
        class="fixed inset-y-0 right-0 z-40 flex w-[320px] shrink-0 flex-col border-l border-[#EBEBEA] bg-[#FBFBFA] transition-transform duration-150 xl:static"
    >
        @include('livewire.partials.ai-sidebar')
    </aside>
</div>
