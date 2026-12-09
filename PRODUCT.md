# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Primary users are solo builders, students, and developers organizing projects, technical documentation, study notes, and multi-step execution plans. They move between writing structured notes, mapping relationships across documents, tracking task progress, and reviewing material on both desktop browsers and mobile PWA.

## Product Purpose

Airel is a fast personal Knowledge OS that brings structured Markdown documents, bidirectional wiki-linking, an interactive note relationship map, status-driven database/Kanban views, and workspace-aware AI assistance into one focused workspace. Success means users can capture, organize, link, find, and share knowledge quickly without switching across separate note, graph, task, and AI tools.

## Positioning

A minimalist Notion x Obsidian hybrid combining structured documents, visual note graph, Kanban, and a Groq AI Co-Pilot inside one fast, self-hostable web workspace with bilingual English and Bahasa Indonesia support.

## Operating Context

- **Primary workspace modes**: Document Editor (write, split, preview with `[[Wiki-Link]]` autocomplete, interactive checklists, backlinks, and inline metadata), Knowledge Graph (interactive drag-and-drop node map with Plan Order and Auto-Layout, Order `#` / Links badge toggle, and Batch Orphan Rescue), and Database & Kanban (filtered table and status board).
- **Navigation & organization**: Multi-workspace switcher, nested page hierarchy with drag-and-drop reordering and nesting, custom/title/updated/status sorting, Move Up/Down controls, Parent page selector, Quick Search (`/`), Command Palette (`Ctrl+K`), Today's Note, and reusable note templates.
- **AI Co-Pilot**: Right-sidebar Groq assistant for note synthesis & key concept extraction, missing `[[Wiki-Link]]` suggestions, rough note structuring, study flashcards, and persistent cross-vault Q&A with clickable note citations (with deterministic offline fallback when no API key is configured).
- **Portability & sharing**: `.md` import (root and sub-pages), `.md` single-page export, `.zip` full-workspace export, short 12-character public share links (View Only or authenticated collaborative Can Edit), and optional sub-page sharing with parent/child navigation.
- **Access & mobile usage**: Standard email/password auth with password reset, optional email verification (`EMAIL_VERIFICATION_REQUIRED`), optional demo login (`DEMO_LOGIN_ENABLED`), session revocation on password change/reset, optional idle auto-logout, and installable mobile PWA with bottom navigation.

## Capabilities and Constraints

- **Bilingual commitment (binding)**: The interface must stay bilingual in English (`en`) and Bahasa Indonesia (`id`) using natural, idiomatic modern product copy (no awkward literal translations) across desktop and compact mobile layouts.
- **Technical architecture**: Laravel 13, Livewire 4, Tailwind CSS v4, Alpine.js, MySQL, and `laravel/ai` (Groq). Must remain fast, free of N+1 queries, and deployable on standard PHP/MySQL hosting with Vite static builds.
- **Privacy & security defaults**: Shared pages stay single-page private-by-default unless the owner explicitly enables sub-page sharing; collaborative editing requires sign-in and records `last_edited_by`; changing email requires current password confirmation; password reset never leaks email existence.
- **Undecided product facts**: Public monetization/pricing model, multi-member workspace roles beyond per-page collaborative links, and public marketing landing page scope are undecided and must not be invented.

## Brand Commitments

- **Product name**: Airel
- **Voice & terminology**: Direct, concise, calm, and practical in both English and Bahasa Indonesia. Avoid robotic literal translations in Indonesian (for example, use "Belum tertaut" rather than "Yatim", "Asisten AI" rather than "AI Brankas", "Peta Catatan" rather than "Graf Pengetahuan").

## Evidence on Hand

- Seeded demonstration workspace (`database/seeders/DatabaseSeeder.php`) with realistic technical notes, tags, wiki-links, and an intentional unlinked note.
- Automated Pest test suite (`tests/Feature/`, 51 passing tests covering auth, recovery, workspace operations, graph layout, ordering, sharing, security hardening, caching, and AI fallbacks).
- **Absences not to fabricate**: No public customer testimonials, user counts, press quotes, case studies, or pricing commitments exist yet.

## Product Principles

1. **Speed and clarity over feature bloat**: Every workflow should feel immediate and uncluttered, whether writing on desktop or checking notes on mobile.
2. **One workspace, multiple lenses**: The same notes should seamlessly serve as Markdown documents, a structured hierarchy, a visual relationship map, and a status Kanban board.
3. **Bilingual parity**: Indonesian and English copy must feel equally native, concise, and cleanly fitted on both desktop and narrow mobile viewports.
4. **User ownership and safe defaults**: Plain Markdown portability, privacy-first sharing, and non-destructive defaults keep users in control of their knowledge.

## Accessibility & Inclusion

- Maintain WCAG AA contrast across Light, Dark, and Warm Sepia themes, including text selection highlights, typing carets, and dark-mode text cursors.
- Full keyboard accessibility (`Ctrl+K` command palette, `/` search, `Ctrl+\` sidebar toggle, focus-visible indicators, accessible Node Index in the graph) and touch-friendly controls on mobile screens.
