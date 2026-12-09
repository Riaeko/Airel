@php
    $insight = $this->activePage?->aiInsight;
@endphp

<div
    x-data="{
        pendingQuestion: '',
        scrollChatToBottom() {
            this.$nextTick(() => {
                const container = this.$refs.aiScroll;
                if (!container) return;
                const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                container.scrollTo({
                    top: container.scrollHeight,
                    behavior: reduced ? 'auto' : 'smooth',
                });
            });
        },
        handleAskSubmit() {
            const val = (this.$refs.vaultInput?.value || '').trim();
            if (val !== '') {
                this.pendingQuestion = val;
            }
            this.scrollChatToBottom();
        }
    }"
    @vault-chat-updated.window="pendingQuestion = ''; scrollChatToBottom()"
    class="flex h-full flex-col"
>
    {{-- AI Sidebar Header --}}
    <div class="flex items-center justify-between border-b border-[#EBEBEA] px-4 py-3.5">
        <div>
            <h2 class="text-xs font-semibold tracking-tight text-[#111111]">{{ __('Groq Vault Co-Pilot') }}</h2>
            <p class="mt-0.5 font-mono text-[10px] text-[#71717A]">Provider: groq / persistent</p>
        </div>
        <button
            type="button"
            @click="toggleRightSidebar()"
            aria-label="{{ __('Close') }}"
            title="Hide Vault AI sidebar (Ctrl+Shift+\)"
            class="flex h-10 w-10 items-center justify-center rounded-lg text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111] xl:h-7 xl:w-7"
        >
            <svg class="h-4 w-4 xl:hidden" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <path d="M4 4l8 8M12 4l-8 8" stroke-linecap="round" />
            </svg>
            <svg class="hidden h-4 w-4 xl:block" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="M6.5 4.5L10 8l-3.5 3.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>
    </div>

    <div x-ref="aiScroll" class="flex-1 space-y-5 overflow-y-auto px-4 py-4">
        {{-- 1-Click AI Actions --}}
        <div class="space-y-2">
            <button
                type="button"
                wire:click="synthesizeActivePage"
                wire:loading.attr="disabled"
                wire:target="synthesizeActivePage"
                @disabled(! $this->activePage)
                class="flex min-h-[38px] w-full items-center justify-between rounded-lg bg-[#111111] px-3 py-2 text-left text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A] disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="synthesizeActivePage">{{ __('Synthesize & Extract Key Concepts') }}</span>
                <span wire:loading wire:target="synthesizeActivePage">{{ __('Synthesizing note...') }}</span>
            </button>

            <button
                type="button"
                wire:click="suggestMissingLinks"
                wire:loading.attr="disabled"
                wire:target="suggestMissingLinks"
                @disabled(! $this->activePage)
                class="flex min-h-[38px] w-full items-center justify-between rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-2 text-left text-xs font-medium text-[#111111] transition hover:border-[#111111] hover:bg-[#F4F4F5] disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="suggestMissingLinks">{{ __('Auto-Suggest Missing [[Wiki-Links]]') }}</span>
                <span wire:loading wire:target="suggestMissingLinks">{{ __('Scanning vault titles...') }}</span>
            </button>

            <div class="grid grid-cols-2 gap-1.5">
                <button
                    type="button"
                    wire:click="structureActiveNote"
                    wire:loading.attr="disabled"
                    wire:target="structureActiveNote"
                    @disabled(! $this->activePage)
                    class="flex min-h-[36px] items-center justify-center rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1.5 text-[11px] font-medium text-[#111111] transition hover:border-[#111111] hover:bg-[#F4F4F5] disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="structureActiveNote">{{ __('Structure Notes') }}</span>
                    <span wire:loading wire:target="structureActiveNote">{{ __('Rewriting...') }}</span>
                </button>

                <button
                    type="button"
                    wire:click="generateStudyFlashcards"
                    wire:loading.attr="disabled"
                    wire:target="generateStudyFlashcards"
                    @disabled(! $this->activePage)
                    class="flex min-h-[36px] items-center justify-center rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1.5 text-[11px] font-medium text-[#111111] transition hover:border-[#111111] hover:bg-[#F4F4F5] disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="generateStudyFlashcards">{{ __('Flashcards') }}</span>
                    <span wire:loading wire:target="generateStudyFlashcards">{{ __('Building...') }}</span>
                </button>
            </div>
        </div>

        {{-- Status / Fallback Notice --}}
        @if ($aiNotice)
            <div
                role="status"
                class="rounded-md border px-3 py-2 text-[11px] leading-relaxed {{ $aiNoticeIsWarning ? 'border-[#D97706] bg-[#FFFBEB] text-[#92400E]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#52525B]' }}"
            >
                {{ $aiNotice }}
            </div>
        @endif

        {{-- AI Structured Rewrite Preview --}}
        @if ($structuredDraft)
            <section aria-label="{{ __('Structured Draft') }}" class="rounded-lg border border-[#111111] bg-[#FFFFFF] p-3">
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="font-mono text-[10px] font-semibold uppercase tracking-wider text-[#111111]">{{ __('Structured Draft') }}</h3>
                    <button
                        type="button"
                        wire:click="dismissStructuredDraft"
                        class="text-[11px] text-[#71717A] hover:text-[#111111]"
                    >{{ __('Dismiss') }}</button>
                </div>
                <pre class="max-h-48 overflow-y-auto whitespace-pre-wrap rounded border border-[#EBEBEA] bg-[#FBFBFA] p-2.5 font-mono text-[11px] leading-relaxed text-[#111111]">{{ $structuredDraft }}</pre>
                <div class="mt-2.5 flex items-center gap-1.5">
                    <button
                        type="button"
                        wire:click="applyStructuredDraft('replace')"
                        class="flex-1 rounded bg-[#111111] px-2.5 py-1.5 text-[11px] font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                    >{{ __('Replace Note') }}</button>
                    <button
                        type="button"
                        wire:click="applyStructuredDraft('append')"
                        class="rounded border border-[#EBEBEA] px-2.5 py-1.5 text-[11px] font-medium text-[#111111] transition hover:bg-[#F4F4F5]"
                    >{{ __('Append') }}</button>
                </div>
            </section>
        @endif

        {{-- Interactive Study Flashcards --}}
        @if (! empty($flashcards))
            <section aria-label="{{ __('Study Flashcards') }}">
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">
                        {{ __('Study Flashcards') }} ({{ count($flashcards) }})
                    </h3>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="appendFlashcardsToNote"
                            class="font-mono text-[10px] font-medium text-[#111111] underline underline-offset-2 hover:text-[#52525B]"
                        >{{ __('+ Append') }}</button>
                        <button
                            type="button"
                            wire:click="dismissFlashcards"
                            class="text-[11px] text-[#71717A] hover:text-[#111111]"
                        >{{ __('Close') }}</button>
                    </div>
                </div>

                <div class="space-y-2">
                    @foreach ($flashcards as $cardIndex => $card)
                        <div
                            x-data="{ flipped: false }"
                            class="rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] p-3"
                        >
                            <button
                                type="button"
                                @click="flipped = !flipped"
                                :aria-expanded="flipped ? 'true' : 'false'"
                                class="flex w-full items-start justify-between gap-2 text-left"
                            >
                                <span class="text-xs font-medium leading-snug text-[#111111]">
                                    Q{{ $cardIndex + 1 }}: {{ $card['question'] }}
                                </span>
                                <span class="shrink-0 font-mono text-[10px] text-[#71717A]" x-text="flipped ? @js(__('Hide')) : @js(__('Flip'))"></span>
                            </button>
                            <p
                                x-show="flipped"
                                x-cloak
                                class="mt-2 border-t border-[#EBEBEA] pt-2 text-xs leading-relaxed text-[#52525B]"
                            >
                                {{ $card['answer'] }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Cached AI Insight Card --}}
        <section aria-label="{{ __('Synthesis') }}">
            <div class="mb-2 flex items-center justify-between">
                <h3 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Synthesis') }}</h3>
                @if ($insight?->generated_at)
                    <span class="font-mono text-[10px] text-[#71717A]">{{ $insight->generated_at->diffForHumans() }}</span>
                @endif
            </div>

            @if ($insight)
                <div class="rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] p-3.5">
                    <p class="text-xs leading-relaxed text-[#111111]">{{ $insight->summary }}</p>

                    @if (! empty($insight->key_concepts))
                        <div class="mt-3 border-t border-[#EBEBEA] pt-2.5">
                            <p class="mb-1.5 font-mono text-[10px] uppercase tracking-wider text-[#71717A]">{{ __('Key Concepts') }}</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($insight->key_concepts as $concept)
                                    <span class="rounded border border-[#EBEBEA] bg-[#FBFBFA] px-2 py-0.5 font-mono text-[11px] text-[#111111]">
                                        {{ $concept }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @else
                <div class="rounded-lg border border-dashed border-[#EBEBEA] bg-[#FFFFFF] px-3.5 py-4">
                    <p class="text-xs text-[#71717A]">
                        {{ __('Run synthesis on the active note to cache an executive summary and extracted key concepts.') }}
                    </p>
                </div>
            @endif
        </section>

        {{-- Suggested Missing Wiki-Links --}}
        <section aria-label="{{ __('Suggested Links') }}">
            <div class="mb-2 flex items-center justify-between">
                <h3 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Suggested Links') }}</h3>
                <span class="font-mono text-[10px] text-[#71717A]">{{ count($suggestedLinks) }}</span>
            </div>

            @if (empty($suggestedLinks))
                <div class="rounded-lg border border-dashed border-[#EBEBEA] bg-[#FFFFFF] px-3.5 py-4">
                    <p class="text-xs text-[#71717A]">
                        {{ __('Click "Auto-Suggest Missing [[Wiki-Links]]" to discover unlinked notes in this workspace.') }}
                    </p>
                </div>
            @else
                <div class="space-y-2">
                    @foreach ($suggestedLinks as $suggestion)
                        <div class="rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] p-3">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-semibold text-[#111111]">[[{{ $suggestion['title'] }}]]</p>
                                <button
                                    type="button"
                                    wire:click="insertSuggestedLink(@js($suggestion['title']))"
                                    class="shrink-0 rounded border border-[#111111] bg-[#FFFFFF] px-2 py-0.5 font-mono text-[10px] font-medium text-[#111111] transition hover:bg-[#111111] hover:text-[#FFFFFF]"
                                >
                                    {{ __('+ Insert Link') }}
                                </button>
                            </div>
                            <p class="mt-1.5 text-[11px] leading-relaxed text-[#52525B]">
                                {{ $suggestion['reason'] }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Ask Your Vault Mini-Chat (Persisted) --}}
        <section aria-label="{{ __('Ask Your Vault') }}" class="border-t border-[#EBEBEA] pt-4">
            <div class="mb-2 flex items-center justify-between">
                <h3 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Ask Your Vault') }}</h3>
                @if (! empty($chatHistory))
                    <button
                        type="button"
                        wire:click="clearChat"
                        class="text-[11px] text-[#71717A] hover:text-[#111111]"
                    >{{ __('Clear') }}</button>
                @endif
            </div>

            <div class="space-y-2.5">
                @forelse ($chatHistory as $entry)
                    <div class="rounded-lg border px-3 py-2.5 text-xs leading-relaxed {{ $entry['role'] === 'user' ? 'border-[#EBEBEA] bg-[#F4F4F5] text-[#111111]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111]' }}">
                        <p class="mb-1 font-mono text-[10px] uppercase tracking-wider text-[#71717A]">
                            {{ $entry['role'] === 'user' ? __('You') : __('Vault Co-Pilot') }}
                        </p>
                        <div class="space-y-1.5">{!! $entry['html'] !!}</div>
                    </div>
                @empty
                    <p class="text-xs text-[#71717A]">
                        {{ __('Ask any question across your workspace notes. Citations appear as clickable [[Page Title]] pills and chat history persists across reloads.') }}
                    </p>
                @endforelse

                {{-- Optimistic User Bubble Shown Immediately on Enter --}}
                <div
                    x-show="pendingQuestion !== ''"
                    x-cloak
                    class="rounded-lg border border-[#EBEBEA] bg-[#F4F4F5] px-3 py-2.5 text-xs leading-relaxed text-[#111111]"
                >
                    <p class="mb-1 font-mono text-[10px] uppercase tracking-wider text-[#71717A]">{{ __('You') }}</p>
                    <p x-text="pendingQuestion"></p>
                </div>

                <div
                    wire:loading
                    wire:target="askVault"
                    role="status"
                    class="rounded-lg border border-dashed border-[#EBEBEA] bg-[#FFFFFF] px-3 py-2.5 text-xs text-[#52525B]"
                >
                    <p class="mb-1 font-mono text-[10px] uppercase tracking-wider text-[#71717A]">{{ __('Vault Co-Pilot') }}</p>
                    <p>{{ __('Searching vault and drafting answer...') }}</p>
                </div>
            </div>
        </section>
    </div>

    {{-- Sticky Ask Your Vault Input --}}
    <form wire:submit="askVault" @submit="handleAskSubmit()" class="border-t border-[#EBEBEA] bg-[#FBFBFA] p-3">
        <label for="vault-question-input" class="sr-only">{{ __('Ask across all notes...') }}</label>
        <div class="flex items-center gap-1.5">
            <input
                id="vault-question-input"
                x-ref="vaultInput"
                type="text"
                wire:model="vaultQuestion"
                placeholder="{{ __('Ask across all notes...') }}"
                class="min-h-[38px] min-w-0 flex-1 rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1.5 text-xs text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111]"
            >
            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="askVault"
                class="min-h-[38px] shrink-0 rounded-md bg-[#111111] px-3 py-1.5 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A] disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="askVault">{{ __('Ask') }}</span>
                <span wire:loading wire:target="askVault">...</span>
            </button>
        </div>
    </form>
</div>
