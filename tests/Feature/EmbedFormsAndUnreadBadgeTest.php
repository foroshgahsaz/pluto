<?php

namespace Tests\Feature;

use App\Enums\FormFieldType;
use App\Filament\Resources\Forms\FormResource;
use App\Models\Article;
use App\Models\Form;
use App\Models\FormField;
use App\Models\FormSubmission;
use App\Models\Site;
use App\Models\User;
use App\Services\Forms\SubmitFormService;
use App\Services\Forms\UnreadFormSubmissionCounter;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmbedFormsAndUnreadBadgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_article_body_shortcode_renders_active_site_form(): void
    {
        $site = Site::factory()->regional()->create(['slug' => 'tehran', 'is_active' => true]);
        $form = Form::factory()->create([
            'site_id' => $site->id,
            'slug' => 'contact-us',
            'title' => 'فرم تماس خبر',
            'is_active' => true,
        ]);
        FormField::factory()->create([
            'form_id' => $form->id,
            'site_id' => $site->id,
            'name' => 'full_name',
            'label' => 'نام کامل',
            'type' => FormFieldType::Text,
        ]);
        $article = Article::factory()->published()->create([
            'site_id' => $site->id,
            'slug' => 'with-form',
            'body' => '<p>متن خبر</p><p>[form:contact-us]</p>',
        ]);

        $this->get('/tehran/news/'.$article->slug)
            ->assertOk()
            ->assertSee('متن خبر', false)
            ->assertSee('فرم تماس خبر', false)
            ->assertSee('نام کامل', false)
            ->assertSee('name="_return"', false);
    }

    public function test_inactive_or_foreign_form_shortcode_is_not_rendered(): void
    {
        $tehran = Site::factory()->regional()->create(['slug' => 'tehran', 'is_active' => true]);
        $fars = Site::factory()->regional()->create(['slug' => 'fars', 'is_active' => true]);
        Form::factory()->create([
            'site_id' => $tehran->id,
            'slug' => 'hidden',
            'title' => 'فرم مخفی',
            'is_active' => false,
        ]);
        Form::factory()->create([
            'site_id' => $fars->id,
            'slug' => 'fars-contact',
            'title' => 'فرم فارس',
            'is_active' => true,
        ]);
        $article = Article::factory()->published()->create([
            'site_id' => $tehran->id,
            'slug' => 'no-leak',
            'body' => '<p>[form:hidden]</p><p>[form:fars-contact]</p>',
        ]);

        $this->get('/tehran/news/'.$article->slug)
            ->assertOk()
            ->assertDontSee('فرم مخفی', false)
            ->assertDontSee('فرم فارس', false);
    }

    public function test_embedded_form_submit_returns_to_article_and_notifies_admin(): void
    {
        $site = Site::factory()->regional()->create(['slug' => 'tehran', 'is_active' => true]);
        $admin = User::factory()->create([
            'is_super_admin' => true,
            'is_active' => true,
        ]);
        $form = Form::factory()->create([
            'site_id' => $site->id,
            'slug' => 'contact-us',
            'success_message' => 'پیام شما ثبت شد',
            'is_active' => true,
        ]);
        FormField::factory()->create([
            'form_id' => $form->id,
            'site_id' => $site->id,
            'name' => 'full_name',
            'label' => 'نام',
            'type' => FormFieldType::Text,
            'is_required' => true,
        ]);
        $article = Article::factory()->published()->create([
            'site_id' => $site->id,
            'slug' => 'with-form',
            'body' => '<p>[form:contact-us]</p>',
        ]);

        $this->from('/tehran/news/'.$article->slug)
            ->post('/tehran/forms/contact-us', [
                'full_name' => 'سارا محمدی',
                '_return' => '/tehran/news/'.$article->slug,
            ])
            ->assertRedirect('/tehran/news/'.$article->slug);

        $this->assertDatabaseHas('form_submissions', [
            'form_id' => $form->id,
            'site_id' => $site->id,
        ]);
        $this->assertNull(FormSubmission::query()->first()?->seen_at);
        $this->assertSame(1, $admin->fresh()->unreadNotifications()->count());
        $this->actingAs($admin);
        $this->assertSame('1', FormResource::getNavigationBadge());
        $this->assertSame('danger', FormResource::getNavigationBadgeColor());

        $this->get('/tehran/news/'.$article->slug)
            ->assertOk()
            ->assertSee('پیام شما ثبت شد', false);
    }

    public function test_opening_form_edit_clears_unseen_badge(): void
    {
        $site = Site::factory()->regional()->create(['slug' => 'tehran']);
        $admin = User::factory()->create(['is_super_admin' => true]);
        $form = Form::factory()->create(['site_id' => $site->id]);
        FormSubmission::factory()->create([
            'form_id' => $form->id,
            'site_id' => $site->id,
            'seen_at' => null,
        ]);

        $this->actingAs($admin);
        $this->assertSame(1, app(UnreadFormSubmissionCounter::class)->forUser($admin));

        app(UnreadFormSubmissionCounter::class)->markFormSeen($form->id);

        $this->assertSame(0, app(UnreadFormSubmissionCounter::class)->forUser($admin->fresh()));
        $this->assertNotNull($form->submissions()->first()?->seen_at);
    }

    public function test_submit_service_creates_unseen_submission(): void
    {
        $form = Form::factory()->create();
        FormField::factory()->create([
            'form_id' => $form->id,
            'site_id' => $form->site_id,
            'name' => 'full_name',
            'type' => FormFieldType::Text,
            'is_required' => true,
        ]);

        $submission = app(SubmitFormService::class)->handle($form, [
            'full_name' => 'علی',
        ]);

        $this->assertNull($submission->seen_at);
    }

    public function test_article_form_includes_form_block(): void
    {
        $source = (string) file_get_contents(app_path('Filament/Resources/Articles/Schemas/ArticleForm.php'));
        $this->assertStringContainsString("Block::make('form')", $source);
        $this->assertStringContainsString('[form:اسلاگ-فرم]', $source);
    }
}
