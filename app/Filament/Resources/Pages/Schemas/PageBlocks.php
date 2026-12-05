<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Models\Category;
use App\Models\Form;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;

class PageBlocks
{
    public static function builder(): Builder
    {
        return Builder::make('blocks')
            ->label('چینش صفحه')
            ->addActionLabel('افزودن بلوک')
            ->blockNumbers(false)
            ->collapsible()
            ->collapsed()
            ->columnSpanFull()
            ->helperText('هر بلوک از اخبار و دسته‌های همان سایت پر می‌شود. اسلایدر را به یک دسته وصل کنید تا فقط همان دسته نمایش داده شود.')
            ->blocks([
                Block::make('breaking')
                    ->label('نوار خبر فوری')
                    ->icon(Heroicon::OutlinedBolt)
                    ->schema([
                        TextInput::make('label')->label('برچسب')->default('خبر فوری'),
                        ...self::sourceFields(),
                        TextInput::make('limit')->label('تعداد')->numeric()->default(8)->minValue(1)->maxValue(20),
                    ]),
                Block::make('hero_slider')
                    ->label('اسلایدر ویژه')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        ...self::sourceFields(),
                        TextInput::make('limit')->label('تعداد اسلاید')->numeric()->default(5)->minValue(1)->maxValue(8),
                        Select::make('side_source')
                            ->label('منبع کارت‌های کناری')
                            ->options(self::sourceOptions())
                            ->default('selected')
                            ->live(),
                        Select::make('side_category_id')
                            ->label('دسته کارت‌های کناری')
                            ->options(fn ($livewire) => self::categoriesFor($livewire))
                            ->searchable()
                            ->visible(fn (callable $get): bool => $get('side_source') === 'category'),
                        TextInput::make('side_limit')->label('تعداد کارت کناری')->numeric()->default(2)->minValue(1)->maxValue(4),
                    ]),
                Block::make('news_grid')
                    ->label('شبکه اخبار')
                    ->icon(Heroicon::OutlinedNewspaper)
                    ->schema([
                        TextInput::make('title')->label('عنوان')->default('آخرین اخبار'),
                        TextInput::make('subtitle')->label('توضیح کوتاه'),
                        ...self::moreFields(),
                        ...self::sourceFields(),
                        TextInput::make('limit')->label('تعداد')->numeric()->default(6)->minValue(1)->maxValue(24),
                        Toggle::make('show_category_tabs')->label('نمایش تب دسته‌ها (پیوند سرور، بدون فیلتر جاوااسکریپت)'),
                    ]),
                Block::make('notices')
                    ->label('اطلاعیه‌ها و باکس فراخوان')
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->schema([
                        TextInput::make('title')->label('عنوان اطلاعیه‌ها')->default('اطلاعیه‌ها و رویدادها'),
                        ...self::moreFields(),
                        ...self::sourceFields(),
                        TextInput::make('limit')->label('تعداد')->numeric()->default(3)->minValue(1)->maxValue(10),
                        TextInput::make('cta_title')->label('عنوان باکس کناری'),
                        Textarea::make('cta_body')->label('متن باکس کناری')->rows(3),
                        Repeater::make('cta_links')
                            ->label('پیوندهای باکس')
                            ->schema(self::linkFields())
                            ->defaultItems(0)
                            ->collapsible()
                            ->addActionLabel('افزودن پیوند'),
                    ]),
                Block::make('services')
                    ->label('خدمات')
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->schema([
                        TextInput::make('title')->label('عنوان')->default('خدمات الکترونیکی'),
                        TextInput::make('subtitle')->label('توضیح کوتاه'),
                        ...self::moreFields(),
                        Repeater::make('items')
                            ->label('آیتم‌ها')
                            ->schema([
                                TextInput::make('title')->label('عنوان')->required(),
                                TextInput::make('subtitle')->label('توضیح'),
                                TextInput::make('url')->label('پیوند'),
                                Select::make('icon')
                                    ->label('آیکون')
                                    ->options(self::iconOptions())
                                    ->default('desk'),
                            ])
                            ->defaultItems(0)
                            ->collapsible()
                            ->addActionLabel('افزودن خدمت'),
                    ]),
                Block::make('media')
                    ->label('چندرسانه‌ای')
                    ->icon(Heroicon::OutlinedFilm)
                    ->schema([
                        TextInput::make('title')->label('عنوان')->default('رسانه و چندرسانه‌ای'),
                        TextInput::make('subtitle')->label('توضیح کوتاه'),
                        ...self::moreFields(),
                        TextInput::make('photo_limit')->label('تعداد عکس')->numeric()->default(1)->minValue(1)->maxValue(8),
                        TextInput::make('video_limit')->label('تعداد ویدئو')->numeric()->default(1)->minValue(1)->maxValue(8),
                    ]),
                Block::make('links_grid')
                    ->label('شبکه پیوند (فرمانداری‌ها / سایت‌ها)')
                    ->icon(Heroicon::OutlinedMap)
                    ->schema([
                        TextInput::make('title')->label('عنوان'),
                        ...self::moreFields(),
                        Repeater::make('items')
                            ->label('پیوندها')
                            ->schema(self::linkFields())
                            ->defaultItems(0)
                            ->collapsible()
                            ->addActionLabel('افزودن پیوند'),
                    ]),
                Block::make('rich_text')
                    ->label('متن آزاد')
                    ->icon(Heroicon::OutlinedBars3BottomRight)
                    ->schema([
                        TextInput::make('heading')->label('عنوان'),
                        RichEditor::make('body')
                            ->label('متن')
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'bulletList',
                                'orderedList',
                                'h2',
                                'h3',
                                'link',
                                'blockquote',
                            ]),
                    ]),
                Block::make('form')
                    ->label('فرم')
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->schema([
                        Select::make('form_id')
                            ->label('فرم فعال سایت')
                            ->options(fn ($livewire) => self::formsFor($livewire))
                            ->searchable()
                            ->required(),
                    ]),
            ]);
    }

    /**
     * @return list<Component>
     */
    protected static function sourceFields(): array
    {
        return [
            Select::make('source')
                ->label('منبع محتوا')
                ->options(self::sourceOptions())
                ->default('latest')
                ->live()
                ->required(),
            Select::make('category_id')
                ->label('دسته‌بندی')
                ->options(fn ($livewire) => self::categoriesFor($livewire))
                ->searchable()
                ->visible(fn (callable $get): bool => $get('source') === 'category')
                ->required(fn (callable $get): bool => $get('source') === 'category'),
        ];
    }

    /**
     * @return list<Component>
     */
    protected static function moreFields(): array
    {
        return [
            TextInput::make('more_label')->label('متن دکمه بیشتر'),
            TextInput::make('more_url')->label('پیوند دکمه بیشتر')->helperText('خالی بماند تا از روی منبع (آرشیو / دسته) ساخته شود.'),
        ];
    }

    /**
     * @return list<Component>
     */
    protected static function linkFields(): array
    {
        return [
            TextInput::make('title')->label('عنوان')->required(),
            TextInput::make('url')->label('پیوند'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function sourceOptions(): array
    {
        return [
            'latest' => 'آخرین اخبار',
            'featured' => 'اخبار ویژه',
            'selected' => 'اخبار منتخب',
            'category' => 'یک دسته‌بندی',
            'photo' => 'اخبار تصویری',
            'video' => 'اخبار ویدیویی',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function iconOptions(): array
    {
        return [
            'desk' => 'میز خدمت',
            'chat' => 'ارتباط',
            'find' => 'جستجو',
            'phone' => 'تماس',
            'form' => 'فرم',
            'eye' => 'مشاهده',
            'photo' => 'تصویر',
            'video' => 'ویدئو',
            'report' => 'گزارش',
            'mic' => 'صوت',
            'gov' => 'سازمان',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function categoriesFor(mixed $livewire): array
    {
        $siteId = self::siteIdFrom($livewire);
        if (! $siteId) {
            return [];
        }

        return Category::query()
            ->withoutGlobalScopes()
            ->where('site_id', $siteId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function formsFor(mixed $livewire): array
    {
        $siteId = self::siteIdFrom($livewire);
        if (! $siteId) {
            return [];
        }

        return Form::query()
            ->withoutGlobalScopes()
            ->where('site_id', $siteId)
            ->where('is_active', true)
            ->orderBy('title')
            ->pluck('title', 'id')
            ->all();
    }

    protected static function siteIdFrom(mixed $livewire): ?int
    {
        $siteId = null;
        if (is_object($livewire) && method_exists($livewire, 'getRecord') && $livewire->getRecord()) {
            $siteId = $livewire->getRecord()->site_id;
        }

        $siteId ??= data_get($livewire, 'data.site_id');

        return $siteId ? (int) $siteId : null;
    }
}
