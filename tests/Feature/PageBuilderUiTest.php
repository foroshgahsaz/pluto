<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Pages\Schemas\PageBlocks;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Models\Page;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PageBuilderUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_form_defines_graphical_builder_workspace(): void
    {
        $source = (string) file_get_contents(app_path('Filament/Resources/Pages/Schemas/PageForm.php'));
        $blocks = (string) file_get_contents(app_path('Filament/Resources/Pages/Schemas/PageBlocks.php'));

        $this->assertStringContainsString("Section::make('چینش گرافیکی صفحه')", $source);
        $this->assertStringContainsString("Section::make('صفحه اصلی این سایت')", $source);
        $this->assertStringContainsString('pluto-pb-layout', $source);
        $this->assertStringContainsString('صفحه اصلی را از همین‌جا بسازید', $source);
        $this->assertStringContainsString('blockPreviews()', $blocks);
        $this->assertStringContainsString('blockPickerColumns(3)', $blocks);
        $this->assertStringContainsString("'بالای صفحه'", $blocks);
        $this->assertStringContainsString("->preview('filament.page-builder.previews.hero_slider')", $blocks);
    }

    public function test_create_home_query_prefills_homepage_canvas(): void
    {
        $admin = User::factory()->create([
            'is_super_admin' => true,
            'mobile' => '09123334446',
        ]);
        $this->actingAs($admin);

        $this->assertSame(
            'pluto-page-builder-page',
            (new CreatePage)->getExtraBodyAttributes()['class'] ?? null
        );
        $this->assertSame(
            'pluto-page-builder-page',
            (new EditPage)->getExtraBodyAttributes()['class'] ?? null
        );

        Livewire::withQueryParams(['home' => 1])
            ->test(CreatePage::class)
            ->assertSuccessful()
            ->assertSee('ساخت صفحه اصلی')
            ->assertSee('چینش گرافیکی صفحه')
            ->assertSee('این صفحه، صفحهٔ اصلی سایت است')
            ->assertSee('نوار خبر فوری')
            ->assertSee('اسلایدر ویژه')
            ->assertSet('data.is_home', true)
            ->assertSet('data.slug', 'home')
            ->assertSet('data.status', PageStatus::Published->value);
    }

    public function test_pages_list_points_to_homepage_builder(): void
    {
        $admin = User::factory()->create([
            'is_super_admin' => true,
            'mobile' => '09123334447',
        ]);
        $this->actingAs($admin);

        Livewire::test(ListPages::class)
            ->assertSuccessful()
            ->assertSee('ساخت صفحه اصلی')
            ->assertSee('صفحه داخلی جدید')
            ->assertSee('صفحه اصلی را از اینجا بسازید');
    }

    public function test_edit_page_renders_canvas_and_home_switch(): void
    {
        $admin = User::factory()->create([
            'is_super_admin' => true,
            'mobile' => '09123334448',
        ]);
        $site = Site::factory()->central()->create();
        $page = Page::factory()->create([
            'site_id' => $site->id,
            'title' => 'خانه آزمایشی',
            'status' => PageStatus::Published,
            'is_home' => true,
            'blocks' => PageBlocks::starterHomeBlocks(),
        ]);

        $this->actingAs($admin);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertSuccessful()
            ->assertSee('چینش گرافیکی صفحه')
            ->assertSee('این صفحه، صفحهٔ اصلی سایت است')
            ->assertSee('نوار خبر فوری');
    }

    public function test_builder_theme_css_includes_canvas_rules(): void
    {
        $css = (string) file_get_contents(public_path('css/pluto-dashboard.css'));

        $this->assertStringContainsString('.pluto-page-builder-page', $css);
        $this->assertStringContainsString('.pluto-pb-preview__hero', $css);
        $this->assertStringContainsString('.pluto-pb-guide__steps', $css);
        $this->assertStringContainsString('.pluto-pb-card--home', $css);
    }

    public function test_preview_views_exist_for_every_block(): void
    {
        foreach (['breaking', 'hero_slider', 'news_grid', 'notices', 'services', 'media', 'links_grid', 'rich_text', 'form'] as $block) {
            $this->assertFileExists(resource_path("views/filament/page-builder/previews/{$block}.blade.php"));
        }

        $this->assertTrue(class_exists(PageForm::class));
    }
}
