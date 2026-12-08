<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Enums\SharePermission;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'workspace_id',
    'parent_id',
    'title',
    'slug',
    'icon',
    'content',
    'status',
    'category',
    'is_pinned',
    'position',
    'graph_x',
    'graph_y',
    'last_edited_at',
    'last_edited_by',
    'share_token',
    'share_permission',
])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Page $page): void {
            if (blank($page->slug) && $page->workspace_id) {
                $page->slug = static::generateUniqueSlug($page->workspace_id, $page->title);
            }

            if ($page->last_edited_at === null) {
                $page->last_edited_at = now();
            }
        });

        static::updating(function (Page $page): void {
            if (! $page->isDirty('last_edited_at') && $page->isDirty(['title', 'content'])) {
                $page->last_edited_at = now();
            }
        });
    }

    public static function generateUniqueSlug(int $workspaceId, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'untitled';
        $slug = $base;
        $suffix = 2;

        while (
            static::query()
                ->where('workspace_id', $workspaceId)
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn (Builder $q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'is_pinned' => 'boolean',
            'position' => 'integer',
            'graph_x' => 'integer',
            'graph_y' => 'integer',
            'last_edited_at' => 'datetime',
            'share_permission' => SharePermission::class,
        ];
    }

    public function isShared(): bool
    {
        return filled($this->share_token) && $this->share_permission !== null;
    }

    public function isEditableShare(): bool
    {
        return $this->isShared() && $this->share_permission === SharePermission::Edit;
    }

    public function canBeEditedBy(?User $user): bool
    {
        return $user instanceof User && $this->isEditableShare();
    }

    /**
     * @deprecated Use isEditableShare() / canBeEditedBy($user) instead.
     */
    public function canBeEditedByGuest(): bool
    {
        return $this->isEditableShare();
    }

    public function shareUrl(): ?string
    {
        return $this->isShared()
            ? route('pages.shared', ['token' => $this->share_token])
            : null;
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lastEditedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_edited_by');
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Page, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('position')
            ->orderBy('title');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'page_tag');
    }

    /**
     * @return HasMany<PageLink, $this>
     */
    public function outgoingLinks(): HasMany
    {
        return $this->hasMany(PageLink::class, 'source_page_id');
    }

    /**
     * @return HasMany<PageLink, $this>
     */
    public function incomingLinks(): HasMany
    {
        return $this->hasMany(PageLink::class, 'target_page_id');
    }

    /**
     * @return BelongsToMany<Page, $this>
     */
    public function linkedPages(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'page_links', 'source_page_id', 'target_page_id')
            ->withPivot(['workspace_id', 'context_snippet'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Page, $this>
     */
    public function backlinkedByPages(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'page_links', 'target_page_id', 'source_page_id')
            ->withPivot(['workspace_id', 'context_snippet'])
            ->withTimestamps();
    }

    /**
     * @return HasOne<AiInsight, $this>
     */
    public function aiInsight(): HasOne
    {
        return $this->hasOne(AiInsight::class);
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopeInWorkspace(Builder $query, Workspace|int $workspace): void
    {
        $workspaceId = $workspace instanceof Workspace ? $workspace->getKey() : $workspace;
        $query->where('workspace_id', $workspaceId);
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopeRoot(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopePinned(Builder $query): void
    {
        $query->where('is_pinned', true);
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopeWithStatus(Builder $query, PageStatus|string $status): void
    {
        $value = $status instanceof PageStatus ? $status->value : $status;
        $query->where('status', $value);
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopeInCategory(Builder $query, string $category): void
    {
        $query->where('category', $category);
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopeOrphans(Builder $query): void
    {
        $query->whereDoesntHave('outgoingLinks')
            ->whereDoesntHave('incomingLinks');
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $clean = trim($term);

        if ($clean === '') {
            return;
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $clean);
        $like = '%'.$escaped.'%';
        $driver = $query->getConnection()->getDriverName();

        $query->where(function (Builder $subQuery) use ($like, $clean, $driver): void {
            $subQuery->where('title', 'like', $like)
                ->orWhere('category', 'like', $like);

            if (in_array($driver, ['mysql', 'mariadb'], true) && mb_strlen($clean, 'UTF-8') >= 3) {
                $subQuery->orWhereFullText(['title', 'content'], $clean)
                    ->orWhere('content', 'like', $like);
            } else {
                $subQuery->orWhere('content', 'like', $like);
            }
        });
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopeShared(Builder $query): void
    {
        $query->whereNotNull('share_token')
            ->whereNotNull('share_permission');
    }

    /**
     * @param  Builder<Page>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByDesc('is_pinned')
            ->orderBy('position')
            ->orderBy('title');
    }
}
