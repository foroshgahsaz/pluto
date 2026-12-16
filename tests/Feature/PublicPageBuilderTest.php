<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Article;
use App\Models\Category;
use App\Models\Page;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPageBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_blocks_filter_slider_by_category(): void
    {
        $site = Site::factory()->regional()->create(['slug' => 'tehran', 'is_active' => true]);
        $economy = Category::factory()->create([
            'site_id' => $site->id,
            'name' => 'اقتصاد',
            'slug' => 'economy',
            'is_active' => true,
        ]);
        Article::factory()->published()->create([
            'site_id' => $site->id,
            'category_id' => $economy->id,
            'title' => 'خبر اقتصادی اسلایدر',
        ]);
        Article::factory()->published()->create([
            'site_id' => $site->id,
            'title' => 'خبر ورزشی پنهان',
        ]);
        Page::factory()->create([
            'site_id' => $site->id,
            'title' => 'خانه تهران',
            'slug' => 'home',
            'status' => PageStatus::Published,
            'is_home' => true,
            'blocks' => [
                [
                    'type' => 'hero_slider',
                    'data' => [
                        'source' => 'category',
                        'category_id' => $economy->id,
                        'limit' => 5,
                    ],
                ],
            ],
        ]);

        $this->get('/tehran')
            ->assertOk()
            ->assertSee('خبر اقتصادی اسلایدر', false)
            ->assertDontSee('خبر ورزشی پنهان', false)
            ->assertDontSee('fonts.googleapis.com', false)
            ->assertSee('/fonts/AbarMidFaNum-Regular.ttf', false);
    }

    public function test_search_form_posts_to_site_search(): void
    {
        $site = Site::factory()->regional()->create(['slug' => 'tehran', 'is_active' => true]);

        $this->get('/tehran')
            ->assertOk()
            ->assertSee('action="'.e(route('public.search', $site)).'"', false)
            ->assertSee('name="q"', false)
            ->assertDontSee('این بخش در نسخه نهایی به سامانه جست‌وجو متصل می‌شود', false);
    }

    public function test_only_one_home_page_per_site(): void
    {
        $site = Site::factory()->regional()->create(['is_active' => true]);
        $first = Page::factory()->create([
            'site_id' => $site->id,
            'is_home' => true,
            'status' => PageStatus::Published,
        ]);
        $second = Page::factory()->create([
            'site_id' => $site->id,
            'is_home' => true,
            'status' => PageStatus::Published,
        ]);

        $this->assertFalse($first->fresh()->is_home);
        $this->assertTrue($second->fresh()->is_home);
    }

    public function test_builder_page_renders_rich_text_block(): void
    {
        $site = Site::factory()->regional()->create(['slug' => 'tehran', 'is_active' => true]);
        Page::factory()->create([
            'site_id' => $site->id,
            'title' => 'خدمات',
            'slug' => 'services',
            'status' => PageStatus::Published,
            'body' => null,
            'blocks' => [
                [
                    'type' => 'rich_text',
                    'data' => [
                        'heading' => 'معرفی خدمات',
                        'body' => '<p>متن خدمات استان</p>',
                    ],
                ],
            ],
        ]);

        $this->get('/tehran/page/services')
            ->assertOk()
            ->assertSee('خدمات', false)
            ->assertSee('معرفی خدمات', false)
            ->assertSee('متن خدمات استان', false);
    }
}
