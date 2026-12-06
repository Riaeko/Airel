@php
    $insight = $this->activePage?->aiInsight;
@endphp

<div
    x-data="{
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
        }
    }"
    @vault-chat-updated.window="scrollChatToBottom()"
    class="flex h-full flex-col"
>
    {{-- AI Sidebar Header --}}
    <div class="flex items-center justify-between border-b border-[#EBEBEA] px-4 py-3.5">
        <div>
            <h2 class="text-xs font-semibold tracking-tight text-[#111111]">Groq Vault Co-Pilot</h2>
            <p class="mt-0.5 font-mono text-[10px] text-[#71717A]">Provider: groq / structured</p>
        </div>
        <button
            type="button"
            @click="mobileAiOpen = false"
            aria-label="Close Vault AI sidebar"
            class="flex h-7 w-7 items-center justify-center rounded-md text-xs text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111111] xl:hidden"
        >
            <span aria-hidden="true">✕</span>
        </button>
    </div>

    <div x-ref="aiScroll" class="flex-1 space-y-5 overflow-y-auto px-4 py-4">
        {{-- 1-Click Actions --}}
        <div class="space-y-2">
            <button
                type="button"
                wire:click="synthesizeActivePage"
                wire:loading.attr="disabled"
                wire:target="synthesizeActivePage"
                @disabled(! $this->activePage)
                class="flex min-h-[40px] w-full items-center justify-between rounded-lg bg-[#111111] px-3 py-2 text-left text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A] disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="synthesizeActivePage">Synthesize & Extract Key Concepts</span>
                <span wire:loading wire:target="synthesizeActivePage">Synthesizing note...</span>
            </button>

            <button
                type="button"
                wire:click="suggestMissingLinks"
                wire:loading.attr="disabled"
                wire:target="suggestMissingLinks"
                @disabled(! $this->activePage)
                class="flex min-h-[40px] w-full items-center justify-between rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-2 text-left text-xs font-medium text-[#111111] transition hover:border-[#111111] hover:bg-[#F4F4F5] disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="suggestMissingLinks">Auto-Suggest Missing [[Wiki-Links]]</span>
                <span wire:loading wire:target="suggestMissingLinks">Scanning vault titles...</span>
            </button>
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

        {{-- Cached AI Insight Card --}}
        <section aria-label="Note synthesis">
            <div class="mb-2 flex items-center justify-between">
                <h3 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">Synthesis</h3>
                @if ($insight?->generated_at)
                    <span class="font-mono text-[10px] text-[#71717A]">{{ $insight->generated_at->diffForHumans() }}</span>
                @endif
            </div>

            @if ($insight)
                <div class="rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] p-3.5">
                    <p class="text-xs leading-relaxed text-[#111111]">{{ $insight->summary }}</p>

                    @if (! empty($insight->key_concepts))
                        <div class="mt-3 border-t border-[#EBEBEA] pt-2.5">
                            <p class="mb-1.5 font-mono text-[10px] uppercase tracking-wider text-[#71717A]">Key Concepts</p>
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
                        Run synthesis on the active note to cache an executive summary and extracted key concepts.
                    </p>
                </div>
            @endif
        </section>

        {{-- Suggested Missing Wiki-Links --}}
        <section aria-label="Suggested wiki-links">
            <div class="mb-2 flex items-center justify-between">
                <h3 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">Suggested Links</h3>
                <span class="font-mono text-[10px] text-[#71717A]">{{ count($suggestedLinks) }}</span>
            </div>

            @if (empty($suggestedLinks))
                <div class="rounded-lg border border-dashed border-[#EBEBEA] bg-[#FFFFFF] px-3.5 py-4">
                    <p class="text-xs text-[#71717A]">
                        Click "Auto-Suggest Missing [[Wiki-Links]]" to discover unlinked notes in this workspace.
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
                                    + Insert Link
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

        {{-- Ask Your Vault Mini-Chat --}}
        <section aria-label="Ask your vault" class="border-t border-[#EBEBEA] pt-4">
            <div class="mb-2 flex items-center justify-between">
                <h3 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">Ask Your Vault</h3>
                @if (! empty($chatHistory))
                    <button
                        type="button"
                        wire:click="clearChat"
                        class="text-[11px] text-[#71717A] hover:text-[#111111]"
                    >Clear</button>
                @endif
            </div>

            <div class="space-y-2.5">
                @forelse ($chatHistory as $entry)
                    <div class="rounded-lg border px-3 py-2.5 text-xs leading-relaxed {{ $entry['role'] === 'user' ? 'border-[#EBEBEA] bg-[#F4F4F5] text-[#111111]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111]' }}">
                        <p class="mb-1 font-mono text-[10px] uppercase tracking-wider text-[#71717A]">
                            {{ $entry['role'] === 'user' ? 'You' : 'Vault Co-Pilot' }}
                        </p>
                        <div class="space-y-1.5">{!! $entry['html'] !!}</div>
                    </div>
                @empty
                    <p class="text-xs text-[#71717A]">
                        Ask any question across your workspace notes. Citations appear as clickable [[Page Title]] pills.
                    </p>
                @endforelse

                <div
                    wire:loading
                    wire:target="askVault"
                    role="status"
                    class="rounded-lg border border-dashed border-[#EBEBEA] bg-[#FFFFFF] px-3 py-2.5 text-xs text-[#52525B]"
                >
                    <p class="mb-1 font-mono text-[10px] uppercase tracking-wider text-[#71717A]">Vault Co-Pilot</p>
                    <p>Searching vault and drafting answer...</p>
                </div>
            </div>
        </section>
    </div>

    {{-- Sticky Ask Your Vault Input --}}
    <form wire:submit="askVault" @submit="scrollChatToBottom()" class="border-t border-[#EBEBEA] bg-[#FBFBFA] p-3">
        <label for="vault-question-input" class="sr-only">Ask a question across your vault notes</label>
        <div class="flex items-center gap-1.5">
            <input
                id="vault-question-input"
                type="text"
                wire:model="vaultQuestion"
                placeholder="Ask across all notes..."
                class="min-h-[38px] min-w-0 flex-1 rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1.5 text-xs text-[#111111] placeholder:text-[#71717A] transition focus:border-[#111111]"
            >
            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="askVault"
                class="min-h-[38px] shrink-0 rounded-md bg-[#111111] px-3 py-1.5 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A] disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="askVault">Ask</span>
                <span wire:loading wire:target="askVault">...</span>
            </button>
        </div>
    </form>
</div>
