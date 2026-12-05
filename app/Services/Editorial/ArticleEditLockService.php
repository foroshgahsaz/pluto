<?php

namespace App\Services\Editorial;

use App\Models\Article;
use App\Models\ArticleEditLock;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class ArticleEditLockService
{
    public function ttlMinutes(): int
    {
        return (int) config('pluto.editorial.edit_lock_ttl_minutes', 15);
    }

    public function acquire(Article $article, User $user): ?ArticleEditLock
    {
        if (! $this->tableReady()) {
            return null;
        }

        $this->pruneExpired();

        $existing = ArticleEditLock::query()->where('article_id', $article->id)->first();

        if ($existing && $existing->user_id !== $user->id && $existing->expires_at->isFuture()) {
            return $existing;
        }

        return ArticleEditLock::query()->updateOrCreate(
            ['article_id' => $article->id],
            [
                'user_id' => $user->id,
                'expires_at' => now()->addMinutes($this->ttlMinutes()),
            ]
        );
    }

    public function heartbeat(Article $article, User $user): bool
    {
        if (! $this->tableReady()) {
            return false;
        }

        $lock = ArticleEditLock::query()
            ->where('article_id', $article->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $lock) {
            return false;
        }

        $lock->update(['expires_at' => now()->addMinutes($this->ttlMinutes())]);

        return true;
    }

    public function release(Article $article, User $user): void
    {
        if (! $this->tableReady()) {
            return;
        }

        ArticleEditLock::query()
            ->where('article_id', $article->id)
            ->where('user_id', $user->id)
            ->delete();
    }

    public function forceRelease(Article $article): void
    {
        if (! $this->tableReady()) {
            return;
        }

        ArticleEditLock::query()->where('article_id', $article->id)->delete();
    }

    public function isLockedByOther(Article $article, User $user): bool
    {
        if (! $this->tableReady()) {
            return false;
        }

        $this->pruneExpired();

        $lock = ArticleEditLock::query()
            ->with('user')
            ->where('article_id', $article->id)
            ->first();

        return $lock
            && $lock->user_id !== $user->id
            && $lock->expires_at->isFuture();
    }

    public function currentLock(Article $article): ?ArticleEditLock
    {
        if (! $this->tableReady()) {
            return null;
        }

        $this->pruneExpired();

        return ArticleEditLock::query()
            ->with('user')
            ->where('article_id', $article->id)
            ->where('expires_at', '>', now())
            ->first();
    }

    protected function pruneExpired(): void
    {
        if (! $this->tableReady()) {
            return;
        }

        ArticleEditLock::query()->where('expires_at', '<', Carbon::now())->delete();
    }

    protected function tableReady(): bool
    {
        return Schema::hasTable('article_edit_locks');
    }
}