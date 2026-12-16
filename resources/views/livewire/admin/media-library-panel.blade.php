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
                @php($previewUrl = $this->previewUrl($item))
                <article class="pluto-media-card">
                    <div class="pluto-media-card__preview">
                        <a href="{{ $this->editUrl($item) }}" class="pluto-media-card__thumb">
                            @if ($item->isImage() && ! $item->isPrivate() && $item->publicUrl())
                                <img src="{{ $item->publicUrl() }}" alt="{{ $item->alt_text ?: $item->original_name }}" loading="lazy" />
                            @else
                                <span class="pluto-media-card__file">{{ strtoupper($item->extension ?: 'FILE') }}</span>
                            @endif
                        </a>
                        @if (filled($previewUrl))
                            <a
                                class="pluto-media-card__view"
                                href="{{ $previewUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                title="مشاهده فایل"
                                aria-label="مشاهده فایل {{ $item->original_name }}"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" width="18" height="18" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                </svg>
                            </a>
                        @endif
                    </div>
                    <a href="{{ $this->editUrl($item) }}" class="pluto-media-card__body">
                        <strong title="{{ $item->original_name }}">{{ \Illuminate\Support\Str::limit($item->original_name, 36) }}</strong>
                        <small>
                            {{ $item->site?->name }}
                            · {{ $this->humanSize((int) $item->size) }}
                            · {{ $this->jalali($item->created_at) }}
                        </small>
                        @if ($item->folder)
                            <span class="pluto-media-card__folder">{{ $item->folder->name }}</span>
                        @endif
                    </a>
                </article>
            @empty
                <div class="pluto-media-library__empty">فایلی پیدا نشد. از دکمه «بارگذاری فایل» استفاده کنید.</div>
            @endforelse
        </div>

        <div class="pluto-media-library__pager">
            {{ $items->links('livewire.admin.pluto-pagination') }}
        </div>
    </section>
</div>
