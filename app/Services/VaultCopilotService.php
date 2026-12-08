<?php

namespace App\Services;

use App\Ai\Agents\VaultCopilotAgent;
use App\Models\AiInsight;
use App\Models\Page;
use App\Models\Workspace;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class VaultCopilotService
{
    /**
     * Synthesize a page's content into a structured summary, key concepts,
     * and suggested links cached in ai_insights.
     *
     * @return array{insight: AiInsight, used_fallback: bool, message: ?string}
     */
    public function synthesizePage(Page $page): array
    {
        $page->loadMissing(['workspace', 'tags:id,name']);
        $workspace = $page->workspace;
        $candidates = $this->unlinkedCandidates($page);

        $prompt = $this->buildSynthesisPrompt($page, $candidates);

        try {
            $response = VaultCopilotAgent::make($workspace, $page)
                ->withTools([])
                ->prompt($prompt);
            $data = $response->toArray();

            $summary = trim((string) ($data['summary'] ?? ''));
            $concepts = $this->normalizeConcepts($data['key_concepts'] ?? []);
            $suggestions = $this->normalizeSuggestedLinks($data['suggested_links'] ?? [], $candidates);

            if ($summary === '') {
                $summary = $this->fallbackSummary($page);
            }

            if ($concepts === []) {
                $concepts = $this->fallbackKeyConcepts($page);
            }

            $insight = $this->persistInsight($page, $summary, $concepts, $suggestions);

            return [
                'insight' => $insight,
                'used_fallback' => false,
                'message' => null,
            ];
        } catch (Throwable $e) {
            Log::warning('Groq synthesis unavailable, using deterministic fallback.', [
                'page_id' => $page->id,
                'error' => $e->getMessage(),
            ]);

            $summary = $this->fallbackSummary($page);
            $concepts = $this->fallbackKeyConcepts($page);
            $suggestions = $this->fallbackSuggestedLinks($page, $candidates);
            $insight = $this->persistInsight($page, $summary, $concepts, $suggestions);

            return [
                'insight' => $insight,
                'used_fallback' => true,
                'message' => 'Groq is currently unreachable. Showing local deterministic analysis.',
            ];
        }
    }

    /**
     * Suggest missing [[Wiki-Links]] for a page based on other notes in the workspace.
     *
     * @return array{
     *     suggestions: list<array{title: string, slug: string, reason: string}>,
     *     insight: AiInsight,
     *     used_fallback: bool,
     *     message: ?string
     * }
     */
    public function suggestMissingLinks(Page $page): array
    {
        $page->loadMissing(['workspace', 'tags:id,name', 'aiInsight']);
        $workspace = $page->workspace;
        $candidates = $this->unlinkedCandidates($page);
        $existingInsight = $page->aiInsight;

        if ($candidates->isEmpty()) {
            $insight = $this->persistInsight(
                $page,
                $existingInsight?->summary ?: $this->fallbackSummary($page),
                $existingInsight?->key_concepts ?: $this->fallbackKeyConcepts($page),
                [],
            );

            return [
                'suggestions' => [],
                'insight' => $insight,
                'used_fallback' => false,
                'message' => 'This page already links to every other note in the workspace.',
            ];
        }

        $candidateList = $candidates->map(function (Page $candidate): string {
            $excerpt = Str::limit(preg_replace('/\s+/u', ' ', (string) $candidate->content) ?? '', 140);

            return "- {$candidate->title} [{$candidate->category}]: {$excerpt}";
        })->implode("\n");

        $prompt = <<<PROMPT
Analyze the note titled "{$page->title}" and suggest up to 4 missing [[Wiki-Links]] from the unlinked candidate notes below. Write the summary, key_concepts, and reasons in the same language as the active note.

Active Note Content:
{$page->content}

Unlinked Candidate Notes in Workspace:
{$candidateList}

Return structured JSON with summary, key_concepts, and suggested_links (only exact titles from the candidate list, with a concise reason for each).
PROMPT;

        try {
            $response = VaultCopilotAgent::make($workspace, $page)
                ->withTools([])
                ->prompt($prompt);
            $data = $response->toArray();

            $suggestions = $this->normalizeSuggestedLinks($data['suggested_links'] ?? [], $candidates);

            if ($suggestions === []) {
                $suggestions = $this->fallbackSuggestedLinks($page, $candidates);
            }

            $summary = $existingInsight?->summary ?: trim((string) ($data['summary'] ?? '')) ?: $this->fallbackSummary($page);
            $concepts = $existingInsight?->key_concepts ?: $this->normalizeConcepts($data['key_concepts'] ?? []);
            if ($concepts === []) {
                $concepts = $this->fallbackKeyConcepts($page);
            }

            $insight = $this->persistInsight($page, $summary, $concepts, $suggestions);

            return [
                'suggestions' => $suggestions,
                'insight' => $insight,
                'used_fallback' => false,
                'message' => null,
            ];
        } catch (Throwable $e) {
            Log::warning('Groq auto-linker unavailable, using deterministic fallback.', [
                'page_id' => $page->id,
                'error' => $e->getMessage(),
            ]);

            $suggestions = $this->fallbackSuggestedLinks($page, $candidates);
            $insight = $this->persistInsight(
                $page,
                $existingInsight?->summary ?: $this->fallbackSummary($page),
                $existingInsight?->key_concepts ?: $this->fallbackKeyConcepts($page),
                $suggestions,
            );

            return [
                'suggestions' => $suggestions,
                'insight' => $insight,
                'used_fallback' => true,
                'message' => 'Groq is currently unreachable. Showing keyword-matched link suggestions.',
            ];
        }
    }

    /**
     * Answer a question across the workspace vault with clickable [[Page Title]] citations.
     *
     * @return array{
     *     answer: string,
     *     citations: list<array{title: string, slug: string}>,
     *     used_fallback: bool,
     *     message: ?string
     * }
     */
    public function askVault(Workspace $workspace, string $question, ?Page $activePage = null): array
    {
        $pages = Page::query()
            ->inWorkspace($workspace)
            ->ordered()
            ->get(['id', 'title', 'slug', 'category', 'content']);

        $vaultDigest = $pages->map(function (Page $note): string {
            $clean = preg_replace('/\s+/u', ' ', (string) $note->content) ?? '';

            return "### [[{$note->title}]] ({$note->category})\n".Str::limit($clean, 360);
        })->implode("\n\n");

        $prompt = <<<PROMPT
TASK: Answer the user's question below directly in the "answer" field.

Instructions:
- ALWAYS reply in the exact same language as the User Question (for example, reply in Bahasa Indonesia if the question is in Indonesian, or English if in English).
- First check the Workspace Vault Notes below. If any note contains relevant information, answer based on those notes and cite exact note titles in [[Page Title]] brackets.
- If none of the Workspace Vault Notes mention this topic, briefly state in the user's language that the vault notes do not cover this topic yet, and then give a short, helpful general answer to the user's question.
- NEVER summarize an unrelated note as the answer.

User Question:
{$question}

Workspace Vault Notes:
{$vaultDigest}
PROMPT;

        try {
            $response = VaultCopilotAgent::make($workspace, $activePage)
                ->withTools([])
                ->prompt($prompt);
            $data = $response->toArray();

            $answer = trim((string) ($data['answer'] ?? ''));

            if ($answer === '') {
                $answer = $this->fallbackVaultAnswer($pages, $question);
            }

            return [
                'answer' => $answer,
                'citations' => $this->extractCitations($answer, $pages),
                'used_fallback' => false,
                'message' => null,
            ];
        } catch (Throwable $e) {
            Log::warning('Groq Ask Vault unavailable, using deterministic fallback.', [
                'workspace_id' => $workspace->id,
                'error' => $e->getMessage(),
            ]);

            $answer = $this->fallbackVaultAnswer($pages, $question);

            return [
                'answer' => $answer,
                'citations' => $this->extractCitations($answer, $pages),
                'used_fallback' => true,
                'message' => 'Groq is currently unreachable. Showing local vault search answer.',
            ];
        }
    }

    /**
     * Rewrite and structure rough Markdown notes into a cleaner document while preserving [[Wiki-Links]].
     *
     * @return array{markdown: string, used_fallback: bool, message: ?string}
     */
    public function structureNote(Page $page): array
    {
        $page->loadMissing('workspace');
        $workspace = $page->workspace;

        $prompt = <<<PROMPT
TASK: Rewrite and organize the note below into clean, structured Markdown placed inside the "answer" field.

Instructions:
- Keep the exact same language as the original note (e.g. Bahasa Indonesia stays Bahasa Indonesia, English stays English).
- Preserve every existing [[Wiki-Link]] exactly as written.
- Use clear ## headings, concise bullet points, and - [ ] task checkboxes for action items.
- Do not invent facts that contradict the note; only clarify and structure what is there.

Title: {$page->title}
Category: {$page->category}

Original Markdown:
{$page->content}
PROMPT;

        try {
            $response = VaultCopilotAgent::make($workspace, $page)
                ->withTools([])
                ->prompt($prompt);
            $data = $response->toArray();

            $markdown = trim((string) ($data['answer'] ?? ''));

            if ($markdown === '') {
                $markdown = $this->fallbackStructureNote($page);
            }

            return [
                'markdown' => $markdown,
                'used_fallback' => false,
                'message' => 'Structured draft ready to review and apply.',
            ];
        } catch (Throwable $e) {
            Log::warning('Groq note restructuring unavailable, using deterministic fallback.', [
                'page_id' => $page->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'markdown' => $this->fallbackStructureNote($page),
                'used_fallback' => true,
                'message' => 'Groq is unreachable. Generated a local structured outline.',
            ];
        }
    }

    /**
     * Generate 3 to 5 active-recall study flashcards from a note.
     *
     * @return array{cards: list<array{question: string, answer: string}>, used_fallback: bool, message: ?string}
     */
    public function generateFlashcards(Page $page): array
    {
        $page->loadMissing('workspace');
        $workspace = $page->workspace;

        $prompt = <<<PROMPT
TASK: Generate 3 to 5 concise study flashcards (question and answer pairs) in the "flashcards" array based strictly on the note below.

Instructions:
- Write every question and answer in the exact same language as the note.
- Focus on core concepts, decisions, formulas, or key takeaways.
- Keep answers crisp (1 to 2 sentences each).

Title: {$page->title}

Note Content:
{$page->content}
PROMPT;

        try {
            $response = VaultCopilotAgent::make($workspace, $page)
                ->withTools([])
                ->prompt($prompt);
            $data = $response->toArray();

            $cards = $this->normalizeFlashcards($data['flashcards'] ?? []);

            if ($cards === []) {
                $cards = $this->fallbackFlashcards($page);
            }

            return [
                'cards' => $cards,
                'used_fallback' => false,
                'message' => 'Generated '.count($cards).' study flashcards.',
            ];
        } catch (Throwable $e) {
            Log::warning('Groq flashcard generation unavailable, using deterministic fallback.', [
                'page_id' => $page->id,
                'error' => $e->getMessage(),
            ]);

            $cards = $this->fallbackFlashcards($page);

            return [
                'cards' => $cards,
                'used_fallback' => true,
                'message' => 'Groq is unreachable. Generated local review flashcards.',
            ];
        }
    }

    /**
     * Scan all orphan notes in the workspace and produce link proposals for batch rescue.
     *
     * @return array{
     *     proposals: list<array{
     *         orphan_id: int,
     *         orphan_title: string,
     *         orphan_icon: string,
     *         suggestions: list<array{title: string, slug: string, reason: string}>
     *     }>,
     *     used_fallback: bool,
     *     message: ?string
     * }
     */
    public function rescueOrphans(Workspace $workspace): array
    {
        $orphans = Page::query()
            ->inWorkspace($workspace)
            ->orphans()
            ->with(['workspace', 'tags:id,name', 'aiInsight'])
            ->ordered()
            ->limit(6)
            ->get();

        if ($orphans->isEmpty()) {
            return [
                'proposals' => [],
                'used_fallback' => false,
                'message' => 'Every note in this workspace is already connected.',
            ];
        }

        $proposals = [];
        $usedFallback = false;

        foreach ($orphans as $orphan) {
            $result = $this->suggestMissingLinks($orphan);

            if ($result['used_fallback']) {
                $usedFallback = true;
            }

            if ($result['suggestions'] !== []) {
                $proposals[] = [
                    'orphan_id' => $orphan->id,
                    'orphan_title' => $orphan->title,
                    'orphan_icon' => $orphan->icon ?: '📄',
                    'suggestions' => array_slice($result['suggestions'], 0, 2),
                ];
            }
        }

        return [
            'proposals' => $proposals,
            'used_fallback' => $usedFallback,
            'message' => count($proposals) > 0
                ? 'Prepared link suggestions for '.count($proposals).' orphan note(s).'
                : 'No candidate targets available to link orphan notes yet.',
        ];
    }

    /**
     * Render inline [[Page Title]] citations inside an AI answer as clickable pill HTML.
     */
    public function renderAnswerWithCitations(Workspace $workspace, string $answer): string
    {
        $escaped = nl2br(e($answer));

        $pagesByTitle = Page::query()
            ->inWorkspace($workspace)
            ->get(['id', 'title', 'slug', 'icon'])
            ->keyBy(fn (Page $page): string => mb_strtolower(trim($page->title), 'UTF-8'));

        return (string) preg_replace_callback(
            '/\[\[([^\[\]\r\n]+)\]\]/u',
            function (array $matches) use ($pagesByTitle): string {
                $title = html_entity_decode(trim($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $page = $pagesByTitle->get(mb_strtolower($title, 'UTF-8'));

                if (! $page instanceof Page) {
                    return '<span class="font-mono text-xs text-[#52525B]">[['.e($title).']]</span>';
                }

                return sprintf(
                    '<button type="button" class="wiki-link wiki-link--resolved inline-flex items-center gap-1 rounded border border-[#E4E4E7] bg-[#F4F4F5] px-1.5 py-0.5 text-xs font-medium text-[#111111] transition hover:border-[#111111]" data-wiki-link="resolved" data-page-slug="%s" data-page-id="%d"><span aria-hidden="true">%s</span><span>%s</span></button>',
                    e($page->slug),
                    $page->id,
                    e($page->icon),
                    e($page->title),
                );
            },
            $escaped
        );
    }

    /**
     * @return Collection<int, Page>
     */
    private function unlinkedCandidates(Page $page): Collection
    {
        $alreadyLinkedIds = $page->outgoingLinks()->pluck('target_page_id')->all();

        return Page::query()
            ->inWorkspace($page->workspace_id)
            ->whereKeyNot($page->id)
            ->when($alreadyLinkedIds !== [], fn ($q) => $q->whereNotIn('id', $alreadyLinkedIds))
            ->with('tags:id,name')
            ->ordered()
            ->get(['id', 'workspace_id', 'title', 'slug', 'category', 'content']);
    }

    /**
     * @param  Collection<int, Page>  $candidates
     */
    private function buildSynthesisPrompt(Page $page, Collection $candidates): string
    {
        $candidateTitles = $candidates->pluck('title')->map(fn (string $t): string => "- {$t}")->implode("\n");

        return <<<PROMPT
Synthesize the active note below in the same language as the note content into:
1. A crisp 2 to 3 sentence executive summary.
2. 3 to 6 key concepts (short phrases).
3. Up to 3 missing [[Wiki-Links]] chosen strictly from the unlinked workspace pages below.

Title: {$page->title}
Category: {$page->category}

Content:
{$page->content}

Unlinked Workspace Pages:
{$candidateTitles}
PROMPT;
    }

    private function persistInsight(Page $page, string $summary, array $concepts, array $suggestions): AiInsight
    {
        return AiInsight::query()->updateOrCreate(
            ['page_id' => $page->id],
            [
                'summary' => $summary,
                'key_concepts' => $concepts,
                'suggested_links' => $suggestions,
                'generated_at' => now(),
            ]
        );
    }

    /**
     * @return list<string>
     */
    private function normalizeConcepts(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        return collect($raw)
            ->map(fn ($item): string => trim((string) $item))
            ->filter(fn (string $item): bool => $item !== '')
            ->unique(fn (string $item): string => mb_strtolower($item, 'UTF-8'))
            ->take(6)
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Page>  $candidates
     * @return list<array{title: string, slug: string, reason: string}>
     */
    private function normalizeSuggestedLinks(mixed $raw, Collection $candidates): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $byNormalizedTitle = $candidates->keyBy(
            fn (Page $candidate): string => mb_strtolower(trim($candidate->title), 'UTF-8')
        );

        $seen = [];
        $normalized = [];

        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }

            $rawTitle = trim((string) ($item['title'] ?? ''), " []\t\n\r");
            $reason = trim((string) ($item['reason'] ?? 'Related concept in your workspace.'));
            $key = mb_strtolower($rawTitle, 'UTF-8');

            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            $matched = $byNormalizedTitle->get($key);

            if (! $matched instanceof Page) {
                continue;
            }

            $seen[$key] = true;
            $normalized[] = [
                'title' => $matched->title,
                'slug' => $matched->slug,
                'reason' => Str::limit($reason !== '' ? $reason : 'Shares overlapping domain concepts.', 160),
            ];

            if (count($normalized) >= 4) {
                break;
            }
        }

        return $normalized;
    }

    private function fallbackSummary(Page $page): string
    {
        $content = (string) ($page->content ?? '');
        $lines = collect(preg_split('/\R+/', $content) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter(fn (string $line): bool => $line !== '' && ! str_starts_with($line, '#') && ! str_starts_with($line, '```'));

        $plain = $lines
            ->map(fn (string $line): string => (string) preg_replace('/^(?:[-*+]\s+|\d+\.\s+|>\s+)/u', '', $line))
            ->implode(' ');

        $plain = (string) preg_replace('/\s+/u', ' ', trim($plain));

        if ($plain === '') {
            return "{$page->title} is a {$page->category} note ready for additional details and cross-references.";
        }

        return Str::limit($plain, 260);
    }

    /**
     * @return list<string>
     */
    private function fallbackKeyConcepts(Page $page): array
    {
        $concepts = collect();

        if (preg_match_all('/^#{2,3}\s+(.+)$/mu', (string) $page->content, $headings)) {
            foreach ($headings[1] as $heading) {
                $concepts->push(trim($heading));
            }
        }

        $page->loadMissing('tags:id,name');

        foreach ($page->tags as $tag) {
            $concepts->push($tag->name);
        }

        if ($page->category) {
            $concepts->push($page->category);
        }

        return $concepts
            ->map(fn (string $concept): string => Str::limit(trim($concept), 36, ''))
            ->filter()
            ->unique(fn (string $concept): string => mb_strtolower($concept, 'UTF-8'))
            ->take(5)
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Page>  $candidates
     * @return list<array{title: string, slug: string, reason: string}>
     */
    private function fallbackSuggestedLinks(Page $page, Collection $candidates): array
    {
        $page->loadMissing('tags:id');
        $sourceTokens = $this->extractKeywords($page->title.' '.($page->content ?? ''));
        $sourceTagIds = $page->tags->pluck('id')->all();

        return $candidates
            ->map(function (Page $candidate) use ($sourceTokens, $sourceTagIds, $page): array {
                $candidateTokens = $this->extractKeywords($candidate->title.' '.($candidate->content ?? ''));
                $sharedTokens = array_values(array_intersect($sourceTokens, $candidateTokens));
                $sharedTags = array_intersect($sourceTagIds, $candidate->tags->pluck('id')->all());

                $score = count($sharedTokens) * 2
                    + count($sharedTags) * 3
                    + ($candidate->category === $page->category ? 2 : 0);

                $topTerms = array_slice($sharedTokens, 0, 3);
                $reason = $topTerms !== []
                    ? 'Shares key topics: '.implode(', ', $topTerms).'.'
                    : "Related note in {$candidate->category}.";

                return [
                    'score' => $score,
                    'title' => $candidate->title,
                    'slug' => $candidate->slug,
                    'reason' => $reason,
                ];
            })
            ->sortByDesc('score')
            ->take(3)
            ->map(fn (array $item): array => [
                'title' => $item['title'],
                'slug' => $item['slug'],
                'reason' => $item['reason'],
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Page>  $pages
     */
    private function fallbackVaultAnswer(Collection $pages, string $question): string
    {
        $tokens = $this->extractKeywords($question);

        $ranked = $pages
            ->map(function (Page $page) use ($tokens): array {
                $haystack = mb_strtolower($page->title.' '.$page->category.' '.($page->content ?? ''), 'UTF-8');
                $hits = 0;

                foreach ($tokens as $token) {
                    if (str_contains($haystack, $token)) {
                        $hits += str_contains(mb_strtolower($page->title, 'UTF-8'), $token) ? 3 : 1;
                    }
                }

                return ['page' => $page, 'hits' => $hits];
            })
            ->filter(fn (array $item): bool => $item['hits'] > 0)
            ->sortByDesc('hits')
            ->take(3)
            ->values();

        if ($ranked->isEmpty()) {
            $first = $pages->first();

            return $first
                ? "Your vault notes do not mention that topic yet. Open [[{$first->title}]] or create a new note to capture it."
                : 'Your workspace has no notes yet. Create a page to start asking questions.';
        }

        $lines = $ranked->map(function (array $item): string {
            /** @var Page $note */
            $note = $item['page'];
            $snippet = $this->fallbackSummary($note);

            return "[[{$note->title}]]: ".Str::limit($snippet, 150);
        })->implode("\n\n");

        return "Based on your vault notes:\n\n{$lines}";
    }

    /**
     * @param  Collection<int, Page>  $pages
     * @return list<array{title: string, slug: string}>
     */
    private function extractCitations(string $answer, Collection $pages): array
    {
        if (! preg_match_all('/\[\[([^\[\]\r\n]+)\]\]/u', $answer, $matches)) {
            return [];
        }

        $pagesByTitle = $pages->keyBy(fn (Page $page): string => mb_strtolower(trim($page->title), 'UTF-8'));
        $citations = [];
        $seen = [];

        foreach ($matches[1] as $rawTitle) {
            $key = mb_strtolower(trim($rawTitle), 'UTF-8');
            $page = $pagesByTitle->get($key);

            if ($page instanceof Page && ! isset($seen[$page->id])) {
                $seen[$page->id] = true;
                $citations[] = [
                    'title' => $page->title,
                    'slug' => $page->slug,
                ];
            }
        }

        return $citations;
    }

    /**
     * @return list<string>
     */
    private function extractKeywords(string $text): array
    {
        $stopWords = [
            'the', 'and', 'for', 'with', 'that', 'this', 'from', 'into', 'your', 'about',
            'what', 'when', 'where', 'which', 'how', 'why', 'are', 'was', 'were', 'have',
            'has', 'had', 'will', 'would', 'should', 'could', 'can', 'not', 'but', 'all',
            'each', 'other', 'more', 'most', 'some', 'such', 'only', 'also', 'than', 'then',
            'notes', 'note', 'page', 'pages', 'using', 'based', 'over', 'under', 'every',
            'yang', 'untuk', 'dengan', 'dari', 'atau', 'pada', 'tidak', 'bisa', 'akan',
            'juga', 'saya', 'kamu', 'anda', 'berapa', 'bagaimana', 'kenapa', 'apakah',
            'harus', 'butuh', 'dalam', 'sehari', 'catatan',
        ];

        $words = preg_split('/[^a-z0-9]+/iu', mb_strtolower($text, 'UTF-8')) ?: [];

        return collect($words)
            ->filter(fn (string $word): bool => strlen($word) >= 4 && ! in_array($word, $stopWords, true))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    private function normalizeFlashcards(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $cards = [];

        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }

            $q = trim((string) ($item['question'] ?? ''));
            $a = trim((string) ($item['answer'] ?? ''));

            if ($q === '' || $a === '') {
                continue;
            }

            $cards[] = [
                'question' => Str::limit($q, 220),
                'answer' => Str::limit($a, 340),
            ];

            if (count($cards) >= 5) {
                break;
            }
        }

        return $cards;
    }

    private function fallbackStructureNote(Page $page): string
    {
        $raw = trim((string) ($page->content ?? ''));

        if ($raw === '') {
            return "# {$page->title}\n\n## Overview\n\n- Capture main ideas here.\n\n## Action Items\n\n- [ ] Define next step";
        }

        $lines = collect(preg_split('/\R+/', $raw) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter(fn (string $line): bool => $line !== '' && ! preg_match('/^#\s+/', $line))
            ->values();

        $bullets = $lines->map(function (string $line): string {
            if (preg_match('/^(#{2,3}\s+|[-*+]\s+|\d+\.\s+)/', $line)) {
                return $line;
            }

            return "- {$line}";
        })->implode("\n");

        return "# {$page->title}\n\n## Structured Notes\n\n{$bullets}\n\n## Next Steps\n\n- [ ] Review and link related notes";
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    private function fallbackFlashcards(Page $page): array
    {
        $cards = [];
        $content = (string) ($page->content ?? '');

        if (preg_match_all('/^##\s+(.+)\R+([^\r\n#]+)/mu', $content, $sections, PREG_SET_ORDER)) {
            foreach (array_slice($sections, 0, 4) as $section) {
                $heading = trim($section[1]);
                $detail = trim((string) preg_replace('/^[-*+]\s+(\[[ xX]\]\s+)?/', '', trim($section[2])));

                if ($heading !== '' && $detail !== '') {
                    $cards[] = [
                        'question' => "What is covered under \"{$heading}\" in {$page->title}?",
                        'answer' => Str::limit($detail, 240),
                    ];
                }
            }
        }

        if ($cards === []) {
            $cards[] = [
                'question' => "What is the primary focus of {$page->title}?",
                'answer' => $this->fallbackSummary($page),
            ];
        }

        return $cards;
    }
}
