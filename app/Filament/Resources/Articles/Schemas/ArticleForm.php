<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Enums\ArticleFormat;
use App\Enums\SyndicationPlatform;
use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\Media;
use App\Models\SiteSyndicationChannel;
use App\Models\User;
use App\Support\Tenancy\SiteScope;
use App\Support\Tenancy\AuthorizedSiteOptions;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use App\Forms\Components\JalaliDateTimePicker;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        // columns(1) blocks EditRecord defaultForm() from forcing columns(2).
        // Flex gives a real WordPress-style main + sticky sidebar row.
        return $schema
            ->columns(1)
            ->components([
                Flex::make([
                    Group::make([
                        static::contentSection(),
                        static::multimediaSection(),
                        static::customBlocksSection(),
                        static::editorNoteSection(),
                    ])
                        ->grow()
                        ->extraAttributes(['class' => 'pluto-article-main']),

                    Group::make([
                        static::classificationSection(),
                        static::publishSeoSection(),
                        static::featuredImageSection(),
                        static::messengerSection(),
                        static::rejectionSection(),
                    ])
                        ->extraAttributes(['class' => 'pluto-article-aside']),
                ])
                    ->from('lg')
                    ->verticalAlignment(VerticalAlignment::Start)
                    ->extraAttributes(['class' => 'pluto-article-layout']),
            ]);
    }

    private static function contentSection(): Section
    {
        return Section::make('محتوای خبر')
            ->description('اطلاعات اصلی و متن کامل مطلب')
            ->icon(Heroicon::OutlinedQueueList)
            ->iconColor('info')
            ->headerActions([
                Action::make('sectionStep')
                    ->label('بخش ۱ از ۴')
                    ->color('info')
                    ->size(Size::ExtraSmall)
                    ->disabled()
                    ->extraAttributes(['class' => 'pluto-article-step-badge']),
            ])
            ->schema([
                Select::make('site_id')
                    ->label('سایت مقصد')
                    ->placeholder('انتخاب سایت برای انتشار')
                    ->options(fn () => AuthorizedSiteOptions::pluck())
                    ->required()
                    ->live()
                    ->searchable()
                    ->disabledOn('edit')
                    ->dehydrated(),

                TextInput::make('title')
                    ->label('عنوان خبر')
                    ->placeholder('عنوان دقیق و جذاب خبر را وارد کنید')
                    ->helperText('عنوان باید روشن، دقیق و متناسب با محتوای خبر باشد.')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set, $get): void {
                        if (! $get('slug')) {
                            $set('slug', Str::slug((string) $state) ?: 'news-title');
                        }
                    }),

                TextInput::make('slug')
                    ->label('اسلاگ')
                    ->prefix('/news/')
                    ->placeholder('news-title')
                    ->required()
                    ->maxLength(255)
                    ->extraInputAttributes(['dir' => 'ltr', 'class' => 'pluto-article-slug']),

                Select::make('format')
                    ->label('نوع خبر')
                    ->options(collect(ArticleFormat::cases())->mapWithKeys(
                        fn (ArticleFormat $f) => [$f->value => $f->label()]
                    ))
                    ->default(ArticleFormat::Text->value)
                    ->required()
                    ->live()
                    ->native(false),

                Textarea::make('summary')
                    ->label('خلاصه خبر')
                    ->placeholder('چکیده‌ای کوتاه از مهم‌ترین نکات خبر بنویسید...')
                    ->rows(4),

                RichEditor::make('body')
                    ->label('متن خبر')
                    ->placeholder('متن کامل خبر را اینجا بنویسید...')
                    ->helperText('برای نمایش فرم در متن، بنویسید: [form:اسلاگ-فرم] — اسلاگ را از فرم‌ساز کپی کنید.')
                    ->columnSpanFull()
                    ->fileAttachmentsDisk('public')
                    ->fileAttachmentsDirectory('editor-uploads')
                    ->fileAttachmentsVisibility('public')
                    ->toolbarButtons([
                        'attachFiles',
                        'blockquote',
                        'bold',
                        'bulletList',
                        'codeBlock',
                        'h1',
                        'h2',
                        'h3',
                        'h4',
                        'highlight',
                        'italic',
                        'lead',
                        'link',
                        'orderedList',
                        'redo',
                        'small',
                        'strike',
                        'textColor',
                        'underline',
                        'undo',
                        'alignStart',
                        'alignCenter',
                        'alignEnd',
                        'alignJustify',
                    ])
                    ->extraAttributes(['class' => 'pluto-article-body-editor']),
            ])
            ->columns(['default' => 1, 'lg' => 1])
            ->extraAttributes(['class' => 'pluto-article-card pluto-article-card--content']);
    }

    private static function multimediaSection(): Section
    {
        return Section::make('محتوای چندرسانه‌ای')
            ->description('گالری تصویر و ویدیو بر اساس نوع خبر')
            ->icon(Heroicon::OutlinedFilm)
            ->iconColor('info')
            ->schema([
                Select::make('gallery_media_ids')
                    ->label('تصاویر گالری')
                    ->multiple()
                    ->searchable()
                    ->options(fn (callable $get): array => static::mediaOptions($get('site_id'), 'image'))
                    ->helperText('حداکثر ۳۰ تصویر از کتابخانه رسانه')
                    ->dehydrated(false)
                    ->visible(fn (callable $get): bool => in_array($get('format'), [
                        ArticleFormat::Photo->value,
                        ArticleFormat::Mixed->value,
                    ], true)),

                TextInput::make('photographer')
                    ->label('عکاس')
                    ->maxLength(120)
                    ->visible(fn (callable $get): bool => in_array($get('format'), [
                        ArticleFormat::Photo->value,
                        ArticleFormat::Mixed->value,
                    ], true)),

                Textarea::make('gallery_caption')
                    ->label('شرح گالری')
                    ->rows(2)
                    ->visible(fn (callable $get): bool => in_array($get('format'), [
                        ArticleFormat::Photo->value,
                        ArticleFormat::Mixed->value,
                    ], true)),

                Select::make('video_media_id')
                    ->label('فایل ویدیو')
                    ->searchable()
                    ->options(fn (callable $get): array => static::mediaOptions($get('site_id'), 'video'))
                    ->nullable()
                    ->visible(fn (callable $get): bool => in_array($get('format'), [
                        ArticleFormat::Video->value,
                        ArticleFormat::Mixed->value,
                    ], true)),

                TextInput::make('video_embed_url')
                    ->label('لینک جاسازی ویدیو (آپارات / یوتیوب)')
                    ->url()
                    ->placeholder('https://www.aparat.com/v/...')
                    ->helperText('در صورت نبود فایل آپلودشده، از این لینک استفاده می‌شود.')
                    ->visible(fn (callable $get): bool => in_array($get('format'), [
                        ArticleFormat::Video->value,
                        ArticleFormat::Mixed->value,
                    ], true)),

                TextInput::make('video_duration_seconds')
                    ->label('مدت ویدیو (ثانیه)')
                    ->numeric()
                    ->minValue(0)
                    ->visible(fn (callable $get): bool => in_array($get('format'), [
                        ArticleFormat::Video->value,
                        ArticleFormat::Mixed->value,
                    ], true)),

                Toggle::make('show_combined_media_badge')
                    ->label('نمایش «+ عکس و فیلم» در عنوان عمومی')
                    ->inline(false)
                    ->visible(fn (callable $get): bool => $get('format') === ArticleFormat::Mixed->value),
            ])
            ->columns(['default' => 1, 'lg' => 1])
            ->extraAttributes(['class' => 'pluto-article-card pluto-article-card--multimedia']);
    }

    /**
     * @return array<int, string>
     */
    private static function mediaOptions(mixed $siteId, ?string $kind = null): array
    {
        if (! $siteId) {
            return [];
        }

        $query = Media::query()
            ->withoutGlobalScopes()
            ->where('site_id', (int) $siteId)
            ->orderByDesc('id')
            ->limit(250);

        if ($kind === 'image') {
            $query->where('mime_type', 'like', 'image/%');
        } elseif ($kind === 'video') {
            $query->where('mime_type', 'like', 'video/%');
        }

        return $query
            ->get(['id', 'original_name'])
            ->mapWithKeys(fn (Media $media) => [$media->id => $media->original_name])
            ->all();
    }

    private static function customBlocksSection(): Section
    {
        return Section::make('بلوک‌های سفارشی')
            ->description('افزودن اجزای تکمیلی به ساختار خبر')
            ->icon(Heroicon::OutlinedSquares2x2)
            ->iconColor('info')
            ->schema([
                Builder::make('content_blocks')
                    ->hiddenLabel()
                    ->addActionLabel('افزودن بلوک')
                    ->blockNumbers(false)
                    ->blocks([
                        Block::make('text')
                            ->label('متن')
                            ->icon(Heroicon::OutlinedBars3BottomRight)
                            ->schema([
                                RichEditor::make('body')
                                    ->label('متن بلوک')
                                    ->toolbarButtons([
                                        'bold',
                                        'italic',
                                        'bulletList',
                                        'orderedList',
                                        'link',
                                    ]),
                            ]),
                        Block::make('quote')
                            ->label('نقل‌قول')
                            ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                            ->schema([
                                Textarea::make('quote')
                                    ->label('متن نقل‌قول')
                                    ->rows(3),
                                TextInput::make('citation')
                                    ->label('منبع'),
                            ]),
                        Block::make('embed')
                            ->label('رسانه / لینک')
                            ->icon(Heroicon::OutlinedLink)
                            ->schema([
                                TextInput::make('url')
                                    ->label('آدرس')
                                    ->url()
                                    ->required(),
                                TextInput::make('caption')
                                    ->label('عنوان نمایشی'),
                            ]),
                        Block::make('form')
                            ->label('فرم')
                            ->icon(Heroicon::OutlinedClipboardDocumentList)
                            ->schema([
                                Select::make('form_id')
                                    ->label('فرم فعال سایت')
                                    ->options(function ($livewire): array {
                                        $siteId = null;
                                        if (method_exists($livewire, 'getRecord') && $livewire->getRecord()) {
                                            $siteId = $livewire->getRecord()->site_id;
                                        }
                                        $siteId ??= data_get($livewire, 'data.site_id');
                                        if (! $siteId) {
                                            return [];
                                        }

                                        return \App\Models\Form::query()
                                            ->withoutGlobalScopes()
                                            ->where('site_id', $siteId)
                                            ->where('is_active', true)
                                            ->orderBy('title')
                                            ->pluck('title', 'id')
                                            ->all();
                                    })
                                    ->searchable()
                                    ->required()
                                    ->helperText('فرم داخل خبر نمایش داده می‌شود و پاسخ‌ها در فرم‌ساز ثبت می‌شوند.'),
                            ]),
                    ])
                    ->collapsed()
                    ->columnSpanFull(),

                Placeholder::make('content_blocks_hint')
                    ->hiddenLabel()
                    ->content(new HtmlString(
                        '<div class="pluto-article-blocks-empty">'.
                        '<strong>ساختار محتوای منعطف</strong>'.
                        '<p>با افزودن بلوک می‌توانید نقل‌قول، لینک یا بخش‌های تکمیلی را کنار متن اصلی خبر بچینید.</p>'.
                        '</div>'
                    ))
                    ->visible(fn (callable $get): bool => blank($get('content_blocks'))),
            ])
            ->extraAttributes(['class' => 'pluto-article-card pluto-article-card--blocks']);
    }

    private static function editorNoteSection(): Section
    {
        return Section::make('یادداشت دبیر')
            ->description('یادداشت داخلی برای تیم تحریریه')
            ->icon(Heroicon::OutlinedSparkles)
            ->iconColor('info')
            ->schema([
                Textarea::make('editor_note')
                    ->hiddenLabel()
                    ->placeholder('یادداشت یا توضیحات داخلی دبیر را وارد کنید...')
                    ->rows(4)
                    ->helperText('در صف خبر داشبورد نمایش داده می‌شود'),
            ])
            ->extraAttributes(['class' => 'pluto-article-card pluto-article-card--note']);
    }

    private static function classificationSection(): Section
    {
        return Section::make('طبقه‌بندی')
            ->description('دسته و عوامل محتوایی')
            ->icon(Heroicon::OutlinedSwatch)
            ->iconColor('info')
            ->schema([
                Select::make('category_id')
                    ->label('دسته‌بندی')
                    ->placeholder('انتخاب دسته‌بندی')
                    ->options(function (callable $get) {
                        $siteId = $get('site_id');

                        return Category::query()
                            ->withoutGlobalScopes()
                            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
                            ->orderBy('name')
                            ->pluck('name', 'id');
                    })
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('author_id')
                    ->label('نویسنده')
                    ->placeholder('انتخاب نویسنده')
                    ->options(function (callable $get) {
                        $siteId = $get('site_id');

                        return Author::query()
                            ->withoutGlobalScopes()
                            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
                            ->where('is_active', true)
                            ->orderBy('display_name')
                            ->pluck('display_name', 'id');
                    })
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('editor_id')
                    ->label('مدیر محتوا')
                    ->placeholder('انتخاب مدیر محتوا')
                    ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('tags')
                    ->label('برچسب‌ها')
                    ->multiple()
                    ->relationship(
                        name: 'tags',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn ($query, callable $get) => $query
                            ->withoutGlobalScopes()
                            ->when($get('site_id'), fn ($q, $siteId) => $q->where('site_id', $siteId))
                    )
                    ->preload()
                    ->searchable()
                    ->native(false)
                    ->placeholder('افزودن برچسب'),

                TagsInput::make('keyword_list')
                    ->label('کلمات کلیدی')
                    ->placeholder('کلیدواژه را وارد کنید')
                    ->helperText('برای جداسازی، از Enter استفاده کنید.')
                    ->dehydrated(false),
            ])
            ->columns(['default' => 1, 'lg' => 1])
            ->extraAttributes(['class' => 'pluto-article-card pluto-article-card--taxonomy']);
    }

    private static function publishSeoSection(): Section
    {
        return Section::make('انتشار و سئو')
            ->description('تنظیمات نمایش و موتورهای جست‌وجو')
            ->icon(Heroicon::OutlinedFlag)
            ->iconColor('info')
            ->schema([
                Toggle::make('is_featured')
                    ->label('خبر ویژه')
                    ->helperText('نمایش در جایگاه ویژه صفحه اول')
                    ->inline(false),

                Toggle::make('is_selected')
                    ->label('خبر منتخب')
                    ->helperText('نمایش در فهرست منتخب سردبیر')
                    ->inline(false),

                JalaliDateTimePicker::make('scheduled_for')
                    ->label('زمان‌بندی انتشار'),

                TextInput::make('meta_title')
                    ->label('عنوان سئو')
                    ->placeholder('عنوان مناسب برای موتور جستجو')
                    ->maxLength(255),

                Textarea::make('meta_description')
                    ->label('توضیح سئو')
                    ->placeholder('توضیح کوتاه برای نتایج جستجو...')
                    ->rows(3),

                Placeholder::make('short_link_preview')
                    ->label('لینک کوتاه')
                    ->content(function (?Article $record): HtmlString {
                        if (! $record instanceof Article || blank($record->short_code)) {
                            return new HtmlString('<span class="text-gray-500 text-sm">پس از ذخیره، لینک کوتاه ساخته می‌شود.</span>');
                        }
                        $url = e($record->shortLinkUrl() ?? '—');

                        return new HtmlString(
                            '<code dir="ltr" class="text-xs bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded block">'.$url.'</code>'
                        );
                    })
                    ->visibleOn('edit'),
            ])
            ->columns(['default' => 1, 'lg' => 1])
            ->extraAttributes(['class' => 'pluto-article-card pluto-article-card--publish']);
    }

    private static function featuredImageSection(): Section
    {
        return Section::make('تصویر شاخص')
            ->description('از کتابخانه رسانه انتخاب کنید یا فایل جدید بارگذاری کنید')
            ->icon(Heroicon::OutlinedPhoto)
            ->iconColor('info')
            ->schema([
                Select::make('featured_media_id')
                    ->label('انتخاب از کتابخانه رسانه')
                    ->placeholder('جستجوی نام فایل تصویر...')
                    ->searchable()
                    ->native(false)
                    ->getSearchResultsUsing(function (string $search, callable $get): array {
                        $siteId = $get('site_id');
                        if (! $siteId) {
                            return [];
                        }

                        return Media::query()
                            ->withoutGlobalScopes([SiteScope::class])
                            ->where('site_id', $siteId)
                            ->where('mime_type', 'like', 'image/%')
                            ->where('visibility', 'public')
                            ->when($search !== '', fn ($q) => $q->where('original_name', 'like', '%'.$search.'%'))
                            ->orderByDesc('created_at')
                            ->limit(40)
                            ->pluck('original_name', 'id')
                            ->all();
                    })
                    ->getOptionLabelUsing(fn ($value): ?string => Media::query()
                        ->withoutGlobalScopes([SiteScope::class])
                        ->whereKey($value)
                        ->value('original_name'))
                    ->nullable()
                    ->live(),
                Placeholder::make('featured_media_preview')
                    ->label('پیش‌نمایش')
                    ->visible(fn (callable $get): bool => filled($get('featured_media_id')))
                    ->content(function (callable $get): HtmlString {
                        $media = Media::query()
                            ->withoutGlobalScopes([SiteScope::class])
                            ->find($get('featured_media_id'));
                        if (! $media?->publicUrl()) {
                            return new HtmlString('<span class="text-sm text-gray-500">پیش‌نمایش در دسترس نیست</span>');
                        }

                        return new HtmlString(
                            '<img src="'.e($media->publicUrl()).'" alt="'.e($media->alt_text ?: $media->original_name).'" style="max-width:100%;border-radius:12px;border:1px solid #dceaf6;" />'
                        );
                    }),
                FileUpload::make('featured_image')
                    ->label('یا بارگذاری فایل جدید')
                    ->image()
                    ->directory('articles/featured')
                    ->disk('public')
                    ->visibility('public')
                    ->imageEditor()
                    ->dehydrated(false)
                    ->extraAttributes(['class' => 'pluto-article-featured-upload']),
            ])
            ->extraAttributes(['class' => 'pluto-article-card pluto-article-card--media']);
    }

    private static function messengerSection(): Section
    {
        return Section::make('ارسال به پیام‌رسان‌ها')
            ->description('پس از تأیید و انتشار، خبر فقط به کانال‌های انتخاب‌شده می‌رود')
            ->icon(Heroicon::OutlinedMegaphone)
            ->iconColor('info')
            ->schema([
                CheckboxList::make('syndication_channel_ids')
                    ->label('انتخاب پیام‌رسان')
                    ->helperText('فقط پیام‌رسان‌های فعال همین استان نمایش داده می‌شوند. تعریف کانال با مدیر کل سامانه است.')
                    ->options(fn (callable $get): array => static::enabledMessengerOptions($get('site_id')))
                    ->visible(fn (callable $get): bool => count(static::enabledMessengerOptions($get('site_id'))) > 0)
                    ->dehydrated(false)
                    ->bulkToggleable(),

                Placeholder::make('syndication_empty')
                    ->hiddenLabel()
                    ->content(new HtmlString(
                        '<p class="text-sm text-gray-500">برای این سایت هنوز پیام‌رسان فعالی تعریف نشده. مدیر کل سامانه باید در «مدیریت سایت‌ها ← ویرایش سایت ← انتشار در پیام‌رسان‌ها» کانال را اضافه کند.</p>'
                    ))
                    ->visible(fn (callable $get): bool => filled($get('site_id')) && count(static::enabledMessengerOptions($get('site_id'))) === 0)
                    ->dehydrated(false),
            ])
            ->extraAttributes(['class' => 'pluto-article-card pluto-article-card--messengers']);
    }

    private static function rejectionSection(): Section
    {
        return Section::make('وضعیت رد')
            ->description('دلیل ثبت‌شده هنگام رد خبر')
            ->icon(Heroicon::OutlinedExclamationTriangle)
            ->iconColor('danger')
            ->schema([
                Textarea::make('rejection_reason')
                    ->label('دلیل رد')
                    ->disabled()
                    ->rows(3),
            ])
            ->visible(fn ($get) => filled($get('rejection_reason')))
            ->extraAttributes(['class' => 'pluto-article-card pluto-article-card--reject']);
    }

    /**
     * @return array<int, string>
     */
    private static function enabledMessengerOptions(mixed $siteId): array
    {
        if (! $siteId) {
            return [];
        }

        return SiteSyndicationChannel::query()
            ->withoutGlobalScopes()
            ->where('site_id', (int) $siteId)
            ->where('is_enabled', true)
            ->orderBy('id')
            ->get(['id', 'platform', 'label'])
            ->mapWithKeys(function (SiteSyndicationChannel $channel): array {
                $label = $channel->platform instanceof SyndicationPlatform
                    ? $channel->platform->label()
                    : (string) $channel->platform;
                if (filled($channel->label)) {
                    $label .= ' — '.$channel->label;
                }

                return [$channel->id => $label];
            })
            ->all();
    }
}
