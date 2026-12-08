@php
    $graphPayload = $this->graphData;
    $stats = $this->workspaceStats;
@endphp

<section
    aria-label="Interactive Knowledge Graph"
    x-data="airelKnowledgeGraph(@js($graphPayload), @js($activePageId))"
    @graph-data-updated.window="syncGraph($event.detail.graph, $event.detail.activePageId)"
    class="flex h-full flex-col px-6 py-6"
>
    {{-- Graph Toolbar --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-[#EBEBEA] pb-4">
        <div>
            <h1 class="text-lg font-semibold tracking-tight text-[#111111]">{{ __('Knowledge Graph') }}</h1>
            <p class="mt-0.5 text-xs text-[#71717A]">
                {{ __('Drag nodes to arrange your map. Click any node to open the document.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded border border-[#EBEBEA] bg-[#FBFBFA] px-2.5 py-1 font-mono text-[11px] text-[#111111]">
                {{ __('Nodes') }}: <span x-text="nodes.length">{{ $stats['pages'] }}</span>
            </span>
            <span class="rounded border border-[#EBEBEA] bg-[#FBFBFA] px-2.5 py-1 font-mono text-[11px] text-[#111111]">
                {{ __('Links') }}: <span x-text="edges.length">{{ $stats['links'] }}</span>
            </span>
            <button
                type="button"
                @click="toggleOrphansOnly()"
                :aria-pressed="orphansOnly ? 'true' : 'false'"
                :class="orphansOnly ? 'border-[#B45309] bg-[#FFFBEB] text-[#92400E]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#52525B] hover:bg-[#F4F4F5]'"
                class="rounded border px-2.5 py-1 font-mono text-[11px] font-medium transition"
            >
                {{ __('Orphans') }}: <span x-text="orphanCount">{{ $stats['orphans'] }}</span>
            </button>
            @if ($stats['orphans'] > 0)
                <button
                    type="button"
                    wire:click="runBatchOrphanRescue"
                    wire:loading.attr="disabled"
                    wire:target="runBatchOrphanRescue"
                    class="rounded border border-[#111111] bg-[#111111] px-2.5 py-1 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A] disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="runBatchOrphanRescue">{{ __('Rescue Orphans') }}</span>
                    <span wire:loading wire:target="runBatchOrphanRescue">{{ __('Scanning...') }}</span>
                </button>
            @endif
            <div class="flex items-center rounded border border-[#EBEBEA] bg-[#FBFBFA] p-0.5 font-mono text-[10px]" role="group" aria-label="{{ __('Node badge') }}">
                <button
                    type="button"
                    @click="setBadgeMode('order')"
                    :aria-pressed="badgeMode === 'order' ? 'true' : 'false'"
                    :class="badgeMode === 'order' ? 'bg-[#111111] text-[#FFFFFF]' : 'text-[#52525B] hover:text-[#111111]'"
                    class="rounded px-2 py-0.5 font-medium transition"
                >{{ __('Order #') }}</button>
                <button
                    type="button"
                    @click="setBadgeMode('links')"
                    :aria-pressed="badgeMode === 'links' ? 'true' : 'false'"
                    :class="badgeMode === 'links' ? 'bg-[#111111] text-[#FFFFFF]' : 'text-[#52525B] hover:text-[#111111]'"
                    class="rounded px-2 py-0.5 font-medium transition"
                >{{ __('Links') }}</button>
            </div>
            <button
                type="button"
                @click="arrangeByOrder()"
                class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1 text-xs font-medium text-[#111111] transition hover:bg-[#F4F4F5]"
            >
                {{ __('Plan Order') }}
            </button>
            <button
                type="button"
                @click="runForceLayout()"
                class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1 text-xs font-medium text-[#111111] transition hover:bg-[#F4F4F5]"
            >
                {{ __('Auto-Layout') }}
            </button>
        </div>
    </div>

    {{-- Batch Orphan Rescue Panel --}}
    @if ($graphNotice || ! empty($orphanRescueProposals))
        <div class="mb-4 rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-xs font-semibold text-[#111111]">{{ __('Batch Orphan Rescue') }}</h2>
                    @if ($graphNotice)
                        <p class="mt-0.5 text-[11px] text-[#52525B]" role="status">{{ $graphNotice }}</p>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    @if (! empty($orphanRescueProposals))
                        <button
                            type="button"
                            wire:click="linkAllOrphans"
                            class="rounded bg-[#111111] px-2.5 py-1 text-[11px] font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                        >
                            {{ __('Link All Orphans') }}
                        </button>
                    @endif
                    <button
                        type="button"
                        wire:click="dismissOrphanRescue"
                        class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[11px] text-[#52525B] hover:text-[#111111]"
                    >
                        {{ __('Dismiss') }}
                    </button>
                </div>
            </div>

            @if (! empty($orphanRescueProposals))
                <div class="mt-3 grid grid-cols-1 gap-2.5 md:grid-cols-2">
                    @foreach ($orphanRescueProposals as $proposal)
                        <div class="rounded-md border border-[#EBEBEA] bg-[#FFFFFF] p-3">
                            <p class="text-xs font-semibold text-[#111111]">
                                <span aria-hidden="true">{{ $proposal['orphan_icon'] }}</span>
                                {{ $proposal['orphan_title'] }}
                            </p>
                            <div class="mt-2 space-y-1.5">
                                @foreach ($proposal['suggestions'] as $sug)
                                    <div class="flex items-start justify-between gap-2 border-t border-[#F4F4F5] pt-1.5">
                                        <div class="min-w-0">
                                            <p class="truncate font-mono text-[11px] font-medium text-[#111111]">[[{{ $sug['title'] }}]]</p>
                                            <p class="text-[11px] text-[#52525B]">{{ $sug['reason'] }}</p>
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="linkOrphanPage({{ $proposal['orphan_id'] }}, @js($sug['title']))"
                                            class="shrink-0 rounded border border-[#111111] px-2 py-0.5 font-mono text-[10px] font-medium text-[#111111] transition hover:bg-[#111111] hover:text-[#FFFFFF]"
                                        >
                                            {{ __('+ Link') }}
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if (empty($graphPayload['nodes']))
        <div class="flex flex-1 flex-col items-center justify-center rounded-lg border border-dashed border-[#EBEBEA] bg-[#FBFBFA] p-12 text-center">
            <p class="text-sm font-medium text-[#111111]">{{ __('Your knowledge graph is empty') }}</p>
            <p class="mt-1 text-xs text-[#71717A]">{{ __('Create notes and add [[Wiki-Links]] to visualize relationships.') }}</p>
            <button
                type="button"
                wire:click="createPage"
                class="mt-4 rounded-lg bg-[#111111] px-4 py-2 text-xs font-medium text-[#FFFFFF] hover:bg-[#27272A]"
            >{{ __('+ Create Note') }}</button>
        </div>
    @else
        {{-- Interactive SVG Canvas --}}
        <div
            wire:ignore
            class="relative flex-1 overflow-hidden rounded-lg border border-[#EBEBEA] bg-[#FBFBFA]"
            style="min-height: 460px;"
        >
            <svg
                x-ref="svg"
                viewBox="0 0 1120 680"
                class="h-full w-full select-none"
                @pointermove="onPointerMove($event)"
                @pointerup="onPointerUp($event)"
                @pointerleave="onPointerUp($event)"
                role="img"
                aria-label="Workspace page relationship graph"
            >
                <defs>
                    <marker id="edge-arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                        <path d="M 0 1 L 10 5 L 0 9 z" style="fill: var(--airel-edge)" />
                    </marker>
                    <marker id="edge-arrow-active" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
                        <path d="M 0 1 L 10 5 L 0 9 z" style="fill: var(--airel-accent)" />
                    </marker>
                </defs>

                <g x-ref="edgesLayer"></g>
                <g x-ref="nodesLayer"></g>
            </svg>

            <div
                x-show="orphansOnly && orphanCount === 0"
                x-cloak
                class="pointer-events-none absolute inset-0 flex items-center justify-center"
            >
                <div class="rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-4 py-3 text-center">
                    <p class="text-xs font-medium text-[#111111]">{{ __('No orphan notes in this workspace') }}</p>
                    <p class="mt-0.5 text-[11px] text-[#71717A]">{{ __('Every page is connected to at least one other note.') }}</p>
                </div>
            </div>

            <div class="pointer-events-none absolute bottom-3 left-3 right-3 flex flex-wrap items-center gap-x-3.5 gap-y-1 rounded-md border border-[#EBEBEA] bg-[#FFFFFF]/95 px-3 py-1.5 text-[11px] text-[#52525B] sm:right-auto">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full border border-[#111111] bg-[#FFFFFF]"></span>
                    {{ __('Connected note') }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full border border-dashed border-[#B45309] bg-[#FFFBEB]"></span>
                    {{ __('Orphan note') }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-[#111111]"></span>
                    {{ __('Active note') }}
                </span>
            </div>
        </div>

        <div class="mt-4">
            <h2 class="mb-2 font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">
                {{ __('Node Index (Keyboard Navigation)') }}
            </h2>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($graphPayload['nodes'] as $node)
                    <button
                        type="button"
                        wire:click="selectPage({{ $node['id'] }})"
                        class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs transition {{ $node['is_orphan'] ? 'border-dashed border-[#B45309] bg-[#FFFBEB] text-[#92400E] hover:bg-[#FEF3C7]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] hover:border-[#111111] hover:bg-[#F4F4F5]' }}"
                    >
                        <span aria-hidden="true">{{ $node['icon'] }}</span>
                        <span>{{ $node['title'] }}</span>
                        <span class="font-mono text-[10px] {{ $node['is_orphan'] ? 'text-[#92400E]' : 'text-[#71717A]' }}">
                            {{ $node['incoming_count'] }} {{ __('in') }} / {{ $node['outgoing_count'] }} {{ __('out') }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</section>
