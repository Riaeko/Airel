@if ($showSettingsModal)
    @php
        $sharedCount = $this->sharedPages->count();
        $tagCount = $this->managedTags->count();
        $trashCount = $this->trashedPages->count();
        $canDeleteWorkspace = $this->workspaces->count() > 1;
        $groqConfigured = filled(config('ai.providers.groq.key'));
    @endphp

    <div
        x-data="{
            copiedId: null,
            copyShareUrl(id, url) {
                if (!url) return;
                navigator.clipboard?.writeText(url).then(() => {
                    this.copiedId = id;
                    setTimeout(() => { if (this.copiedId === id) this.copiedId = null; }, 2000);
                });
            }
        }"
        role="dialog"
        aria-modal="true"
        aria-labelledby="settings-modal-title"
        @keydown.escape.window="$wire.closeSettingsModal()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-[#111111]/25 px-4 py-6"
        wire:click.self="closeSettingsModal"
    >
        <div class="flex max-h-[85vh] w-full max-w-[720px] flex-col overflow-hidden rounded-xl border border-[#EBEBEA] bg-[#FFFFFF] sm:flex-row">
            {{-- Left Navigation Rail --}}
            <aside aria-label="Settings sections" class="flex shrink-0 flex-row gap-1 overflow-x-auto border-b border-[#EBEBEA] bg-[#FBFBFA] p-3 sm:w-[190px] sm:flex-col sm:border-b-0 sm:border-r">
                <div class="hidden px-2 pb-2 sm:block">
                    <h2 id="settings-modal-title" class="text-xs font-semibold tracking-tight text-[#111111]">{{ __('Settings') }}</h2>
                    <p class="mt-0.5 truncate font-mono text-[10px] text-[#71717A]">{{ $workspace->name }}</p>
                </div>

                @php
                    $tabs = [
                        ['id' => 'workspace', 'label' => __('Workspace'), 'count' => null],
                        ['id' => 'appearance', 'label' => __('Appearance'), 'count' => null],
                        ['id' => 'sharing', 'label' => __('Shared Links'), 'count' => $sharedCount],
                        ['id' => 'tags', 'label' => __('Tags'), 'count' => $tagCount],
                        ['id' => 'trash', 'label' => __('Trash'), 'count' => $trashCount],
                        ['id' => 'account', 'label' => __('Account'), 'count' => null],
                    ];
                @endphp

                <div class="flex flex-row gap-1 sm:flex-col" role="tablist" aria-label="Settings tabs">
                    @foreach ($tabs as $tab)
                        @php $isActive = $settingsTab === $tab['id']; @endphp
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $isActive ? 'true' : 'false' }}"
                            wire:click="setSettingsTab('{{ $tab['id'] }}')"
                            class="flex shrink-0 items-center justify-between gap-2 rounded-md px-2.5 py-1.5 text-left text-xs font-medium transition {{ $isActive ? 'bg-[#EBEBEA] text-[#111111]' : 'text-[#52525B] hover:bg-[#F4F4F5] hover:text-[#111111]' }}"
                        >
                            <span>{{ $tab['label'] }}</span>
                            @if ($tab['count'] !== null)
                                <span class="font-mono text-[10px] {{ $isActive ? 'text-[#111111]' : 'text-[#71717A]' }}">{{ $tab['count'] }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </aside>

            {{-- Right Content Pane --}}
            <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
                <div class="flex items-center justify-between border-b border-[#EBEBEA] px-6 py-3.5">
                    <h3 class="text-sm font-semibold text-[#111111]">
                        @if ($settingsTab === 'workspace')
                            {{ __('Workspace Settings') }}
                        @elseif ($settingsTab === 'appearance')
                            {{ __('Appearance & Customization') }}
                        @elseif ($settingsTab === 'sharing')
                            {{ __('Shared Links') }}
                        @elseif ($settingsTab === 'tags')
                            {{ __('Tags & Taxonomy') }}
                        @elseif ($settingsTab === 'trash')
                            {{ __('Recently Deleted') }}
                        @else
                            {{ __('Account & Security') }}
                        @endif
                    </h3>
                    <button
                        type="button"
                        wire:click="closeSettingsModal"
                        aria-label="{{ __('Close') }}"
                        class="flex h-7 w-7 items-center justify-center rounded-md text-xs text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111]"
                    >
                        <span aria-hidden="true">✕</span>
                    </button>
                </div>

                <div class="flex-1 space-y-6 overflow-y-auto px-6 py-5">
                    @if ($settingsNotice)
                        <div
                            role="{{ $settingsNoticeIsError ? 'alert' : 'status' }}"
                            class="rounded-md border px-3 py-2 text-xs {{ $settingsNoticeIsError ? 'border-[#B91C1C] bg-[#FEE2E2] text-[#991B1B]' : 'border-[#EBEBEA] bg-[#FBFBFA] text-[#111111]' }}"
                        >
                            {{ $settingsNotice }}
                        </div>
                    @endif

                    {{-- TAB 1: WORKSPACE --}}
                    @if ($settingsTab === 'workspace')
                        {{-- Application Language Selector --}}
                        <section aria-label="{{ __('Application Language') }}">
                            <p class="text-xs font-medium text-[#111111]">{{ __('Application Language') }}</p>
                            <p class="mt-0.5 text-[11px] text-[#71717A]">{{ __('Choose the interface language for Airel.') }}</p>
                            <div class="mt-2.5 grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    wire:click="updateLocale('id')"
                                    aria-pressed="{{ $settingsLocale === 'id' ? 'true' : 'false' }}"
                                    class="rounded-lg border px-3 py-2 text-left transition {{ $settingsLocale === 'id' ? 'border-[#111111] bg-[#111111] text-[#FFFFFF]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] hover:bg-[#F4F4F5]' }}"
                                >
                                    <span class="block text-xs font-semibold">Bahasa Indonesia</span>
                                    <span class="mt-0.5 block font-mono text-[10px] {{ $settingsLocale === 'id' ? 'text-[#E4E4E7]' : 'text-[#71717A]' }}">ID</span>
                                </button>

                                <button
                                    type="button"
                                    wire:click="updateLocale('en')"
                                    aria-pressed="{{ $settingsLocale === 'en' ? 'true' : 'false' }}"
                                    class="rounded-lg border px-3 py-2 text-left transition {{ $settingsLocale === 'en' ? 'border-[#111111] bg-[#111111] text-[#FFFFFF]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] hover:bg-[#F4F4F5]' }}"
                                >
                                    <span class="block text-xs font-semibold">English</span>
                                    <span class="mt-0.5 block font-mono text-[10px] {{ $settingsLocale === 'en' ? 'text-[#E4E4E7]' : 'text-[#71717A]' }}">EN</span>
                                </button>
                            </div>
                        </section>

                        <form wire:submit="renameWorkspace" class="space-y-3 border-t border-[#EBEBEA] pt-5">
                            <div>
                                <label for="settings-workspace-name" class="mb-1.5 block text-xs font-medium text-[#111111]">{{ __('Workspace name') }}</label>
                                <div class="flex items-center gap-2">
                                    <input
                                        id="settings-workspace-name"
                                        type="text"
                                        wire:model="settingsWorkspaceName"
                                        class="min-h-[38px] min-w-0 flex-1 rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1.5 text-xs text-[#111111] focus:border-[#111111]"
                                    >
                                    <button
                                        type="submit"
                                        class="min-h-[38px] shrink-0 rounded-md bg-[#111111] px-3.5 py-1.5 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                                    >
                                        {{ __('Save') }}
                                    </button>
                                </div>
                                @error('settingsWorkspaceName')
                                    <p class="mt-1 text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </form>

                        {{-- Workspace Overview & AI Diagnostics --}}
                        <section aria-label="{{ __('Vault Diagnostics') }}" class="border-t border-[#EBEBEA] pt-5">
                            <h4 class="mb-3 font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Vault Diagnostics') }}</h4>
                            <dl class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                <div class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                    <dt class="text-[11px] text-[#71717A]">{{ __('Pages') }}</dt>
                                    <dd class="mt-1 font-mono text-base font-semibold text-[#111111]">{{ $this->workspaceStats['pages'] }}</dd>
                                </div>
                                <div class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                    <dt class="text-[11px] text-[#71717A]">{{ __('Links') }}</dt>
                                    <dd class="mt-1 font-mono text-base font-semibold text-[#111111]">{{ $this->workspaceStats['links'] }}</dd>
                                </div>
                                <div class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                    <dt class="text-[11px] text-[#71717A]">{{ __('Orphans') }}</dt>
                                    <dd class="mt-1 font-mono text-base font-semibold text-[#111111]">{{ $this->workspaceStats['orphans'] }}</dd>
                                </div>
                                <div class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                    <dt class="text-[11px] text-[#71717A]">{{ __('Shared') }}</dt>
                                    <dd class="mt-1 font-mono text-base font-semibold text-[#111111]">{{ $sharedCount }}</dd>
                                </div>
                            </dl>

                            <div class="mt-3 flex items-center justify-between rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3.5 py-2.5 text-xs">
                                <span class="text-[#52525B]">{{ __('AI Provider') }}</span>
                                <span class="inline-flex items-center gap-1.5 font-mono text-[11px] text-[#111111]">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $groqConfigured ? 'bg-[#10B981]' : 'bg-[#B45309]' }}" aria-hidden="true"></span>
                                    {{ config('ai.default', 'groq') }} ({{ $groqConfigured ? __('API key configured') : __('fallback mode') }})
                                </span>
                            </div>
                        </section>

                        {{-- Danger Zone --}}
                        <section aria-label="{{ __('Danger Zone') }}" class="border-t border-[#EBEBEA] pt-5">
                            <h4 class="text-xs font-semibold text-[#B91C1C]">{{ __('Danger Zone') }}</h4>
                            <p class="mt-1 text-xs text-[#71717A]">
                                {{ __('Deleting this workspace removes all of its pages, links, tags, and cached AI insights permanently.') }}
                            </p>

                            @if (! $canDeleteWorkspace)
                                <p class="mt-3 rounded-md border border-[#EBEBEA] bg-[#FBFBFA] px-3 py-2 text-[11px] text-[#71717A]">
                                    {{ __('Create another workspace before deleting this one. At least one workspace must remain.') }}
                                </p>
                            @elseif (! $confirmingDeleteWorkspace)
                                <button
                                    type="button"
                                    wire:click="$set('confirmingDeleteWorkspace', true)"
                                    class="mt-3 rounded-md border border-[#B91C1C] bg-[#FFFFFF] px-3 py-1.5 text-xs font-medium text-[#B91C1C] transition hover:bg-[#FEE2E2]"
                                >
                                    {{ __('Delete Workspace') }}
                                </button>
                            @else
                                <div class="mt-3 flex flex-wrap items-center gap-2 rounded-md border border-[#B91C1C] bg-[#FEE2E2]/40 p-3">
                                    <span class="text-xs font-medium text-[#991B1B]">{{ __('Permanently delete ":name"?', ['name' => $workspace->name]) }}</span>
                                    <div class="ml-auto flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="$set('confirmingDeleteWorkspace', false)"
                                            class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1 text-xs text-[#111111] hover:bg-[#F4F4F5]"
                                        >{{ __('Cancel') }}</button>
                                        <button
                                            type="button"
                                            wire:click="deleteCurrentWorkspace"
                                            class="rounded bg-[#B91C1C] px-2.5 py-1 text-xs font-medium text-[#FFFFFF] hover:bg-[#991B1B]"
                                        >{{ __('Confirm Delete') }}</button>
                                    </div>
                                </div>
                            @endif
                        </section>

                    {{-- TAB 2: APPEARANCE & CUSTOMIZATION --}}
                    @elseif ($settingsTab === 'appearance')
                        {{-- Theme Mode --}}
                        <section aria-label="{{ __('Theme') }}">
                            <p class="text-xs font-medium text-[#111111]">{{ __('Theme') }}</p>
                            <p class="mt-0.5 text-[11px] text-[#71717A]">{{ __('Switch between crisp paper, dark obsidian, or warm sepia.') }}</p>
                            <div class="mt-2.5 grid grid-cols-3 gap-2">
                                @php
                                    $themeCards = [
                                        ['id' => 'light', 'label' => __('Light'), 'bg' => '#FFFFFF', 'ink' => '#111111', 'border' => '#EBEBEA'],
                                        ['id' => 'dark', 'label' => __('Dark'), 'bg' => '#0C0C0E', 'ink' => '#F4F4F5', 'border' => '#27272E'],
                                        ['id' => 'sepia', 'label' => __('Sepia'), 'bg' => '#FAF6EE', 'ink' => '#1C1917', 'border' => '#DFD5C3'],
                                    ];
                                @endphp
                                @foreach ($themeCards as $tc)
                                    <button
                                        type="button"
                                        wire:click="updateAppearance('theme', '{{ $tc['id'] }}')"
                                        aria-pressed="{{ $settingsTheme === $tc['id'] ? 'true' : 'false' }}"
                                        class="flex flex-col rounded-lg border p-2.5 text-left transition {{ $settingsTheme === $tc['id'] ? 'border-[#111111] ring-1 ring-[#111111]' : 'border-[#EBEBEA] hover:border-[#D4D4D8]' }}"
                                    >
                                        <span
                                            class="mb-2 flex h-9 w-full items-end rounded border p-1.5 font-mono text-[10px] font-semibold"
                                            style="background-color: {{ $tc['bg'] }}; color: {{ $tc['ink'] }}; border-color: {{ $tc['border'] }};"
                                            aria-hidden="true"
                                        >Aa</span>
                                        <span class="text-xs font-medium text-[#111111]">{{ $tc['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </section>

                        {{-- Accent Color --}}
                        <section aria-label="{{ __('Accent Color') }}" class="border-t border-[#EBEBEA] pt-5">
                            <p class="text-xs font-medium text-[#111111]">{{ __('Accent Color') }}</p>
                            <p class="mt-0.5 text-[11px] text-[#71717A]">{{ __('Applied to primary actions, active nodes, and focus outlines.') }}</p>
                            <div class="mt-2.5 flex flex-wrap gap-2">
                                @php
                                    $accents = [
                                        ['id' => 'mono', 'label' => __('Monochrome'), 'swatch' => '#111111'],
                                        ['id' => 'indigo', 'label' => 'Indigo', 'swatch' => '#4338CA'],
                                        ['id' => 'emerald', 'label' => 'Emerald', 'swatch' => '#047857'],
                                        ['id' => 'amber', 'label' => 'Amber', 'swatch' => '#B45309'],
                                        ['id' => 'rose', 'label' => 'Rose', 'swatch' => '#BE123C'],
                                    ];
                                @endphp
                                @foreach ($accents as $acc)
                                    <button
                                        type="button"
                                        wire:click="updateAppearance('accent', '{{ $acc['id'] }}')"
                                        aria-pressed="{{ $settingsAccent === $acc['id'] ? 'true' : 'false' }}"
                                        class="inline-flex items-center gap-2 rounded-md border px-2.5 py-1.5 text-xs font-medium transition {{ $settingsAccent === $acc['id'] ? 'border-[#111111] bg-[#F4F4F5] text-[#111111]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#52525B] hover:border-[#D4D4D8]' }}"
                                    >
                                        <span class="h-3 w-3 rounded-full" style="background-color: {{ $acc['swatch'] }}" aria-hidden="true"></span>
                                        <span>{{ $acc['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </section>

                        {{-- Editor Font & Page Width --}}
                        <div class="grid grid-cols-1 gap-5 border-t border-[#EBEBEA] pt-5 sm:grid-cols-2">
                            <section aria-label="{{ __('Reading Font') }}">
                                <p class="text-xs font-medium text-[#111111]">{{ __('Reading Font') }}</p>
                                <div class="mt-2 grid grid-cols-3 gap-1.5">
                                    @foreach (['sans' => 'Sans', 'serif' => 'Serif', 'mono' => 'Mono'] as $fontKey => $fontLabel)
                                        <button
                                            type="button"
                                            wire:click="updateAppearance('editor_font', '{{ $fontKey }}')"
                                            aria-pressed="{{ $settingsEditorFont === $fontKey ? 'true' : 'false' }}"
                                            class="rounded-md border px-2 py-1.5 text-xs font-medium transition {{ $settingsEditorFont === $fontKey ? 'border-[#111111] bg-[#111111] text-[#FFFFFF]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] hover:bg-[#F4F4F5]' }}"
                                        >{{ $fontLabel }}</button>
                                    @endforeach
                                </div>
                            </section>

                            <section aria-label="{{ __('Document Width') }}">
                                <p class="text-xs font-medium text-[#111111]">{{ __('Document Width') }}</p>
                                <div class="mt-2 grid grid-cols-3 gap-1.5">
                                    @foreach (['focused' => __('Focused'), 'standard' => __('Standard'), 'wide' => __('Wide')] as $wKey => $wLabel)
                                        <button
                                            type="button"
                                            wire:click="updateAppearance('page_width', '{{ $wKey }}')"
                                            aria-pressed="{{ $settingsPageWidth === $wKey ? 'true' : 'false' }}"
                                            class="rounded-md border px-2 py-1.5 text-xs font-medium transition {{ $settingsPageWidth === $wKey ? 'border-[#111111] bg-[#111111] text-[#FFFFFF]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] hover:bg-[#F4F4F5]' }}"
                                        >{{ $wLabel }}</button>
                                    @endforeach
                                </div>
                            </section>
                        </div>

                        {{-- Install PWA App Card --}}
                        <section
                            x-data="{ canInstall: Boolean(window.__airelDeferredInstallPrompt), installed: false }"
                            @pwa-installable.window="canInstall = true"
                            @pwa-installed.window="canInstall = false; installed = true"
                            aria-label="{{ __('Install App (PWA)') }}"
                            class="border-t border-[#EBEBEA] pt-5"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3.5">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-[#111111]">{{ __('Install Airel as an App') }}</p>
                                    <p class="mt-0.5 text-[11px] text-[#71717A]">
                                        {{ __('Add Airel to your home screen or desktop for faster standalone startup.') }}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    x-show="canInstall"
                                    @click="window.installAirelPwa && window.installAirelPwa()"
                                    class="shrink-0 rounded-md bg-[#111111] px-3 py-1.5 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                                >
                                    {{ __('Install App') }}
                                </button>
                                <span
                                    x-show="!canInstall"
                                    class="font-mono text-[10px] text-[#71717A]"
                                    x-text="installed ? @js(__('Installed')) : @js(__('Use browser Add to Home Screen'))"
                                ></span>
                            </div>
                        </section>

                    {{-- TAB 3: SHARED LINKS --}}
                    @elseif ($settingsTab === 'sharing')
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs text-[#71717A]">
                                {{ __('Manage every note in :workspace with an active public link.', ['workspace' => $workspace->name]) }}
                            </p>
                            @if ($sharedCount > 0)
                                <button
                                    type="button"
                                    wire:click="revokeAllSharedLinks"
                                    class="shrink-0 rounded-md border border-[#EBEBEA] px-2.5 py-1 text-[11px] font-medium text-[#B91C1C] transition hover:border-[#B91C1C] hover:bg-[#FEE2E2]"
                                >
                                    {{ __('Revoke All') }}
                                </button>
                            @endif
                        </div>

                        @if ($this->sharedPages->isEmpty())
                            <div class="rounded-lg border border-dashed border-[#EBEBEA] bg-[#FBFBFA] px-4 py-10 text-center">
                                <p class="text-xs font-medium text-[#111111]">{{ __('No active shared links') }}</p>
                                <p class="mt-1 text-xs text-[#71717A]">
                                    {{ __('Open any note and click Share to generate a View Only or Can Edit link.') }}
                                </p>
                            </div>
                        @else
                            <div class="space-y-2.5">
                                @foreach ($this->sharedPages as $sPage)
                                    <div wire:key="shared-row-{{ $sPage->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                        <button
                                            type="button"
                                            wire:click="selectPage({{ $sPage->id }}); closeSettingsModal()"
                                            class="flex min-w-0 flex-1 items-center gap-2 text-left text-xs font-medium text-[#111111] hover:underline"
                                        >
                                            <span aria-hidden="true">{{ $sPage->icon ?: '📄' }}</span>
                                            <span class="truncate">{{ $sPage->title }}</span>
                                        </button>

                                        <div class="flex items-center gap-1.5">
                                            <label for="shared-perm-{{ $sPage->id }}" class="sr-only">{{ __('Link Permission') }}</label>
                                            <select
                                                id="shared-perm-{{ $sPage->id }}"
                                                wire:change="updatePageSharePermission({{ $sPage->id }}, $event.target.value)"
                                                class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[11px] text-[#111111] focus:border-[#111111]"
                                            >
                                                <option value="view" @selected($sPage->share_permission?->value === 'view')>{{ __('Can View') }}</option>
                                                <option value="edit" @selected($sPage->share_permission?->value === 'edit')>{{ __('Can Edit') }}</option>
                                            </select>

                                            <button
                                                type="button"
                                                @click="copyShareUrl({{ $sPage->id }}, @js($sPage->shareUrl()))"
                                                class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 font-mono text-[10px] font-medium text-[#111111] transition hover:border-[#111111]"
                                                x-text="copiedId === {{ $sPage->id }} ? @js(__('Copied')) : @js(__('Copy'))"
                                            >{{ __('Copy') }}</button>

                                            <button
                                                type="button"
                                                wire:click="revokePageShare({{ $sPage->id }})"
                                                class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[11px] text-[#71717A] transition hover:border-[#B91C1C] hover:text-[#B91C1C]"
                                            >{{ __('Revoke') }}</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                    {{-- TAB 3: TAGS --}}
                    @elseif ($settingsTab === 'tags')
                        <form wire:submit="createWorkspaceTag" class="space-y-3 rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-4">
                            <p class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Create Tag') }}</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <label for="settings-new-tag-name" class="sr-only">{{ __('Tag') }}</label>
                                <input
                                    id="settings-new-tag-name"
                                    type="text"
                                    wire:model="settingsNewTagName"
                                    placeholder="Architecture, Riset, Kuliah..."
                                    class="min-h-[36px] min-w-[160px] flex-1 rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1 text-xs text-[#111111] placeholder:text-[#71717A] focus:border-[#111111]"
                                >
                                <button
                                    type="submit"
                                    class="min-h-[36px] rounded-md bg-[#111111] px-3 py-1 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                                >
                                    {{ __('Add Tag') }}
                                </button>
                            </div>
                            @error('settingsNewTagName')
                                <p class="text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                            @enderror

                            <div class="flex items-center gap-2">
                                <span class="text-[11px] text-[#71717A]">{{ __('Color:') }}</span>
                                <div class="flex items-center gap-1.5" role="radiogroup" aria-label="{{ __('Color:') }}">
                                    @foreach ($tagColorOptions as $hex)
                                        <button
                                            type="button"
                                            wire:click="$set('settingsNewTagColor', '{{ $hex }}')"
                                            aria-label="Color {{ $hex }}"
                                            aria-checked="{{ $settingsNewTagColor === $hex ? 'true' : 'false' }}"
                                            role="radio"
                                            class="h-5 w-5 rounded-full border-2 transition {{ $settingsNewTagColor === $hex ? 'border-[#111111] scale-110' : 'border-transparent' }}"
                                            style="background-color: {{ $hex }}"
                                        ></button>
                                    @endforeach
                                </div>
                            </div>
                        </form>

                        @if ($this->managedTags->isEmpty())
                            <div class="rounded-lg border border-dashed border-[#EBEBEA] bg-[#FBFBFA] px-4 py-8 text-center">
                                <p class="text-xs font-medium text-[#111111]">{{ __('No tags yet') }}</p>
                                <p class="mt-1 text-xs text-[#71717A]">{{ __('Create tags above to filter notes across Database & Kanban views.') }}</p>
                            </div>
                        @else
                            <div class="divide-y divide-[#EBEBEA] rounded-lg border border-[#EBEBEA]">
                                @foreach ($this->managedTags as $tag)
                                    <div wire:key="managed-tag-{{ $tag->id }}" class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                                        <div class="flex items-center gap-2">
                                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $tag->color }}" aria-hidden="true"></span>
                                            <span class="text-xs font-medium text-[#111111]">{{ $tag->name }}</span>
                                            <span class="font-mono text-[10px] text-[#71717A]">{{ $tag->pages_count }} {{ __('Pages') }}</span>
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="deleteWorkspaceTag({{ $tag->id }})"
                                            class="rounded px-2 py-1 text-[11px] text-[#71717A] transition hover:bg-[#FEE2E2] hover:text-[#B91C1C]"
                                        >
                                            {{ __('Delete') }}
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                    {{-- TAB 5: TRASH / RECENTLY DELETED --}}
                    @elseif ($settingsTab === 'trash')
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs text-[#71717A]">
                                {{ __('Restore deleted pages or remove them permanently.') }}
                            </p>
                            @if ($trashCount > 0)
                                <button
                                    type="button"
                                    wire:click="emptyTrash"
                                    class="shrink-0 rounded-md border border-[#EBEBEA] px-2.5 py-1 text-[11px] font-medium text-[#B91C1C] transition hover:border-[#B91C1C] hover:bg-[#FEE2E2]"
                                >
                                    {{ __('Empty Trash') }}
                                </button>
                            @endif
                        </div>

                        @if ($this->trashedPages->isEmpty())
                            <div class="rounded-lg border border-dashed border-[#EBEBEA] bg-[#FBFBFA] px-4 py-10 text-center">
                                <p class="text-xs font-medium text-[#111111]">{{ __('Trash is empty') }}</p>
                                <p class="mt-1 text-xs text-[#71717A]">
                                    {{ __('Deleted notes appear here so you can restore them anytime.') }}
                                </p>
                            </div>
                        @else
                            <div class="divide-y divide-[#EBEBEA] rounded-lg border border-[#EBEBEA]">
                                @foreach ($this->trashedPages as $trashed)
                                    <div wire:key="trashed-row-{{ $trashed->id }}" class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5">
                                        <div class="min-w-0 flex-1">
                                            <p class="flex items-center gap-2 text-xs font-medium text-[#111111]">
                                                <span aria-hidden="true">{{ $trashed->icon ?: '📄' }}</span>
                                                <span class="truncate">{{ $trashed->title }}</span>
                                            </p>
                                            @if ($trashed->deleted_at)
                                                <p class="mt-0.5 font-mono text-[10px] text-[#71717A]">
                                                    {{ __('Deleted') }} {{ $trashed->deleted_at->diffForHumans() }}
                                                </p>
                                            @endif
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1.5">
                                            <button
                                                type="button"
                                                wire:click="restoreTrashedPage({{ $trashed->id }})"
                                                class="rounded border border-[#111111] bg-[#FFFFFF] px-2.5 py-1 text-[11px] font-medium text-[#111111] transition hover:bg-[#111111] hover:text-[#FFFFFF]"
                                            >
                                                {{ __('Restore') }}
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="forceDeleteTrashedPage({{ $trashed->id }})"
                                                class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[11px] text-[#71717A] transition hover:border-[#B91C1C] hover:text-[#B91C1C]"
                                            >
                                                {{ __('Delete Forever') }}
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                    {{-- TAB 6: ACCOUNT & SECURITY --}}
                    @else
                        <form
                            wire:submit="updateAccountProfile"
                            x-data="{
                                originalEmail: @js(strtolower((string) auth()->user()?->email)),
                                emailChanged: @js($errors->has('settingsProfileCurrentPassword')),
                            }"
                            class="space-y-3.5"
                        >
                            <h4 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Profile') }}</h4>
                            <div>
                                <label for="settings-profile-name" class="mb-1 block text-xs font-medium text-[#111111]">{{ __('Full name') }}</label>
                                <input
                                    id="settings-profile-name"
                                    type="text"
                                    wire:model="settingsProfileName"
                                    class="min-h-[38px] w-full rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1.5 text-xs text-[#111111] focus:border-[#111111]"
                                >
                                @error('settingsProfileName')
                                    <p class="mt-1 text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                                    <label for="settings-profile-email" class="block text-xs font-medium text-[#111111]">{{ __('Email address') }}</label>
                                    @if (auth()->user()?->hasVerifiedEmail())
                                        <span class="rounded bg-[#DCFCE7] px-1.5 py-0.5 font-mono text-[10px] font-medium text-[#166534]">{{ __('Verified') }}</span>
                                    @else
                                        <div class="flex items-center gap-2">
                                            <span class="rounded bg-[#FEF3C7] px-1.5 py-0.5 font-mono text-[10px] font-medium text-[#92400E]">{{ __('Unverified') }}</span>
                                            <button
                                                type="button"
                                                wire:click="sendAccountEmailVerification"
                                                class="text-[11px] font-medium text-[#111111] underline underline-offset-2 hover:text-[#52525B]"
                                            >
                                                {{ __('Send verification email') }}
                                            </button>
                                        </div>
                                    @endif
                                </div>
                                <input
                                    id="settings-profile-email"
                                    type="email"
                                    wire:model="settingsProfileEmail"
                                    @input="emailChanged = $event.target.value.trim().toLowerCase() !== originalEmail"
                                    class="min-h-[38px] w-full rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1.5 text-xs text-[#111111] focus:border-[#111111]"
                                >
                                @error('settingsProfileEmail')
                                    <p class="mt-1 text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div x-show="emailChanged" x-cloak class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                <label for="settings-profile-current-password" class="mb-1 block text-xs font-medium text-[#111111]">{{ __('Current password to confirm email change') }}</label>
                                <input
                                    id="settings-profile-current-password"
                                    type="password"
                                    wire:model="settingsProfileCurrentPassword"
                                    autocomplete="current-password"
                                    placeholder="{{ __('Enter your password') }}"
                                    class="min-h-[38px] w-full rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1.5 text-xs text-[#111111] focus:border-[#111111]"
                                >
                                @error('settingsProfileCurrentPassword')
                                    <p class="mt-1 text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <button
                                    type="submit"
                                    class="min-h-[38px] rounded-md bg-[#111111] px-3.5 py-1.5 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                                >
                                    {{ __('Save Profile') }}
                                </button>
                            </div>
                        </form>

                        <form wire:submit="updateAccountPassword" class="space-y-3.5 border-t border-[#EBEBEA] pt-5">
                            <h4 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Change Password') }}</h4>
                            <div>
                                <label for="settings-current-password" class="mb-1 block text-xs font-medium text-[#111111]">{{ __('Current password') }}</label>
                                <input
                                    id="settings-current-password"
                                    type="password"
                                    wire:model="settingsCurrentPassword"
                                    autocomplete="current-password"
                                    class="min-h-[38px] w-full rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1.5 text-xs text-[#111111] focus:border-[#111111]"
                                >
                                @error('settingsCurrentPassword')
                                    <p class="mt-1 text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="settings-new-password" class="mb-1 block text-xs font-medium text-[#111111]">{{ __('New password') }}</label>
                                    <input
                                        id="settings-new-password"
                                        type="password"
                                        wire:model="settingsNewPassword"
                                        autocomplete="new-password"
                                        class="min-h-[38px] w-full rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1.5 text-xs text-[#111111] focus:border-[#111111]"
                                    >
                                    @error('settingsNewPassword')
                                        <p class="mt-1 text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="settings-new-password-confirm" class="mb-1 block text-xs font-medium text-[#111111]">{{ __('Confirm password') }}</label>
                                    <input
                                        id="settings-new-password-confirm"
                                        type="password"
                                        wire:model="settingsNewPasswordConfirmation"
                                        autocomplete="new-password"
                                        class="min-h-[38px] w-full rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1.5 text-xs text-[#111111] focus:border-[#111111]"
                                    >
                                </div>
                            </div>

                            <div>
                                <button
                                    type="submit"
                                    class="min-h-[38px] rounded-md border border-[#111111] bg-[#FFFFFF] px-3.5 py-1.5 text-xs font-medium text-[#111111] transition hover:bg-[#F4F4F5]"
                                >
                                    {{ __('Update Password') }}
                                </button>
                            </div>
                        </form>

                        {{-- Active Sessions Control --}}
                        <section aria-label="{{ __('Active Sessions') }}" class="border-t border-[#EBEBEA] pt-5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <h4 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Active Sessions') }}</h4>
                                    <p class="mt-1 text-xs text-[#71717A]">
                                        {{ __('Sign out from all other browsers and devices while keeping this session active.') }}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    wire:click="signOutOtherSessions"
                                    class="shrink-0 rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1.5 text-xs font-medium text-[#111111] transition hover:border-[#111111]"
                                >
                                    {{ __('Sign out other devices') }}
                                </button>
                            </div>
                        </section>

                        {{-- Optional Idle Auto-Logout Timeout --}}
                        <section aria-label="{{ __('Idle Auto-Logout') }}" class="border-t border-[#EBEBEA] pt-5">
                            <h4 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Idle Auto-Logout') }}</h4>
                            <p class="mt-1 text-xs text-[#71717A]">
                                {{ __('Automatically sign out after inactivity (shows a 60-second warning first so you never lose work).') }}
                            </p>
                            <div class="mt-2.5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                @foreach ([0 => __('Off'), 15 => '15 min', 30 => '30 min', 60 => '60 min'] as $mins => $label)
                                    <button
                                        type="button"
                                        wire:click="updateIdleTimeout({{ $mins }})"
                                        aria-pressed="{{ $settingsIdleTimeout === $mins ? 'true' : 'false' }}"
                                        class="rounded-md border px-2.5 py-1.5 text-xs font-medium transition {{ $settingsIdleTimeout === $mins ? 'border-[#111111] bg-[#111111] text-[#FFFFFF]' : 'border-[#EBEBEA] bg-[#FFFFFF] text-[#111111] hover:bg-[#F4F4F5]' }}"
                                    >{{ $label }}</button>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
