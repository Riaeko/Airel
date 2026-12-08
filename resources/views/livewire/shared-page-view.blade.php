@php
    $page = $this->page;
    $isEditableShare = $page instanceof \App\Models\Page && $page->isEditableShare();
    $canEdit = $page instanceof \App\Models\Page && $page->canBeEditedBy(auth()->user());
    $needsSignInToEdit = $isEditableShare && ! auth()->check();
    $sharedPath = '/s/'.$token;
@endphp

<div
    @if ($canEdit) wire:poll.6s="syncExternalChanges" @endif
    class="min-h-screen bg-[#FFFFFF] text-[#111111]"
>
    @if ($isRevoked || ! $page)
        <main class="flex min-h-screen items-center justify-center bg-[#FBFBFA] px-4 py-12">
            <div class="w-full max-w-[400px] rounded-xl border border-[#EBEBEA] bg-[#FFFFFF] p-8 text-center">
                <span class="mx-auto mb-4 flex h-9 w-9 items-center justify-center rounded-md bg-[#111111] font-mono text-sm font-semibold text-[#FFFFFF]" aria-hidden="true">A</span>
                <h1 class="text-base font-semibold text-[#111111]">{{ __('Shared link unavailable') }}</h1>
                <p class="mt-2 text-xs leading-relaxed text-[#71717A]">
                    {{ __('The owner disabled sharing or regenerated the link for this note.') }}
                </p>
                <a
                    href="{{ route('home') }}"
                    class="mt-6 inline-flex min-h-[40px] items-center justify-center rounded-lg bg-[#111111] px-4 py-2 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                >
                    {{ __('Open Airel') }}
                </a>
            </div>
        </main>
    @else
        {{-- Top Bar --}}
        <header class="sticky top-0 z-20 border-b border-[#EBEBEA] bg-[#FBFBFA]/95 backdrop-blur-xs">
            <div class="mx-auto flex h-12 max-w-[1040px] items-center justify-between gap-3 px-4 sm:px-6">
                <div class="flex min-w-0 items-center gap-2.5">
                    <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2 no-underline">
                        <span class="flex h-7 w-7 items-center justify-center rounded-md bg-[#111111] font-mono text-xs font-semibold text-[#FFFFFF]" aria-hidden="true">A</span>
                        <span class="text-sm font-semibold tracking-tight text-[#111111]">Airel</span>
                    </a>
                    <span class="text-xs text-[#D4D4D8]" aria-hidden="true">/</span>
                    <span class="truncate text-xs text-[#71717A]">{{ $page->workspace?->name ?? __('Shared') }}</span>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    @if ($canEdit)
                        <span class="hidden font-mono text-[11px] text-[#71717A] sm:inline" wire:loading.remove wire:target="pageTitle,pageContent">
                            {{ $saveIndicator }}
                        </span>
                        <span class="hidden font-mono text-[11px] text-[#111111] sm:inline" wire:loading wire:target="pageTitle,pageContent">
                            {{ __('Saving...') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-0.5 font-mono text-[10px] font-medium text-[#111111]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#10B981]" aria-hidden="true"></span>
                            <span class="hidden sm:inline">{{ __('Collaborating') }}</span>
                        </span>
                        <div class="flex shrink-0 items-center rounded-md border border-[#EBEBEA] bg-[#FFFFFF] p-0.5" role="group" aria-label="Editor layout">
                            @foreach (['write' => __('Write'), 'split' => __('Split'), 'preview' => __('Preview')] as $tabKey => $tabLabel)
                                <button
                                    type="button"
                                    wire:click="setEditorTab('{{ $tabKey }}')"
                                    class="whitespace-nowrap rounded px-2 py-0.5 text-[11px] font-medium transition {{ $tabKey === 'split' ? 'hidden lg:inline-flex' : 'inline-flex' }} {{ $editorTab === $tabKey ? 'bg-[#111111] text-[#FFFFFF]' : 'text-[#52525B] hover:text-[#111111]' }}"
                                >{{ $tabLabel }}</button>
                            @endforeach
                        </div>
                    @elseif ($needsSignInToEdit)
                        <a
                            href="{{ route('login', ['next' => $sharedPath]) }}"
                            class="inline-flex whitespace-nowrap items-center rounded-md bg-[#111111] px-2.5 py-1 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                        >
                            {{ __('Sign in to Edit') }}
                        </a>
                    @else
                        <span class="whitespace-nowrap rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-0.5 font-mono text-[10px] font-medium text-[#52525B]">
                            {{ __('View Only') }}
                        </span>
                    @endif

                    @auth
                        <a
                            href="{{ route('workspace') }}"
                            class="hidden rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1 text-xs font-medium text-[#111111] transition hover:bg-[#F4F4F5] sm:inline-flex"
                        >
                            {{ __('Workspace') }}
                        </a>
                    @elseif (! $needsSignInToEdit)
                        <a
                            href="{{ route('login', ['next' => $sharedPath]) }}"
                            class="hidden rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1 text-xs font-medium text-[#111111] transition hover:bg-[#F4F4F5] sm:inline-flex"
                        >
                            {{ __('Sign in') }}
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        {{-- Document Surface --}}
        <main class="mx-auto px-4 py-8 sm:px-6 {{ $canEdit ? 'max-w-[1040px]' : 'max-w-[760px]' }}">
            {{-- Sign-in Prompt Banner for Collaborative Editable Links --}}
            @if ($needsSignInToEdit)
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] px-4 py-3">
                    <div>
                        <p class="text-xs font-semibold text-[#111111]">{{ __('Collaborative editing enabled') }}</p>
                        <p class="mt-0.5 text-xs text-[#52525B]">
                            {{ __('Sign in or create a free account to edit this note live with attribution.') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a
                            href="{{ route('login', ['next' => $sharedPath]) }}"
                            class="rounded-md bg-[#111111] px-3 py-1.5 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                        >
                            {{ __('Sign in to Edit') }}
                        </a>
                        <a
                            href="{{ route('register', ['next' => $sharedPath]) }}"
                            class="rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1.5 text-xs font-medium text-[#111111] transition hover:border-[#111111]"
                        >
                            {{ __('Create account') }}
                        </a>
                    </div>
                </div>
            @endif

            <article>
                @if ($page->parent?->isShared())
                    <div class="mb-4">
                        <a
                            href="{{ route('pages.shared', $page->parent->share_token) }}"
                            class="inline-flex items-center gap-1.5 rounded-md border border-[#EBEBEA] bg-[#FBFBFA] px-2.5 py-1 text-xs font-medium text-[#52525B] transition hover:border-[#111111] hover:text-[#111111]"
                        >
                            <span aria-hidden="true">←</span>
                            <span>{{ __('Back to :title', ['title' => $page->parent->title]) }}</span>
                        </a>
                    </div>
                @endif

                {{-- Header & Metadata --}}
                <div class="flex items-start gap-3">
                    <span class="pt-1 text-3xl" aria-hidden="true">{{ $page->icon ?: '📄' }}</span>
                    <div class="min-w-0 flex-1">
                        @if ($canEdit)
                            <label for="shared-page-title" class="sr-only">Note title</label>
                            <input
                                id="shared-page-title"
                                type="text"
                                wire:model.live.debounce.600ms="pageTitle"
                                placeholder="Untitled Note"
                                class="w-full border-0 bg-transparent p-0 text-3xl font-semibold tracking-tight text-[#111111] placeholder:text-[#71717A] focus:outline-none focus-visible:rounded focus-visible:ring-2 focus-visible:ring-[#111111]"
                            >
                        @else
                            <h1 class="text-3xl font-semibold tracking-tight text-[#111111]">{{ $page->title }}</h1>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center gap-2 font-mono text-[11px] text-[#71717A]">
                            <span class="rounded border border-[#EBEBEA] bg-[#FBFBFA] px-2 py-0.5 text-[#111111]">{{ $statusLabel }}</span>
                            <span class="rounded border border-[#EBEBEA] bg-[#FBFBFA] px-2 py-0.5 text-[#52525B]">{{ $page->category ?: 'General' }}</span>
                            @foreach ($page->tags as $tag)
                                <span class="rounded bg-[#F4F4F5] px-2 py-0.5 text-[#52525B]">{{ $tag->name }}</span>
                            @endforeach
                            @if ($page->lastEditedBy)
                                <span>{{ __('Edited by :name', ['name' => $page->lastEditedBy->name]) }}</span>
                            @endif
                            @if ($page->last_edited_at)
                                <span>{{ $page->last_edited_at->diffForHumans() }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <hr class="my-6 border-[#EBEBEA]">

                {{-- Body: Authenticated Collaborative Mode OR Read-Only Mode --}}
                @if ($canEdit)
                    <div class="grid gap-6 {{ $editorTab === 'split' ? 'grid-cols-1 lg:grid-cols-2' : 'grid-cols-1' }}">
                        @if ($editorTab !== 'preview')
                            <div class="flex flex-col">
                                <label for="shared-markdown-editor" class="mb-2 font-mono text-[11px] font-medium uppercase tracking-wider text-[#71717A]">
                                    {{ __('Collaborative Markdown Editor') }}
                                </label>
                                <textarea
                                    id="shared-markdown-editor"
                                    wire:model.live.debounce.600ms="pageContent"
                                    rows="18"
                                    placeholder="{{ __('This note is empty. Start typing in the editor to add content.') }}"
                                    class="min-h-[440px] w-full resize-y rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-4 font-mono text-[13px] leading-relaxed text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111] focus:bg-[#FFFFFF]"
                                ></textarea>
                            </div>
                        @endif

                        @if ($editorTab !== 'write')
                            <div class="flex flex-col">
                                <span class="mb-2 font-mono text-[11px] font-medium uppercase tracking-wider text-[#71717A]">
                                    {{ __('Live Preview') }}
                                </span>
                                <div
                                    @change="const cb = $event.target.closest('[data-task-index]'); if (cb) { $wire.toggleTaskCheckbox(Number(cb.dataset.taskIndex)); }"
                                    class="airel-prose min-h-[440px] rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] p-5 text-sm leading-7 text-[#111111]"
                                >
                                    @if (trim($pageContent) === '')
                                        <p class="text-sm text-[#71717A]">{{ __('This note is empty. Start typing in the editor to add content.') }}</p>
                                    @else
                                        {!! $this->renderedHtml !!}
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="airel-prose text-[15px] leading-7 text-[#111111]">
                        @if (trim($pageContent) === '')
                            <p class="text-sm text-[#71717A]">{{ __('This note currently has no content.') }}</p>
                        @else
                            {!! $this->renderedHtml !!}
                        @endif
                    </div>
                @endif

                @if ($page->children->isNotEmpty())
                    <section aria-label="{{ __('Sub-Pages') }}" class="mt-10 border-t border-[#EBEBEA] pt-6">
                        <h2 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">
                            {{ __('Sub-Pages') }} ({{ $page->children->count() }})
                        </h2>
                        <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            @foreach ($page->children as $child)
                                <a
                                    href="{{ route('pages.shared', $child->share_token) }}"
                                    class="flex items-center justify-between gap-2 rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] px-3.5 py-2.5 text-xs font-medium text-[#111111] transition hover:border-[#111111] hover:bg-[#FFFFFF]"
                                >
                                    <span class="flex min-w-0 items-center gap-2">
                                        <span aria-hidden="true">{{ $child->icon ?: '📄' }}</span>
                                        <span class="truncate">{{ $child->title }}</span>
                                    </span>
                                    <span class="shrink-0 font-mono text-[10px] text-[#71717A]" aria-hidden="true">→</span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </article>
        </main>
    @endif
</div>
