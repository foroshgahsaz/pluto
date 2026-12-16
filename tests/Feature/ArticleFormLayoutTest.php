<?php

namespace Tests\Feature;

use App\Enums\SyndicationPlatform;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Models\Article;
use App\Models\Site;
use App\Models\SiteSyndicationChannel;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ArticleFormLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_article_form_source_defines_editorial_workspace_sections(): void
    {
        $source = (string) file_get_contents(app_path('Filament/Resources/Articles/Schemas/ArticleForm.php'));

        $this->assertStringContainsString("Section::make('محتوای خبر')", $source);
        $this->assertStringContainsString("Section::make('طبقه‌بندی')", $source);
        $this->assertStringContainsString("Section::make('انتشار و سئو')", $source);
        $this->assertStringContainsString("Section::make('تصویر شاخص')", $source);
        $this->assertStringContainsString("Section::make('ارسال به پیام‌رسان‌ها')", $source);
        $this->assertStringContainsString('messengerSection()', $source);
        $this->assertStringContainsString("Section::make('بلوک‌های سفارشی')", $source);
        $this->assertStringContainsString("Section::make('یادداشت دبیر')", $source);
        $this->assertStringContainsString('pluto-article-layout', $source);
        $this->assertStringContainsString('بخش ۱ از ۴', $source);
        $this->assertStringContainsString("->prefix('/news/')", $source);
        $this->assertStringContainsString('->columns(1)', $source);
        $this->assertStringContainsString('Flex::make', $source);
        $this->assertStringContainsString("Block::make('form')", $source);
        $this->assertStringContainsString("CheckboxList::make('syndication_channel_ids')", $source);
        $this->assertStringContainsString('->grow()', $source);
        $this->assertStringNotContainsString('Grid::make', $source);
        $this->assertStringContainsString("Select::make('category_id')", $source);
        $this->assertMatchesRegularExpression(
            "/Select::make\('category_id'\)[\s\S]*?->native\(false\)/",
            $source
        );
    }

    public function test_edit_article_page_renders_redesigned_sections(): void
    {
        $admin = User::factory()->create([
            'is_super_admin' => true,
            'mobile' => '09123334445',
        ]);
        $site = Site::factory()->central()->create();
        $article = Article::factory()->create([
            'site_id' => $site->id,
            'title' => 'خبر آزمایشی چیدمان',
        ]);

        $this->actingAs($admin);

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('محتوای خبر')
            ->assertSee('سایت مقصد')
            ->assertSee('خبر ویژه')
            ->assertSee('تصویر شاخص')
            ->assertSee('ارسال به پیام‌رسان‌ها')
            ->assertSee('بلوک‌های سفارشی')
            ->assertSee('یادداشت دبیر');

        $this->assertSame(
            'pluto-article-form-page',
            (new EditArticle)->getExtraBodyAttributes()['class'] ?? null
        );
        $this->assertSame(
            'pluto-article-form-page',
            (new CreateArticle)->getExtraBodyAttributes()['class'] ?? null
        );
    }

    public function test_article_theme_css_includes_editorial_workspace_rules(): void
    {
        $css = (string) file_get_contents(public_path('css/pluto-dashboard.css'));

        $this->assertStringContainsString('.pluto-article-form-page', $css);
        $this->assertStringContainsString('.pluto-article-card', $css);
        $this->assertStringContainsString('.pluto-article-blocks-empty', $css);
        $this->assertStringContainsString('flex: 0 0 340px', $css);
        $this->assertStringContainsString('position: sticky', $css);
        $this->assertStringContainsString('writing-mode: horizontal-tb', $css);
        $this->assertStringContainsString('.fi-select-input-ctn > .fi-dropdown-panel', $css);
        $this->assertStringContainsString('pluto-article-body-editor .fi-fo-rich-editor-toolbar', $css);
        $this->assertStringContainsString('.pluto-article-card--publish .fi-toggle', $css);
        $this->assertStringContainsString('.pluto-article-card--messengers', $css);
        $this->assertStringContainsString('.pluto-pager__btn', $css);
        $this->assertStringNotContainsString('position: absolute !important', $css);
    }

    public function test_edit_article_renders_when_syndication_pivot_is_missing(): void
    {
        $admin = User::factory()->create([
            'is_super_admin' => true,
            'mobile' => '09123334446',
        ]);
        $site = Site::factory()->central()->create();
        $article = Article::factory()->create([
            'site_id' => $site->id,
            'title' => 'خبر بدون جدول پیام‌رسان',
        ]);

        Schema::dropIfExists('article_syndication_channels');

        $this->actingAs($admin);

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('محتوای خبر');
    }

    public function test_edit_article_does_not_decrypt_messenger_tokens(): void
    {
        $admin = User::factory()->create([
            'is_super_admin' => true,
            'mobile' => '09123334447',
        ]);
        $site = Site::factory()->central()->create();
        $article = Article::factory()->create([
            'site_id' => $site->id,
            'title' => 'خبر با توکن خراب',
        ]);

        DB::table('site_syndication_channels')->insert([
            'site_id' => $site->id,
            'platform' => SyndicationPlatform::Telegram->value,
            'is_enabled' => 1,
            'bot_token' => 'this-is-not-valid-laravel-ciphertext',
            'chat_id' => '-1001',
            'label' => 'کانال استان',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin);

        Livewire::test(EditArticle::class, ['record' => $article->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('ارسال به پیام‌رسان‌ها')
            ->assertSee('کانال استان');

        $this->expectException(\Illuminate\Contracts\Encryption\DecryptException::class);
        SiteSyndicationChannel::query()->withoutGlobalScopes()->first()?->bot_token;
    }
}
