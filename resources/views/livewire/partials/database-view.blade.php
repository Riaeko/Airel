@php
    $pages = $this->filteredPages;
    $hasFilters = $filterCategory !== '' || $filterTag !== '' || $filterStatus !== '' || trim($search) !== '';
@endphp

<section aria-label="Database table and status kanban" class="px-6 py-6 lg:px-8">
    {{-- Header & Layout Toggle --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EBEBEA] pb-4">
        <div>
            <h1 class="text-lg font-semibold tracking-tight text-[#111111]">{{ __('Database & Status Kanban') }}</h1>
            <p class="mt-0.5 text-xs text-[#71717A]">
                {{ __('Filter workspace pages by category or tag and update status inline.') }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            <div class="flex items-center rounded-md border border-[#EBEBEA] bg-[#FBFBFA] p-0.5" role="group" aria-label="Database layout">
                <button
                    type="button"
                    wire:click="setDatabaseLayout('kanban')"
                    class="rounded px-2.5 py-1 text-xs font-medium transition {{ $databaseLayout === 'kanban' ? 'border border-[#EBEBEA] bg-[#FFFFFF] text-[#111111]' : 'text-[#52525B] hover:text-[#111111]' }}"
                >{{ __('Kanban') }}</button>
                <button
                    type="button"
                    wire:click="setDatabaseLayout('table')"
                    class="rounded px-2.5 py-1 text-xs font-medium transition {{ $databaseLayout === 'table' ? 'border border-[#EBEBEA] bg-[#FFFFFF] text-[#111111]' : 'text-[#52525B] hover:text-[#111111]' }}"
                >{{ __('Table') }}</button>
            </div>

            <button
                type="button"
                wire:click="createPage"
                class="rounded-md bg-[#111111] px-3 py-1.5 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
            >{{ __('+ New Page') }}</button>
        </div>
    </div>

    {{-- Filter Controls --}}
    <div class="mt-4 flex flex-wrap items-end gap-3">
        <div>
            <label for="filter-category" class="mb-1 block font-mono text-[10px] uppercase tracking-wider text-[#71717A]">{{ __('Category') }}</label>
            <select
                id="filter-category"
                wire:model.live="filterCategory"
                class="rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1.5 text-xs text-[#111111] focus:border-[#111111]"
            >
                <option value="">{{ __('All categories') }}</option>
                @foreach ($availableCategories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="filter-tag" class="mb-1 block font-mono text-[10px] uppercase tracking-wider text-[#71717A]">{{ __('Tag') }}</label>
            <select
                id="filter-tag"
                wire:model.live="filterTag"
                class="rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1.5 text-xs text-[#111111] focus:border-[#111111]"
            >
                <option value="">{{ __('All tags') }}</option>
                @foreach ($this->workspaceTags as $tag)
                    <option value="{{ $tag->id }}">{{ $tag->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="filter-status" class="mb-1 block font-mono text-[10px] uppercase tracking-wider text-[#71717A]">{{ __('Status') }}</label>
            <select
                id="filter-status"
                wire:model.live="filterStatus"
                class="rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1.5 text-xs text-[#111111] focus:border-[#111111]"
            >
                <option value="">{{ __('All statuses') }}</option>
                @foreach ($statuses as $statusCase)
                    <option value="{{ $statusCase->value }}">{{ $statusCase->label() }}</option>
                @endforeach
            </select>
        </div>

        @if ($hasFilters)
            <button
                type="button"
                wire:click="clearFilters"
                class="rounded-md border border-[#EBEBEA] px-2.5 py-1.5 text-xs font-medium text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111]"
            >{{ __('Reset filters') }}</button>
        @endif

        <span class="ml-auto font-mono text-xs text-[#71717A]">
            {{ __('Showing') }} {{ $pages->count() }} {{ __('Pages') }}
        </span>
    </div>

    {{-- Empty State --}}
    @if ($pages->isEmpty())
        <div class="mt-8 rounded-lg border border-dashed border-[#EBEBEA] bg-[#FBFBFA] px-6 py-12 text-center">
            <p class="text-sm font-medium text-[#111111]">{{ __('No pages match the active filters') }}</p>
            <p class="mt-1 text-xs text-[#71717A]">{{ __('Adjust category, tag, or status filters to see workspace notes.') }}</p>
            @if ($hasFilters)
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="mt-4 rounded-md border border-[#111111] px-3 py-1.5 text-xs font-medium text-[#111111] hover:bg-[#F4F4F5]"
                >{{ __('Reset filters') }}</button>
            @endif
        </div>
    @elseif ($databaseLayout === 'kanban')
        {{-- Status Kanban Columns --}}
        <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-4">
            @foreach ($statuses as $statusColumn)
                @php
                    $columnPages = $pages->filter(fn ($item) => $item->status === $statusColumn);
                @endphp
                <div class="flex flex-col rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                    <div class="mb-3 flex items-center justify-between px-1">
                        <div class="flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full" style="background-color: {{ $statusColumn->color() }}" aria-hidden="true"></span>
                            <h2 class="text-xs font-semibold text-[#111111]">{{ $statusColumn->label() }}</h2>
                        </div>
                        <span class="font-mono text-[11px] text-[#71717A]">{{ $columnPages->count() }}</span>
                    </div>

                    <div class="space-y-2.5">
                        @forelse ($columnPages as $card)
                            @php $cardOrphan = ($card->incoming_links_count + $card->outgoing_links_count) === 0; @endphp
                            <div class="rounded-md border border-[#EBEBEA] bg-[#FFFFFF] p-3 transition hover:border-[#D4D4D8]">
                                <button
                                    type="button"
                                    wire:click="selectPage({{ $card->id }})"
                                    class="flex w-full items-start gap-1.5 text-left text-xs font-semibold text-[#111111] hover:underline"
                                >
                                    <span aria-hidden="true">{{ $card->icon }}</span>
                                    <span class="line-clamp-2">{{ $card->title }}</span>
                                </button>

                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span class="rounded border border-[#EBEBEA] bg-[#FBFBFA] px-1.5 py-0.5 text-[10px] font-medium text-[#52525B]">
                                        {{ $card->category }}
                                    </span>
                                    @if ($cardOrphan)
                                        <span class="rounded border border-dashed border-[#B45309] bg-[#FFFBEB] px-1.5 py-0.5 font-mono text-[10px] text-[#92400E]">
                                            {{ __('Orphan') }}
                                        </span>
                                    @else
                                        <span class="font-mono text-[10px] text-[#71717A]">
                                            {{ $card->incoming_links_count }} {{ __('in') }} / {{ $card->outgoing_links_count }} {{ __('out') }}
                                        </span>
                                    @endif
                                </div>

                                @if ($card->tags->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @foreach ($card->tags as $tag)
                                            <span class="rounded bg-[#F4F4F5] px-1.5 py-0.5 text-[10px] text-[#52525B]">{{ $tag->name }}</span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="mt-3 border-t border-[#EBEBEA] pt-2">
                                    <label for="kanban-status-{{ $card->id }}" class="sr-only">Move {{ $card->title }} to status</label>
                                    <select
                                        id="kanban-status-{{ $card->id }}"
                                        wire:change="updatePageStatus({{ $card->id }}, $event.target.value)"
                                        class="w-full rounded border border-[#EBEBEA] bg-[#FBFBFA] px-2 py-1 text-[11px] text-[#111111] focus:border-[#111111]"
                                    >
                                        @foreach ($statuses as $optStatus)
                                            <option value="{{ $optStatus->value }}" @selected($card->status === $optStatus)>
                                                {{ $optStatus->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @empty
                            <p class="rounded-md border border-dashed border-[#EBEBEA] py-6 text-center text-[11px] text-[#71717A]">
                                {{ __('No pages in') }} {{ $statusColumn->label() }}
                            </p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @else
        {{-- Filterable Table View --}}
        <div class="mt-6 overflow-x-auto rounded-lg border border-[#EBEBEA]">
            <table class="min-w-full divide-y divide-[#EBEBEA] text-left text-xs">
                <thead class="bg-[#FBFBFA] font-mono text-[10px] uppercase tracking-wider text-[#71717A]">
                    <tr>
                        <th scope="col" class="px-4 py-2.5 font-medium">{{ __('Page') }}</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">{{ __('Status') }}</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">{{ __('Category') }}</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">{{ __('Tags') }}</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">{{ __('Links') }}</th>
                        <th scope="col" class="px-4 py-2.5 font-medium">{{ __('Updated') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EBEBEA] bg-[#FFFFFF]">
                    @foreach ($pages as $row)
                        @php $rowOrphan = ($row->incoming_links_count + $row->outgoing_links_count) === 0; @endphp
                        <tr class="transition hover:bg-[#FBFBFA]">
                            <td class="px-4 py-3">
                                <button
                                    type="button"
                                    wire:click="selectPage({{ $row->id }})"
                                    class="inline-flex items-center gap-1.5 font-medium text-[#111111] hover:underline"
                                >
                                    <span aria-hidden="true">{{ $row->icon }}</span>
                                    <span>{{ $row->title }}</span>
                                </button>
                            </td>
                            <td class="px-4 py-3">
                                <label for="table-status-{{ $row->id }}" class="sr-only">Status for {{ $row->title }}</label>
                                <select
                                    id="table-status-{{ $row->id }}"
                                    wire:change="updatePageStatus({{ $row->id }}, $event.target.value)"
                                    class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-xs text-[#111111] focus:border-[#111111]"
                                >
                                    @foreach ($statuses as $optStatus)
                                        <option value="{{ $optStatus->value }}" @selected($row->status === $optStatus)>
                                            {{ $optStatus->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-4 py-3 text-[#52525B]">{{ $row->category }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @forelse ($row->tags as $tag)
                                        <span class="rounded bg-[#F4F4F5] px-1.5 py-0.5 text-[11px] text-[#52525B]">{{ $tag->name }}</span>
                                    @empty
                                        <span class="text-[#71717A]">{{ __('None') }}</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]">
                                @if ($rowOrphan)
                                    <span class="rounded border border-dashed border-[#B45309] bg-[#FFFBEB] px-1.5 py-0.5 text-[#92400E]">{{ __('Orphan') }}</span>
                                @else
                                    <span class="text-[#111111]">{{ $row->incoming_links_count }} {{ __('in') }} / {{ $row->outgoing_links_count }} {{ __('out') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-[#71717A]">
                                {{ $row->last_edited_at ? $row->last_edited_at->diffForHumans() : __('Just now') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
