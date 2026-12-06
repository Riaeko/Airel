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

class SearchVaultTool implements Tool
{
    public function __construct(public Workspace $workspace) {}

    public function description(): Stringable|string
    {
        return 'Search pages in the active Airel workspace by keyword across title, content, and category.';
    }

    public function handle(Request $request): Stringable|string
    {
        $query = trim((string) ($request['query'] ?? ''));
        $limit = max(1, min(10, (int) ($request['limit'] ?? 5)));

        $pages = Page::query()
            ->inWorkspace($this->workspace)
            ->when($query !== '', fn ($builder) => $builder->search($query))
            ->ordered()
            ->limit($limit)
            ->get(['id', 'title', 'slug', 'category', 'status', 'content']);

        $payload = $pages->map(fn (Page $page): array => [
            'title' => $page->title,
            'slug' => $page->slug,
            'category' => $page->category,
            'status' => $page->status instanceof PageStatus ? $page->status->value : (string) $page->status,
            'excerpt' => Str::limit(preg_replace('/\s+/u', ' ', strip_tags((string) $page->content)) ?? '', 260),
        ])->values()->all();

        return (string) json_encode([
            'query' => $query,
            'matches' => $payload,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()
                ->description('Keyword or phrase to search for across vault notes.')
                ->required(),
            'limit' => $schema->integer()
                ->description('Maximum number of matching pages to return (1 to 10).'),
        ];
    }
}
