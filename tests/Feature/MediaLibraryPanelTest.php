<?php

namespace Tests\Feature;

use App\Filament\Resources\Media\Pages\ListMedia;
use App\Livewire\Admin\MediaLibraryPanel;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaLibraryPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    #[Test]
    public function media_library_filters_by_search_type_and_folder(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin);

        $site = Site::factory()->central()->create(['name' => 'سایت مرکزی رسانه']);
        $folder = MediaFolder::factory()->create(['site_id' => $site->id, 'name' => 'اسناد']);
        Media::factory()->create([
            'site_id' => $site->id,
            'folder_id' => $folder->id,
            'original_name' => 'cover-image.jpg',
            'mime_type' => 'image/jpeg',
            'category' => 'image',
            'visibility' => 'public',
            'disk' => 'public',
        ]);
        Media::factory()->create([
            'site_id' => $site->id,
            'folder_id' => null,
            'original_name' => 'report.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'category' => 'document',
            'visibility' => 'public',
            'disk' => 'public',
        ]);

        $listSource = (string) file_get_contents(app_path('Filament/Resources/Media/Pages/ListMedia.php'));
        $this->assertStringContainsString('MediaLibraryPanel::class', $listSource);
        $this->assertStringNotContainsString("Section::make('نمای جدولی')", $listSource);
        $this->assertStringNotContainsString('EmbeddedTable', $listSource);
        $this->assertStringNotContainsString('فهرست کامل با فیلترهای پیشرفته', $listSource);

        Livewire::test(MediaLibraryPanel::class)
            ->assertSee('کتابخانه رسانه')
            ->assertSee('cover-image.jpg')
            ->assertSee('report.pdf')
            ->assertSee('اسناد')
            ->set('search', 'cover')
            ->assertSee('cover-image.jpg')
            ->assertDontSee('report.pdf')
            ->set('search', '')
            ->call('setType', 'document')
            ->assertSee('report.pdf')
            ->assertDontSee('cover-image.jpg')
            ->call('setType', 'all')
            ->call('setFolder', $folder->id)
            ->assertSee('cover-image.jpg')
            ->assertDontSee('report.pdf');
    }

    #[Test]
    public function media_library_uses_compact_persian_pager_without_huge_icons(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin);

        $site = Site::factory()->central()->create();
        Media::factory()->count(25)->create([
            'site_id' => $site->id,
            'visibility' => 'public',
            'disk' => 'public',
        ]);

        $panelSource = (string) file_get_contents(resource_path('views/livewire/admin/media-library-panel.blade.php'));
        $this->assertStringContainsString("links('livewire.admin.pluto-pagination')", $panelSource);
        $pagerSource = (string) file_get_contents(resource_path('views/livewire/admin/pluto-pagination.blade.php'));
        $this->assertStringNotContainsString('<svg', $pagerSource);

        Livewire::test(MediaLibraryPanel::class)
            ->assertSee('بعدی')
            ->assertSee('قبلی')
            ->assertSee('نمایش')
            ->assertDontSee('Previous')
            ->assertDontSee('Showing');
    }

    #[Test]
    public function media_library_cards_have_eye_icon_that_opens_the_file(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin);

        $site = Site::factory()->central()->create();
        $media = Media::factory()->create([
            'site_id' => $site->id,
            'original_name' => 'hero-preview.jpg',
            'mime_type' => 'image/jpeg',
            'visibility' => 'public',
            'disk' => 'public',
            'path' => 'media/demo/hero-preview.jpg',
        ]);

        $html = Livewire::test(MediaLibraryPanel::class)
            ->assertSee('hero-preview.jpg')
            ->assertSee('مشاهده فایل')
            ->html();

        $this->assertStringContainsString('pluto-media-card__view', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
        $this->assertStringContainsString($media->publicUrl(), $html);
        $this->assertStringContainsString('.pluto-media-card__view', (string) file_get_contents(public_path('css/pluto-dashboard.css')));
    }

    #[Test]
    public function media_index_page_does_not_render_tabular_view(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(ListMedia::class)
            ->assertSuccessful()
            ->assertSee('کتابخانه رسانه')
            ->assertDontSee('نمای جدولی');
    }
}
