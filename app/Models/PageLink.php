<?php

namespace App\Models;

use Database\Factories\PageLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'workspace_id',
    'source_page_id',
    'target_page_id',
    'context_snippet',
])]
class PageLink extends Model
{
    /** @use HasFactory<PageLinkFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function sourcePage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'source_page_id');
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function targetPage(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'target_page_id');
    }

    /**
     * @param  Builder<PageLink>  $query
     */
    public function scopeInWorkspace(Builder $query, Workspace|int $workspace): void
    {
        $workspaceId = $workspace instanceof Workspace ? $workspace->getKey() : $workspace;
        $query->where('workspace_id', $workspaceId);
    }

    /**
     * @param  Builder<PageLink>  $query
     */
    public function scopeFromPage(Builder $query, Page|int $page): void
    {
        $pageId = $page instanceof Page ? $page->getKey() : $page;
        $query->where('source_page_id', $pageId);
    }

    /**
     * @param  Builder<PageLink>  $query
     */
    public function scopeToPage(Builder $query, Page|int $page): void
    {
        $pageId = $page instanceof Page ? $page->getKey() : $page;
        $query->where('target_page_id', $pageId);
    }
}
