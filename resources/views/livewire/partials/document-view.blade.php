@if (! $this->activePage)
    <div class="flex h-full flex-col items-center justify-center px-6 py-20 text-center">
        <h1 class="text-lg font-semibold text-[#111111]">{{ __('No note selected') }}</h1>
        <p class="mt-1.5 max-w-sm text-sm text-[#71717A]">
            {{ __('Pick a page from the sidebar or start a new document to link concepts with double brackets.') }}
        </p>
        <button
            type="button"
            wire:click="createPage"
            class="mt-5 min-h-[44px] rounded-lg bg-[#111111] px-4 py-2 text-sm font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
        >
            {{ __('+ Create First Page') }}
        </button>
    </div>
@else
    @php
        $page = $this->activePage;
        $outgoingCount = $page->outgoingLinks->count();
        $incomingCount = $page->incomingLinks->count();
        $attachedTagIds = $page->tags->pluck('id')->all();
    @endphp

    <article wire:key="active-page-{{ $page->id }}" class="airel-doc-container mx-auto px-4 py-6 sm:px-6 sm:py-8 lg:px-10">
        {{-- Page Icon + Editable Large Title --}}
        <div class="flex flex-col gap-3 md:flex-row md:flex-wrap md:items-start">
            <div class="flex min-w-0 flex-1 items-start gap-2.5">
                <div class="relative pt-0.5 sm:pt-1">
                    <label for="page-icon-select" class="sr-only">Page icon</label>
                    <select
                        id="page-icon-select"
                        wire:model.live="pageIcon"
                        class="h-10 w-12 rounded-md border border-transparent bg-transparent text-center text-2xl transition hover:border-[#EBEBEA] hover:bg-[#F4F4F5] focus:border-[#111111]"
                    >
                        @foreach ($availableIcons as $iconChoice)
                            <option value="{{ $iconChoice }}">{{ $iconChoice }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0 flex-1">
                    <label for="page-title-input" class="sr-only">Page title</label>
                    <input
                        id="page-title-input"
                        type="text"
                        wire:model.live.debounce.400ms="pageTitle"
                        placeholder="Untitled Note"
                        class="w-full border-0 bg-transparent p-0 text-2xl font-semibold tracking-tight text-[#111111] placeholder:text-[#71717A] focus:outline-none focus-visible:rounded focus-visible:ring-2 focus-visible:ring-[#111111] sm:text-3xl"
                    >
                </div>
            </div>

            {{-- Mobile Compact Action Row: Share + More (...) Menu --}}
            <div x-data="{ actionsOpen: false }" @keydown.escape.window="actionsOpen = false" class="relative flex items-center justify-between gap-2 md:hidden">
                <button
                    type="button"
                    wire:click="openShareModal"
                    class="inline-flex min-h-[42px] flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border px-3 text-xs font-medium transition {{ $page->isShared() ? 'border-[#111111] bg-[#111111] text-[#FFFFFF]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] active:bg-[#F4F4F5]' }}"
                >
                    @if ($page->isShared())
                        <span class="h-1.5 w-1.5 rounded-full bg-[#10B981]" aria-hidden="true"></span>
                        <span>{{ __('Shared') }}</span>
                    @else
                        <span>{{ __('Share') }}</span>
                    @endif
                </button>

                <button
                    type="button"
                    wire:click="createPage({{ $page->id }})"
                    class="inline-flex min-h-[42px] items-center justify-center whitespace-nowrap rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3 text-xs font-medium text-[#111111] transition active:bg-[#F4F4F5]"
                >
                    {{ __('+ Sub-Page') }}
                </button>

                <button
                    type="button"
                    @click="actionsOpen = !actionsOpen"
                    :aria-expanded="actionsOpen ? 'true' : 'false'"
                    aria-label="{{ __('More actions') }}"
                    class="flex h-[42px] w-[42px] shrink-0 items-center justify-center rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] transition active:bg-[#F4F4F5]"
                >
                    <svg class="h-4 w-4" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                        <circle cx="3.5" cy="8" r="1.25" />
                        <circle cx="8" cy="8" r="1.25" />
                        <circle cx="12.5" cy="8" r="1.25" />
                    </svg>
                </button>

                <div
                    x-show="actionsOpen"
                    x-cloak
                    @click.outside="actionsOpen = false"
                    class="absolute right-0 top-12 z-30 w-56 rounded-xl border border-[#EBEBEA] bg-[#FFFFFF] p-1.5 shadow-lg"
                >
                    <button
                        type="button"
                        wire:click="togglePin({{ $page->id }})"
                        @click="actionsOpen = false"
                        class="flex min-h-[42px] w-full items-center justify-between rounded-lg px-3 text-left text-xs font-medium text-[#111111] transition hover:bg-[#F4F4F5]"
                    >
                        <span>{{ $page->is_pinned ? __('Pinned') : __('Pin') }}</span>
                        <span class="font-mono text-[10px] text-[#71717A]">{{ $page->is_pinned ? 'ON' : 'OFF' }}</span>
                    </button>
                    <label class="flex min-h-[42px] w-full cursor-pointer items-center rounded-lg px-3 text-xs font-medium text-[#111111] transition hover:bg-[#F4F4F5]">
                        <span>{{ __('Import Sub .md') }}</span>
                        <input
                            type="file"
                            wire:model="subPageImportFiles"
                            accept=".md,.markdown,.txt"
                            multiple
                            @change="actionsOpen = false"
                            class="sr-only"
                        >
                    </label>
                    <a
                        href="{{ route('page.export', [$workspace, $page]) }}"
                        @click="actionsOpen = false"
                        class="flex min-h-[42px] w-full items-center rounded-lg px-3 text-xs font-medium text-[#111111] transition hover:bg-[#F4F4F5]"
                    >
                        {{ __('Export .md') }}
                    </a>
                    <div class="my-1 border-t border-[#EBEBEA]"></div>
                    <button
                        type="button"
                        wire:click="requestDeletePage({{ $page->id }})"
                        @click="actionsOpen = false"
                        class="flex min-h-[42px] w-full items-center rounded-lg px-3 text-left text-xs font-medium text-[#B91C1C] transition hover:bg-[#FEE2E2]"
                    >
                        {{ __('Delete') }}
                    </button>
                </div>
            </div>

            {{-- Desktop Inline Action Bar --}}
            <div class="hidden items-center gap-1.5 pt-1 md:flex md:shrink-0 md:flex-wrap">
                <button
                    type="button"
                    wire:click="openShareModal"
                    class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg border px-2.5 py-1.5 text-xs font-medium transition {{ $page->isShared() ? 'border-[#111111] bg-[#111111] text-[#FFFFFF] hover:bg-[#27272A]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] hover:bg-[#F4F4F5]' }}"
                >
                    @if ($page->isShared())
                        <span class="h-1.5 w-1.5 rounded-full bg-[#10B981]" aria-hidden="true"></span>
                        <span>{{ __('Shared') }}</span>
                    @else
                        <span>{{ __('Share') }}</span>
                    @endif
                </button>
                <button
                    type="button"
                    x-data="{ pinned: @js((bool) $page->is_pinned) }"
                    @click="pinned = !pinned"
                    wire:click="togglePin({{ $page->id }})"
                    :aria-pressed="pinned ? 'true' : 'false'"
                    :class="pinned ? 'border-[#111111] bg-[#F4F4F5] text-[#111111]' : 'border-[#EBEBEA] text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111111]'"
                    class="shrink-0 whitespace-nowrap rounded-lg border px-2.5 py-1.5 text-xs font-medium transition"
                    x-text="pinned ? @js(__('Pinned')) : @js(__('Pin'))"
                >
                    {{ $page->is_pinned ? __('Pinned') : __('Pin') }}
                </button>
                <button
                    type="button"
                    wire:click="createPage({{ $page->id }})"
                    class="shrink-0 whitespace-nowrap rounded-lg border border-[#EBEBEA] px-2.5 py-1.5 text-xs font-medium text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111]"
                >
                    {{ __('+ Sub-Page') }}
                </button>
                <label class="inline-flex shrink-0 cursor-pointer items-center whitespace-nowrap rounded-lg border border-[#EBEBEA] px-2.5 py-1.5 text-xs font-medium text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111]">
                    <span wire:loading.remove wire:target="subPageImportFiles">{{ __('Import Sub .md') }}</span>
                    <span wire:loading wire:target="subPageImportFiles">{{ __('Importing...') }}</span>
                    <input
                        type="file"
                        wire:model="subPageImportFiles"
                        accept=".md,.markdown,.txt"
                        multiple
                        class="sr-only"
                    >
                </label>
                <a
                    href="{{ route('page.export', [$workspace, $page]) }}"
                    class="shrink-0 whitespace-nowrap rounded-lg border border-[#EBEBEA] px-2.5 py-1.5 text-xs font-medium text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111]"
                >
                    {{ __('Export .md') }}
                </a>
                <button
                    type="button"
                    wire:click="requestDeletePage({{ $page->id }})"
                    aria-label="{{ __('Delete') }} {{ $page->title }}"
                    class="shrink-0 whitespace-nowrap rounded-lg border border-[#EBEBEA] px-2.5 py-1.5 text-xs font-medium text-[#71717A] transition hover:border-[#B91C1C] hover:text-[#B91C1C]"
                >
                    {{ __('Delete') }}
                </button>
            </div>
        </div>

        {{-- Inline Property Bar (Collapsible on Mobile, Always Open on Desktop) --}}
        <section
            x-data="{ mobilePropsOpen: false }"
            aria-label="Page properties"
            class="mt-5 rounded-xl border border-[#EBEBEA] bg-[#FBFBFA] px-3.5 py-2.5 sm:mt-6 sm:px-4 sm:py-3"
        >
            <button
                type="button"
                @click="mobilePropsOpen = !mobilePropsOpen"
                :aria-expanded="mobilePropsOpen ? 'true' : 'false'"
                class="flex min-h-[36px] w-full items-center justify-between gap-2 text-left text-xs md:hidden"
            >
                <span class="flex min-w-0 flex-wrap items-center gap-1.5">
                    <span class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-0.5 font-medium text-[#111111]">
                        {{ $page->status?->label() ?? ucfirst((string) $page->status) }}
                    </span>
                    <span class="truncate text-[#52525B]">{{ $pageCategory }}</span>
                    <span class="font-mono text-[10px] text-[#71717A]">· {{ $outgoingCount + $incomingCount }} {{ __('Links') }}</span>
                </span>
                <span class="shrink-0 font-mono text-[11px] font-medium text-[#52525B]" x-text="mobilePropsOpen ? @js(__('Hide')) : @js(__('Details'))"></span>
            </button>

            <dl :class="mobilePropsOpen ? 'mt-3 border-t border-[#EBEBEA] pt-3 grid' : 'hidden md:grid'" class="grid-cols-1 gap-x-6 gap-y-2.5 text-xs sm:grid-cols-2">
                <div class="flex items-center gap-3">
                    <dt class="w-24 shrink-0 text-[#71717A]">{{ __('Status') }}</dt>
                    <dd class="flex-1">
                        <label for="page-status-select" class="sr-only">{{ __('Status') }}</label>
                        <select
                            id="page-status-select"
                            wire:model.live="pageStatus"
                            class="w-full max-w-[180px] rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-xs font-medium text-[#111111] transition hover:border-[#D4D4D8] focus:border-[#111111]"
                        >
                            @foreach ($statuses as $statusCase)
                                <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                            @endforeach
                        </select>
                    </dd>
                </div>

                <div class="flex items-center gap-3">
                    <dt class="w-24 shrink-0 text-[#71717A]">{{ __('Category') }}</dt>
                    <dd class="flex-1">
                        <label for="page-category-select" class="sr-only">{{ __('Category') }}</label>
                        <select
                            id="page-category-select"
                            wire:model.live="pageCategory"
                            class="w-full max-w-[180px] rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-xs font-medium text-[#111111] transition hover:border-[#D4D4D8] focus:border-[#111111]"
                        >
                            @foreach (array_unique(array_merge($availableCategories, [$pageCategory])) as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </dd>
                </div>

                <div class="flex items-center gap-3">
                    <dt class="w-24 shrink-0 text-[#71717A]">{{ __('Connections') }}</dt>
                    <dd class="flex flex-wrap items-center gap-2 font-mono text-[11px]">
                        <span class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-0.5 text-[#111111]">
                            {{ __('Outgoing') }}: {{ $outgoingCount }}
                        </span>
                        <span class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-0.5 text-[#111111]">
                            {{ __('Backlinks') }}: {{ $incomingCount }}
                        </span>
                        @if ($outgoingCount + $incomingCount === 0)
                            <span class="rounded border border-dashed border-[#B45309] bg-[#FFFBEB] px-2 py-0.5 text-[#92400E]">
                                {{ __('Orphan note') }}
                            </span>
                        @endif
                    </dd>
                </div>

                <div class="flex items-center gap-3">
                    <dt class="w-24 shrink-0 text-[#71717A]">{{ __('Parent') }}</dt>
                    <dd class="flex-1">
                        <label for="page-parent-select" class="sr-only">{{ __('Parent') }}</label>
                        <select
                            id="page-parent-select"
                            wire:model.live="pageParentId"
                            class="w-full max-w-[220px] rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-xs font-medium text-[#111111] transition hover:border-[#D4D4D8] focus:border-[#111111]"
                        >
                            <option value="">{{ __('Top level') }}</option>
                            @foreach ($this->availableParentPages as $parentOpt)
                                <option value="{{ $parentOpt['id'] }}">{{ $parentOpt['icon'] }} {{ $parentOpt['title'] }}</option>
                            @endforeach
                        </select>
                    </dd>
                </div>

                <div class="flex items-center gap-3">
                    <dt class="w-24 shrink-0 text-[#71717A]">{{ __('Updated') }}</dt>
                    <dd class="font-mono text-[11px] text-[#52525B]">
                        {{ $page->last_edited_at ? $page->last_edited_at->diffForHumans() : __('Just now') }}
                        @if ($page->lastEditedBy)
                            <span>· {{ $page->lastEditedBy->name }}</span>
                        @endif
                    </dd>
                </div>

                <div class="flex items-start gap-3 border-t border-[#EBEBEA] pt-1 sm:col-span-2">
                    <dt class="w-24 shrink-0 pt-1 text-[#71717A]">{{ __('Tags') }}</dt>
                    <dd class="flex flex-1 flex-wrap items-center gap-1.5">
                        @foreach ($this->workspaceTags as $tag)
                            @php $isAttached = in_array($tag->id, $attachedTagIds, true); @endphp
                            <button
                                type="button"
                                wire:key="page-tag-pill-{{ $page->id }}-{{ $tag->id }}"
                                x-data="{ active: @js($isAttached) }"
                                @click="active = !active"
                                wire:click="togglePageTag({{ $tag->id }})"
                                :aria-pressed="active ? 'true' : 'false'"
                                :class="active ? 'border-[#111111] bg-[#111111] text-[#FFFFFF]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#52525B] hover:border-[#D4D4D8] hover:text-[#111111]'"
                                class="inline-flex items-center gap-1.5 rounded border px-2 py-0.5 text-[11px] font-medium transition"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :style="active ? 'background-color: #FFFFFF' : 'background-color: {{ $tag->color }}'" aria-hidden="true"></span>
                                <span>{{ $tag->name }}</span>
                            </button>
                        @endforeach

                        <form wire:submit="createAndAttachTag" class="inline-flex items-center gap-1">
                            <label for="new-tag-input" class="sr-only">{{ __('+ Add tag') }}</label>
                            <input
                                id="new-tag-input"
                                type="text"
                                wire:model="newTagName"
                                placeholder="{{ __('+ Add tag') }}"
                                class="w-28 rounded border border-dashed border-[#D4D4D8] bg-[#FFFFFF] px-2 py-0.5 text-[11px] text-[#111111] placeholder:text-[#71717A] focus:border-[#111111]"
                            >
                        </form>
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Markdown Editor with Toolbar + [[ Autocomplete & Interactive Live Preview --}}
        <section aria-label="Document editor" class="mt-6">
            <div class="grid gap-6 {{ $editorTab === 'split' ? 'grid-cols-1 lg:grid-cols-2' : 'grid-cols-1' }}">
                @if ($editorTab !== 'preview')
                    <div
                        x-data="airelMarkdownEditor(@js($this->workspacePageDirectory))"
                        @page-directory-updated.window="syncPages($event.detail.pages)"
                        class="relative flex flex-col"
                    >
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <label for="markdown-editor" class="font-mono text-[11px] font-medium uppercase tracking-wider text-[#71717A]">
                                {{ __('Markdown Source') }}
                            </label>
                            <div class="flex items-center gap-1 overflow-x-auto" role="toolbar" aria-label="Markdown formatting">
                                <button
                                    type="button"
                                    @click="insertLinePrefix('## ')"
                                    title="H2"
                                    class="shrink-0 whitespace-nowrap rounded border border-[#EBEBEA] bg-[#FFFFFF] px-1.5 py-0.5 font-mono text-[10px] font-medium text-[#52525B] transition hover:border-[#111111] hover:text-[#111111]"
                                >H2</button>
                                <button
                                    type="button"
                                    @click="wrapSelection('**', '**', 'bold text')"
                                    title="Bold"
                                    class="shrink-0 whitespace-nowrap rounded border border-[#EBEBEA] bg-[#FFFFFF] px-1.5 py-0.5 font-mono text-[10px] font-semibold text-[#52525B] transition hover:border-[#111111] hover:text-[#111111]"
                                >B</button>
                                <button
                                    type="button"
                                    @click="wrapSelection('`', '`', 'code')"
                                    title="Code"
                                    class="shrink-0 whitespace-nowrap rounded border border-[#EBEBEA] bg-[#FFFFFF] px-1.5 py-0.5 font-mono text-[10px] text-[#52525B] transition hover:border-[#111111] hover:text-[#111111]"
                                >&lt;/&gt;</button>
                                <button
                                    type="button"
                                    @click="insertLinePrefix('- [ ] ')"
                                    title="{{ __('Task') }}"
                                    class="shrink-0 whitespace-nowrap rounded border border-[#EBEBEA] bg-[#FFFFFF] px-1.5 py-0.5 font-mono text-[10px] text-[#52525B] transition hover:border-[#111111] hover:text-[#111111]"
                                >{{ __('Task') }}</button>
                                <button
                                    type="button"
                                    @click="triggerWikiLink()"
                                    title="{{ __('Insert [[Wiki-Link]]') }}"
                                    class="shrink-0 whitespace-nowrap rounded border border-[#EBEBEA] bg-[#FFFFFF] px-1.5 py-0.5 font-mono text-[10px] text-[#111111] transition hover:border-[#111111] hover:bg-[#F4F4F5]"
                                >{{ __('[[Link]]') }}</button>
                            </div>
                        </div>

                        <textarea
                            id="markdown-editor"
                            x-ref="editor"
                            wire:model.live.debounce.600ms="pageContent"
                            @input="checkAutocomplete()"
                            @keyup="checkAutocomplete()"
                            @click="checkAutocomplete()"
                            @keydown="onEditorKeydown($event)"
                            rows="18"
                            placeholder="{{ __('Write Markdown notes here. Type [[ to autocomplete links to any page...') }}"
                            class="min-h-[420px] w-full resize-y rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-4 font-mono text-[13px] leading-relaxed text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111] focus:bg-[#FFFFFF]"
                        ></textarea>

                        {{-- Live [[Wiki-Link]] Autocomplete Popup --}}
                        <div
                            x-show="acOpen"
                            x-cloak
                            @click.outside="acOpen = false"
                            role="listbox"
                            aria-label="{{ __('Insert [[Wiki-Link]]') }}"
                            class="mt-1.5 overflow-hidden rounded-lg border border-[#EBEBEA] bg-[#FFFFFF]"
                        >
                            <div class="flex items-center justify-between border-b border-[#EBEBEA] bg-[#FBFBFA] px-3 py-1.5 font-mono text-[10px] text-[#71717A]">
                                <span>{{ __('Insert [[Wiki-Link]]') }}</span>
                                <span>↑↓ · Enter · Esc</span>
                            </div>

                            <template x-if="acMatches.length === 0">
                                <p class="px-3 py-2.5 text-xs text-[#71717A]">
                                    No existing note matches "<span class="font-medium text-[#111111]" x-text="acQuery"></span>". Close brackets ]] to create a new link pill.
                                </p>
                            </template>

                            <ul class="max-h-48 overflow-y-auto p-1">
                                <template x-for="(match, idx) in acMatches" :key="match.id">
                                    <li>
                                        <button
                                            type="button"
                                            @mousedown.prevent="pickAutocomplete(match.title)"
                                            @mouseenter="acIndex = idx"
                                            :class="acIndex === idx ? 'bg-[#F4F4F5] text-[#111111]' : 'text-[#52525B] hover:bg-[#FBFBFA]'"
                                            class="flex w-full items-center justify-between gap-2 rounded-md px-2.5 py-1.5 text-left text-xs transition"
                                        >
                                            <span class="flex min-w-0 items-center gap-1.5">
                                                <span aria-hidden="true" x-text="match.icon"></span>
                                                <span class="truncate font-medium text-[#111111]" x-text="match.title"></span>
                                            </span>
                                            <span class="shrink-0 font-mono text-[10px] text-[#71717A]" x-text="match.category"></span>
                                        </button>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                @endif

                @if ($editorTab !== 'write')
                    <div class="flex flex-col">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="font-mono text-[11px] font-medium uppercase tracking-wider text-[#71717A]">
                                {{ __('Live Preview') }}
                            </span>
                            <span class="font-mono text-[11px] text-[#71717A]">{{ __('Click pills or checkboxes') }}</span>
                        </div>
                        <div
                            @change="const cb = $event.target.closest('[data-task-index]'); if (cb) { $wire.toggleTaskCheckbox(Number(cb.dataset.taskIndex)); }"
                            class="airel-prose min-h-[420px] rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] p-5 text-sm leading-7 text-[#111111]"
                        >
                            @if (trim($pageContent) === '')
                                <p class="text-sm text-[#71717A]">{{ __('Start writing in the Markdown editor to preview formatted text, checklists, and interactive wiki-links.') }}</p>
                            @else
                                {!! $this->renderedPreviewHtml !!}
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- Obsidian Incoming Backlinks Grid --}}
        <section aria-label="{{ __('Incoming Backlinks') }}" class="mt-10 border-t border-[#EBEBEA] pt-6">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-[#111111]">{{ __('Incoming Backlinks') }}</h2>
                    <p class="mt-0.5 text-xs text-[#71717A]">{{ __('Notes across :workspace citing this page.', ['workspace' => $workspace->name]) }}</p>
                </div>
                <span class="rounded border border-[#EBEBEA] bg-[#FBFBFA] px-2 py-0.5 font-mono text-xs text-[#111111]">
                    {{ $incomingCount }}
                </span>
            </div>

            @if ($page->incomingLinks->isEmpty())
                <div class="rounded-lg border border-dashed border-[#EBEBEA] bg-[#FBFBFA] px-4 py-6 text-center">
                    <p class="text-xs font-medium text-[#111111]">{{ __('No incoming backlinks yet') }}</p>
                    <p class="mt-1 text-xs text-[#71717A]">
                        {{ __('Mention [[title]] in another note, or use Auto-Suggest Links in the Vault AI sidebar.') }}
                    </p>
                </div>
            @else
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach ($page->incomingLinks as $backlink)
                        @if ($backlink->sourcePage)
                            <button
                                type="button"
                                wire:click="selectPage({{ $backlink->sourcePage->id }})"
                                class="flex flex-col rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-4 text-left transition hover:border-[#111111] hover:bg-[#FFFFFF]"
                            >
                                <div class="flex w-full items-center justify-between gap-2">
                                    <span class="flex min-w-0 items-center gap-1.5 text-xs font-semibold text-[#111111]">
                                        <span aria-hidden="true">{{ $backlink->sourcePage->icon }}</span>
                                        <span class="truncate">{{ $backlink->sourcePage->title }}</span>
                                    </span>
                                    <span class="shrink-0 font-mono text-[10px] text-[#71717A]">{{ $backlink->sourcePage->category }}</span>
                                </div>
                                @if ($backlink->context_snippet)
                                    <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-[#52525B]">
                                        "{{ $backlink->context_snippet }}"
                                    </p>
                                @endif
                            </button>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    </article>
@endif
