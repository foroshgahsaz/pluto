<?php

namespace App\Filament\Resources\Media\Schemas;

use App\Models\MediaFolder;
use App\Support\Tenancy\AuthorizedSiteOptions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\VerticalAlignment;
use Filament\Support\Icons\Heroicon;

class MediaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Flex::make([
                    Group::make([
                        Section::make('فایل و سایت')
                            ->description('انتخاب سایت مقصد و بارگذاری فایل')
                            ->icon(Heroicon::OutlinedPhoto)
                            ->iconColor('info')
                            ->schema([
                                Select::make('site_id')
                                    ->label('سایت')
                                    ->options(fn () => AuthorizedSiteOptions::pluck())
                                    ->required()
                                    ->live()
                                    ->searchable(),
                                FileUpload::make('upload')
                                    ->label('فایل')
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->disk('local')
                                    ->directory('tmp-uploads')
                                    ->visibility('private')
                                    ->maxSize(max(
                                        (int) config('pluto.media.max_document_kb', 20480),
                                        (int) config('pluto.media.max_video_kb', 102400),
                                    ))
                                    ->acceptedFileTypes(array_merge(
                                        config('pluto.media.allowed_image_mimes', []),
                                        config('pluto.media.allowed_document_mimes', []),
                                        config('pluto.media.allowed_video_mimes', []),
                                    ))
                                    ->dehydrated(false)
                                    ->visibleOn('create'),
                                TextInput::make('original_name')
                                    ->label('نام اصلی')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->visibleOn('edit'),
                                TextInput::make('mime_type')
                                    ->label('MIME')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->visibleOn('edit'),
                            ])
                            ->extraAttributes(['class' => 'pluto-media-card-form']),
                    ])->grow(),

                    Group::make([
                        Section::make('طبقه‌بندی و دسترسی')
                            ->description('پوشه، دسته و سطح دسترسی')
                            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                            ->iconColor('info')
                            ->schema([
                                Select::make('folder_id')
                                    ->label('پوشه')
                                    ->options(function (callable $get) {
                                        $siteId = $get('site_id');

                                        return MediaFolder::query()
                                            ->withoutGlobalScopes()
                                            ->when($siteId, fn ($q) => $q->where('site_id', $siteId))
                                            ->orderBy('name')
                                            ->pluck('name', 'id');
                                    })
                                    ->searchable()
                                    ->nullable(),
                                ToggleButtons::make('visibility')
                                    ->label('دسترسی')
                                    ->options([
                                        'public' => 'عمومی',
                                        'private' => 'خصوصی',
                                    ])
                                    ->inline()
                                    ->default('public')
                                    ->required(),
                                Select::make('category')
                                    ->label('دسته‌بندی فایل')
                                    ->options([
                                        'image' => 'تصویر',
                                        'document' => 'سند',
                                        'attachment' => 'پیوست',
                                        'other' => 'سایر',
                                    ])
                                    ->nullable(),
                                TextInput::make('alt_text')
                                    ->label('متن جایگزین')
                                    ->maxLength(255),
                            ])
                            ->extraAttributes(['class' => 'pluto-media-card-form']),
                    ]),
                ])
                    ->from('lg')
                    ->verticalAlignment(VerticalAlignment::Start)
                    ->extraAttributes(['class' => 'pluto-media-form-layout']),
            ]);
    }
}
