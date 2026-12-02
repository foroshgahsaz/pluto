<?php

namespace Database\Seeders;

use App\Enums\ArticleStatus;
use App\Enums\FormFieldType;
use App\Enums\HomepageSectionType;
use App\Enums\MenuItemType;
use App\Enums\PageStatus;
use App\Enums\SiteType;
use App\Models\Article;
use App\Models\ArticleKeyword;
use App\Models\ArticleRevision;
use App\Models\Author;
use App\Models\Category;
use App\Models\Form;
use App\Models\FormField;
use App\Models\FormSubmission;
use App\Models\HomepageSection;
use App\Models\LoginEvent;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Site;
use App\Models\SiteDailyMetric;
use App\Models\Tag;
use App\Models\Theme;
use App\Models\User;
use App\Services\Settings\SiteSettingsManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;

/**
 * Full-system demo data for local / staging QA.
 *
 * Run after migrate:
 *   php artisan db:seed
 *   php artisan db:seed --class=DemoContentSeeder
 *
 * Or enable with SEED_DEMO_CONTENT=true so DatabaseSeeder calls this automatically.
 *
 * All demo accounts share password from config('pluto.seed.demo_password') (default DemoPass1234).
 */
class DemoContentSeeder extends Seeder
{
    private const DEMO_PASSWORD_DEFAULT = 'DemoPass1234';

    /** @var list<array{slug: string, name: string, theme: string}> */
    private array $regionalSites = [
        ['slug' => 'tehran', 'name' => 'سایت تهران', 'theme' => 'default'],
        ['slug' => 'isfahan', 'name' => 'سایت اصفهان', 'theme' => 'ink-daily'],
        ['slug' => 'fars', 'name' => 'سایت فارس', 'theme' => 'field-report'],
        ['slug' => 'khorasan', 'name' => 'سایت خراسان', 'theme' => 'default'],
        ['slug' => 'mazandaran', 'name' => 'سایت مازندران', 'theme' => 'ink-daily'],
    ];

    /** @var list<array{name: string, slug: string}> */
    private array $categoryBlueprints = [
        ['name' => 'سیاسی', 'slug' => 'politics'],
        ['name' => 'اقتصادی', 'slug' => 'economy'],
        ['name' => 'اجتماعی', 'slug' => 'society'],
        ['name' => 'فرهنگی', 'slug' => 'culture'],
        ['name' => 'ورزشی', 'slug' => 'sports'],
        ['name' => 'علم و فناوری', 'slug' => 'tech'],
    ];

    /** @var list<array{name: string, slug: string}> */
    private array $tagBlueprints = [
        ['name' => 'فوری', 'slug' => 'breaking'],
        ['name' => 'تحلیل', 'slug' => 'analysis'],
        ['name' => 'گزارش', 'slug' => 'report'],
        ['name' => 'مصاحبه', 'slug' => 'interview'],
        ['name' => 'ویژه', 'slug' => 'special'],
        ['name' => 'محلی', 'slug' => 'local'],
        ['name' => 'بین‌الملل', 'slug' => 'intl'],
        ['name' => 'انتخابات', 'slug' => 'election'],
    ];

    /** @var list<string> */
    private array $headlinePool = [
        'نشست شورای شهر درباره توسعه حمل‌ونقل عمومی برگزار شد',
        'افزایش صادرات محصولات کشاورزی در فصل جاری',
        'افتتاح پروژه آبرسانی به روستاهای حاشیه',
        'رقابت‌های لیگ برتر با حضور تماشاگران از سر گرفته شد',
        'نمایشگاه کتاب استانی با استقبال مخاطبان همراه شد',
        'برنامه ویژه کاهش آلودگی هوا اعلام شد',
        'کارشناسان از رشد گردشگری داخلی خبر دادند',
        'تسهیلات جدید برای کسب‌وکارهای نوپا رونمایی شد',
        'همایش سلامت روان ویژه جوانان برگزار می‌شود',
        'بازسازی بافت تاریخی با مشارکت مردم آغاز شد',
        'گزارش میدانی از وضعیت بازار محلی',
        'نشست خبری فرماندار درباره پروژه‌های عمرانی',
        'موفقیت تیم‌های دانش‌آموزی در المپیاد علمی',
        'طرح توسعه فضای سبز شهری تصویب شد',
        'گفت‌وگو با فعالان فرهنگی درباره رویدادهای پیش‌رو',
    ];

    public function run(): void
    {
        // Prevent DatabaseSeeder ↔ DemoContentSeeder recursion when SEED_DEMO_CONTENT=true.
        app()->instance('pluto.seeding_demo', true);

        if (! Site::query()->where('slug', config('pluto.seed.central_site_slug'))->exists()) {
            $this->call(DatabaseSeeder::class);
        } else {
            $this->call(RolesAndPermissionsSeeder::class);
        }

        $password = (string) (config('pluto.seed.demo_password') ?: self::DEMO_PASSWORD_DEFAULT);
        $themes = Theme::query()->pluck('id', 'key');
        $central = Site::query()->where('slug', config('pluto.seed.central_site_slug'))->firstOrFail();
        $settings = app(SiteSettingsManager::class);

        $platformAdmin = $this->upsertUser([
            'mobile' => '09121111111',
            'name' => 'مدیر پلتفرم',
            'email' => 'platform@pluto.test',
            'password' => $password,
            'is_platform_admin' => true,
        ]);
        $platformAdmin->sites()->syncWithoutDetaching([
            $central->id => ['is_primary' => true],
        ]);

        $sites = collect([$central]);

        foreach ($this->regionalSites as $index => $blueprint) {
            $themeId = $themes[$blueprint['theme']] ?? $themes['default'] ?? null;

            $site = Site::query()->updateOrCreate(
                ['slug' => $blueprint['slug']],
                [
                    'parent_id' => $central->id,
                    'type' => SiteType::Regional,
                    'name' => $blueprint['name'],
                    'locale' => 'fa',
                    'timezone' => 'Asia/Tehran',
                    'is_active' => true,
                    'theme_id' => $themeId,
                    'domain' => $blueprint['slug'].'.pluto.test',
                ],
            );

            $this->seedSiteShell($site, $settings);
            $sites->push($site);

            $staff = $this->seedSiteStaff($site, $index + 1, $password);
            $this->seedSiteEditorialContent($site, $staff);
        }

        // Central also gets rich content + dedicated newsroom staff.
        $centralStaff = $this->seedSiteStaff($central, 0, $password, mobileBase: 9123000000);
        $this->seedSiteShell($central, $settings);
        $this->seedSiteEditorialContent($central, $centralStaff, denser: true);

        // Edge-case accounts for QA.
        $this->upsertUser([
            'mobile' => '09129999991',
            'name' => 'کاربر غیرفعال',
            'email' => 'inactive@pluto.test',
            'password' => $password,
            'is_active' => false,
        ]);
        $this->upsertUser([
            'mobile' => '09129999992',
            'name' => 'کاربر مسدود',
            'email' => 'blocked@pluto.test',
            'password' => $password,
            'is_blocked' => true,
        ]);

        $this->seedLoginEvents($platformAdmin, $sites->first());

        $this->printCredentials($password, $sites);
    }

    /**
     * @param  array{mobile: string, name: string, email: string, password: string, is_platform_admin?: bool, is_active?: bool, is_blocked?: bool}  $data
     */
    private function upsertUser(array $data): User
    {
        return User::query()->updateOrCreate(
            ['mobile' => $data['mobile']],
            [
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_super_admin' => false,
                'is_platform_admin' => $data['is_platform_admin'] ?? false,
                'is_active' => $data['is_active'] ?? true,
                'is_blocked' => $data['is_blocked'] ?? false,
                'mobile_verified_at' => now(),
                'email_verified_at' => now(),
            ],
        );
    }

    private function assignSiteRole(User $user, Site $site, string $role, bool $primary = false): void
    {
        $user->sites()->syncWithoutDetaching([
            $site->id => ['is_primary' => $primary],
        ]);

        $previous = getPermissionsTeamId();
        setPermissionsTeamId($site->id);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->syncRoles([$role]);
        setPermissionsTeamId($previous);
    }

    /**
     * @return array{admin: User, editor: User, journalists: list<User>, copyEditor: User, authors: list<Author>}
     */
    private function seedSiteStaff(Site $site, int $siteIndex, string $password, int $mobileBase = 9122000000): array
    {
        // Unique 11-digit mobiles: 09 + 9 digits derived from site index.
        $digits = static fn (int $offset): string => '0'.(string) ($mobileBase + ($siteIndex * 100) + $offset);

        $admin = $this->upsertUser([
            'mobile' => $digits(1),
            'name' => 'مدیر منطقه '.$site->name,
            'email' => 'admin.'.$site->slug.'@pluto.test',
            'password' => $password,
        ]);
        $this->assignSiteRole($admin, $site, 'regional_admin', primary: true);

        $editor = $this->upsertUser([
            'mobile' => $digits(2),
            'name' => 'سردبیر '.$site->name,
            'email' => 'editor.'.$site->slug.'@pluto.test',
            'password' => $password,
        ]);
        $this->assignSiteRole($editor, $site, 'editor_in_chief', primary: true);

        $journalists = [];
        foreach ([3, 4, 5] as $i => $offset) {
            $journalist = $this->upsertUser([
                'mobile' => $digits($offset),
                'name' => 'خبرنگار '.($i + 1).' '.$site->name,
                'email' => 'journalist'.($i + 1).'.'.$site->slug.'@pluto.test',
                'password' => $password,
            ]);
            $this->assignSiteRole($journalist, $site, 'journalist', primary: $i === 0);
            $journalists[] = $journalist;
        }

        $copyEditor = $this->upsertUser([
            'mobile' => $digits(6),
            'name' => 'ویراستار '.$site->name,
            'email' => 'copy.'.$site->slug.'@pluto.test',
            'password' => $password,
        ]);
        $this->assignSiteRole($copyEditor, $site, 'copy_editor', primary: true);

        $authors = [];
        foreach ($journalists as $journalist) {
            $authors[] = Author::query()->updateOrCreate(
                [
                    'site_id' => $site->id,
                    'user_id' => $journalist->id,
                ],
                [
                    'display_name' => $journalist->name,
                    'bio' => 'نویسنده دمو برای '.$site->name,
                    'is_active' => true,
                ],
            );
        }

        Author::query()->updateOrCreate(
            [
                'site_id' => $site->id,
                'display_name' => 'خبرنگار مهمان '.$site->name,
            ],
            [
                'user_id' => null,
                'bio' => 'نویسنده مهمان بدون حساب کاربری',
                'is_active' => true,
            ],
        );

        return [
            'admin' => $admin,
            'editor' => $editor,
            'journalists' => $journalists,
            'copyEditor' => $copyEditor,
            'authors' => $authors,
        ];
    }

    private function seedSiteShell(Site $site, SiteSettingsManager $settings): void
    {
        $settings->syncGroup($site, 'branding', [
            'title' => ['value' => $site->name],
            'tagline' => ['value' => 'پوشش خبری '.$site->name],
        ]);
        $settings->syncGroup($site, 'colors', [
            'primary' => ['value' => '#0f766e'],
            'secondary' => ['value' => '#134e4a'],
            'accent' => ['value' => '#f59e0b'],
        ]);
        $settings->syncGroup($site, 'seo', [
            'meta_title' => ['value' => $site->name.' | پلوتون'],
            'meta_description' => ['value' => 'محتوای دمو برای تست سامانه'],
        ]);
        $settings->syncGroup($site, 'social', [
            'telegram' => ['value' => 'https://t.me/pluto_'.$site->slug],
            'instagram' => ['value' => 'https://instagram.com/pluto_'.$site->slug],
        ]);

        $primary = Menu::query()->firstOrCreate(
            ['site_id' => $site->id, 'location' => 'primary'],
            ['name' => 'منوی اصلی'],
        );
        Menu::query()->firstOrCreate(
            ['site_id' => $site->id, 'location' => 'secondary'],
            ['name' => 'منوی فرعی'],
        );
        Menu::query()->firstOrCreate(
            ['site_id' => $site->id, 'location' => 'footer'],
            ['name' => 'منوی پاورقی'],
        );

        HomepageSection::query()->firstOrCreate(
            ['site_id' => $site->id, 'key' => 'latest'],
            [
                'title' => 'آخرین اخبار',
                'type' => HomepageSectionType::Latest,
                'config_json' => ['limit' => 12],
                'sort_order' => 1,
                'is_active' => true,
            ],
        );
        HomepageSection::query()->firstOrCreate(
            ['site_id' => $site->id, 'key' => 'featured'],
            [
                'title' => 'اخبار ویژه',
                'type' => HomepageSectionType::Featured,
                'config_json' => ['limit' => 6],
                'sort_order' => 2,
                'is_active' => true,
            ],
        );
        HomepageSection::query()->firstOrCreate(
            ['site_id' => $site->id, 'key' => 'selected'],
            [
                'title' => 'منتخب سردبیر',
                'type' => HomepageSectionType::Selected,
                'config_json' => ['limit' => 5],
                'sort_order' => 3,
                'is_active' => true,
            ],
        );

        // Placeholder menu home link (categories added after they exist).
        MenuItem::query()->firstOrCreate(
            [
                'menu_id' => $primary->id,
                'site_id' => $site->id,
                'title' => 'صفحه اصلی',
                'type' => MenuItemType::Url,
            ],
            [
                'url' => '/',
                'sort_order' => 0,
                'is_active' => true,
            ],
        );

        for ($day = 13; $day >= 0; $day--) {
            $metricDate = now()->subDays($day)->toDateString();

            $metric = SiteDailyMetric::query()
                ->where('site_id', $site->id)
                ->whereDate('metric_date', $metricDate)
                ->first();

            if ($metric) {
                $metric->forceFill([
                    'page_views' => random_int(80, 2400) + ($day * 17),
                ])->save();

                continue;
            }

            SiteDailyMetric::query()->create([
                'site_id' => $site->id,
                'metric_date' => $metricDate,
                'page_views' => random_int(80, 2400) + ($day * 17),
            ]);
        }
    }

    /**
     * @param  array{admin: User, editor: User, journalists: list<User>, copyEditor: User, authors: list<Author>}  $staff
     */
    private function seedSiteEditorialContent(Site $site, array $staff, bool $denser = false): void
    {
        $categories = [];
        foreach ($this->categoryBlueprints as $i => $blueprint) {
            $categories[] = Category::query()->updateOrCreate(
                [
                    'site_id' => $site->id,
                    'slug' => $blueprint['slug'],
                ],
                [
                    'name' => $blueprint['name'],
                    'description' => 'دسته '.$blueprint['name'].' در '.$site->name,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ],
            );
        }

        // One nested category for hierarchy tests.
        Category::query()->updateOrCreate(
            [
                'site_id' => $site->id,
                'slug' => 'local-news',
            ],
            [
                'parent_id' => $categories[2]->id,
                'name' => 'اخبار محلی',
                'description' => 'زیرمجموعه اجتماعی',
                'sort_order' => 1,
                'is_active' => true,
            ],
        );

        $tags = [];
        foreach ($this->tagBlueprints as $tag) {
            $tags[] = Tag::query()->updateOrCreate(
                [
                    'site_id' => $site->id,
                    'slug' => $tag['slug'],
                ],
                ['name' => $tag['name']],
            );
        }

        $photoFolder = MediaFolder::query()->updateOrCreate(
            ['site_id' => $site->id, 'name' => 'تصاویر خبری', 'parent_id' => null],
            [],
        );
        $docFolder = MediaFolder::query()->updateOrCreate(
            ['site_id' => $site->id, 'name' => 'اسناد', 'parent_id' => null],
            [],
        );
        MediaFolder::query()->updateOrCreate(
            ['site_id' => $site->id, 'name' => 'آرشیو ۱۴۰۴', 'parent_id' => $photoFolder->id],
            [],
        );

        $uploader = $staff['journalists'][0];
        $featuredMedia = [];
        for ($m = 1; $m <= ($denser ? 8 : 5); $m++) {
            $path = 'media/demo/'.$site->slug.'/image-'.$m.'.jpg';
            Storage::disk('public')->put($path, 'demo-image-'.$site->slug.'-'.$m);

            $featuredMedia[] = Media::query()->updateOrCreate(
                [
                    'site_id' => $site->id,
                    'path' => $path,
                ],
                [
                    'folder_id' => $photoFolder->id,
                    'uploaded_by' => $uploader->id,
                    'disk' => 'public',
                    'original_name' => 'image-'.$m.'.jpg',
                    'mime_type' => 'image/jpeg',
                    'extension' => 'jpg',
                    'size' => 2048 + ($m * 128),
                    'visibility' => 'public',
                    'category' => 'image',
                    'alt_text' => 'تصویر دمو '.$m.' '.$site->name,
                ],
            );
        }

        $privatePath = 'media/demo/'.$site->slug.'/secret.pdf';
        Storage::disk('local')->put($privatePath, 'demo-private-pdf');
        Media::query()->updateOrCreate(
            [
                'site_id' => $site->id,
                'path' => $privatePath,
            ],
            [
                'folder_id' => $docFolder->id,
                'uploaded_by' => $staff['admin']->id,
                'disk' => 'local',
                'original_name' => 'secret.pdf',
                'mime_type' => 'application/pdf',
                'extension' => 'pdf',
                'size' => 4096,
                'visibility' => 'private',
                'category' => 'document',
                'alt_text' => null,
            ],
        );

        $about = Page::query()->updateOrCreate(
            ['site_id' => $site->id, 'slug' => 'about'],
            [
                'title' => 'درباره ما',
                'body' => '<p>صفحه معرفی '.$site->name.' برای تست فرانت و پنل.</p>',
                'status' => PageStatus::Published,
                'published_at' => now()->subDays(10),
            ],
        );
        Page::query()->updateOrCreate(
            ['site_id' => $site->id, 'slug' => 'contact'],
            [
                'title' => 'تماس با ما',
                'body' => '<p>راه‌های ارتباطی با تحریریه '.$site->name.'.</p>',
                'status' => PageStatus::Published,
                'published_at' => now()->subDays(8),
            ],
        );
        Page::query()->updateOrCreate(
            ['site_id' => $site->id, 'slug' => 'draft-page'],
            [
                'title' => 'صفحه پیش‌نویس',
                'body' => '<p>هنوز منتشر نشده.</p>',
                'status' => PageStatus::Draft,
                'published_at' => null,
            ],
        );

        $primaryMenu = Menu::query()
            ->where('site_id', $site->id)
            ->where('location', 'primary')
            ->first();

        if ($primaryMenu) {
            MenuItem::query()->updateOrCreate(
                [
                    'menu_id' => $primaryMenu->id,
                    'site_id' => $site->id,
                    'title' => 'درباره ما',
                    'type' => MenuItemType::Page,
                ],
                [
                    'reference_id' => $about->id,
                    'sort_order' => 20,
                    'is_active' => true,
                ],
            );

            foreach (array_slice($categories, 0, 4) as $i => $category) {
                MenuItem::query()->updateOrCreate(
                    [
                        'menu_id' => $primaryMenu->id,
                        'site_id' => $site->id,
                        'title' => $category->name,
                        'type' => MenuItemType::Category,
                    ],
                    [
                        'reference_id' => $category->id,
                        'sort_order' => 10 + $i,
                        'is_active' => true,
                    ],
                );
            }
        }

        HomepageSection::query()->updateOrCreate(
            ['site_id' => $site->id, 'key' => 'category-politics'],
            [
                'title' => 'سیاسی',
                'type' => HomepageSectionType::Category,
                'config_json' => [
                    'limit' => 6,
                    'category_id' => $categories[0]->id,
                ],
                'sort_order' => 4,
                'is_active' => true,
            ],
        );

        $contactForm = Form::query()->updateOrCreate(
            ['site_id' => $site->id, 'slug' => 'contact-us'],
            [
                'title' => 'فرم تماس',
                'description' => 'پیام خود را برای تحریریه بفرستید.',
                'success_message' => 'پیام شما ثبت شد.',
                'is_active' => true,
                'is_multi_step' => false,
            ],
        );

        $this->seedFormFields($contactForm, $site);
        $this->seedFormSubmissions($contactForm, $site, $denser ? 12 : 6);

        $tipForm = Form::query()->updateOrCreate(
            ['site_id' => $site->id, 'slug' => 'news-tip'],
            [
                'title' => 'ارسال خبر مردمی',
                'description' => 'اگر خبری دارید با ما در میان بگذارید.',
                'success_message' => 'خبر شما دریافت شد و بررسی می‌شود.',
                'is_active' => true,
                'is_multi_step' => true,
            ],
        );
        $this->seedTipFormFields($tipForm, $site);
        $this->seedFormSubmissions($tipForm, $site, $denser ? 8 : 4);

        $this->seedArticles(
            site: $site,
            staff: $staff,
            categories: $categories,
            tags: $tags,
            media: $featuredMedia,
            denser: $denser,
        );
    }

    private function seedFormFields(Form $form, Site $site): void
    {
        $fields = [
            [
                'name' => 'full_name',
                'label' => 'نام و نام خانوادگی',
                'type' => FormFieldType::Text,
                'is_required' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'mobile',
                'label' => 'شماره موبایل',
                'type' => FormFieldType::Text,
                'is_required' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'subject',
                'label' => 'موضوع',
                'type' => FormFieldType::Select,
                'is_required' => true,
                'options_json' => [
                    ['label' => 'پیشنهاد', 'value' => 'suggestion'],
                    ['label' => 'انتقاد', 'value' => 'complaint'],
                    ['label' => 'سایر', 'value' => 'other'],
                ],
                'sort_order' => 3,
            ],
            [
                'name' => 'message',
                'label' => 'پیام',
                'type' => FormFieldType::Textarea,
                'is_required' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($fields as $field) {
            FormField::query()->updateOrCreate(
                [
                    'form_id' => $form->id,
                    'site_id' => $site->id,
                    'name' => $field['name'],
                ],
                [
                    'step' => 1,
                    'type' => $field['type'],
                    'label' => $field['label'],
                    'help_text' => null,
                    'placeholder' => $field['label'],
                    'is_required' => $field['is_required'],
                    'validation_rules_json' => $field['type']->defaultRules($field['is_required']),
                    'options_json' => $field['options_json'] ?? null,
                    'visibility_rules_json' => null,
                    'sort_order' => $field['sort_order'],
                ],
            );
        }
    }

    private function seedTipFormFields(Form $form, Site $site): void
    {
        $fields = [
            [
                'step' => 1,
                'name' => 'tipster_name',
                'label' => 'نام شما',
                'type' => FormFieldType::Text,
                'is_required' => false,
                'sort_order' => 1,
            ],
            [
                'step' => 1,
                'name' => 'tip_title',
                'label' => 'عنوان خبر',
                'type' => FormFieldType::Text,
                'is_required' => true,
                'sort_order' => 2,
            ],
            [
                'step' => 2,
                'name' => 'tip_body',
                'label' => 'شرح خبر',
                'type' => FormFieldType::Textarea,
                'is_required' => true,
                'sort_order' => 1,
            ],
            [
                'step' => 2,
                'name' => 'tip_date',
                'label' => 'تاریخ رویداد',
                'type' => FormFieldType::Date,
                'is_required' => false,
                'sort_order' => 2,
            ],
            [
                'step' => 2,
                'name' => 'topics',
                'label' => 'موضوعات مرتبط',
                'type' => FormFieldType::MultiSelect,
                'is_required' => false,
                'options_json' => [
                    ['label' => 'شهری', 'value' => 'city'],
                    ['label' => 'اقتصادی', 'value' => 'economy'],
                    ['label' => 'اجتماعی', 'value' => 'society'],
                ],
                'sort_order' => 3,
            ],
        ];

        foreach ($fields as $field) {
            FormField::query()->updateOrCreate(
                [
                    'form_id' => $form->id,
                    'site_id' => $site->id,
                    'name' => $field['name'],
                ],
                [
                    'step' => $field['step'],
                    'type' => $field['type'],
                    'label' => $field['label'],
                    'help_text' => null,
                    'placeholder' => $field['label'],
                    'is_required' => $field['is_required'],
                    'validation_rules_json' => $field['type']->defaultRules($field['is_required']),
                    'options_json' => $field['options_json'] ?? null,
                    'visibility_rules_json' => null,
                    'sort_order' => $field['sort_order'],
                ],
            );
        }
    }

    private function seedFormSubmissions(Form $form, Site $site, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            FormSubmission::query()->updateOrCreate(
                [
                    'form_id' => $form->id,
                    'site_id' => $site->id,
                    'ip' => '127.0.0.'.$i,
                    'created_at' => now()->subHours($i * 3),
                ],
                [
                    'user_id' => null,
                    'payload_json' => [
                        'full_name' => 'ارسال‌کننده دمو '.$i,
                        'mobile' => '0912'.str_pad((string) (1000000 + $i), 7, '0', STR_PAD_LEFT),
                        'subject' => $i % 2 === 0 ? 'suggestion' : 'complaint',
                        'message' => 'متن پیام آزمایشی شماره '.$i.' برای '.$site->name,
                        'tip_title' => 'خبر مردمی '.$i,
                        'tip_body' => 'شرح آزمایشی خبر مردمی '.$i,
                    ],
                    'user_agent' => 'DemoContentSeeder',
                ],
            );
        }
    }

    /**
     * @param  array{admin: User, editor: User, journalists: list<User>, copyEditor: User, authors: list<Author>}  $staff
     * @param  list<Category>  $categories
     * @param  list<Tag>  $tags
     * @param  list<Media>  $media
     */
    private function seedArticles(
        Site $site,
        array $staff,
        array $categories,
        array $tags,
        array $media,
        bool $denser = false,
    ): void {
        $plan = [
            ArticleStatus::Published->value => $denser ? 14 : 10,
            ArticleStatus::Draft->value => $denser ? 4 : 3,
            ArticleStatus::InReview->value => $denser ? 4 : 3,
            ArticleStatus::Rejected->value => 2,
            ArticleStatus::Approved->value => 2,
            ArticleStatus::Scheduled->value => 3,
            ArticleStatus::Archived->value => 2,
        ];

        $seq = 0;
        foreach ($plan as $statusValue => $count) {
            $status = ArticleStatus::from($statusValue);

            for ($i = 1; $i <= $count; $i++) {
                $seq++;
                $headline = $this->headlinePool[($seq - 1) % count($this->headlinePool)];
                $title = $headline.' ('.$site->name.' #'.$seq.')';
                $slug = 'demo-'.$site->slug.'-'.$status->value.'-'.$i;
                $journalist = $staff['journalists'][($seq - 1) % count($staff['journalists'])];
                $author = $staff['authors'][($seq - 1) % count($staff['authors'])];
                $category = $categories[($seq - 1) % count($categories)];
                $image = $media[($seq - 1) % count($media)] ?? null;

                $attrs = [
                    'site_id' => $site->id,
                    'category_id' => $category->id,
                    'author_id' => $author->id,
                    'editor_id' => $staff['editor']->id,
                    'created_by' => $journalist->id,
                    'updated_by' => $staff['copyEditor']->id,
                    'featured_media_id' => $image?->id,
                    'title' => $title,
                    'summary' => 'خلاصه دمو برای «'.$title.'»',
                    'body' => $this->articleBody($title, $site->name),
                    'status' => $status,
                    'is_featured' => $status === ArticleStatus::Published && $i <= 3,
                    'is_selected' => $status === ArticleStatus::Published && $i % 2 === 0,
                    'meta_title' => $title,
                    'meta_description' => 'توضیح سئو دمو برای '.$title,
                    'rejection_reason' => $status === ArticleStatus::Rejected
                        ? 'نیاز به تکمیل منابع و بازنویسی لید'
                        : null,
                    'editor_note' => $status === ArticleStatus::InReview
                        ? 'لطفاً نقل‌قول‌ها را بررسی کنید.'
                        : null,
                    'revision_count' => $status === ArticleStatus::Draft ? 0 : random_int(1, 4),
                    'view_count' => $status === ArticleStatus::Published ? random_int(50, 5000) : 0,
                    'published_by' => null,
                    'published_at' => null,
                    'scheduled_for' => null,
                ];

                if ($status === ArticleStatus::Published) {
                    $attrs['published_at'] = now()->subDays($i)->subHours($i);
                    $attrs['published_by'] = $staff['editor']->id;
                }

                if ($status === ArticleStatus::Scheduled) {
                    $attrs['scheduled_for'] = now()->addDays($i)->setTime(9, 0);
                }

                if ($status === ArticleStatus::Archived) {
                    $attrs['published_at'] = now()->subMonths(2)->subDays($i);
                    $attrs['published_by'] = $staff['editor']->id;
                }

                $article = Article::query()->updateOrCreate(
                    [
                        'site_id' => $site->id,
                        'slug' => $slug,
                    ],
                    $attrs,
                );

                $article->tags()->sync(
                    collect($tags)->random(min(3, count($tags)))->pluck('id')->all()
                );

                ArticleKeyword::query()->updateOrCreate(
                    [
                        'article_id' => $article->id,
                        'site_id' => $site->id,
                        'keyword' => $category->name,
                    ],
                    [],
                );
                ArticleKeyword::query()->updateOrCreate(
                    [
                        'article_id' => $article->id,
                        'site_id' => $site->id,
                        'keyword' => $site->name,
                    ],
                    [],
                );

                if ($article->revision_count > 0) {
                    ArticleRevision::query()->updateOrCreate(
                        [
                            'article_id' => $article->id,
                            'site_id' => $site->id,
                            'version' => 1,
                        ],
                        [
                            'user_id' => $journalist->id,
                            'snapshot_json' => [
                                'title' => $article->title,
                                'summary' => $article->summary,
                                'body' => $article->body,
                                'status' => $article->status->value,
                            ],
                            'note' => 'نسخه اولیه دمو',
                            'created_at' => now()->subDays(2),
                        ],
                    );
                }
            }
        }
    }

    private function articleBody(string $title, string $siteName): string
    {
        return implode("\n\n", [
            '<p><strong>'.$title.'</strong></p>',
            '<p>این متن نمونه برای تست چرخه خبر در '.$siteName.' است. شامل پاراگراف‌های متعدد برای بررسی نمایش فرانت و ویرایشگر پنل می‌شود.</p>',
            '<p>تحریریه پس از دریافت گزارش میدانی، محتوا را در وضعیت‌های مختلف گردش کار قرار داده تا سناریوهای تأیید، رد، زمان‌بندی و انتشار قابل آزمایش باشند.</p>',
            '<p>عبارات کلیدی، برچسب‌ها و تصویر شاخص نیز برای این خبر دمو تنظیم شده‌اند.</p>',
        ]);
    }

    private function seedLoginEvents(User $user, Site $site): void
    {
        if (LoginEvent::query()->where('user_agent', 'DemoContentSeeder')->exists()) {
            return;
        }

        foreach (['login_success', 'login_success', 'login_failed'] as $i => $event) {
            LoginEvent::query()->create([
                'user_id' => $event === 'login_failed' ? null : $user->id,
                'mobile' => $user->mobile,
                'email' => $user->email,
                'event' => $event,
                'method' => 'password',
                'ip' => '10.0.0.'.($i + 1),
                'user_agent' => 'DemoContentSeeder',
                'meta' => [
                    'site_id' => $site->id,
                    'demo' => true,
                ],
                'created_at' => now()->subHours($i + 1),
            ]);
        }
    }

    /**
     * @param  Collection<int, Site>  $sites
     */
    private function printCredentials(string $password, $sites): void
    {
        if (! $this->command) {
            return;
        }

        $this->command->newLine();
        $this->command->info('=== DemoContentSeeder credentials ===');
        $this->command->line('Password for all demo users: '.$password);
        $this->command->line('Super admin: '.config('pluto.seed.super_admin_mobile').' / '.config('pluto.seed.super_admin_email'));
        $this->command->line('Platform admin: 09121111111 / platform@pluto.test');
        $this->command->line('Per-site staff mobiles (…01 admin, …02 editor-in-chief, …03-05 journalists, …06 copy-editor):');

        foreach ($sites as $site) {
            $admins = $site->users()
                ->orderBy('users.id')
                ->get(['users.mobile', 'users.name', 'users.email']);

            $this->command->line('  ['.$site->slug.'] '.$site->name);
            foreach ($admins->take(6) as $u) {
                $this->command->line('    - '.$u->mobile.' | '.$u->email.' | '.$u->name);
            }
        }

        $this->command->line('Inactive: 09129999991 | Blocked: 09129999992');
        $this->command->info(
            'Sites: '.$sites->count()
            .' | Articles: '.Article::query()->count()
            .' | Users: '.User::query()->count()
            .' | Forms: '.Form::query()->count()
        );
        $this->command->newLine();
    }
}
