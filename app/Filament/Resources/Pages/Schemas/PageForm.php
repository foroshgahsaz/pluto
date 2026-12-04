<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Support\Tenancy\AuthorizedSiteOptions;

use App\Enums\PageStatus;
use App\Forms\Components\JalaliDateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
                ->searchable(),
            TextInput::make('title')
                ->label('عنوان')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(function ($state, callable $set, $get) {
                    if (! filled($get('slug'))) {
                        $set('slug', Str::slug($state));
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
            JalaliDateTimePicker::make('published_at')->label('زمان انتشار')->nullable(),
            RichEditor::make('body')
                ->label('محتوا')
                ->helperText('برای نمایش فرم در متن، بنویسید: [form:اسلاگ-فرم]')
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
