<?php

namespace Tests\Feature;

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
}
