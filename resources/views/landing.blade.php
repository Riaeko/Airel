<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light" data-accent="mono">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <script>
        (function () {
            try {
                var t = localStorage.getItem('airel.theme');
                if (t) document.documentElement.dataset.theme = t;
                var a = localStorage.getItem('airel.accent');
                if (a) document.documentElement.dataset.accent = a;
            } catch (e) {}
        })();
    </script>
    <title>Airel | {{ __('Structured notes, visual map, and AI co-pilot') }}</title>
    <meta name="description" content="{{ __('Write structured Markdown notes, connect ideas with bidirectional links, organize plans in Kanban, and query your workspace with Groq AI.') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body
    x-data="{
        theme: document.documentElement.dataset.theme || 'light',
        previewTab: 'document',
        taskDone: true,
        cycleTheme() {
            const order = ['light', 'dark', 'sepia'];
            const next = order[(order.indexOf(this.theme) + 1) % order.length];
            this.theme = next;
            document.documentElement.dataset.theme = next;
            try { localStorage.setItem('airel.theme', next); } catch (e) {}
        }
    }"
    class="min-h-screen bg-[#FFFFFF] text-[#111111] antialiased"
>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-[#111111] focus:px-3.5 focus:py-2 focus:text-xs focus:font-medium focus:text-[#FFFFFF]">
        {{ __('Skip to content') }}
    </a>

    {{-- Top Navigation --}}
    <header class="sticky top-0 z-30 border-b border-[#EBEBEA] bg-[#FFFFFF]/95 backdrop-blur-xs">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#111111] font-mono text-sm font-semibold text-[#FFFFFF]" aria-hidden="true">A</span>
                <span class="text-base font-semibold tracking-tight text-[#111111]">Airel</span>
            </a>

            <nav aria-label="{{ __('Primary navigation') }}" class="flex items-center gap-2 sm:gap-3">
                <div class="flex items-center rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-0.5 font-mono text-[11px]" role="group" aria-label="{{ __('Language') }}">
                    @foreach (['en' => 'EN', 'id' => 'ID'] as $code => $label)
                        <form method="POST" action="{{ route('locale.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="{{ $code }}">
                            <button
                                type="submit"
                                class="min-h-[32px] rounded-md px-2.5 font-medium transition {{ app()->getLocale() === $code ? 'bg-[#111111] text-[#FFFFFF]' : 'text-[#52525B] hover:text-[#111111]' }}"
                            >{{ $label }}</button>
                        </form>
                    @endforeach
                </div>

                <button
                    type="button"
                    @click="cycleTheme()"
                    aria-label="{{ __('Switch theme') }}"
                    title="{{ __('Switch theme') }}"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#EBEBEA] bg-[#FFFFFF] text-[#52525B] transition hover:border-[#111111] hover:text-[#111111]"
                >
                    <svg x-show="theme === 'light'" class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <circle cx="10" cy="10" r="3.5" />
                        <path d="M10 2.5v2M10 15.5v2M2.5 10h2M15.5 10h2M4.7 4.7l1.4 1.4M13.9 13.9l1.4 1.4M15.3 4.7l-1.4 1.4M6.1 13.9l-1.4 1.4" stroke-linecap="round" />
                    </svg>
                    <svg x-show="theme === 'dark'" x-cloak class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M15.8 12.6A6.5 6.5 0 0 1 7.4 4.2a6.5 6.5 0 1 0 8.4 8.4Z" stroke-linejoin="round" />
                    </svg>
                    <svg x-show="theme === 'sepia'" x-cloak class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M4 4.5h5a2 2 0 0 1 2 2v9.5H5.5A1.5 1.5 0 0 1 4 14.5v-10ZM16 4.5h-5a2 2 0 0 0-2 2v9.5h5.5a1.5 1.5 0 0 0 1.5-1.5v-10Z" stroke-linejoin="round" />
                    </svg>
                </button>

                <a
                    href="{{ route('login') }}"
                    class="inline-flex min-h-[40px] items-center rounded-lg px-3 text-sm font-medium text-[#52525B] transition hover:bg-[#F4F4F5] hover:text-[#111111]"
                >
                    {{ __('Sign in') }}
                </a>

                <a
                    href="{{ route('register') }}"
                    class="hidden min-h-[40px] items-center rounded-lg bg-[#111111] px-4 text-sm font-medium text-[#FFFFFF] transition hover:bg-[#27272A] sm:inline-flex"
                >
                    {{ __('Get started') }}
                </a>
            </nav>
        </div>
    </header>

    <main id="main-content">
        {{-- First Viewport: Thesis + Interactive Live Workspace Preview --}}
        <section class="mx-auto max-w-6xl px-4 pb-16 pt-10 sm:px-6 sm:pb-24 sm:pt-16 lg:px-8 lg:pt-20">
            <div class="grid grid-cols-1 items-start gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-5 lg:pt-4">
                    <h1 class="text-[clamp(2rem,4.5vw,3.25rem)] font-semibold leading-[1.08] tracking-[-0.03em] text-[#111111]">
                        {{ __('Write structured notes. See how every idea connects.') }}
                    </h1>
                    <p class="mt-5 max-w-[46ch] text-base leading-relaxed text-[#52525B]">
                        {{ __('Airel brings Markdown documents, nested plans, bidirectional wiki-links, an interactive note map, Kanban status tracking, and a Groq AI co-pilot into one fast workspace.') }}
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                        <a
                            href="{{ route('register') }}"
                            class="inline-flex min-h-[46px] items-center justify-center rounded-lg bg-[#111111] px-5 text-sm font-medium text-[#FFFFFF] transition hover:bg-[#27272A] active:bg-[#09090B]"
                        >
                            {{ __('Create free workspace') }}
                        </a>
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex min-h-[46px] items-center justify-center rounded-lg border border-[#D4D4D8] bg-[#FFFFFF] px-5 text-sm font-medium text-[#111111] transition hover:border-[#111111] hover:bg-[#F4F4F5]"
                        >
                            {{ __('Sign in') }}
                        </a>
                    </div>

                    <dl class="mt-10 grid grid-cols-2 gap-x-6 gap-y-4 border-t border-[#EBEBEA] pt-6 text-xs">
                        <div>
                            <dt class="font-medium text-[#111111]">{{ __('Plain Markdown files') }}</dt>
                            <dd class="mt-0.5 text-[#52525B]">{{ __('Import .md notes or export your full workspace as a .zip anytime.') }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-[#111111]">{{ __('Desktop & mobile PWA') }}</dt>
                            <dd class="mt-0.5 text-[#52525B]">{{ __('Install on your phone or desktop with Light, Dark, and Sepia themes.') }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- Interactive Miniature Workspace Preview (Synthetic Demo) --}}
                <div class="lg:col-span-7">
                    <div class="overflow-hidden rounded-2xl border border-[#EBEBEA] bg-[#FBFBFA] shadow-[0_18px_50px_-24px_rgba(17,17,17,0.18)]">
                        {{-- Preview Top Chrome --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#EBEBEA] bg-[#FFFFFF] px-4 py-2.5">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-[11px] font-medium text-[#111111]">Airel</span>
                                <span class="text-xs text-[#D4D4D8]" aria-hidden="true">/</span>
                                <span class="text-xs text-[#52525B]">{{ __('Interactive preview') }}</span>
                            </div>

                            <div class="flex items-center rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-0.5" role="tablist" aria-label="{{ __('Preview workspace views') }}">
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="previewTab === 'document' ? 'true' : 'false'"
                                    @click="previewTab = 'document'"
                                    :class="previewTab === 'document' ? 'bg-[#111111] text-[#FFFFFF]' : 'text-[#52525B] hover:text-[#111111]'"
                                    class="min-h-[32px] rounded-md px-2.5 text-xs font-medium transition"
                                >{{ __('Editor') }}</button>
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="previewTab === 'graph' ? 'true' : 'false'"
                                    @click="previewTab = 'graph'"
                                    :class="previewTab === 'graph' ? 'bg-[#111111] text-[#FFFFFF]' : 'text-[#52525B] hover:text-[#111111]'"
                                    class="min-h-[32px] rounded-md px-2.5 text-xs font-medium transition"
                                >{{ __('Knowledge Graph') }}</button>
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="previewTab === 'kanban' ? 'true' : 'false'"
                                    @click="previewTab = 'kanban'"
                                    :class="previewTab === 'kanban' ? 'bg-[#111111] text-[#FFFFFF]' : 'text-[#52525B] hover:text-[#111111]'"
                                    class="min-h-[32px] rounded-md px-2.5 text-xs font-medium transition"
                                >{{ __('Kanban') }}</button>
                            </div>
                        </div>

                        {{-- Preview Body: Document Mode --}}
                        <div x-show="previewTab === 'document'" class="grid grid-cols-1 sm:grid-cols-12">
                            <div class="hidden border-r border-[#EBEBEA] bg-[#FBFBFA] p-3.5 sm:col-span-4 sm:block">
                                <p class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Pages') }}</p>
                                <ul class="mt-2.5 space-y-1 text-xs">
                                    <li class="rounded-md bg-[#EBEBEA] px-2.5 py-1.5 font-medium text-[#111111]">Q4 Release Plan</li>
                                    <li class="pl-4 text-[#52525B]">
                                        <span class="block rounded-md px-2 py-1">API Migration Spec</span>
                                    </li>
                                    <li class="pl-4 text-[#52525B]">
                                        <span class="block rounded-md px-2 py-1">Database Indexing</span>
                                    </li>
                                    <li class="px-2.5 py-1.5 text-[#52525B]">Study Notes: Indexing</li>
                                    <li class="px-2.5 py-1.5 text-[#52525B]">Deployment Checklist</li>
                                </ul>
                            </div>

                            <div class="bg-[#FFFFFF] p-5 sm:col-span-8 sm:p-6">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h2 class="text-lg font-semibold tracking-tight text-[#111111]">Q4 Release Plan</h2>
                                    <span class="rounded-md border border-[#EBEBEA] bg-[#FBFBFA] px-2 py-0.5 font-mono text-[10px] text-[#52525B]">{{ __('In Progress') }}</span>
                                </div>

                                <p class="mt-3 text-sm leading-relaxed text-[#52525B]">
                                    {{ __('Core rollout depends on') }}
                                    <span class="inline-flex items-center rounded border border-[#D4D4D8] bg-[#FBFBFA] px-1.5 py-0.5 font-mono text-[11px] font-medium text-[#111111]">[[API Migration Spec]]</span>
                                    {{ __('and verified query plans in') }}
                                    <span class="inline-flex items-center rounded border border-[#D4D4D8] bg-[#FBFBFA] px-1.5 py-0.5 font-mono text-[11px] font-medium text-[#111111]">[[Database Indexing]]</span>.
                                </p>

                                <div class="mt-4 space-y-2 border-t border-[#EBEBEA] pt-4 text-sm">
                                    <label class="flex cursor-pointer items-center gap-2.5 text-[#111111]">
                                        <input type="checkbox" x-model="taskDone" class="h-4 w-4 rounded border-[#D4D4D8]">
                                        <span :class="taskDone ? 'line-through text-[#71717A]' : ''">
                                            {{ __('Add composite search indexes on pages table') }}
                                        </span>
                                    </label>
                                    <label class="flex cursor-pointer items-center gap-2.5 text-[#111111]">
                                        <input type="checkbox" class="h-4 w-4 rounded border-[#D4D4D8]">
                                        <span>{{ __('Share final runbook with collaborators') }}</span>
                                    </label>
                                </div>

                                <div class="mt-5 rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                    <p class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Vault Co-Pilot') }}</p>
                                    <p class="mt-1 text-xs leading-relaxed text-[#52525B]">
                                        {{ __('2 incoming backlinks detected. Suggested link: [[Deployment Checklist]] matches rollout steps.') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Preview Body: Graph Mode --}}
                        <div x-show="previewTab === 'graph'" x-cloak class="bg-[#FFFFFF] p-5 sm:p-6">
                            <svg viewBox="0 0 640 280" class="h-auto w-full" role="img" aria-label="{{ __('Sample note relationship map') }}">
                                <line x1="160" y1="80" x2="320" y2="145" stroke="var(--airel-edge)" stroke-width="1.5" />
                                <line x1="320" y1="145" x2="490" y2="75" stroke="var(--airel-edge)" stroke-width="1.5" />
                                <line x1="320" y1="145" x2="480" y2="215" stroke="var(--airel-edge)" stroke-width="1.5" />
                                <line x1="160" y1="210" x2="320" y2="145" stroke="var(--airel-edge)" stroke-width="1.5" />

                                <g transform="translate(160, 80)">
                                    <circle r="18" fill="var(--airel-bg)" stroke="var(--airel-ink)" stroke-width="1.6" />
                                    <text text-anchor="middle" dy="0.35em" fill="var(--airel-ink)" font-family="JetBrains Mono, monospace" font-size="11" font-weight="600">1</text>
                                    <rect x="-66" y="25" width="132" height="22" rx="6" fill="var(--airel-surface)" stroke="var(--airel-border)" />
                                    <text y="39.5" text-anchor="middle" fill="var(--airel-ink)" font-family="Inter, sans-serif" font-size="11" font-weight="500">Q4 Release Plan</text>
                                </g>

                                <g transform="translate(320, 145)">
                                    <circle r="24" fill="none" stroke="var(--airel-accent)" stroke-width="1.2" stroke-dasharray="3 3" />
                                    <circle r="19" fill="var(--airel-accent)" />
                                    <text text-anchor="middle" dy="0.35em" fill="var(--airel-accent-fg)" font-family="JetBrains Mono, monospace" font-size="11" font-weight="600">2</text>
                                    <rect x="-74" y="27" width="148" height="22" rx="6" fill="var(--airel-surface)" stroke="var(--airel-accent)" />
                                    <text y="41.5" text-anchor="middle" fill="var(--airel-ink)" font-family="Inter, sans-serif" font-size="11" font-weight="600">API Migration Spec</text>
                                </g>

                                <g transform="translate(490, 75)">
                                    <circle r="18" fill="var(--airel-bg)" stroke="var(--airel-ink)" stroke-width="1.6" />
                                    <text text-anchor="middle" dy="0.35em" fill="var(--airel-ink)" font-family="JetBrains Mono, monospace" font-size="11" font-weight="600">3</text>
                                    <rect x="-70" y="25" width="140" height="22" rx="6" fill="var(--airel-surface)" stroke="var(--airel-border)" />
                                    <text y="39.5" text-anchor="middle" fill="var(--airel-ink)" font-family="Inter, sans-serif" font-size="11" font-weight="500">Database Indexing</text>
                                </g>

                                <g transform="translate(160, 210)">
                                    <circle r="18" fill="var(--airel-bg)" stroke="var(--airel-ink)" stroke-width="1.6" />
                                    <text text-anchor="middle" dy="0.35em" fill="var(--airel-ink)" font-family="JetBrains Mono, monospace" font-size="11" font-weight="600">4</text>
                                    <rect x="-72" y="25" width="144" height="22" rx="6" fill="var(--airel-surface)" stroke="var(--airel-border)" />
                                    <text y="39.5" text-anchor="middle" fill="var(--airel-ink)" font-family="Inter, sans-serif" font-size="11" font-weight="500">Deployment Checklist</text>
                                </g>

                                <g transform="translate(480, 215)">
                                    <circle r="17" fill="var(--airel-orphan-bg)" stroke="var(--airel-orphan-border)" stroke-width="1.5" stroke-dasharray="4 2" />
                                    <text text-anchor="middle" dy="0.35em" fill="var(--airel-orphan-ink)" font-family="JetBrains Mono, monospace" font-size="11" font-weight="600">5</text>
                                    <rect x="-66" y="24" width="132" height="22" rx="6" fill="var(--airel-orphan-bg)" stroke="var(--airel-orphan-border)" />
                                    <text y="38.5" text-anchor="middle" fill="var(--airel-orphan-ink)" font-family="Inter, sans-serif" font-size="11" font-weight="500">Security Notes</text>
                                </g>
                            </svg>
                            <p class="mt-2 text-center text-xs text-[#52525B]">
                                {{ __('Every [[Wiki-Link]] updates your map automatically. Drag nodes or arrange them in plan order.') }}
                            </p>
                        </div>

                        {{-- Preview Body: Kanban Mode --}}
                        <div x-show="previewTab === 'kanban'" x-cloak class="grid grid-cols-1 gap-3 bg-[#FFFFFF] p-5 sm:grid-cols-3 sm:p-6">
                            <div class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                <p class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Draft') }} (1)</p>
                                <div class="mt-2.5 rounded-md border border-[#EBEBEA] bg-[#FFFFFF] p-2.5">
                                    <p class="text-xs font-medium text-[#111111]">Security Notes</p>
                                    <p class="mt-1 font-mono text-[10px] text-[#71717A]">Engineering</p>
                                </div>
                            </div>
                            <div class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                <p class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('In Progress') }} (2)</p>
                                <div class="mt-2.5 space-y-2">
                                    <div class="rounded-md border border-[#EBEBEA] bg-[#FFFFFF] p-2.5">
                                        <p class="text-xs font-medium text-[#111111]">Q4 Release Plan</p>
                                        <p class="mt-1 font-mono text-[10px] text-[#71717A]">Planning</p>
                                    </div>
                                    <div class="rounded-md border border-[#EBEBEA] bg-[#FFFFFF] p-2.5">
                                        <p class="text-xs font-medium text-[#111111]">API Migration Spec</p>
                                        <p class="mt-1 font-mono text-[10px] text-[#71717A]">Architecture</p>
                                    </div>
                                </div>
                            </div>
                            <div class="rounded-lg border border-[#EBEBEA] bg-[#FBFBFA] p-3">
                                <p class="font-mono text-[10px] font-medium uppercase tracking-wider text-[#71717A]">{{ __('Completed') }} (1)</p>
                                <div class="mt-2.5 rounded-md border border-[#EBEBEA] bg-[#FFFFFF] p-2.5">
                                    <p class="text-xs font-medium text-[#111111]">Database Indexing</p>
                                    <p class="mt-1 font-mono text-[10px] text-[#71717A]">Performance</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 2: Editorial Workflow Breakdown (Varied Rhythm) --}}
        <section class="border-t border-[#EBEBEA] bg-[#FBFBFA]">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
                <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-12">
                    <div class="lg:col-span-5">
                        <h2 class="text-2xl font-semibold tracking-tight text-[#111111] sm:text-3xl">
                            {{ __('One note, four ways to work with it.') }}
                        </h2>
                        <p class="mt-3 text-sm leading-relaxed text-[#52525B]">
                            {{ __('Stop copying plans between a docs app, a graph tool, a task board, and an AI chat window. Every page in Airel updates all four views from the same Markdown source.') }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-x-8 gap-y-8 sm:grid-cols-2 lg:col-span-7">
                        <div class="border-t border-[#D4D4D8] pt-4">
                            <h3 class="text-sm font-semibold text-[#111111]">{{ __('Ordered hierarchy & sub-pages') }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-[#52525B]">
                                {{ __('Drag pages into custom execution order, nest sub-pages to arbitrary depth, or import .md files straight under any parent note.') }}
                            </p>
                        </div>

                        <div class="border-t border-[#D4D4D8] pt-4">
                            <h3 class="text-sm font-semibold text-[#111111]">{{ __('Groq AI vault co-pilot') }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-[#52525B]">
                                {{ __('Summarize notes, find missing [[Wiki-Links]], turn rough thoughts into clean outlines, generate study flashcards, and ask questions across your whole workspace.') }}
                            </p>
                        </div>

                        <div class="border-t border-[#D4D4D8] pt-4">
                            <h3 class="text-sm font-semibold text-[#111111]">{{ __('Selective sharing & collaboration') }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-[#52525B]">
                                {{ __('Keep notes private by default. Generate short 12-character read-only or collaborative edit links, and choose whether to include sub-pages.') }}
                            </p>
                        </div>

                        <div class="border-t border-[#D4D4D8] pt-4">
                            <h3 class="text-sm font-semibold text-[#111111]">{{ __('Built for phones and keyboards') }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-[#52525B]">
                                {{ __('Use Ctrl+K and keyboard shortcuts on desktop, or install the PWA with thumb-friendly bottom navigation and English or Bahasa Indonesia copy.') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 3: Direct Close --}}
        <section class="border-t border-[#EBEBEA] bg-[#FFFFFF]">
            <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 px-4 py-14 sm:flex-row sm:items-center sm:px-6 sm:py-16 lg:px-8">
                <div>
                    <h2 class="text-xl font-semibold tracking-tight text-[#111111] sm:text-2xl">
                        {{ __('Ready to organize your next project or study vault?') }}
                    </h2>
                    <p class="mt-1.5 text-sm text-[#52525B]">
                        {{ __('Create an account in seconds and start writing immediately.') }}
                    </p>
                </div>

                <div class="flex w-full flex-col gap-2.5 sm:w-auto sm:flex-row">
                    <a
                        href="{{ route('register') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-[#111111] px-5 text-sm font-medium text-[#FFFFFF] transition hover:bg-[#27272A]"
                    >
                        {{ __('Create free workspace') }}
                    </a>
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-[#D4D4D8] bg-[#FFFFFF] px-5 text-sm font-medium text-[#111111] transition hover:border-[#111111] hover:bg-[#F4F4F5]"
                    >
                        {{ __('Sign in') }}
                    </a>
                </div>
            </div>
        </section>
    </main>

    {{-- Minimal Honest Footer (Real Destinations Only) --}}
    <footer class="border-t border-[#EBEBEA] bg-[#FBFBFA]">
        <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-4 px-4 py-6 text-xs text-[#52525B] sm:flex-row sm:items-center sm:px-6 lg:px-8">
            <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded bg-[#111111] font-mono text-[11px] font-semibold text-[#FFFFFF]" aria-hidden="true">A</span>
                <span class="font-medium text-[#111111]">Airel</span>
            </div>

            <div class="flex flex-wrap items-center gap-5">
                <a href="{{ route('login') }}" class="hover:text-[#111111]">{{ __('Sign in') }}</a>
                <a href="{{ route('register') }}" class="hover:text-[#111111]">{{ __('Create account') }}</a>
                <a href="{{ route('password.request') }}" class="hover:text-[#111111]">{{ __('Reset password') }}</a>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
