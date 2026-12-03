<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Livewire\Admin\RelatedArticlesPanel;
use App\Services\Access\SyncUserSiteRoles;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** @var array<string, mixed> */
    protected array $extraBodyAttributes = [
        'class' => 'pluto-user-edit-page',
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
                'userId' => $this->getRecord()->getKey(),
                'heading' => 'اخبار مرتبط با این کاربر',
            ]),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    /** @var list<array{site_id?:int|string, role?:string, is_primary?:bool}> */
    protected array $pendingSiteRoles = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['site_roles'] = app(SyncUserSiteRoles::class)->currentMap($this->record);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingSiteRoles = $data['site_roles'] ?? [];
        unset($data['site_roles']);

        return $data;
    }

    protected function afterSave(): void
    {
        if (! (auth()->user()?->can('users.assign_roles') || auth()->user()?->isGlobalOperator())) {
            return;
        }

        app(SyncUserSiteRoles::class)->handle(auth()->user(), $this->record->fresh(), $this->pendingSiteRoles);
    }
}
