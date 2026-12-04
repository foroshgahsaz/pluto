<?php

namespace App\Filament\Resources\Forms\Pages;

use App\Filament\Resources\Forms\FormResource;
use App\Services\Forms\UnreadFormSubmissionCounter;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditForm extends EditRecord
{
    protected static string $resource = FormResource::class;

    protected function afterFill(): void
    {
        $record = $this->getRecord();
        $user = auth()->user();
        if ($user && $user->can('viewSubmissions', $record)) {
            app(UnreadFormSubmissionCounter::class)->markFormSeen((int) $record->getKey());
        }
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
