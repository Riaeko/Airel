<?php

namespace App\Services;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\Tag;
use App\Models\Workspace;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class MarkdownPortabilityService
{
    public function exportPageMarkdown(Page $page): string
    {
        $page->loadMissing('tags:id,name');

        $status = $page->status instanceof PageStatus ? $page->status->value : (string) $page->status;
        $tagsList = $page->tags->pluck('name')->map(fn (string $name): string => '"'.str_replace('"', '\"', $name).'"')->implode(', ');
        $safeTitle = str_replace('"', '\"', $page->title);
        $safeCategory = str_replace('"', '\"', $page->category ?: 'General');

        $frontmatter = <<<YAML
---
title: "{$safeTitle}"
status: {$status}
category: "{$safeCategory}"
tags: [{$tagsList}]
---

YAML;

        return $frontmatter.ltrim((string) ($page->content ?? ''));
    }

    public function createWorkspaceZip(Workspace $workspace): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is required for vault export.');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'airel_vault_');

        if ($tempPath === false) {
            throw new RuntimeException('Unable to allocate temporary file for vault export.');
        }

        $zipPath = $tempPath.'.zip';
        @unlink($tempPath);

        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create vault zip archive.');
        }

        $pages = Page::query()
            ->inWorkspace($workspace)
            ->with('tags:id,name')
            ->ordered()
            ->get();

        foreach ($pages as $page) {
            $filename = ($page->slug ?: Str::slug($page->title) ?: "page-{$page->id}").'.md';
            $zip->addFromString($filename, $this->exportPageMarkdown($page));
        }

        $zip->close();

        return $zipPath;
    }

    public function importMarkdownContent(
        Workspace $workspace,
        string $filename,
        string $rawContent,
        ?int $parentId = null,
    ): Page {
        $parsed = $this->parseFrontmatter($rawContent);
        $meta = $parsed['meta'];
        $body = $parsed['body'];

        $title = trim((string) ($meta['title'] ?? ''));

        if ($title === '' && preg_match('/^#\s+(.+)$/mu', $body, $headingMatch)) {
            $title = trim($headingMatch[1]);
        }

        if ($title === '') {
            $stem = pathinfo($filename, PATHINFO_FILENAME);
            $title = Str::title(str_replace(['-', '_'], ' ', trim($stem))) ?: 'Imported Note';
        }

        $status = PageStatus::tryFrom(strtolower(trim((string) ($meta['status'] ?? '')))) ?? PageStatus::Draft;
        $category = trim((string) ($meta['category'] ?? '')) ?: 'General';

        if ($parentId !== null) {
            $parentExists = Page::query()
                ->inWorkspace($workspace)
                ->whereKey($parentId)
                ->exists();

            if (! $parentExists) {
                $parentId = null;
            }
        }

        $count = Page::query()->inWorkspace($workspace)->count();
        $maxSiblingPosition = (int) Page::query()
            ->inWorkspace($workspace)
            ->when(
                $parentId === null,
                fn ($q) => $q->whereNull('parent_id'),
                fn ($q) => $q->where('parent_id', $parentId),
            )
            ->max('position');

        $angle = $count * 1.15;
        $graphX = (int) round(560 + cos($angle) * (250 + ($count % 3) * 65));
        $graphY = (int) round(320 + sin($angle) * (150 + ($count % 2) * 65));

        $page = Page::query()->create([
            'workspace_id' => $workspace->id,
            'parent_id' => $parentId,
            'title' => Str::limit($title, 240, ''),
            'icon' => '📄',
            'status' => $status,
            'category' => Str::limit($category, 90, ''),
            'is_pinned' => false,
            'position' => $maxSiblingPosition + 1,
            'graph_x' => max(110, min(1010, $graphX)),
            'graph_y' => max(60, min(595, $graphY)),
            'content' => trim($body) !== '' ? $body : "# {$title}\n\n",
        ]);

        $tagNames = $meta['tags'] ?? [];

        if (is_array($tagNames) && $tagNames !== []) {
            $palette = ['#111111', '#52525B', '#0F766E', '#B45309', '#4338CA'];
            $tagIds = [];

            foreach ($tagNames as $tagName) {
                $clean = trim((string) $tagName, " \"'\t\n\r");
                if ($clean === '') {
                    continue;
                }

                $tag = Tag::query()->firstOrCreate(
                    ['workspace_id' => $workspace->id, 'name' => Str::limit($clean, 90, '')],
                    ['color' => $palette[$workspace->tags()->count() % count($palette)]]
                );
                $tagIds[] = $tag->id;
            }

            if ($tagIds !== []) {
                $page->tags()->syncWithoutDetaching($tagIds);
            }
        }

        return $page;
    }

    /**
     * Parse optional YAML frontmatter block at the start of a Markdown file.
     *
     * @return array{meta: array<string, mixed>, body: string}
     */
    private function parseFrontmatter(string $raw): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", ltrim($raw, "\xEF\xBB\xBF"));

        if (! preg_match('/\A---\n(.*?)\n---\n?(.*)\z/s', $normalized, $matches)) {
            return ['meta' => [], 'body' => $normalized];
        }

        $meta = [];
        $lines = explode("\n", $matches[1]);

        foreach ($lines as $line) {
            if (! str_contains($line, ':')) {
                continue;
            }

            [$key, $value] = explode(':', $line, 2);
            $key = strtolower(trim($key));
            $value = trim($value);

            if ($key === 'tags' && str_starts_with($value, '[') && str_ends_with($value, ']')) {
                $inner = trim($value, '[]');
                $meta['tags'] = $inner === ''
                    ? []
                    : array_map(fn (string $item): string => trim($item, " \"'"), explode(',', $inner));

                continue;
            }

            $meta[$key] = trim($value, " \"'");
        }

        return [
            'meta' => $meta,
            'body' => ltrim($matches[2], "\n"),
        ];
    }
}
