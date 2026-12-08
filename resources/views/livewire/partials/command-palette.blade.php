<div
    x-data="airelCommandPalette(@js($this->workspacePageDirectory), @js(route('workspace.export', $workspace)))"
    @open-command-palette.window="openPalette()"
    @page-directory-updated.window="syncPages($event.detail.pages)"
    @keydown.window="if (($event.metaKey || $event.ctrlKey) && $event.key.toLowerCase() === 'k') { $event.preventDefault(); open ? closePalette() : openPalette(); }"
    x-show="open"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-label="Command Palette"
    class="fixed inset-0 z-50 flex items-start justify-center bg-[#111111]/25 px-4 pt-[12vh]"
    @click.self="closePalette()"
>
    <div class="w-full max-w-[540px] overflow-hidden rounded-xl border border-[#EBEBEA] bg-[#FFFFFF]">
        <div class="flex items-center border-b border-[#EBEBEA] px-4 py-3">
            <label for="command-palette-input" class="sr-only">Type a command or search notes</label>
            <input
                id="command-palette-input"
                x-ref="paletteInput"
                type="text"
                x-model="query"
                @input="selectedIndex = 0"
                @keydown="onPaletteKeydown($event)"
                placeholder="{{ __('Type a command or search notes...') }}"
                class="w-full border-0 bg-transparent text-sm text-[#111111] placeholder:text-[#71717A] focus:outline-none"
            >
            <kbd class="ml-2 shrink-0 rounded border border-[#EBEBEA] bg-[#FBFBFA] px-1.5 py-0.5 font-mono text-[10px] text-[#71717A]">ESC</kbd>
        </div>

        <div class="max-h-[360px] overflow-y-auto p-2">
            <template x-if="items.length === 0">
                <p class="px-3 py-8 text-center text-xs text-[#71717A]">{{ __('No matching notes or commands.') }}</p>
            </template>

            <ul role="listbox" class="space-y-0.5">
                <template x-for="(item, idx) in items" :key="item.id">
                    <li role="option" :aria-selected="selectedIndex === idx ? 'true' : 'false'">
                        <button
                            type="button"
                            @click="executeItem(item)"
                            @mouseenter="selectedIndex = idx"
                            :class="selectedIndex === idx ? 'bg-[#F4F4F5] text-[#111111]' : 'text-[#52525B] hover:bg-[#FBFBFA]'"
                            class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-xs transition"
                        >
                            <span class="flex min-w-0 items-center gap-2">
                                <span class="w-4 shrink-0 text-center text-xs" aria-hidden="true" x-text="item.icon"></span>
                                <span class="truncate font-medium text-[#111111]" x-text="item.label"></span>
                            </span>
                            <span class="shrink-0 font-mono text-[10px] text-[#71717A]" x-text="item.group + ' · ' + item.meta"></span>
                        </button>
                    </li>
                </template>
            </ul>
        </div>

        <div class="flex items-center justify-between border-t border-[#EBEBEA] bg-[#FBFBFA] px-4 py-2 font-mono text-[10px] text-[#71717A]">
            <span>↑↓ Navigate</span>
            <span>Enter Run</span>
            <span>Ctrl+K Toggle</span>
        </div>
    </div>
</div>
