<?php

namespace App\Ai\Tools;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\Workspace;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class FindOrphanNotesTool implements Tool
{
    public function __construct(public Workspace $workspace) {}

    public function description(): Stringable|string
    {
        return 'List orphan notes in the active workspace that currently have zero incoming and zero outgoing wiki-links.';
    }

    public function handle(Request $request): Stringable|string
    {
        $category = trim((string) ($request['category'] ?? ''));

        $orphans = Page::query()
            ->inWorkspace($this->workspace)
            ->orphans()
            ->when($category !== '', fn ($builder) => $builder->inCategory($category))
            ->ordered()
            ->get(['id', 'title', 'slug', 'category', 'status', 'content']);

        $payload = $orphans->map(fn (Page $page): array => [
            'title' => $page->title,
            'slug' => $page->slug,
            'category' => $page->category,
            'status' => $page->status instanceof PageStatus ? $page->status->value : (string) $page->status,
            'excerpt' => Str::limit(preg_replace('/\s+/u', ' ', (string) $page->content) ?? '', 220),
        ])->values()->all();

        return (string) json_encode([
            'orphan_count' => count($payload),
            'orphans' => $payload,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'category' => $schema->string()
                ->description('Optional category filter to narrow orphan notes.'),
        ];
    }
}
