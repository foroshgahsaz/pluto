<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\PageStatus;
use App\Forms\Components\JalaliDateTimePicker;
use App\Support\Tenancy\AuthorizedSiteOptions;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('site_id')
                ->label('سایت')
                ->options(fn () => AuthorizedSiteOptions::pluck())
                ->required()
                ->searchable()
                ->live(),
            TextInput::make('title')
                ->label('عنوان')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(function ($state, callable $set, $get) {
                    if (! filled($get('slug'))) {
                        $set('slug', Str::slug($state) ?: 'page');
                    }
                }),
            TextInput::make('slug')->label('اسلاگ')->required(),
            Select::make('status')
                ->label('وضعیت')
                ->options(collect(PageStatus::cases())->mapWithKeys(
                    fn (PageStatus $s) => [$s->value => $s->label()]
                ))
                ->required()
                ->default(PageStatus::Draft->value),
            Toggle::make('is_home')
                ->label('صفحه اصلی این سایت')
                ->helperText('فقط یک صفحهٔ منتشرشده در هر سایت می‌تواند صفحه اصلی باشد. بلوک‌های همین صفحه جایگزین سکشن‌های قدیمی می‌شوند.')
                ->default(false),
            JalaliDateTimePicker::make('published_at')->label('زمان انتشار')->nullable(),
            PageBlocks::builder(),
            RichEditor::make('body')
                ->label('متن پایه')
                ->helperText('اگر بلوکی نچینید همین متن نمایش داده می‌شود. برای فرم: [form:اسلاگ-فرم]')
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
                ]),
        ]);
    }
}
