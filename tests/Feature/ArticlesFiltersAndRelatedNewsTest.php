<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Filament\Resources\Sites\Pages\EditSite;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Livewire\Admin\RelatedArticlesPanel;
use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ArticlesFiltersAndRelatedNewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    #[Test]
    public function articles_table_includes_last_edit_and_author_filter(): void
    {
        $source = (string) file_get_contents(app_path('Filament/Resources/Articles/Tables/ArticlesTable.php'));

        $this->assertStringContainsString("->label('آخرین ویرایش')", $source);
        $this->assertStringContainsString("SelectFilter::make('author_id')", $source);
        $this->assertStringContainsString('PersianDate::format', $source);
    }

    #[Test]
    public function user_edit_related_articles_panel_filters_by_search_and_status(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $reporter = User::factory()->create(['name' => 'خبرنگار پنل']);
        $this->actingAs($admin);

        $site = Site::factory()->central()->create();
        $category = Category::factory()->create(['site_id' => $site->id]);
        $author = Author::factory()->create(['site_id' => $site->id, 'user_id' => $reporter->id]);

        Article::factory()->create([
            'site_id' => $site->id,
            'category_id' => $category->id,
            'author_id' => $author->id,
            'created_by' => $reporter->id,
            'title' => 'خبر منتشرشده تست',
            'status' => ArticleStatus::Published,
        ]);
        Article::factory()->create([
            'site_id' => $site->id,
            'category_id' => $category->id,
            'author_id' => $author->id,
            'created_by' => $reporter->id,
            'title' => 'پیش‌نویس داخلی',
            'status' => ArticleStatus::Draft,
        ]);

        Livewire::test(EditUser::class, ['record' => $reporter->getKey()])
            ->assertSuccessful()
            ->assertSee('اخبار مرتبط با این کاربر');

        Livewire::test(RelatedArticlesPanel::class, [
            'userId' => $reporter->id,
            'heading' => 'اخبار مرتبط با این کاربر',
        ])
            ->assertSee('خبر منتشرشده تست')
            ->assertSee('پیش‌نویس داخلی')
            ->set('search', 'منتشرشده')
            ->assertSee('خبر منتشرشده تست')
            ->assertDontSee('پیش‌نویس داخلی')
            ->call('setStatus', 'draft')
            ->set('search', '')
            ->assertSee('پیش‌نویس داخلی')
            ->assertDontSee('خبر منتشرشده تست');
    }

    #[Test]
    public function site_edit_shows_site_news_with_author_filter(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin);

        $site = Site::factory()->regional()->create(['name' => 'سایت اصفهان تست']);
        $category = Category::factory()->create(['site_id' => $site->id]);
        $authorA = Author::factory()->create(['site_id' => $site->id, 'display_name' => 'نویسنده الف']);
        $authorB = Author::factory()->create(['site_id' => $site->id, 'display_name' => 'نویسنده ب']);

        Article::factory()->create([
            'site_id' => $site->id,
            'category_id' => $category->id,
            'author_id' => $authorA->id,
            'title' => 'خبر نویسنده الف',
            'status' => ArticleStatus::Approved,
        ]);
        Article::factory()->create([
            'site_id' => $site->id,
            'category_id' => $category->id,
            'author_id' => $authorB->id,
            'title' => 'خبر نویسنده ب',
            'status' => ArticleStatus::Draft,
        ]);

        Livewire::test(EditSite::class, ['record' => $site->getKey()])
            ->assertSuccessful()
            ->assertSee('اخبار این زیرسایت');

        Livewire::test(RelatedArticlesPanel::class, [
            'siteId' => $site->id,
            'heading' => 'اخبار این زیرسایت',
        ])
            ->assertSee('خبر نویسنده الف')
            ->assertSee('خبر نویسنده ب')
            ->set('authorId', $authorA->id)
            ->assertSee('خبر نویسنده الف')
            ->assertDontSee('خبر نویسنده ب');
    }
}
