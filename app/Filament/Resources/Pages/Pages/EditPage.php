<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Concerns\GuardsAuthorizedSiteId;
use App\Filament\Resources\Pages\PageResource;
use App\Support\Security\PageBlocksSanitizer;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    use GuardsAuthorizedSiteId;

    protected static string $resource = PageResource::class;

    /** @var array<string, mixed> */
    protected array $extraBodyAttributes = [
        'class' => 'pluto-page-builder-page',
    ];

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['site_id'] = $this->getRecord()->site_id;
        $data = $this->guardSiteId($data, 'pages.manage', sanitizeBody: true);
        $data['blocks'] = app(PageBlocksSanitizer::class)->clean($data['blocks'] ?? null);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
