<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Filament\Resources\Tasks\Tables\TasksTable;
use App\Models\Task;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;


class TaskInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Task')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('title')->columnSpan(2)->weight('bold'),
                        TextEntry::make('reference_no')->label('Reference no.'),

                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn ($state) => Task::STATUSES[$state] ?? $state)
                            ->color(fn ($state) => TasksTable::statusColor($state)),

                        TextEntry::make('priority')
                            ->badge()
                            ->formatStateUsing(fn ($state) => Task::PRIORITIES[$state] ?? $state)
                            ->color(fn ($state) => TasksTable::priorityColor($state)),

                        TextEntry::make('department.name')->label('Department')->placeholder('-'),
                        TextEntry::make('assignee.name')->label('Assigned to')->placeholder('-'),

                        TextEntry::make('description')->placeholder('-')->columnSpanFull(),
                    ])->compact(),

                // Section::make('Timing')
                //     ->columns(4)
                //     ->schema([
                //         TextEntry::make('start_date')->date('d M Y')->placeholder('-'),
                //         TextEntry::make('due_date')->date('d M Y')->placeholder('-'),
                //         TextEntry::make('days_open')->label('Days open')->suffix(' days'),
                //         TextEntry::make('days_since_last_update')
                //             ->label('Days since last update')
                //             ->state(fn (Task $record) => $record->isClosed() ? null : $record->days_since_last_update)
                //             ->suffix(' days')
                //             ->placeholder('-'),
                //     ]),

                Section::make('Record')
                    ->columns(4)
                    ->schema([
                        TextEntry::make('creator.name')->label('Added by'),
                        TextEntry::make('created_at')->label('Added on')->dateTime('d M Y, h:i A'),
                        TextEntry::make('editor.name')->label('Last edited by')->placeholder('-'),
                        TextEntry::make('updated_at')->label('Last edited on')->dateTime('d M Y, h:i A'),
                    ])->compact(),
            ]);
    }
}
