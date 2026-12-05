<div class="pluto-media-library" wire:key="media-library">
    <aside class="pluto-media-library__aside">
        <div class="pluto-media-library__aside-head">
            <h3>کتابخانه رسانه</h3>
            <p>مدیریت فایل‌ها به تفکیک سایت و پوشه</p>
        </div>

        @if ($sites->count() > 1)
            <label class="pluto-media-library__label">سایت</label>
            <select wire:model.live="siteId" class="pluto-media-library__select">
                <option value="">همه سایت‌های مجاز</option>
                @foreach ($sites as $site)
                    <option value="{{ $site->id }}">{{ $site->name }}</option>
                @endforeach
            </select>
        @endif

        <div class="pluto-media-library__folders">
            <button
                type="button"
                class="pluto-media-library__folder {{ $folderId === null ? 'is-active' : '' }}"
                wire:click="setFolder(null)"
            >
                همه فایل‌ها
            </button>
            @forelse ($folders as $folder)
                <button
                    type="button"
                    class="pluto-media-library__folder {{ (int) $folderId === (int) $folder->id ? 'is-active' : '' }}"
                    wire:click="setFolder({{ $folder->id }})"
                >
                    {{ $folder->name }}
                </button>
            @empty
                <div class="pluto-media-library__empty-side">پوشه‌ای ثبت نشده است.</div>
            @endforelse
        </div>
    </aside>

    <section class="pluto-media-library__main">
        <div class="pluto-media-library__toolbar">
            <div class="pluto-media-library__search">
                <span aria-hidden="true">⌕</span>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="جستجوی نام فایل یا متن جایگزین..."
                />
            </div>

            <div class="pluto-media-library__chips">
                <button type="button" wire:click="setType('all')" @class(['is-active' => $type === 'all'])>
                    همه <strong>{{ \App\Support\PersianDate::persianDigits((string) $counts['all']) }}</strong>
                </button>
                <button type="button" wire:click="setType('image')" @class(['is-active' => $type === 'image'])>
                    تصاویر <strong>{{ \App\Support\PersianDate::persianDigits((string) $counts['image']) }}</strong>
                </button>
                <button type="button" wire:click="setType('document')" @class(['is-active' => $type === 'document'])>
                    اسناد <strong>{{ \App\Support\PersianDate::persianDigits((string) $counts['document']) }}</strong>
                </button>
            </div>

            <div class="pluto-media-library__actions">
                <button type="button" wire:click="$set('viewMode', 'grid')" @class(['is-active' => $viewMode === 'grid']) title="نمای شبکه‌ای">▦</button>
                <button type="button" wire:click="$set('viewMode', 'list')" @class(['is-active' => $viewMode === 'list']) title="نمای فهرستی">☰</button>
                <a href="{{ $createUrl }}" class="pluto-media-library__upload">بارگذاری فایل</a>
            </div>
        </div>

        <div @class([
            'pluto-media-library__grid' => $viewMode === 'grid',
            'pluto-media-library__list' => $viewMode === 'list',
        ])>
            @forelse ($items as $item)
                <a href="{{ $this->editUrl($item) }}" class="pluto-media-card">
                    <div class="pluto-media-card__preview">
                        @if ($item->isImage() && ! $item->isPrivate() && $item->publicUrl())
                            <img src="{{ $item->publicUrl() }}" alt="{{ $item->alt_text ?: $item->original_name }}" loading="lazy" />
                        @else
                            <div class="pluto-media-card__file">{{ strtoupper($item->extension ?: 'FILE') }}</div>
                        @endif
                    </div>
                    <div class="pluto-media-card__body">
                        <strong title="{{ $item->original_name }}">{{ \Illuminate\Support\Str::limit($item->original_name, 36) }}</strong>
                        <small>
                            {{ $item->site?->name }}
                            · {{ $this->humanSize((int) $item->size) }}
                            · {{ $this->jalali($item->created_at) }}
                        </small>
                        @if ($item->folder)
                            <span class="pluto-media-card__folder">{{ $item->folder->name }}</span>
                        @endif
                    </div>
                </a>
            @empty
                <div class="pluto-media-library__empty">فایلی پیدا نشد. از دکمه «بارگذاری فایل» استفاده کنید.</div>
            @endforelse
        </div>

        <div class="pluto-media-library__pager">
            {{ $items->links('livewire.admin.pluto-pagination') }}
        </div>
    </section>
</div>
