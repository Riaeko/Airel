@if ($showSettingsModal)
    @php
        $sharedCount = $this->sharedPages->count();
        $tagCount = $this->managedTags->count();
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
                    <h2 id="settings-modal-title" class="text-xs font-semibold tracking-tight text-[#111111]">Settings</h2>
                    <p class="mt-0.5 truncate font-mono text-[10px] text-[#71717A]">{{ $workspace->name }}</p>
                </div>

                @php
                    $tabs = [
                        ['id' => 'workspace', 'label' => 'Workspace', 'count' => null],
                        ['id' => 'sharing', 'label' => 'Shared Links', 'count' => $sharedCount],
                        ['id' => 'tags', 'label' => 'Tags', 'count' => $tagCount],
                        ['id' => 'account', 'label' => 'Account', 'count' => null],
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
                            Workspace Settings
                        @elseif ($settingsTab === 'sharing')
                            Shared Links
                        @elseif ($settingsTab === 'tags')
                            Tags & Taxonomy
                        @else
                            Account & Security
                        @endif
                    </h3>
                    <button
                        type="button"
                        wire:click="closeSettingsModal"
                        aria-label="Close settings"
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
                        <form wire:submit="renameWorkspace" class="space-y-3">
                            <div>
                                <label for="settings-workspace-name" class="mb-1.5 block text-xs font-medium text-[#111111]">Workspace name</label>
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
                                        Save
                                    </button>
                                </div>
                                @error('settingsWorkspaceName')
                                    <p class="mt-1 text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        </form>

                        {{-- Workspace Overview & AI Diagnostics --}}
                        <section aria-label="Workspace overview" class="border-t border-[#EBEBEA] pt-5">
                            <h4 class="mb-3 font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">Vault Diagnostics</h4>
                            <dl class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                <div class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                    <dt class="text-[11px] text-[#71717A]">Pages</dt>
                                    <dd class="mt-1 font-mono text-base font-semibold text-[#111111]">{{ $this->workspaceStats['pages'] }}</dd>
                                </div>
                                <div class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                    <dt class="text-[11px] text-[#71717A]">Links</dt>
                                    <dd class="mt-1 font-mono text-base font-semibold text-[#111111]">{{ $this->workspaceStats['links'] }}</dd>
                                </div>
                                <div class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                    <dt class="text-[11px] text-[#71717A]">Orphans</dt>
                                    <dd class="mt-1 font-mono text-base font-semibold text-[#111111]">{{ $this->workspaceStats['orphans'] }}</dd>
                                </div>
                                <div class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                    <dt class="text-[11px] text-[#71717A]">Shared</dt>
                                    <dd class="mt-1 font-mono text-base font-semibold text-[#111111]">{{ $sharedCount }}</dd>
                                </div>
                            </dl>

                            <div class="mt-3 flex items-center justify-between rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] px-3.5 py-2.5 text-xs">
                                <span class="text-[#52525B]">AI Provider</span>
                                <span class="inline-flex items-center gap-1.5 font-mono text-[11px] text-[#111111]">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $groqConfigured ? 'bg-[#10B981]' : 'bg-[#B45309]' }}" aria-hidden="true"></span>
                                    {{ config('ai.default', 'groq') }} ({{ $groqConfigured ? 'API key configured' : 'fallback mode' }})
                                </span>
                            </div>
                        </section>

                        {{-- Danger Zone --}}
                        <section aria-label="Danger zone" class="border-t border-[#EBEBEA] pt-5">
                            <h4 class="text-xs font-semibold text-[#B91C1C]">Danger Zone</h4>
                            <p class="mt-1 text-xs text-[#71717A]">
                                Deleting this workspace removes all of its pages, links, tags, and cached AI insights permanently.
                            </p>

                            @if (! $canDeleteWorkspace)
                                <p class="mt-3 rounded-md border border-[#EBEBEA] bg-[#FBFBFA] px-3 py-2 text-[11px] text-[#71717A]">
                                    Create another workspace before deleting this one. At least one workspace must remain.
                                </p>
                            @elseif (! $confirmingDeleteWorkspace)
                                <button
                                    type="button"
                                    wire:click="$set('confirmingDeleteWorkspace', true)"
                                    class="mt-3 rounded-md border border-[#B91C1C] bg-[#FFFFFF] px-3 py-1.5 text-xs font-medium text-[#B91C1C] transition hover:bg-[#FEE2E2]"
                                >
                                    Delete Workspace
                                </button>
                            @else
                                <div class="mt-3 flex flex-wrap items-center gap-2 rounded-md border border-[#B91C1C] bg-[#FEE2E2]/40 p-3">
                                    <span class="text-xs font-medium text-[#991B1B]">Permanently delete "{{ $workspace->name }}"?</span>
                                    <div class="ml-auto flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="$set('confirmingDeleteWorkspace', false)"
                                            class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2.5 py-1 text-xs text-[#111111] hover:bg-[#F4F4F5]"
                                        >Cancel</button>
                                        <button
                                            type="button"
                                            wire:click="deleteCurrentWorkspace"
                                            class="rounded bg-[#B91C1C] px-2.5 py-1 text-xs font-medium text-[#FFFFFF] hover:bg-[#991B1B]"
                                        >Confirm Delete</button>
                                    </div>
                                </div>
                            @endif
                        </section>

                    {{-- TAB 2: SHARED LINKS --}}
                    @elseif ($settingsTab === 'sharing')
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs text-[#71717A]">
                                Manage every note in {{ $workspace->name }} with an active public link.
                            </p>
                            @if ($sharedCount > 0)
                                <button
                                    type="button"
                                    wire:click="revokeAllSharedLinks"
                                    class="shrink-0 rounded-md border border-[#EBEBEA] px-2.5 py-1 text-[11px] font-medium text-[#B91C1C] transition hover:border-[#B91C1C] hover:bg-[#FEE2E2]"
                                >
                                    Revoke All
                                </button>
                            @endif
                        </div>

                        @if ($this->sharedPages->isEmpty())
                            <div class="rounded-lg border border-dashed border-[#EBEBEA] bg-[#FBFBFA] px-4 py-10 text-center">
                                <p class="text-xs font-medium text-[#111111]">No active shared links</p>
                                <p class="mt-1 text-xs text-[#71717A]">
                                    Open any note and click Share to generate a View Only or Can Edit link.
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
                                            <label for="shared-perm-{{ $sPage->id }}" class="sr-only">Permission for {{ $sPage->title }}</label>
                                            <select
                                                id="shared-perm-{{ $sPage->id }}"
                                                wire:change="updatePageSharePermission({{ $sPage->id }}, $event.target.value)"
                                                class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[11px] text-[#111111] focus:border-[#111111]"
                                            >
                                                <option value="view" @selected($sPage->share_permission?->value === 'view')>Can View</option>
                                                <option value="edit" @selected($sPage->share_permission?->value === 'edit')>Can Edit</option>
                                            </select>

                                            <button
                                                type="button"
                                                @click="copyShareUrl({{ $sPage->id }}, @js($sPage->shareUrl()))"
                                                class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 font-mono text-[10px] font-medium text-[#111111] transition hover:border-[#111111]"
                                                x-text="copiedId === {{ $sPage->id }} ? 'Copied' : 'Copy'"
                                            >Copy</button>

                                            <button
                                                type="button"
                                                wire:click="revokePageShare({{ $sPage->id }})"
                                                class="rounded border border-[#EBEBEA] bg-[#FFFFFF] px-2 py-1 text-[11px] text-[#71717A] transition hover:border-[#B91C1C] hover:text-[#B91C1C]"
                                            >Revoke</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                    {{-- TAB 3: TAGS --}}
                    @elseif ($settingsTab === 'tags')
                        <form wire:submit="createWorkspaceTag" class="space-y-3 rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-4">
                            <p class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">Create Tag</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <label for="settings-new-tag-name" class="sr-only">Tag name</label>
                                <input
                                    id="settings-new-tag-name"
                                    type="text"
                                    wire:model="settingsNewTagName"
                                    placeholder="e.g. Architecture, Exam Prep"
                                    class="min-h-[36px] min-w-[160px] flex-1 rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1 text-xs text-[#111111] placeholder:text-[#71717A] focus:border-[#111111]"
                                >
                                <button
                                    type="submit"
                                    class="min-h-[36px] rounded-md bg-[#111111] px-3 py-1 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                                >
                                    Add Tag
                                </button>
                            </div>
                            @error('settingsNewTagName')
                                <p class="text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                            @enderror

                            <div class="flex items-center gap-2">
                                <span class="text-[11px] text-[#71717A]">Color:</span>
                                <div class="flex items-center gap-1.5" role="radiogroup" aria-label="Tag color">
                                    @foreach ($tagColorOptions as $hex)
                                        <button
                                            type="button"
                                            wire:click="$set('settingsNewTagColor', '{{ $hex }}')"
                                            aria-label="Select color {{ $hex }}"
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
                                <p class="text-xs font-medium text-[#111111]">No tags yet</p>
                                <p class="mt-1 text-xs text-[#71717A]">Create tags above to filter notes across Database & Kanban views.</p>
                            </div>
                        @else
                            <div class="divide-y divide-[#EBEBEA] rounded-lg border border-[#EBEBEA]">
                                @foreach ($this->managedTags as $tag)
                                    <div wire:key="managed-tag-{{ $tag->id }}" class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                                        <div class="flex items-center gap-2">
                                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $tag->color }}" aria-hidden="true"></span>
                                            <span class="text-xs font-medium text-[#111111]">{{ $tag->name }}</span>
                                            <span class="font-mono text-[10px] text-[#71717A]">{{ $tag->pages_count }} {{ Str::plural('page', $tag->pages_count) }}</span>
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="deleteWorkspaceTag({{ $tag->id }})"
                                            class="rounded px-2 py-1 text-[11px] text-[#71717A] transition hover:bg-[#FEE2E2] hover:text-[#B91C1C]"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                    {{-- TAB 4: ACCOUNT & SECURITY --}}
                    @else
                        <form wire:submit="updateAccountProfile" class="space-y-3.5">
                            <h4 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">Profile</h4>
                            <div>
                                <label for="settings-profile-name" class="mb-1 block text-xs font-medium text-[#111111]">Full name</label>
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
                                <label for="settings-profile-email" class="mb-1 block text-xs font-medium text-[#111111]">Email address</label>
                                <input
                                    id="settings-profile-email"
                                    type="email"
                                    wire:model="settingsProfileEmail"
                                    class="min-h-[38px] w-full rounded-md border border-[#EBEBEA] bg-[#FFFFFF] px-3 py-1.5 text-xs text-[#111111] focus:border-[#111111]"
                                >
                                @error('settingsProfileEmail')
                                    <p class="mt-1 text-[11px] text-[#B91C1C]" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <button
                                    type="submit"
                                    class="min-h-[38px] rounded-md bg-[#111111] px-3.5 py-1.5 text-xs font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                                >
                                    Save Profile
                                </button>
                            </div>
                        </form>

                        <form wire:submit="updateAccountPassword" class="space-y-3.5 border-t border-[#EBEBEA] pt-5">
                            <h4 class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">Change Password</h4>
                            <div>
                                <label for="settings-current-password" class="mb-1 block text-xs font-medium text-[#111111]">Current password</label>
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
                                    <label for="settings-new-password" class="mb-1 block text-xs font-medium text-[#111111]">New password</label>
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
                                    <label for="settings-new-password-confirm" class="mb-1 block text-xs font-medium text-[#111111]">Confirm password</label>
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
                                    Update Password
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
