<?php

namespace Tests\Feature;

use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Tags\Pages\ListTags;
use App\Models\Media;
use App\Models\Site;
use App\Models\User;
use App\Services\Access\AssignSiteRole;
use App\Services\Media\MediaUploadService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class RegionalAccessAndMediaUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_regional_admin_can_open_tags_index(): void
    {
        $site = Site::factory()->regional()->create(['slug' => 'tehran-tags']);
        $actor = User::factory()->create(['is_super_admin' => true]);
        $regional = User::factory()->create([
            'mobile' => '09125550101',
            'name' => 'مدیر منطقه تست',
        ]);

        app(AssignSiteRole::class)->handle($actor, $regional, $site->id, 'regional_admin');

        $this->actingAs($regional->fresh());

        Livewire::test(ListTags::class)
            ->assertSuccessful();
    }

    public function test_create_media_reads_dehydrated_upload_from_livewire_data(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $site = Site::factory()->central()->create();
        $admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin);

        $path = 'tmp-uploads/demo-upload.jpg';
        Storage::disk('local')->put($path, 'fake-image-bytes');

        $service = Mockery::mock(MediaUploadService::class);
        $service->shouldReceive('store')
            ->once()
            ->withArgs(function (UploadedFile $file, array $meta, $user) use ($site, $admin) {
                return $file->getClientOriginalName() === 'demo-upload.jpg'
                    && (int) $meta['site_id'] === $site->id
                    && $user->is($admin);
            })
            ->andReturn(Media::factory()->create([
                'site_id' => $site->id,
                'path' => 'media/demo.jpg',
            ]));
        $this->app->instance(MediaUploadService::class, $service);

        Livewire::test(CreateMedia::class)
            ->fillForm([
                'site_id' => $site->id,
                'visibility' => 'public',
                'category' => 'image',
                'alt_text' => 'demo',
            ])
            ->set('data.upload', [$path])
            ->call('create')
            ->assertHasNoFormErrors();
    }
}
