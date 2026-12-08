<?php

namespace App\Services;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\PageLink;
use App\Models\Tag;
use App\Models\Workspace;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WikiLinkSyncService
{
    private const WIKI_LINK_PATTERN = '/\[\[([^\[\]\r\n]+)\]\]/u';

    /**
     * Parse all [[Target Title]] references in the page content, upsert active
     * links with surrounding context snippets, and prune stale outgoing links.
     *
     * @param  Collection<string, Page>|null  $preloadedPagesByTitle
     */
    public function syncLinksForPage(Page $page, ?Collection $preloadedPagesByTitle = null): void
    {
        $content = (string) ($page->content ?? '');

        $pagesByTitle = $preloadedPagesByTitle ?? $this->workspacePagesByNormalizedTitle($page->workspace_id);
        $desiredLinks = $this->extractResolvedLinks($content, $page->id, $pagesByTitle);

        DB::transaction(function () use ($page, $desiredLinks): void {
            if ($desiredLinks === []) {
                PageLink::query()
                    ->where('source_page_id', $page->id)
                    ->delete();

                return;
            }

            $targetIds = array_keys($desiredLinks);

            PageLink::query()
                ->where('source_page_id', $page->id)
                ->whereNotIn('target_page_id', $targetIds)
                ->delete();

            $now = now();
            $rows = [];

            foreach ($desiredLinks as $targetId => $snippet) {
                $rows[] = [
                    'workspace_id' => $page->workspace_id,
                    'source_page_id' => $page->id,
                    'target_page_id' => $targetId,
                    'context_snippet' => $snippet,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            PageLink::query()->upsert(
                $rows,
                ['source_page_id', 'target_page_id'],
                ['workspace_id', 'context_snippet', 'updated_at'],
            );
        });
    }

    /**
     * Batch-sync links for multiple pages in one workspace without N+1 title map queries.
     *
     * @param  Collection<int, Page>|null  $pages
     */
    public function syncLinksForWorkspace(Workspace|int $workspace, ?Collection $pages = null): void
    {
        $workspaceId = $workspace instanceof Workspace ? $workspace->getKey() : $workspace;
        $pagesByTitle = $this->workspacePagesByNormalizedTitle($workspaceId);

        $targets = $pages ?? Page::query()
            ->where('workspace_id', $workspaceId)
            ->get(['id', 'workspace_id', 'content']);

        foreach ($targets as $page) {
            $this->syncLinksForPage($page, $pagesByTitle);
        }
    }

    /**
     * Render the page's Markdown safely to HTML and replace [[Wiki-Links]]
     * with clickable internal link pills or unresolved auto-create buttons.
     */
    public function renderHtmlWithLinks(Page $page): string
    {
        $content = (string) ($page->content ?? '');

        if (trim($content) === '') {
            return '';
        }

        $html = Str::markdown($content, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $pagesByTitle = $this->workspacePagesByNormalizedTitle($page->workspace_id);

        // Preserve <pre>...</pre>, <code>...</code>, and HTML tags untouched while
        // transforming [[Target Title]] only within rendered text segments.
        $segments = preg_split(
            '/(<pre\b[^>]*>.*?<\/pre>|<code\b[^>]*>.*?<\/code>|<[^>]+>)/is',
            $html,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );

        if ($segments === false) {
            return $html;
        }

        $output = '';

        foreach ($segments as $index => $segment) {
            // Odd indices are captured tags / <pre> / <code> blocks.
            if ($index % 2 === 1 || ! str_contains($segment, '[[')) {
                $output .= $segment;

                continue;
            }

            $output .= (string) preg_replace_callback(
                self::WIKI_LINK_PATTERN,
                function (array $matches) use ($pagesByTitle): string {
                    $decodedInner = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    [$targetTitle, $displayLabel] = $this->parseLinkInner($decodedInner);

                    if ($targetTitle === '') {
                        return $matches[0];
                    }

                    $normalized = $this->normalizeTitle($targetTitle);
                    $targetPage = $pagesByTitle->get($normalized);

                    if ($targetPage instanceof Page) {
                        return $this->renderResolvedLinkPill($targetPage, $displayLabel);
                    }

                    return $this->renderUnresolvedLinkPill($targetTitle, $displayLabel);
                },
                $segment
            );
        }

        return $this->enhanceImagesForLazyLoading($this->enableInteractiveChecklists($output));
    }

    /**
     * Render Markdown safely for a publicly shared page: links only to other
     * publicly shared pages in the same workspace and never leaks private pages.
     */
    public function renderSharedHtml(Page $page, bool $interactiveChecklists = false): string
    {
        $content = (string) ($page->content ?? '');

        if (trim($content) === '') {
            return '';
        }

        $html = Str::markdown($content, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        $sharedPagesByTitle = Page::query()
            ->where('workspace_id', $page->workspace_id)
            ->shared()
            ->get(['id', 'title', 'slug', 'icon', 'share_token'])
            ->keyBy(fn (Page $candidate): string => $this->normalizeTitle($candidate->title));

        $segments = preg_split(
            '/(<pre\b[^>]*>.*?<\/pre>|<code\b[^>]*>.*?<\/code>|<[^>]+>)/is',
            $html,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );

        if ($segments === false) {
            return $interactiveChecklists ? $this->enableInteractiveChecklists($html) : $html;
        }

        $output = '';

        foreach ($segments as $index => $segment) {
            if ($index % 2 === 1 || ! str_contains($segment, '[[')) {
                $output .= $segment;

                continue;
            }

            $output .= (string) preg_replace_callback(
                self::WIKI_LINK_PATTERN,
                function (array $matches) use ($sharedPagesByTitle): string {
                    $decodedInner = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    [$targetTitle, $displayLabel] = $this->parseLinkInner($decodedInner);

                    if ($targetTitle === '') {
                        return $matches[0];
                    }

                    $targetPage = $sharedPagesByTitle->get($this->normalizeTitle($targetTitle));

                    if ($targetPage instanceof Page && filled($targetPage->share_token)) {
                        return sprintf(
                            '<a href="%s" class="wiki-link wiki-link--resolved inline-flex items-center gap-1 rounded border border-[#E4E4E7] bg-[#F4F4F5] px-1.5 py-0.5 text-[0.92em] font-medium text-[#111111] no-underline transition hover:border-[#111111] hover:bg-[#EBEBEA]"><span aria-hidden="true">%s</span><span>%s</span></a>',
                            e(route('pages.shared', ['token' => $targetPage->share_token])),
                            e($targetPage->icon ?: '📄'),
                            e($displayLabel)
                        );
                    }

                    return sprintf(
                        '<span class="inline-flex items-center rounded border border-[#EBEBEA] bg-[#FBFBFA] px-1.5 py-0.5 text-[0.92em] text-[#52525B]" title="Private note">%s</span>',
                        e($displayLabel)
                    );
                },
                $segment
            );
        }

        $rendered = $interactiveChecklists
            ? $this->enableInteractiveChecklists($output)
            : $output;

        return $this->enhanceImagesForLazyLoading($rendered);
    }

    /**
     * Toggle the Nth GFM task list checkbox (- [ ] <-> - [x]) in raw Markdown,
     * skipping any task list syntax inside fenced code blocks.
     */
    public function toggleTaskAtIndex(string $markdown, int $targetIndex): string
    {
        if ($targetIndex < 0 || trim($markdown) === '') {
            return $markdown;
        }

        $lines = preg_split('/\R/', $markdown) ?: [];
        $inCodeFence = false;
        $currentIndex = 0;

        foreach ($lines as $i => $line) {
            if (preg_match('/^\s*```/', $line)) {
                $inCodeFence = ! $inCodeFence;

                continue;
            }

            if ($inCodeFence) {
                continue;
            }

            if (preg_match('/^(\s*[-*+]\s+\[)([ xX])(\]\s+.*)$/u', $line, $match)) {
                if ($currentIndex === $targetIndex) {
                    $nextState = strtolower($match[2]) === 'x' ? ' ' : 'x';
                    $lines[$i] = $match[1].$nextState.$match[3];
                    break;
                }
                $currentIndex++;
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Build the Knowledge Graph payload ({ nodes, edges }) for a workspace,
     * including incoming/outgoing link counts and orphan detection.
     *
     * @return array{
     *     nodes: list<array<string, mixed>>,
     *     edges: list<array<string, mixed>>
     * }
     */
    public function getGraphData(Workspace $workspace): array
    {
        $pages = Page::query()
            ->inWorkspace($workspace)
            ->with(['tags:id,name,color'])
            ->withCount(['incomingLinks', 'outgoingLinks'])
            ->ordered()
            ->get();

        $links = PageLink::query()
            ->inWorkspace($workspace)
            ->orderBy('id')
            ->get(['id', 'source_page_id', 'target_page_id', 'context_snippet']);

        $nodes = $pages->map(function (Page $page): array {
            $incomingCount = (int) $page->incoming_links_count;
            $outgoingCount = (int) $page->outgoing_links_count;
            $totalLinks = $incomingCount + $outgoingCount;

            return [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'icon' => $page->icon,
                'status' => $page->status instanceof PageStatus
                    ? $page->status->value
                    : (string) $page->status,
                'category' => $page->category,
                'is_pinned' => (bool) $page->is_pinned,
                'parent_id' => $page->parent_id,
                'x' => (int) $page->graph_x,
                'y' => (int) $page->graph_y,
                'graph_x' => (int) $page->graph_x,
                'graph_y' => (int) $page->graph_y,
                'incoming_count' => $incomingCount,
                'outgoing_count' => $outgoingCount,
                'total_links' => $totalLinks,
                'is_orphan' => $totalLinks === 0,
                'tags' => $page->tags->map(fn (Tag $tag): array => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'color' => $tag->color,
                ])->values()->all(),
            ];
        })->values()->all();

        $edges = $links->map(fn (PageLink $link): array => [
            'id' => $link->id,
            'source' => $link->source_page_id,
            'target' => $link->target_page_id,
            'source_page_id' => $link->source_page_id,
            'target_page_id' => $link->target_page_id,
            'context_snippet' => $link->context_snippet,
        ])->values()->all();

        return [
            'nodes' => $nodes,
            'edges' => $edges,
        ];
    }

    /**
     * @return Collection<string, Page>
     */
    private function workspacePagesByNormalizedTitle(int $workspaceId): Collection
    {
        return Page::query()
            ->where('workspace_id', $workspaceId)
            ->get(['id', 'title', 'slug', 'icon'])
            ->keyBy(fn (Page $candidate): string => $this->normalizeTitle($candidate->title));
    }

    /**
     * @param  Collection<string, Page>  $pagesByTitle
     * @return array<int, string|null> Map of target_page_id => context_snippet
     */
    private function extractResolvedLinks(string $content, int $sourcePageId, Collection $pagesByTitle): array
    {
        if (trim($content) === '') {
            return [];
        }

        // Mask fenced code blocks and inline code spans while preserving character offsets.
        $sanitized = $this->maskCodeBlocks($content);

        if (! preg_match_all(self::WIKI_LINK_PATTERN, $sanitized, $matches, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $resolved = [];

        foreach ($matches[1] as $index => $innerCapture) {
            [$targetTitle] = $this->parseLinkInner($innerCapture[0]);

            if ($targetTitle === '') {
                continue;
            }

            $targetPage = $pagesByTitle->get($this->normalizeTitle($targetTitle));

            if (! $targetPage instanceof Page || $targetPage->id === $sourcePageId) {
                continue;
            }

            if (array_key_exists($targetPage->id, $resolved)) {
                continue;
            }

            $matchOffset = (int) $matches[0][$index][1];
            $resolved[$targetPage->id] = $this->extractContextSnippet($content, $matchOffset);
        }

        return $resolved;
    }

    /**
     * Replace fenced and inline code regions with equal-length spaces so wiki-link
     * examples in code snippets are ignored while byte offsets remain intact.
     */
    private function maskCodeBlocks(string $content): string
    {
        $masked = preg_replace_callback(
            '/```[\s\S]*?```|`[^`\r\n]+`/u',
            static fn (array $m): string => str_repeat(' ', strlen($m[0])),
            $content
        );

        return $masked ?? $content;
    }

    /**
     * Extract the surrounding sentence containing a wiki-link at the given byte offset.
     */
    private function extractContextSnippet(string $content, int $offset): ?string
    {
        $lineStart = strrpos(substr($content, 0, $offset), "\n");
        $lineStart = $lineStart === false ? 0 : $lineStart + 1;

        $lineEnd = strpos($content, "\n", $offset);
        $line = $lineEnd === false
            ? substr($content, $lineStart)
            : substr($content, $lineStart, $lineEnd - $lineStart);

        $relativeOffset = $offset - $lineStart;

        // Locate sentence boundaries within the paragraph/line.
        $before = substr($line, 0, $relativeOffset);
        $after = substr($line, $relativeOffset);

        if (preg_match('/^.*[.!?]\s+/su', $before, $beforeMatch)) {
            $before = substr($before, strlen($beforeMatch[0]));
        }

        if (preg_match('/^(.*?[.!?])(?:\s|$)/su', $after, $afterMatch)) {
            $after = $afterMatch[1];
        }

        $sentence = trim($before.$after);

        // Strip common Markdown block prefixes (headings, list markers, blockquotes).
        $sentence = (string) preg_replace('/^(?:#{1,6}\s+|>\s+|[-*+]\s+|\d+\.\s+)/u', '', $sentence);
        $sentence = (string) preg_replace('/\s+/u', ' ', trim($sentence));

        if ($sentence === '') {
            return null;
        }

        return Str::limit($sentence, 240, '...');
    }

    /**
     * Parse "Target Title" or "Target Title|Custom Display".
     *
     * @return array{0: string, 1: string}
     */
    private function parseLinkInner(string $inner): array
    {
        if (str_contains($inner, '|')) {
            [$target, $alias] = explode('|', $inner, 2);
            $target = trim($target);
            $alias = trim($alias);

            return [$target, $alias !== '' ? $alias : $target];
        }

        $target = trim($inner);

        return [$target, $target];
    }

    private function normalizeTitle(string $title): string
    {
        return mb_strtolower(trim($title), 'UTF-8');
    }

    private function renderResolvedLinkPill(Page $targetPage, string $displayLabel): string
    {
        $slug = e($targetPage->slug);
        $title = e($targetPage->title);
        $icon = e($targetPage->icon);
        $label = e($displayLabel);

        return sprintf(
            '<a href="#page-%1$s" class="wiki-link wiki-link--resolved inline-flex items-center gap-1 rounded border border-[#E4E4E7] bg-[#F4F4F5] px-1.5 py-0.5 text-[0.92em] font-medium text-[#111111] no-underline transition hover:border-[#111111] hover:bg-[#EBEBEA]" data-wiki-link="resolved" data-page-slug="%1$s" data-page-id="%2$d" data-page-title="%3$s"><span class="wiki-link-icon" aria-hidden="true">%4$s</span><span>%5$s</span></a>',
            $slug,
            $targetPage->id,
            $title,
            $icon,
            $label
        );
    }

    /**
     * Apply async decoding to all Markdown images and lazy-load every image below the fold.
     */
    private function enhanceImagesForLazyLoading(string $html): string
    {
        if (! str_contains($html, '<img')) {
            return $html;
        }

        $imageIndex = 0;

        return (string) preg_replace_callback(
            '/<img\b([^>]*?)>/i',
            function (array $matches) use (&$imageIndex): string {
                $attrs = rtrim($matches[1], " \t\r\n/");
                $index = $imageIndex++;

                if (! preg_match('/\bdecoding=/i', $attrs)) {
                    $attrs .= ' decoding="async"';
                }

                // Keep the very first image eager if above the fold; lazy-load all subsequent images below the fold.
                if ($index > 0 && ! preg_match('/\bloading=/i', $attrs)) {
                    $attrs .= ' loading="lazy"';
                }

                if (! preg_match('/\bclass=/i', $attrs)) {
                    $attrs .= ' class="my-3 max-w-full h-auto rounded-lg border border-[#EBEBEA]"';
                }

                return '<img'.$attrs.'>';
            },
            $html
        );
    }

    private function enableInteractiveChecklists(string $html): string
    {
        if (! str_contains($html, 'type="checkbox"')) {
            return $html;
        }

        $index = 0;

        return (string) preg_replace_callback(
            '/<input\b([^>]*type="checkbox"[^>]*)>/i',
            function (array $matches) use (&$index): string {
                $checked = preg_match('/\bchecked\b/i', $matches[1]) === 1;
                $current = $index++;

                return sprintf(
                    '<input type="checkbox" %s data-task-index="%d" aria-label="Toggle task %d" class="airel-task-checkbox mr-2 h-3.5 w-3.5 cursor-pointer rounded border-[#D4D4D8] align-middle accent-[#111111]">',
                    $checked ? 'checked' : '',
                    $current,
                    $current + 1,
                );
            },
            $html
        );
    }

    private function renderUnresolvedLinkPill(string $targetTitle, string $displayLabel): string
    {
        $missingTitle = e($targetTitle);
        $label = e($displayLabel);

        return sprintf(
            '<button type="button" class="wiki-link wiki-link--unresolved inline-flex cursor-pointer items-center gap-1 rounded border border-dashed border-[#B45309] bg-[#FFFBEB] px-1.5 py-0.5 text-[0.92em] font-medium text-[#92400E] transition hover:bg-[#FEF3C7]" data-wiki-link="unresolved" data-missing-title="%1$s" title="Create missing page: %1$s"><span aria-hidden="true">+</span><span>%2$s</span></button>',
            $missingTitle,
            $label
        );
    }
}
