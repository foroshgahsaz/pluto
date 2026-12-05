<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\ArticleFormat;
use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Services\Analytics\RecordPageView;
use App\Services\Editorial\PublicArticleQuery;
use App\Services\PublicSite\PublicSiteViewData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function __construct(
        protected PublicArticleQuery $articles,
        protected PublicSiteViewData $viewData,
        protected RecordPageView $pageViews,
    ) {}

    public function index(Site $site): View
    {
        return view('public.articles.index', [
            'site' => $site,
            'branding' => $this->viewData->branding($site),
            'menu' => $this->viewData->primaryMenu($site),
            'articles' => $this->articles->archive(12),
            'pageTitle' => 'آرشیو اخبار',
        ]);
    }

    public function photoNews(Site $site): View
    {
        return view('public.articles.index', [
            'site' => $site,
            'branding' => $this->viewData->branding($site),
            'menu' => $this->viewData->primaryMenu($site),
            'articles' => $this->articles->byFormats(ArticleFormat::forPhotoArchive(), 12),
            'pageTitle' => 'اخبار تصویری',
        ]);
    }

    public function videoNews(Site $site): View
    {
        return view('public.articles.index', [
            'site' => $site,
            'branding' => $this->viewData->branding($site),
            'menu' => $this->viewData->primaryMenu($site),
            'articles' => $this->articles->byFormats(ArticleFormat::forVideoArchive(), 12),
            'pageTitle' => 'اخبار ویدیویی',
        ]);
    }

    public function shortLink(Site $site, string $code): RedirectResponse
    {
        $article = $this->articles->findPublishedByShortCode($code);
        abort_unless($article && (int) $article->site_id === (int) $site->id, 404);

        return redirect()->route('public.article', [$site, $article->slug]);
    }

    public function show(Site $site, string $slug): View
    {
        $article = $this->articles->findPublishedBySlug($slug);
        abort_unless($article && (int) $article->site_id === (int) $site->id, 404);

        $this->pageViews->forArticle($article);

        return view('public.articles.show', [
            'site' => $site,
            'branding' => $this->viewData->branding($site),
            'menu' => $this->viewData->primaryMenu($site),
            'article' => $article,
            'latestArticles' => $this->articles->latest(5),
            'navCategories' => $this->viewData->activeCategories($site),
        ]);
    }

    public function search(Request $request, Site $site): View
    {
        $term = trim((string) $request->query('q', ''));

        return view('public.articles.search', [
            'site' => $site,
            'branding' => $this->viewData->branding($site),
            'menu' => $this->viewData->primaryMenu($site),
            'term' => $term,
            'articles' => $term === '' ? null : $this->articles->search($term, 12),
        ]);
    }
}
