<?php

namespace Tests\Feature;

use App\Enums\ArticleFormat;
use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Media;
use App\Models\Site;
use App\Models\User;
use App\Services\Editorial\ArticleShortLinkService;
use App\Services\Editorial\SyncArticleGallery;
use App\Support\Tenancy\SiteContext;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleFormatShortLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_new_article_gets_short_code(): void
    {
        $site = Site::factory()->create();
        $article = Article::factory()->for($site)->create();

        $this->assertNotNull($article->fresh()->short_code);
        $this->assertSame(7, strlen((string) $article->short_code));
    }

    public function test_short_link_redirects_to_article(): void
    {
        $site = Site::factory()->create(['slug' => 'test-city']);
        $article = Article::factory()->for($site)->published()->create([
            'slug' => 'sample-slug',
            'short_code' => 'abc1234',
        ]);

        $this->get(route('public.article.short', ['site' => $site->slug, 'code' => 'abc1234']))
            ->assertRedirect(route('public.article', [$site, $article->slug]));
    }

    public function test_photo_archive_lists_photo_and_mixed(): void
    {
        $site = Site::factory()->create(['slug' => 'pics']);
        app(SiteContext::class)->set($site);

        Article::factory()->for($site)->published()->create([
            'title' => 'Photo one',
            'format' => ArticleFormat::Photo,
        ]);
        Article::factory()->for($site)->published()->create([
            'title' => 'Text only',
            'format' => ArticleFormat::Text,
        ]);

        $response = $this->get(route('public.photo_news', ['site' => $site->slug]));
        $response->assertOk();
        $response->assertSee('Photo one');
        $response->assertDontSee('Text only');
    }

    public function test_sync_gallery_attachments_respects_order(): void
    {
        $site = Site::factory()->create();
        $article = Article::factory()->for($site)->create(['format' => ArticleFormat::Photo]);
        $a = Media::factory()->for($site)->create(['mime_type' => 'image/jpeg']);
        $b = Media::factory()->for($site)->create(['mime_type' => 'image/jpeg']);

        app(SyncArticleGallery::class)->handle($article, [$b->id, $a->id]);

        $this->assertSame([$b->id, $a->id], $article->attachments()->orderBy('sort_order')->pluck('media_id')->all());
    }

    public function test_short_link_service_url(): void
    {
        $site = Site::factory()->create(['slug' => 'url-test']);
        $article = Article::factory()->for($site)->create(['short_code' => 'xyz9876']);

        $url = app(ArticleShortLinkService::class)->publicShortUrl($article->fresh());

        $this->assertStringContainsString('/url-test/n/xyz9876', (string) $url);
    }
}