<?php

namespace App\Livewire\Admin;

use App\Enums\ArticleStatus;
use App\Filament\Resources\Articles\ArticleResource;
use App\Models\Article;
use App\Models\Author;
use App\Support\PersianDate;
use App\Support\Tenancy\SiteScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class RelatedArticlesPanel extends Component
{
    use WithPagination;

    public ?int $userId = null;

    public ?int $siteId = null;

    public string $heading = 'اخبار مرتبط';

    public string $search = '';

    public string $status = 'all';

    public string $roleScope = 'all';

    public ?int $authorId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedAuthorId(): void
    {
        $this->resetPage();
    }

    public function updatedRoleScope(): void
    {
        $this->resetPage();
    }

    public function setRoleScope(string $scope): void
    {
        $this->roleScope = $scope;
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->resetPage();
    }

    public function render(): View
    {
        $base = $this->baseQuery();

        $counts = [
            'all' => (clone $base)->count(),
            'published' => (clone $base)->where('status', ArticleStatus::Published)->count(),
            'approved' => (clone $base)->where('status', ArticleStatus::Approved)->count(),
            'in_review' => (clone $base)->where('status', ArticleStatus::InReview)->count(),
            'draft' => (clone $base)->where('status', ArticleStatus::Draft)->count(),
            'scheduled' => (clone $base)->where('status', ArticleStatus::Scheduled)->count(),
        ];

        $articles = $this->filteredQuery($base)
            ->with(['site', 'category', 'author'])
            ->latest('updated_at')
            ->paginate(10);

        $authors = $this->siteId
            ? Author::query()
                ->withoutGlobalScopes()
                ->where('site_id', $this->siteId)
                ->orderBy('display_name')
                ->pluck('display_name', 'id')
            : collect();

        return view('livewire.admin.related-articles-panel', [
            'articles' => $articles,
            'counts' => $counts,
            'authors' => $authors,
            'statusLabels' => [
                'all' => 'همه',
                'published' => 'منتشر شده',
                'approved' => 'آماده انتشار',
                'in_review' => 'در صف',
                'draft' => 'پیش‌نویس',
                'scheduled' => 'زمان‌بندی',
            ],
            'roleScopeLabels' => $this->userId ? [
                'all' => 'همه نقش‌ها',
                'created' => 'ایجادکرده',
                'edited' => 'ویراستار',
                'published' => 'منتشرکننده',
                'authored' => 'نویسنده',
            ] : [],
        ]);
    }

    protected function baseQuery(): Builder
    {
        $query = Article::query()->withoutGlobalScopes([SiteScope::class]);

        if ($this->userId) {
            $userId = $this->userId;
            $scope = $this->roleScope;
            $query->where(function (Builder $q) use ($userId, $scope): void {
                if ($scope === 'created') {
                    $q->where('created_by', $userId);

                    return;
                }
                if ($scope === 'edited') {
                    $q->where('editor_id', $userId);

                    return;
                }
                if ($scope === 'published') {
                    $q->where('published_by', $userId);

                    return;
                }
                if ($scope === 'authored') {
                    $q->whereHas('author', fn (Builder $author) => $author->where('user_id', $userId));

                    return;
                }

                $q->where('created_by', $userId)
                    ->orWhere('editor_id', $userId)
                    ->orWhere('published_by', $userId)
                    ->orWhereHas('author', fn (Builder $author) => $author->where('user_id', $userId));
            });
        }

        if ($this->siteId) {
            $query->where('site_id', $this->siteId);
        }

        return $query;
    }

    protected function filteredQuery(Builder $base): Builder
    {
        $query = clone $base;

        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('title', 'like', $term)
                    ->orWhere('summary', 'like', $term);
            });
        }

        if ($this->status !== 'all') {
            $query->where('status', $this->status);
        }

        if ($this->authorId) {
            $query->where('author_id', $this->authorId);
        }

        return $query;
    }

    public function editUrl(Article $article): string
    {
        return ArticleResource::getUrl('edit', ['record' => $article]);
    }

    public function statusLabel(ArticleStatus|string $status): string
    {
        $enum = $status instanceof ArticleStatus ? $status : ArticleStatus::from($status);

        return $enum->label();
    }

    public function jalali(?\DateTimeInterface $date): string
    {
        return PersianDate::format($date, 'Y/m/d H:i');
    }
}
