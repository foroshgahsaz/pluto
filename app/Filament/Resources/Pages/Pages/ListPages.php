<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    /** @var array<string, mixed> */
    protected array $extraBodyAttributes = [
        'class' => 'pluto-page-builder-page',
    ];

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make('createHome')
                ->label('ساخت صفحه اصلی')
                ->icon(Heroicon::OutlinedHomeModern)
                ->color('warning')
                ->url(PageResource::getUrl('create').'?home=1'),
            CreateAction::make()
                ->label('صفحه داخلی جدید')
                ->icon(Heroicon::OutlinedDocumentPlus),
        ];
    }
}
