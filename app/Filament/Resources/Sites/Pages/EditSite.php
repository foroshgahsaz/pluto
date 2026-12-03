<?php

namespace App\Filament\Resources\Sites\Pages;

use App\Filament\Resources\Sites\SiteResource;
use App\Livewire\Admin\RelatedArticlesPanel;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;

class EditSite extends EditRecord
{
    protected static string $resource = SiteResource::class;

    /** @var array<string, mixed> */
    protected array $extraBodyAttributes = [
        'class' => 'pluto-site-edit-page',
    ];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getFormContentComponent(),
            Livewire::make(RelatedArticlesPanel::class, fn (): array => [
                'siteId' => $this->getRecord()->getKey(),
                'heading' => 'اخبار این زیرسایت',
            ]),
            $this->getRelationManagersContentComponent(),
        ]);
    }
}
