<?php

namespace App\Services\PublicSite;

use App\Models\Category;
use App\Models\Form;
use App\Models\HomepageSection;
use App\Models\Page;
use App\Models\Site;
use App\Services\Editorial\PublicArticleQuery;
use App\Services\Forms\ExpandFormShortcodes;
use App\Support\Security\HtmlSanitizer;
use Illuminate\Support\Collection;

class ResolvePageBlocks
{
    public function __construct(
        protected PublicArticleQuery $articles,
        protected PublicSiteViewData $viewData,
        protected ExpandFormShortcodes $forms,
        protected HtmlSanitizer $sanitizer,
    ) {}

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function forHome(Site $site, ?Page $homePage): array
    {
        if ($homePage && $this->hasBlocks($homePage)) {
            return $this->hydrate($site, $homePage->blocks ?? []);
        }

        $blocks = $this->fromHomepageSections($site);

        if ($homePage && filled($homePage->body)) {
            $blocks[] = [
                'type' => 'rich_text',
                'data' => [
                    'heading' => $homePage->title,
                    'body' => $homePage->body,
                ],
            ];
        }

        return $blocks;
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function forPage(Site $site, Page $page): array
    {
        return $this->hasBlocks($page) ? $this->hydrate($site, $page->blocks ?? []) : [];
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function hydrate(Site $site, array $blocks): array
    {
        $resolved = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['type'] ?? '');
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            $payload = match ($type) {
                'breaking' => $this->breaking($data),
                'hero_slider' => $this->heroSlider($site, $data),
                'news_grid' => $this->newsGrid($site, $data),
                'notices' => $this->notices($site, $data),
                'services' => $this->services($data),
                'media' => $this->media($site, $data),
                'links_grid' => $this->linksGrid($data),
                'rich_text' => $this->richText($data),
                'form' => $this->form($site, $data),
                default => null,
            };

            if ($payload !== null) {
                $resolved[] = ['type' => $type, 'data' => $payload];
            }
        }

        return $resolved;
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function fromHomepageSections(Site $site): array
    {
        return collect($this->viewData->homepageSections($site))
            ->map(function (array $row) use ($site): array {
                /** @var HomepageSection $section */
                $section = $row['section'];

                return [
                    'type' => 'news_grid',
                    'data' => [
                        'title' => $section->title,
                        'subtitle' => '',
                        'more_label' => 'مشاهده آرشیو اخبار',
                        'more_url' => route('public.news', $site),
                        'show_category_tabs' => false,
                        'articles' => $row['articles'],
                        'categories' => collect(),
                    ],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function breaking(array $data): array
    {
        return [
            'label' => (string) ($data['label'] ?? 'خبر فوری'),
            'articles' => $this->take($data),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function heroSlider(Site $site, array $data): array
    {
        $slides = $this->take($data);
        $side = $this->articles->take(
            (string) ($data['side_source'] ?? 'selected'),
            $this->limit($data['side_limit'] ?? 2, 4),
            isset($data['side_category_id']) ? (int) $data['side_category_id'] : null,
        );

        if ($side->isEmpty()) {
            $side = $slides->slice(1, 2)->values();
        }

        return [
            'articles' => $slides,
            'side' => $side,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function newsGrid(Site $site, array $data): array
    {
        $articles = $this->take($data);
        $showTabs = (bool) ($data['show_category_tabs'] ?? false);

        return [
            'title' => (string) ($data['title'] ?? 'آخرین اخبار'),
            'subtitle' => (string) ($data['subtitle'] ?? ''),
            'more_label' => (string) ($data['more_label'] ?? 'مشاهده آرشیو اخبار'),
            'more_url' => $this->moreUrl($site, $data),
            'show_category_tabs' => $showTabs,
            'articles' => $articles,
            'categories' => $showTabs ? $this->viewData->activeCategories($site) : collect(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function notices(Site $site, array $data): array
    {
        return [
            'title' => (string) ($data['title'] ?? 'اطلاعیه‌ها'),
            'more_label' => (string) ($data['more_label'] ?? 'همه اطلاعیه‌ها'),
            'more_url' => $this->moreUrl($site, $data),
            'articles' => $this->take($data),
            'cta_title' => (string) ($data['cta_title'] ?? ''),
            'cta_body' => (string) ($data['cta_body'] ?? ''),
            'cta_links' => $this->linkItems($data['cta_links'] ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function services(array $data): array
    {
        return [
            'title' => (string) ($data['title'] ?? 'خدمات'),
            'subtitle' => (string) ($data['subtitle'] ?? ''),
            'more_label' => (string) ($data['more_label'] ?? ''),
            'more_url' => $this->safeUrl($data['more_url'] ?? null),
            'items' => collect($data['items'] ?? [])
                ->filter(fn ($item) => is_array($item) && filled($item['title'] ?? null))
                ->map(fn (array $item): array => [
                    'title' => (string) $item['title'],
                    'subtitle' => (string) ($item['subtitle'] ?? ''),
                    'url' => $this->safeUrl($item['url'] ?? null),
                    'icon' => $this->icon($item['icon'] ?? 'desk'),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function media(Site $site, array $data): array
    {
        $photos = $this->articles->latestPhoto($this->limit($data['photo_limit'] ?? 1, 8));
        $videos = $this->articles->latestVideo($this->limit($data['video_limit'] ?? 1, 8));

        return [
            'title' => (string) ($data['title'] ?? 'رسانه و چندرسانه‌ای'),
            'subtitle' => (string) ($data['subtitle'] ?? ''),
            'more_label' => (string) ($data['more_label'] ?? 'مشاهده همه رسانه‌ها'),
            'more_url' => $this->safeUrl($data['more_url'] ?? null) ?: route('public.photo_news', $site),
            'feature' => $videos->first() ?? $photos->first(),
            'photos' => $photos,
            'videos' => $videos,
            'photo_url' => route('public.photo_news', $site),
            'video_url' => route('public.video_news', $site),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function linksGrid(array $data): array
    {
        return [
            'title' => (string) ($data['title'] ?? ''),
            'more_label' => (string) ($data['more_label'] ?? ''),
            'more_url' => $this->safeUrl($data['more_url'] ?? null),
            'items' => $this->linkItems($data['items'] ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function richText(array $data): array
    {
        return [
            'heading' => (string) ($data['heading'] ?? ''),
            'body' => $this->sanitizer->clean((string) ($data['body'] ?? '')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    protected function form(Site $site, array $data): ?array
    {
        $form = $this->forms->activeForm($site, null, isset($data['form_id']) ? (int) $data['form_id'] : null);

        return $form instanceof Form ? ['form' => $form] : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function take(array $data): Collection
    {
        return $this->articles->take(
            (string) ($data['source'] ?? 'latest'),
            $this->limit($data['limit'] ?? 6, 24),
            isset($data['category_id']) ? (int) $data['category_id'] : null,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function moreUrl(Site $site, array $data): string
    {
        $explicit = $this->safeUrl($data['more_url'] ?? null);
        if ($explicit) {
            return $explicit;
        }

        $source = (string) ($data['source'] ?? 'latest');
        if ($source === 'photo') {
            return route('public.photo_news', $site);
        }
        if ($source === 'video') {
            return route('public.video_news', $site);
        }
        if ($source === 'category' && (int) ($data['category_id'] ?? 0) > 0) {
            $category = Category::query()
                ->where('site_id', $site->id)
                ->whereKey((int) $data['category_id'])
                ->where('is_active', true)
                ->first();

            if ($category) {
                return route('public.category', [$site, $category->slug]);
            }
        }

        return route('public.news', $site);
    }

    /**
     * @return list<array{title: string, url: string|null}>
     */
    protected function linkItems(mixed $items): array
    {
        return collect(is_array($items) ? $items : [])
            ->filter(fn ($item) => is_array($item) && filled($item['title'] ?? null))
            ->map(fn (array $item): array => [
                'title' => (string) $item['title'],
                'url' => $this->safeUrl($item['url'] ?? null),
            ])
            ->values()
            ->all();
    }

    protected function safeUrl(mixed $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || preg_match('/^(javascript|data):/i', $url) === 1) {
            return null;
        }

        return $url;
    }

    protected function icon(mixed $icon): string
    {
        $allowed = ['desk', 'chat', 'find', 'phone', 'form', 'eye', 'photo', 'video', 'report', 'mic', 'gov'];
        $icon = (string) $icon;

        return in_array($icon, $allowed, true) ? $icon : 'desk';
    }

    protected function limit(mixed $value, int $max): int
    {
        return max(1, min((int) $value, $max));
    }

    protected function hasBlocks(Page $page): bool
    {
        return is_array($page->blocks) && $page->blocks !== [];
    }
}
