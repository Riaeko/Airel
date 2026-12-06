<?php

namespace Database\Seeders;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WikiLinkSyncService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::query()->create([
            'name' => 'Airel Demo',
            'email' => 'demo@airel.test',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ]);

        $workspace = Workspace::query()->create([
            'user_id' => $user->id,
            'name' => 'Airel Knowledge OS',
            'slug' => 'airel-knowledge-os',
        ]);

        $tags = collect([
            'architecture' => ['name' => 'Architecture', 'color' => '#6366f1'],
            'ai' => ['name' => 'AI & LLM', 'color' => '#8b5cf6'],
            'database' => ['name' => 'Database', 'color' => '#10b981'],
            'capstone' => ['name' => 'Capstone', 'color' => '#f59e0b'],
        ])->map(fn (array $tag) => Tag::query()->create([
            'workspace_id' => $workspace->id,
            'name' => $tag['name'],
            'color' => $tag['color'],
        ]));

        $now = now();

        // 1. Root Hub — Software Architecture
        $architecture = Page::query()->create([
            'workspace_id' => $workspace->id,
            'parent_id' => null,
            'title' => 'Airel System Architecture',
            'slug' => 'airel-system-architecture',
            'icon' => '🏗️',
            'status' => PageStatus::Completed,
            'category' => 'Engineering',
            'is_pinned' => true,
            'position' => 1,
            'graph_x' => 440,
            'graph_y' => 150,
            'last_edited_at' => $now->copy()->subHours(2),
            'content' => <<<'MD'
# Airel System Architecture

Airel combines Notion-style hierarchical documents with an Obsidian-style bidirectional knowledge graph powered by Laravel 13, Livewire, MySQL, and Groq inference.

## Core Subsystems

- **Document & Graph Core**: Hierarchical `pages` live alongside a normalized `page_links` adjacency table managed by [[Graph Traversal & Backlink Engine]].
- **Storage & Query Layer**: Composite indexes and eager-loaded counts are documented in [[MySQL Indexing & Query Optimization]].
- **Reactive Sync**: Editor saves trigger transactional link extraction and event broadcasts outlined in [[Event-Driven Sync Patterns]].
- **AI Intelligence**: Summarization, concept extraction, and orphan-linking flow through the [[Groq AI Agent Pipeline]].

## Architectural Principles

1. Keep `WikiLinkSyncService` deterministic and free of external API calls so saves stay under 25ms.
2. Isolate LLM latency into explicit AI actions backed by `ai_insights` caching.
3. Preserve referential integrity using `nullOnDelete` for parent-child trees and `cascadeOnDelete` for directional links.
MD,
        ]);
        $architecture->tags()->attach([$tags['architecture']->id, $tags['database']->id]);

        // 2. Root — AI & Agents
        $groqPipeline = Page::query()->create([
            'workspace_id' => $workspace->id,
            'parent_id' => null,
            'title' => 'Groq AI Agent Pipeline',
            'slug' => 'groq-ai-agent-pipeline',
            'icon' => '🤖',
            'status' => PageStatus::InProgress,
            'category' => 'AI & Agents',
            'is_pinned' => true,
            'position' => 2,
            'graph_x' => 740,
            'graph_y' => 170,
            'last_edited_at' => $now->copy()->subHours(4),
            'content' => <<<'MD'
# Groq AI Agent Pipeline

Built on `laravel/ai` with `groq` set as the default provider, this pipeline delivers sub-second structured insights for notes inside [[Airel System Architecture]].

## Structured Output Contract

Each invocation produces a validated JSON payload stored in `ai_insights`:

- `summary`: 2–3 sentence executive synthesis of the active page.
- `key_concepts`: Deduplicated domain terms extracted from headings and body text.
- `suggested_links`: Ranked candidate pages surfaced by [[Semantic Auto-Linker Design]].

## Graph Context Injection

Before prompting Groq, we feed lightweight neighborhood metadata from [[Graph Traversal & Backlink Engine]] so the agent never recommends links that already exist.
MD,
        ]);
        $groqPipeline->tags()->attach([$tags['ai']->id, $tags['architecture']->id]);

        // 3. Child of Groq Pipeline — AI Auto-Linker
        $autoLinker = Page::query()->create([
            'workspace_id' => $workspace->id,
            'parent_id' => $groqPipeline->id,
            'title' => 'Semantic Auto-Linker Design',
            'slug' => 'semantic-auto-linker-design',
            'icon' => '🧠',
            'status' => PageStatus::Review,
            'category' => 'AI & Agents',
            'is_pinned' => false,
            'position' => 1,
            'graph_x' => 860,
            'graph_y' => 360,
            'last_edited_at' => $now->copy()->subHours(7),
            'content' => <<<'MD'
# Semantic Auto-Linker Design

Orphan notes silently erode a knowledge base. The Auto-Linker pairs deterministic graph topology with fast LLM reasoning from [[Groq AI Agent Pipeline]].

## Candidate Scoring Flow

1. Query isolated or low-degree nodes using the orphan detector in [[Graph Traversal & Backlink Engine]].
2. Fetch compact workspace titles and categories via covering indexes defined in [[MySQL Indexing & Query Optimization]].
3. Ask Groq to propose up to 3 high-confidence `[[Wiki-Link]]` targets along with a one-sentence rationale.

## One-Click Insertion

When a user accepts a suggestion, Airel appends the reference and immediately re-runs `WikiLinkSyncService::syncLinksForPage()` to update the live graph.
MD,
        ]);
        $autoLinker->tags()->attach([$tags['ai']->id, $tags['capstone']->id]);

        // 4. Root — Database Indexing
        $mysqlIndexing = Page::query()->create([
            'workspace_id' => $workspace->id,
            'parent_id' => null,
            'title' => 'MySQL Indexing & Query Optimization',
            'slug' => 'mysql-indexing-and-query-optimization',
            'icon' => '🗄️',
            'status' => PageStatus::Completed,
            'category' => 'Database',
            'is_pinned' => false,
            'position' => 3,
            'graph_x' => 170,
            'graph_y' => 270,
            'last_edited_at' => $now->copy()->subDay(),
            'content' => <<<'MD'
# MySQL Indexing & Query Optimization

High-responsiveness knowledge tools rely on predictable B-Tree access paths across the relational schema described in [[Airel System Architecture]].

## Key Composite Indexes

- `pages(workspace_id, slug)` — Unique lookup for instant slug-based routing.
- `pages(workspace_id, parent_id, position)` — Drives ordered sidebar tree hydration without filesorts.
- `page_links(source_page_id, target_page_id)` — Prevents duplicate edges during upserts triggered by [[Event-Driven Sync Patterns]].
- `page_links(workspace_id, target_page_id)` — Accelerates backlink lookups and degree counts for [[Graph Traversal & Backlink Engine]].

## Verification Checklist

```sql
EXPLAIN SELECT id, title, slug
FROM pages
WHERE workspace_id = 1 AND parent_id IS NULL
ORDER BY position ASC;
```

Always confirm `type = ref` and avoid full table scans on `longText` content columns.
MD,
        ]);
        $mysqlIndexing->tags()->attach([$tags['database']->id, $tags['architecture']->id]);

        // 5. Root — Algorithms / Graph Engine
        $graphEngine = Page::query()->create([
            'workspace_id' => $workspace->id,
            'parent_id' => null,
            'title' => 'Graph Traversal & Backlink Engine',
            'slug' => 'graph-traversal-and-backlink-engine',
            'icon' => '🕸️',
            'status' => PageStatus::Completed,
            'category' => 'Research',
            'is_pinned' => false,
            'position' => 4,
            'graph_x' => 470,
            'graph_y' => 390,
            'last_edited_at' => $now->copy()->subHours(12),
            'content' => <<<'MD'
# Graph Traversal & Backlink Engine

Airel models notes as a directed graph $G = (V, E)$ where vertices are workspace pages and edges represent explicit `[[Page Title]]` citations.

## Sync Algorithm Complexity

- **Parsing**: Single-pass regex extraction with masked code blocks runs in $O(n)$ over document length.
- **Resolution**: Workspace titles are preloaded once into a case-insensitive hash map ($O(|V|)$), avoiding per-link SQL queries.
- **Diff & Prune**: Stale edges are deleted and active edges upserted inside one transaction, relying on the unique constraints from [[MySQL Indexing & Query Optimization]].

## Orphan Detection & Graph Payload

Every node in `getGraphData()` reports `incoming_count`, `outgoing_count`, and `is_orphan` so both the Force Graph UI and [[Semantic Auto-Linker Design]] stay synchronized with [[Airel System Architecture]].
MD,
        ]);
        $graphEngine->tags()->attach([$tags['architecture']->id, $tags['database']->id]);

        // 6. Child of Architecture — Event-Driven Sync
        $syncPatterns = Page::query()->create([
            'workspace_id' => $workspace->id,
            'parent_id' => $architecture->id,
            'title' => 'Event-Driven Sync Patterns',
            'slug' => 'event-driven-sync-patterns',
            'icon' => '⚡',
            'status' => PageStatus::InProgress,
            'category' => 'Engineering',
            'is_pinned' => false,
            'position' => 1,
            'graph_x' => 210,
            'graph_y' => 470,
            'last_edited_at' => $now->copy()->subDays(2),
            'content' => <<<'MD'
# Event-Driven Sync Patterns

Keeping the Livewire editor, backlinks drawer, and interactive knowledge graph in lockstep requires clean boundaries inside [[Airel System Architecture]].

## Save Lifecycle

1. User pauses typing (debounced 400ms in Livewire).
2. `Page` updates `content` and refreshes `last_edited_at`.
3. `WikiLinkSyncService::syncLinksForPage()` atomically reconciles `page_links` using the composite indexes from [[MySQL Indexing & Query Optimization]].
4. A Livewire browser event updates the backlink counter and graph canvas without a full page reload.

## Idempotency Guarantee

Re-running sync on unchanged Markdown produces zero phantom edges and preserves existing `created_at` timestamps.
MD,
        ]);
        $syncPatterns->tags()->attach([$tags['architecture']->id]);

        // 7. Root — Capstone Presentation Prep
        $capstonePrep = Page::query()->create([
            'workspace_id' => $workspace->id,
            'parent_id' => null,
            'title' => 'Capstone Presentation Prep',
            'slug' => 'capstone-presentation-prep',
            'icon' => '🎯',
            'status' => PageStatus::Review,
            'category' => 'Presentation',
            'is_pinned' => false,
            'position' => 5,
            'graph_x' => 700,
            'graph_y' => 520,
            'last_edited_at' => $now->copy()->subHours(5),
            'content' => <<<'MD'
# Capstone Presentation Prep

Live 8-minute walkthrough showcasing how Airel bridges structured project documentation with associative thinking.

## Demo Script

1. **Workspace Overview**: Open [[Airel System Architecture]] to show pinned docs, nested sub-pages, tags, and live Markdown preview with clickable link pills.
2. **Bidirectional Linking**: Type a new wiki-link live, highlight the automatically extracted context snippet in Backlinks, and explain [[Graph Traversal & Backlink Engine]].
3. **Interactive Graph & Orphan Rescue**: Switch to Graph View, spot the isolated research note, and trigger the [[Groq AI Agent Pipeline]] to generate insights and link suggestions.
4. **Auto-Create Missing Page**: Click an unresolved reference like [[Live Demo Fallback Script]] to show instant note creation.

## Q&A Talking Points

- Why MySQL composite indexes beat ad-hoc full-text scans for real-time backlinks.
- How Groq keeps structured AI insight latency low during classroom demos.
MD,
        ]);
        $capstonePrep->tags()->attach([$tags['capstone']->id, $tags['ai']->id]);

        // 8. Intentional Orphan Note — Zero outgoing & zero incoming wiki-links!
        $orphanNote = Page::query()->create([
            'workspace_id' => $workspace->id,
            'parent_id' => null,
            'title' => 'Vector Embeddings & Hybrid Search Notes',
            'slug' => 'vector-embeddings-and-hybrid-search-notes',
            'icon' => '🔬',
            'status' => PageStatus::Draft,
            'category' => 'Research',
            'is_pinned' => false,
            'position' => 6,
            'graph_x' => 110,
            'graph_y' => 100,
            'last_edited_at' => $now->copy()->subDays(3),
            'content' => <<<'MD'
# Vector Embeddings & Hybrid Search Notes

Exploratory research note evaluating how dense semantic embeddings could complement keyword search and relational graph traversal in future releases of Airel.

## Hybrid Retrieval Formula

Combine lexical BM25 / MySQL `FULLTEXT` scores with cosine similarity over normalized chunk embeddings using Reciprocal Rank Fusion (RRF):

- Lexical matching excels at exact identifiers, table names, and SQL index definitions.
- Semantic matching surfaces conceptually related notes even when authors use different vocabulary.

## Open Questions

- Should embeddings be chunked per Markdown heading (`##`) or stored at the page level?
- How should cosine similarity candidates be merged with Groq structured re-ranking to automatically suggest links for unlinked orphan notes?
- What cache invalidation policy prevents re-embedding unchanged drafts on every autosave?
MD,
        ]);
        $orphanNote->tags()->attach([$tags['ai']->id, $tags['database']->id]);

        // Sync bidirectional wiki-links for every seeded page now that all pages exist.
        $wikiLinkSync = app(WikiLinkSyncService::class);

        $pages = [
            $architecture,
            $groqPipeline,
            $autoLinker,
            $mysqlIndexing,
            $graphEngine,
            $syncPatterns,
            $capstonePrep,
            $orphanNote,
        ];

        foreach ($pages as $page) {
            $wikiLinkSync->syncLinksForPage($page);
        }
    }
}
