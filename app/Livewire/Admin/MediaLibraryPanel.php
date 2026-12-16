<?php

namespace App\Livewire\Admin;

use App\Filament\Resources\Media\MediaResource;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Site;
use App\Models\User;
use App\Support\PersianDate;
use App\Support\Tenancy\SiteScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class MediaLibraryPanel extends Component
{
    use WithPagination;

    public string $search = '';

    public string $type = 'all';

    public ?int $siteId = null;

    public ?int $folderId = null;

    public string $viewMode = 'grid';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = auth()->user();
        $sites = $user?->authorizedSiteIds() ?? [];
        if (count($sites) === 1) {
            $this->siteId = (int) $sites[0];
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function updatedSiteId(): void
    {
        $this->folderId = null;
        $this->resetPage();
    }

    public function updatedFolderId(): void
    {
        $this->resetPage();
    }

    public function setType(string $type): void
    {
        $this->type = $type;
        $this->resetPage();
    }

    public function setFolder(?int $folderId): void
    {
        $this->folderId = $folderId;
        $this->resetPage();
    }

    public function render(): View
    {
        /** @var User $user */
        $user = auth()->user();

        $sites = Site::query()
            ->whereIn('id', $user->authorizedSiteIds() ?: [-1])
            ->orderBy('name')
            ->get(['id', 'name']);

        $folders = MediaFolder::query()
            ->withoutGlobalScopes()
            ->when($this->siteId, fn (Builder $q) => $q->where('site_id', $this->siteId))
            ->when(! $user->isGlobalOperator(), fn (Builder $q) => $q->whereIn('site_id', $user->authorizedSiteIds() ?: [-1]))
            ->orderBy('name')
            ->get(['id', 'name', 'site_id']);

        $base = Media::query()
            ->withoutGlobalScopes([SiteScope::class])
            ->with(['site', 'folder'])
            ->when(! $user->isGlobalOperator(), fn (Builder $q) => $q->whereIn('site_id', $user->authorizedSiteIds() ?: [-1]))
            ->when($this->siteId, fn (Builder $q) => $q->where('site_id', $this->siteId))
            ->when($this->folderId, fn (Builder $q) => $q->where('folder_id', $this->folderId))
            ->when($this->search !== '', function (Builder $q): void {
                $term = '%'.$this->search.'%';
                $q->where(function (Builder $inner) use ($term): void {
                    $inner->where('original_name', 'like', $term)
                        ->orWhere('alt_text', 'like', $term);
                });
            });

        $counts = [
            'all' => (clone $base)->count(),
            'image' => (clone $base)->where('mime_type', 'like', 'image/%')->count(),
            'document' => (clone $base)->where('mime_type', 'not like', 'image/%')->count(),
        ];

        $items = (clone $base)
            ->when($this->type === 'image', fn (Builder $q) => $q->where('mime_type', 'like', 'image/%'))
            ->when($this->type === 'document', fn (Builder $q) => $q->where('mime_type', 'not like', 'image/%'))
            ->latest('created_at')
            ->paginate(24);

        return view('livewire.admin.media-library-panel', [
            'items' => $items,
            'sites' => $sites,
            'folders' => $folders,
            'counts' => $counts,
            'createUrl' => MediaResource::getUrl('create'),
        ]);
    }

    public function editUrl(Media $media): string
    {
        return MediaResource::getUrl('edit', ['record' => $media]);
    }

    public function previewUrl(Media $media): ?string
    {
        if ($media->isPrivate()) {
            return route('media.private.download', $media);
        }

        return $media->publicUrl();
    }

    public function jalali(?\DateTimeInterface $date): string
    {
        return PersianDate::format($date, 'Y/m/d H:i');
    }

    public function humanSize(int $bytes): string
    {
        if ($bytes < 1024) {
            return PersianDate::persianDigits((string) $bytes).' B';
        }

        return PersianDate::persianDigits(number_format($bytes / 1024, 1)).' KB';
    }
}
