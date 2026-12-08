<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'email',
    'password',
    'locale',
    'theme',
    'accent',
    'editor_font',
    'page_width',
    'idle_timeout_minutes',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'idle_timeout_minutes' => 'integer',
        ];
    }

    /**
     * @return HasMany<Workspace, $this>
     */
    public function workspaces(): HasMany
    {
        return $this->hasMany(Workspace::class);
    }

    /**
     * @return HasManyThrough<Page, Workspace, $this>
     */
    public function pages(): HasManyThrough
    {
        return $this->hasManyThrough(Page::class, Workspace::class);
    }

    /**
     * Delete active database sessions for this user (optionally keeping the current session)
     * and rotate the remember_token so stale persistent cookies are invalidated.
     */
    public function revokeSessions(?string $exceptSessionId = null): int
    {
        $this->forceFill([
            'remember_token' => Str::random(60),
        ])->save();

        $table = (string) config('session.table', 'sessions');
        $query = DB::table($table)->where('user_id', $this->id);

        if ($exceptSessionId !== null && $exceptSessionId !== '') {
            $query->where('id', '!=', $exceptSessionId);
        }

        return $query->delete();
    }
}
