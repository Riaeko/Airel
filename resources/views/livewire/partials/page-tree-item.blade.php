@php
    $isSelected = $viewMode === 'document' && $activePageId === $node->id;
    $isOrphan = ($node->incoming_links_count + $node->outgoing_links_count) === 0;
    $indentPx = min($depth * 14, 42);
    $canReorder = ! $isSearchMode && $pageSort === 'manual';
    $canMoveUp = $canReorder && ($siblingIndex ?? 0) > 0;
    $canMoveDown = $canReorder && ($siblingIndex ?? 0) < (($siblingCount ?? 1) - 1);
@endphp

<li wire:key="tree-page-{{ $node->id }}" role="treeitem" aria-selected="{{ $isSelected ? 'true' : 'false' }}">
    <div
        style="padding-left: {{ $indentPx + 6 }}px"
        @if ($canReorder)
            draggable="true"
            @dragstart="draggingId = {{ $node->id }}; $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', '{{ $node->id }}')"
            @dragover.prevent="
                if (draggingId && draggingId !== {{ $node->id }}) {
                    const rect = $el.getBoundingClientRect();
                    const ratio = ($event.clientY - rect.top) / Math.max(rect.height, 1);
                    dropTargetId = {{ $node->id }};
                    dropPosition = ratio < 0.28 ? 'before' : (ratio > 0.72 ? 'after' : 'inside');
                }
            "
            @dragleave="if (dropTargetId === {{ $node->id }}) { dropTargetId = null; }"
            @drop.prevent="
                if (draggingId && draggingId !== {{ $node->id }}) {
                    $wire.reorderPage(draggingId, {{ $node->id }}, dropPosition);
                }
                draggingId = null;
                dropTargetId = null;
            "
            @dragend="draggingId = null; dropTargetId = null;"
            :class="{
                'border-t-2 border-t-[#111111]': dropTargetId === {{ $node->id }} && dropPosition === 'before',
                'border-b-2 border-b-[#111111]': dropTargetId === {{ $node->id }} && dropPosition === 'after',
                'ring-1 ring-[#111111] bg-[#F4F4F5]': dropTargetId === {{ $node->id }} && dropPosition === 'inside',
                'opacity-45': draggingId === {{ $node->id }},
            }"
        @endif
        class="group flex min-h-[42px] items-center justify-between gap-1 rounded-lg border border-transparent py-1 pr-1 transition lg:min-h-[30px] {{ $isSelected ? 'bg-[#EBEBEA] text-[#111111]' : 'text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111111]' }}"
    >
        @if ($canReorder)
            <span
                class="hidden shrink-0 cursor-grab select-none px-0.5 font-mono text-[10px] text-[#A1A1AA] opacity-0 transition group-hover:opacity-100 active:cursor-grabbing sm:inline"
                title="{{ __('Drag to reorder') }}"
                aria-hidden="true"
            >⋮⋮</span>
        @endif

        <button
            type="button"
            wire:click="selectPage({{ $node->id }})"
            @click="mobileNavOpen = false"
            class="flex min-w-0 flex-1 items-center gap-1.5 text-left text-xs {{ $isSelected ? 'font-medium text-[#111111]' : '' }}"
        >
            <span class="shrink-0 text-xs" aria-hidden="true">{{ $node->icon ?: '📄' }}</span>
            <span class="truncate">{{ $node->title }}</span>
            @if ($node->is_pinned)
                <span class="shrink-0 font-mono text-[10px] text-[#71717A]" title="{{ __('Pinned') }}">PIN</span>
            @elseif ($isOrphan)
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#B45309]" title="{{ __('Orphan note') }}"></span>
            @endif
        </button>

        <div class="flex shrink-0 items-center gap-0.5 transition {{ $isSelected ? 'opacity-100' : 'opacity-0 group-hover:opacity-100 focus-within:opacity-100' }}">
            @if ($canMoveUp)
                <button
                    type="button"
                    wire:click="movePageOrder({{ $node->id }}, 'up')"
                    aria-label="{{ __('Move up') }} {{ $node->title }}"
                    title="{{ __('Move up') }}"
                    class="flex h-8 w-8 items-center justify-center rounded-md text-xs text-[#52525B] hover:bg-[#E4E4E7] hover:text-[#111111] lg:h-5 lg:w-5 lg:text-[10px]"
                >
                    <span aria-hidden="true">↑</span>
                </button>
            @endif
            @if ($canMoveDown)
                <button
                    type="button"
                    wire:click="movePageOrder({{ $node->id }}, 'down')"
                    aria-label="{{ __('Move down') }} {{ $node->title }}"
                    title="{{ __('Move down') }}"
                    class="flex h-8 w-8 items-center justify-center rounded-md text-xs text-[#52525B] hover:bg-[#E4E4E7] hover:text-[#111111] lg:h-5 lg:w-5 lg:text-[10px]"
                >
                    <span aria-hidden="true">↓</span>
                </button>
            @endif
            <button
                type="button"
                wire:click="togglePin({{ $node->id }})"
                aria-label="{{ $node->is_pinned ? 'Unpin' : 'Pin' }} {{ $node->title }}"
                title="{{ $node->is_pinned ? __('Pinned') : __('Pin') }}"
                class="flex h-8 w-8 items-center justify-center rounded-md text-xs text-[#52525B] hover:bg-[#E4E4E7] hover:text-[#111111] lg:h-5 lg:w-5 lg:text-[10px]"
            >
                <span aria-hidden="true">{{ $node->is_pinned ? '★' : '☆' }}</span>
            </button>
            <button
                type="button"
                wire:click="createPage({{ $node->id }})"
                aria-label="Add sub-page under {{ $node->title }}"
                title="{{ __('+ Sub-Page') }}"
                class="flex h-8 w-8 items-center justify-center rounded-md text-sm text-[#52525B] hover:bg-[#E4E4E7] hover:text-[#111111] lg:h-5 lg:w-5 lg:text-xs"
            >
                <span aria-hidden="true">+</span>
            </button>
            <button
                type="button"
                wire:click="requestDeletePage({{ $node->id }})"
                aria-label="{{ __('Delete') }} {{ $node->title }}"
                title="{{ __('Delete') }}"
                class="flex h-8 w-8 items-center justify-center rounded-md text-sm text-[#71717A] hover:bg-[#FEE2E2] hover:text-[#B91C1C] lg:h-5 lg:w-5 lg:text-[11px]"
            >
                <span aria-hidden="true">×</span>
            </button>
        </div>
    </div>

    @if (! $isSearchMode && $node->children->isNotEmpty())
        <ul class="mt-0.5 space-y-0.5" role="group">
            @foreach ($node->children as $child)
                @include('livewire.partials.page-tree-item', [
                    'node' => $child,
                    'depth' => $depth + 1,
                    'isSearchMode' => false,
                    'siblingIndex' => $loop->index,
                    'siblingCount' => $loop->count,
                ])
            @endforeach
        </ul>
    @endif
</li>
