<?php

namespace App\Filament\Resources\Tasks\Actions;

use App\Models\Departments;
use App\Models\Task;
use App\Models\TaskUpdate;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

class TaskActions
{
    public static function logUpdate(): Action
    {
        return Action::make('logUpdate')
            ->label('Log update')
            ->icon('heroicon-m-pencil-square')
            ->modalHeading('Log an update')
            ->modalSubmitActionLabel('Save update')
            ->hidden(fn(Task $record) => $record->trashed())
            ->schema([
                Select::make('new_status')
                    ->label('Task status')
                    ->options(Task::STATUSES)
                    ->default(fn(Task $record) => $record->status)
                    ->required()
                    ->helperText('Change this if the task has moved forward, otherwise leave it as it is.'),

                Select::make('type')
                    ->options(TaskUpdate::TYPES)
                    ->default('note')
                    ->required(),

                Select::make('task_document_id')
                    ->label('About which document? (optional)')
                    ->options(fn(Task $record) => $record->documents()->pluck('title', 'id')),

                Textarea::make('description')
                    ->label('What was done?')
                    ->required()
                    ->rows(3),

                DateTimePicker::make('performed_at')
                    ->label('When?')
                    ->default(now())
                    ->seconds(false)
                    ->native(false)
                    ->displayFormat('d/m/Y h:i A')
                    ->required(),
            ])
            ->action(function (Task $record, array $data): void {
                $record->logUpdate($data);

                Notification::make()->title('Update logged')->success()->send();
            })
            ->after(fn($livewire) => $livewire->dispatch('task-changed'));
    }

    public static function passToDepartment(): Action
    {
        return Action::make('passToDepartment')
            ->label('Pass to department')
            ->icon('heroicon-m-paper-airplane')
            ->color('gray')
            ->modalHeading('Pass to a department')
            ->modalSubmitActionLabel('Save')
            ->hidden(fn(Task $record) => $record->trashed())
            ->schema([
                Select::make('to_department_id')
                    ->label('Department')
                    ->options(fn() => Departments::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),

                TextInput::make('to_person')
                    ->label('Given to (optional)'),

                Select::make('task_document_id')
                    ->label('Which document? (optional)')
                    ->options(fn(Task $record) => $record->documents()->pluck('title', 'id')),

                Textarea::make('remarks')
                    ->label('What was passed on?')
                    ->rows(2),

                DateTimePicker::make('passed_at')
                    ->label('When?')
                    ->default(now())
                    ->seconds(false)
                    ->native(false)
                    ->displayFormat('d/m/Y h:i A')
                    ->required(),
            ])
            ->action(function (Task $record, array $data): void {
                $record->handoffs()->create($data);

                Notification::make()->title('Handoff recorded')->success()->send();
            })
            ->after(fn($livewire) => $livewire->dispatch('task-changed'));
    }
}
