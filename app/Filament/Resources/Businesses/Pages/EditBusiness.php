<?php

namespace App\Filament\Resources\Businesses\Pages;

use App\Filament\Resources\Businesses\BusinessResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBusiness extends EditRecord
{
    protected static string $resource = BusinessResource::class;

    protected function afterSave(): void
    {
        // Picked Google photos are downloaded into the images by the location /
        // business observers *after* the save completes, so reload the form to
        // show them without a manual page refresh.
        $this->record->refresh();
        $this->fillForm();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewLive')
                ->label('View Live')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->url(fn (): string => route('businesses.show', $this->record))
                ->openUrlInNewTab(),

            DeleteAction::make(),
        ];
    }
}
