@php
    $isSelected = $viewMode === 'document' && $activePageId === $node->id;
    $isOrphan = ($node->incoming_links_count + $node->outgoing_links_count) === 0;
    $indentPx = min($depth * 14, 42);
@endphp

<li wire:key="tree-page-{{ $node->id }}" role="treeitem" aria-selected="{{ $isSelected ? 'true' : 'false' }}">
    <div
        style="padding-left: {{ $indentPx + 8 }}px"
        class="group flex items-center justify-between gap-1 rounded-md py-1 pr-1.5 transition {{ $isSelected ? 'bg-[#EBEBEA] text-[#111111]' : 'text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111111]' }}"
    >
        <button
            type="button"
            wire:click="selectPage({{ $node->id }})"
            @click="mobileNavOpen = false"
            class="flex min-w-0 flex-1 items-center gap-1.5 text-left text-xs {{ $isSelected ? 'font-medium text-[#111111]' : '' }}"
        >
            <span class="shrink-0 text-xs" aria-hidden="true">{{ $node->icon ?: '📄' }}</span>
            <span class="truncate">{{ $node->title }}</span>
            @if ($node->is_pinned)
                <span class="shrink-0 font-mono text-[10px] text-[#71717A]" title="Pinned favorite">PIN</span>
            @elseif ($isOrphan)
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#B45309]" title="Orphan note (no links)"></span>
            @endif
        </button>

        <div class="flex shrink-0 items-center gap-0.5 opacity-0 transition group-hover:opacity-100 focus-within:opacity-100">
            <button
                type="button"
                wire:click="togglePin({{ $node->id }})"
                aria-label="{{ $node->is_pinned ? 'Unpin' : 'Pin' }} {{ $node->title }}"
                title="{{ $node->is_pinned ? 'Unpin favorite' : 'Pin favorite' }}"
                class="flex h-5 w-5 items-center justify-center rounded text-[10px] text-[#52525B] hover:bg-[#E4E4E7] hover:text-[#111111]"
            >
                <span aria-hidden="true">{{ $node->is_pinned ? '★' : '☆' }}</span>
            </button>
            <button
                type="button"
                wire:click="createPage({{ $node->id }})"
                aria-label="Add sub-page under {{ $node->title }}"
                title="Add sub-page"
                class="flex h-5 w-5 items-center justify-center rounded text-xs text-[#52525B] hover:bg-[#E4E4E7] hover:text-[#111111]"
            >
                <span aria-hidden="true">+</span>
            </button>
            <button
                type="button"
                wire:click="requestDeletePage({{ $node->id }})"
                aria-label="Delete {{ $node->title }}"
                title="Delete page"
                class="flex h-5 w-5 items-center justify-center rounded text-[11px] text-[#71717A] hover:bg-[#FEE2E2] hover:text-[#B91C1C]"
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
                ])
            @endforeach
        </ul>
    @endif
</li>
