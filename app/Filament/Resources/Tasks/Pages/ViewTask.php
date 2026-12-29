<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Filament\Resources\Tasks\Actions\TaskActions;
use App\Filament\Resources\Tasks\TaskResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Livewire\Attributes\On;

class ViewTask extends ViewRecord
{
    protected static string $resource = TaskResource::class;

    #[On('task-changed')]
    public function refreshTask(): void
    {
        $this->record->refresh();
    }

    protected function getHeaderActions(): array
    {
        return [
            TaskActions::logUpdate(),
            TaskActions::passToDepartment(),
            EditAction::make(),
        ];
    }
}
