<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\PageStatus;
use App\Forms\Components\JalaliDateTimePicker;
use App\Support\Tenancy\AuthorizedSiteOptions;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Flex::make([
                    Group::make([
                        static::guideSection(),
                        static::canvasSection(),
                        static::bodySection(),
                    ])
                        ->grow()
                        ->extraAttributes(['class' => 'pluto-pb-main']),

                    Group::make([
                        static::homeSection(),
                        static::identitySection(),
                        static::publishSection(),
                    ])
                        ->extraAttributes(['class' => 'pluto-pb-aside']),
                ])
                    ->from('lg')
                    ->verticalAlignment(VerticalAlignment::Start)
                    ->extraAttributes(['class' => 'pluto-pb-layout']),
            ]);
    }

    private static function guideSection(): Section
    {
        return Section::make()
            ->schema([
                Placeholder::make('builder_guide')
                    ->hiddenLabel()
                    ->content(new HtmlString(
                        '<div class="pluto-pb-guide">'.
                        '<div class="pluto-pb-guide__hero"><strong>صفحه اصلی را از همین‌جا بسازید</strong><p>ظاهر سایت ← پیج‌بیلدر صفحات ← <b>ساخت صفحه اصلی</b>. برای هر زیرسایت هم همین مسیر است؛ فقط سایت را در ستون چپ عوض کنید.</p></div>'.
                        '<ol class="pluto-pb-guide__steps">'.
                        '<li><span>۱</span><b>سوئیچ صفحه اصلی</b><small>در ستون چپ روشن باشد</small></li>'.
                        '<li><span>۲</span><b>بخش‌ها را بچینید</b><small>اسلایدر، اخبار، خدمات…</small></li>'.
                        '<li><span>۳</span><b>منتشر کنید</b><small>روی نشانی سایت دیده می‌شود</small></li>'.
                        '</ol>'.
                        '</div>'
                    )),
            ])
            ->extraAttributes(['class' => 'pluto-pb-card pluto-pb-card--guide']);
    }

    private static function canvasSection(): Section
    {
        return Section::make('چینش گرافیکی صفحه')
            ->description('هر کارت یک بخش از سایت است. پیش‌نمایش را ببینید، روی آن کلیک کنید تا تنظیمات (دسته اسلایدر، تعداد، پیوندها) باز شود.')
            ->icon(Heroicon::OutlinedSquares2x2)
            ->iconColor('info')
            ->schema([
                PageBlocks::builder(),
            ])
            ->extraAttributes(['class' => 'pluto-pb-card pluto-pb-card--canvas']);
    }

    private static function bodySection(): Section
    {
        return Section::make('متن پایه (اختیاری)')
            ->description('اگر بلوکی نچینید همین متن نمایش داده می‌شود. برای فرم: [form:اسلاگ-فرم]')
            ->icon(Heroicon::OutlinedBars3BottomRight)
            ->collapsed()
            ->schema([
                RichEditor::make('body')
                    ->hiddenLabel()
                    ->columnSpanFull()
                    ->fileAttachmentsDisk('public')
                    ->fileAttachmentsDirectory('editor-uploads')
                    ->fileAttachmentsVisibility('public')
                    ->toolbarButtons([
                        'attachFiles',
                        'blockquote',
                        'bold',
                        'bulletList',
                        'h2',
                        'h3',
                        'italic',
                        'link',
                        'orderedList',
                        'redo',
                        'undo',
                    ]),
            ])
            ->extraAttributes(['class' => 'pluto-pb-card']);
    }

    private static function homeSection(): Section
    {
        return Section::make('صفحه اصلی این سایت')
            ->description('با روشن کردن این سوئیچ، صفحه روی نشانی اصلی سایت (مثلاً / یا /tehran) نمایش داده می‌شود.')
            ->icon(Heroicon::OutlinedHome)
            ->iconColor('warning')
            ->schema([
                Toggle::make('is_home')
                    ->label('این صفحه، صفحهٔ اصلی سایت است')
                    ->helperText('فقط یک صفحهٔ منتشرشده در هر سایت می‌تواند صفحه اصلی باشد.')
                    ->default(false)
                    ->inline(false),
            ])
            ->extraAttributes(['class' => 'pluto-pb-card pluto-pb-card--home']);
    }

    private static function identitySection(): Section
    {
        return Section::make('شناسه صفحه')
            ->icon(Heroicon::OutlinedIdentification)
            ->iconColor('info')
            ->schema([
                Select::make('site_id')
                    ->label('سایت / زیرسایت')
                    ->options(fn () => AuthorizedSiteOptions::pluck())
                    ->required()
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->helperText('صفحه اصلی هر زیرسایت جداگانه از همین‌جا ساخته می‌شود.'),
                TextInput::make('title')
                    ->label('عنوان')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set, $get) {
                        if (! filled($get('slug'))) {
                            $set('slug', Str::slug($state) ?: 'page');
                        }
                    }),
                TextInput::make('slug')
                    ->label('اسلاگ')
                    ->required()
                    ->helperText('صفحه داخلی: /{سایت}/page/{اسلاگ}'),
            ])
            ->extraAttributes(['class' => 'pluto-pb-card']);
    }

    private static function publishSection(): Section
    {
        return Section::make('انتشار')
            ->icon(Heroicon::OutlinedGlobeAlt)
            ->schema([
                Select::make('status')
                    ->label('وضعیت')
                    ->options(collect(PageStatus::cases())->mapWithKeys(
                        fn (PageStatus $s) => [$s->value => $s->label()]
                    ))
                    ->required()
                    ->native(false)
                    ->default(PageStatus::Draft->value),
                JalaliDateTimePicker::make('published_at')->label('زمان انتشار')->nullable(),
            ])
            ->extraAttributes(['class' => 'pluto-pb-card']);
    }
}
