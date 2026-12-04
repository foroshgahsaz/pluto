<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Enums\SyndicationPlatform;
use App\Jobs\SyndicatePublishedArticleJob;
use App\Models\Article;
use App\Models\ArticleEditLock;
use App\Models\Site;
use App\Models\SiteSyndicationChannel;
use App\Models\User;
use App\Services\Analytics\ArticleRealtimeStats;
use App\Services\Analytics\RecordPageView;
use App\Services\Dashboard\RoleKpiService;
use App\Services\Editorial\ArticleEditLockService;
use App\Services\Syndication\SyndicateArticleToChannels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EditorialLockSyndicationKpiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_edit_lock_blocks_other_user(): void
    {
        $site = Site::factory()->create();
        $article = Article::factory()->for($site)->create();
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $locks = app(ArticleEditLockService::class);
        $locks->acquire($article, $owner);

        $this->assertTrue($locks->isLockedByOther($article, $intruder));
        $this->assertFalse($locks->isLockedByOther($article, $owner));
    }

    public function test_hourly_views_increment_with_page_view(): void
    {
        $site = Site::factory()->create();
        $article = Article::factory()->for($site)->create(['view_count' => 0]);

        app(RecordPageView::class)->forArticle($article);

        $article->refresh();
        $this->assertSame(1, $article->view_count);

        $stats = app(ArticleRealtimeStats::class)->forArticle($article);
        $this->assertSame(1, $stats['current_hour']);
        $this->assertSame(1, $stats['last_24h']);
    }

    public function test_publish_dispatches_syndication_job(): void
    {
        Queue::fake();

        $site = Site::factory()->create();
        $article = Article::factory()->for($site)->create(['status' => ArticleStatus::Approved]);
        $editor = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($editor);
        app(\App\Services\Editorial\TransitionArticleStatus::class)->publishNow($editor, $article);

        Queue::assertPushed(SyndicatePublishedArticleJob::class, fn ($job) => $job->articleId === $article->id);
    }

    public function test_syndicate_sends_photo_when_featured_media_is_public(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $site = Site::factory()->create(['slug' => 'photo-site']);
        $media = \App\Models\Media::factory()->for($site)->create([
            'visibility' => 'public',
            'disk' => 'public',
            'path' => 'samples/hero.jpg',
            'mime_type' => 'image/jpeg',
        ]);
        $article = Article::factory()->for($site)->create([
            'status' => ArticleStatus::Published,
            'slug' => 'with-photo',
            'featured_media_id' => $media->id,
        ]);

        $channel = SiteSyndicationChannel::query()->create([
            'site_id' => $site->id,
            'platform' => SyndicationPlatform::Telegram,
            'is_enabled' => true,
            'bot_token' => 'token-test',
            'chat_id' => '-1001',
        ]);
        $article->syndicationChannels()->sync([$channel->id]);

        app(SyndicateArticleToChannels::class)->handle($article);

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'sendPhoto');
        });
    }

    public function test_syndicate_sends_to_enabled_channel(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $site = Site::factory()->create(['slug' => 'test-site']);
        $article = Article::factory()->for($site)->create([
            'status' => ArticleStatus::Published,
            'slug' => 'sample-news',
            'title' => 'تیتر تست',
            'summary' => 'خلاصه',
        ]);

        $channel = SiteSyndicationChannel::query()->create([
            'site_id' => $site->id,
            'platform' => SyndicationPlatform::Telegram,
            'is_enabled' => true,
            'bot_token' => 'token-test',
            'chat_id' => '-1001',
        ]);
        $article->syndicationChannels()->sync([$channel->id]);

        app(SyndicateArticleToChannels::class)->handle($article);

        Http::assertSentCount(1);
        $this->assertDatabaseHas('article_syndication_logs', [
            'article_id' => $article->id,
            'status' => 'sent',
        ]);
    }

    public function test_syndicate_skips_channels_not_selected_on_article(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $site = Site::factory()->create(['slug' => 'pick-site']);
        $article = Article::factory()->for($site)->create([
            'status' => ArticleStatus::Published,
            'slug' => 'picked-news',
        ]);
        $telegram = SiteSyndicationChannel::query()->create([
            'site_id' => $site->id,
            'platform' => SyndicationPlatform::Telegram,
            'is_enabled' => true,
            'bot_token' => 'token-telegram',
            'chat_id' => '-1001',
        ]);
        SiteSyndicationChannel::query()->create([
            'site_id' => $site->id,
            'platform' => SyndicationPlatform::Bale,
            'is_enabled' => true,
            'bot_token' => 'token-bale',
            'chat_id' => '-1002',
        ]);
        $article->syndicationChannels()->sync([$telegram->id]);

        app(SyndicateArticleToChannels::class)->handle($article);

        Http::assertSentCount(1);
        $this->assertSame(1, \App\Models\ArticleSyndicationLog::query()->count());
        $this->assertDatabaseHas('article_syndication_logs', [
            'article_id' => $article->id,
            'site_syndication_channel_id' => $telegram->id,
            'status' => 'sent',
        ]);
    }

    public function test_syndicate_does_nothing_when_no_channel_selected(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $site = Site::factory()->create();
        $article = Article::factory()->for($site)->create([
            'status' => ArticleStatus::Published,
        ]);
        SiteSyndicationChannel::query()->create([
            'site_id' => $site->id,
            'platform' => SyndicationPlatform::Telegram,
            'is_enabled' => true,
            'bot_token' => 'token-test',
            'chat_id' => '-1001',
        ]);

        app(SyndicateArticleToChannels::class)->handle($article);

        Http::assertNothingSent();
        $this->assertSame(0, \App\Models\ArticleSyndicationLog::query()->count());
    }

    public function test_only_platform_admin_can_manage_site_messengers(): void
    {
        $site = Site::factory()->create();
        $platform = User::factory()->create(['is_platform_admin' => true]);
        $regional = User::factory()->create();

        $this->actingAs($platform);
        $this->assertTrue(
            \App\Filament\Resources\Sites\RelationManagers\SyndicationChannelsRelationManager::canViewForRecord($site, \App\Filament\Resources\Sites\Pages\EditSite::class)
        );

        $this->actingAs($regional);
        $this->assertFalse(
            \App\Filament\Resources\Sites\RelationManagers\SyndicationChannelsRelationManager::canViewForRecord($site, \App\Filament\Resources\Sites\Pages\EditSite::class)
        );
    }

    public function test_role_kpi_returns_cards_for_journalist(): void
    {
        $site = Site::factory()->create();
        $user = User::factory()->create();
        $site->users()->attach($user->id, ['is_primary' => true]);

        setPermissionsTeamId($site->id);
        $user->assignRole('journalist');

        Article::factory()->for($site)->create([
            'created_by' => $user->id,
            'status' => ArticleStatus::Draft,
        ]);

        $cards = app(RoleKpiService::class)->cardsFor($user->fresh());
        $this->assertCount(3, $cards);
        $this->assertSame('drafts', $cards[0]['key']);
    }

    public function test_expired_lock_is_pruned(): void
    {
        $site = Site::factory()->create();
        $article = Article::factory()->for($site)->create();
        $user = User::factory()->create();
        $other = User::factory()->create();

        ArticleEditLock::query()->create([
            'article_id' => $article->id,
            'user_id' => $user->id,
            'expires_at' => now()->subMinute(),
        ]);

        $locks = app(ArticleEditLockService::class);
        $this->assertFalse($locks->isLockedByOther($article, $other));
    }
}