<div class="pluto-related-articles" wire:key="related-articles-{{ $userId ?? 'x' }}-{{ $siteId ?? 'x' }}">
    <div class="pluto-related-articles__head">
        <div>
            <h3>{{ $heading }}</h3>
            <p>بر اساس نقش و دسترسی، اخبار مرتبط را جستجو و فیلتر کنید.</p>
        </div>
    </div>

    <div class="pluto-related-articles__search">
        <span class="pluto-related-articles__search-icon" aria-hidden="true">⌕</span>
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="عنوان خبر را برای جستجو وارد کنید"
            class="pluto-related-articles__search-input"
        />
    </div>

    <div class="pluto-related-articles__filters">
        @if (! empty($roleScopeLabels))
            @foreach ($roleScopeLabels as $key => $label)
                <button
                    type="button"
                    wire:click="setRoleScope('{{ $key }}')"
                    @class([
                        'pluto-related-articles__chip pluto-related-articles__chip--role',
                        'is-active' => $roleScope === $key,
                    ])
                >
                    <span>{{ $label }}</span>
                </button>
            @endforeach
        @endif

        @foreach ($statusLabels as $key => $label)
            <button
                type="button"
                wire:click="setStatus('{{ $key }}')"
                @class([
                    'pluto-related-articles__chip',
                    'is-active' => $status === $key,
                    'is-'.$key => true,
                ])
            >
                <span>{{ $label }}</span>
                <strong>{{ \App\Support\PersianDate::persianDigits((string) ($counts[$key] ?? 0)) }}</strong>
            </button>
        @endforeach

        @if ($authors->isNotEmpty())
            <select wire:model.live="authorId" class="pluto-related-articles__author">
                <option value="">همه نویسنده‌ها</option>
                @foreach ($authors as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        @endif
    </div>

    <div class="pluto-related-articles__grid">
        @forelse ($articles as $index => $article)
            <a href="{{ $this->editUrl($article) }}" class="pluto-related-articles__card">
                <div class="pluto-related-articles__num">
                    {{ \App\Support\PersianDate::persianDigits(str_pad((string) ($articles->firstItem() + $index), 2, '0', STR_PAD_LEFT)) }}
                </div>
                <div class="pluto-related-articles__icon">✦</div>
                <div class="pluto-related-articles__body">
                    <strong>{{ $article->title }}</strong>
                    <small>{{ \Illuminate\Support\Str::limit((string) $article->summary, 90) }}</small>
                    <div class="pluto-related-articles__meta">
                        <span class="tag time">{{ $this->jalali($article->updated_at) }}</span>
                        @if ($article->category)
                            <span class="tag cat">{{ $article->category->name }}</span>
                        @endif
                        <span class="tag status status-{{ $article->status->value }}">{{ $this->statusLabel($article->status) }}</span>
                        @if ($article->author)
                            <span class="tag author">{{ $article->author->display_name }}</span>
                        @endif
                    </div>
                </div>
            </a>
        @empty
            <div class="pluto-related-articles__empty">خبری برای نمایش پیدا نشد.</div>
        @endforelse
    </div>

    <div class="pluto-related-articles__pager">
        {{ $articles->links('livewire.admin.pluto-pagination') }}
    </div>
</div>
