<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use App\Livewire\Admin\MediaLibraryPanel;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ListMedia extends ListRecords
{
    protected static string $resource = MediaResource::class;

    /** @var array<string, mixed> */
    protected array $extraBodyAttributes = [
        'class' => 'pluto-media-library-page',
    ];

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('بارگذاری فایل'),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Livewire::make(MediaLibraryPanel::class),
            Section::make('نمای جدولی')
                ->description('فهرست کامل با فیلترهای پیشرفته')
                ->collapsed()
                ->schema([
                    EmbeddedTable::make(),
                ]),
        ]);
    }
}
