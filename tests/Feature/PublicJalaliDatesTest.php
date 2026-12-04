<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Site;
use App\Support\PersianDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PublicJalaliDatesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function public_news_listing_shows_jalali_published_date(): void
    {
        $site = Site::factory()->regional()->create(['slug' => 'jalali-test', 'is_active' => true]);
        $article = Article::factory()->published()->create([
            'site_id' => $site->id,
            'title' => 'خبر تست شمسی',
            'published_at' => '2025-12-03 10:00:00',
        ]);

        $expected = PersianDate::format($article->published_at, 'Y/m/d');

        $response = $this->get('/jalali-test/news');
        $response->assertOk();
        $response->assertSee($expected, false);
        $response->assertDontSee('2025/12/03', false);
    }
}