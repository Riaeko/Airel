<?php

namespace App\Services;

use App\Models\Page;
use App\Models\PageLink;
use App\Models\Tag;
use App\Models\Workspace;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class WorkspaceCacheService
{
    private const TTL_SECONDS = 300;

    /**
     * Store plain arrays in cache (safe under Laravel 13's serializable_classes => false)
     * and hydrate lightweight Workspace models on read.
     *
     * @return Collection<int, Workspace>
     */
    public function userWorkspaces(int $userId): Collection
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = Cache::remember(
            $this->userWorkspacesKey($userId),
            self::TTL_SECONDS,
            static fn (): array => Workspace::query()
                ->forUser($userId)
                ->orderBy('name')
                ->get(['id', 'user_id', 'name', 'slug'])
                ->map(static fn (Workspace $workspace): array => [
                    'id' => $workspace->id,
                    'user_id' => $workspace->user_id,
                    'name' => $workspace->name,
                    'slug' => $workspace->slug,
                ])
                ->values()
                ->all()
        );

        return Workspace::hydrate($rows);
    }

    /**
     * @return Collection<int, Tag>
     */
    public function workspaceTags(int $workspaceId): Collection
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = Cache::remember(
            $this->tagsKey($workspaceId),
            self::TTL_SECONDS,
            static fn (): array => Tag::query()
                ->where('workspace_id', $workspaceId)
                ->orderBy('name')
                ->get(['id', 'workspace_id', 'name', 'color'])
                ->map(static fn (Tag $tag): array => [
                    'id' => $tag->id,
                    'workspace_id' => $tag->workspace_id,
                    'name' => $tag->name,
                    'color' => $tag->color,
                ])
                ->values()
                ->all()
        );

        return Tag::hydrate($rows);
    }

    /**
     * @return array{pages: int, links: int, orphans: int}
     */
    public function workspaceStats(int $workspaceId): array
    {
        return Cache::remember(
            $this->statsKey($workspaceId),
            120,
            static fn (): array => [
                'pages' => Page::query()->where('workspace_id', $workspaceId)->count(),
                'links' => PageLink::query()->where('workspace_id', $workspaceId)->count(),
                'orphans' => Page::query()->where('workspace_id', $workspaceId)->orphans()->count(),
            ]
        );
    }

    /**
     * @return list<array{id: int, title: string, slug: string, icon: string, category: string}>
     */
    public function workspacePageDirectory(int $workspaceId): array
    {
        return Cache::remember(
            $this->directoryKey($workspaceId),
            self::TTL_SECONDS,
            static fn (): array => Page::query()
                ->where('workspace_id', $workspaceId)
                ->ordered()
                ->get(['id', 'title', 'slug', 'icon', 'category'])
                ->map(static fn (Page $page): array => [
                    'id' => $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'icon' => $page->icon ?: '📄',
                    'category' => $page->category ?: 'General',
                ])
                ->values()
                ->all()
        );
    }

    public function forgetWorkspace(int $workspaceId): void
    {
        Cache::forget($this->tagsKey($workspaceId));
        Cache::forget($this->statsKey($workspaceId));
        Cache::forget($this->directoryKey($workspaceId));
    }

    public function forgetStats(int $workspaceId): void
    {
        Cache::forget($this->statsKey($workspaceId));
    }

    public function forgetTags(int $workspaceId): void
    {
        Cache::forget($this->tagsKey($workspaceId));
    }

    public function forgetUserWorkspaces(int $userId): void
    {
        Cache::forget($this->userWorkspacesKey($userId));
    }

    private function userWorkspacesKey(int $userId): string
    {
        return "airel:v2:user:{$userId}:workspaces";
    }

    private function tagsKey(int $workspaceId): string
    {
        return "airel:v2:workspace:{$workspaceId}:tags";
    }

    private function statsKey(int $workspaceId): string
    {
        return "airel:v2:workspace:{$workspaceId}:stats";
    }

    private function directoryKey(int $workspaceId): string
    {
        return "airel:v2:workspace:{$workspaceId}:directory";
    }
}
