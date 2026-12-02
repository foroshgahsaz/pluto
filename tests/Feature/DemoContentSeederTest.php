<?php

namespace Tests\Feature;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Media;
use App\Models\Page;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoContentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_content_seeder_builds_full_qa_dataset(): void
    {
        $this->seed(DemoContentSeeder::class);

        $this->assertGreaterThanOrEqual(6, Site::query()->count());
        $this->assertTrue(Site::query()->where('slug', 'tehran')->exists());
        $this->assertTrue(Site::query()->where('slug', 'central')->exists());

        $this->assertTrue(User::query()->where('mobile', '09121111111')->where('is_platform_admin', true)->exists());
        $this->assertTrue(User::query()->where('mobile', '09122000101')->exists());
        $this->assertTrue(User::query()->where('mobile', '09129999991')->where('is_active', false)->exists());
        $this->assertTrue(User::query()->where('mobile', '09129999992')->where('is_blocked', true)->exists());

        $password = (string) config('pluto.seed.demo_password');
        $editor = User::query()->where('email', 'editor.tehran@pluto.test')->firstOrFail();
        $this->assertTrue(Hash::check($password, $editor->password));

        setPermissionsTeamId((int) Site::query()->where('slug', 'tehran')->value('id'));
        $this->assertTrue($editor->fresh()->hasRole('editor_in_chief'));

        foreach (ArticleStatus::cases() as $status) {
            $this->assertTrue(
                Article::query()->where('status', $status)->exists(),
                'Missing articles with status '.$status->value,
            );
        }

        $this->assertGreaterThan(80, Article::query()->count());
        $this->assertGreaterThan(20, Article::query()->where('status', ArticleStatus::Published)->count());
        $this->assertTrue(Page::query()->where('slug', 'about')->exists());
        $this->assertTrue(Form::query()->where('slug', 'contact-us')->exists());
        $this->assertGreaterThan(10, FormSubmission::query()->count());
        $this->assertGreaterThan(10, Media::query()->count());
    }

    public function test_demo_content_seeder_is_idempotent(): void
    {
        $this->seed(DemoContentSeeder::class);
        $users = User::query()->count();
        $articles = Article::query()->count();
        $sites = Site::query()->count();

        $this->seed(DemoContentSeeder::class);

        $this->assertSame($users, User::query()->count());
        $this->assertSame($articles, Article::query()->count());
        $this->assertSame($sites, Site::query()->count());
    }
}
