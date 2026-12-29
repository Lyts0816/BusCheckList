<?php

namespace App\Filament\Resources\Tasks\RelationManagers;

use App\Models\TaskHandoff;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HandoffsRelationManager extends RelationManager
{
    protected static string $relationship = 'handoffs';

    protected static ?string $title = 'Passed to departments';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('to_department_id')
                ->label('Department')
                ->relationship('department', 'name')
                ->searchable()
                ->preload()
                ->required(),

            TextInput::make('to_person')->label('Given to (optional)'),

            Select::make('task_document_id')
                ->label('Which document? (optional)')
                ->relationship('document', 'title', fn (Builder $query) => $query->where('task_id', $this->getOwnerRecord()->getKey()))
                ->searchable()
                ->preload(),

            DateTimePicker::make('passed_at')
                ->label('When?')
                ->default(now())
                ->seconds(false)
                ->native(false)
                ->displayFormat('d/m/Y h:i A')
                ->required(),

            Textarea::make('remarks')
                ->label('What was passed on?')
                ->rows(2)
                ->columnSpanFull(),

            Select::make('status')
                ->options(TaskHandoff::STATUSES)
                ->default('sent')
                ->required()
                ->live(),

            TextInput::make('acknowledged_by')
                ->label('Acknowledged by (name at the department)')
                ->visible(fn (Get $get) => $get('status') === 'acknowledged'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('remarks')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['department', 'passer', 'document', 'acknowledgmentRecorder']))
            ->columns([
                TextColumn::make('passed_at')
                    ->label('When')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),

                TextColumn::make('department.name')
                    ->label('Department')
                    ->description(fn (TaskHandoff $record) => $record->to_person ? 'To: ' . $record->to_person : null)
                    ->weight('medium'),

                TextColumn::make('document.title')->label('Document')->placeholder('-'),

                TextColumn::make('remarks')->label('What was passed on')->wrap()->placeholder('-'),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => TaskHandoff::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'acknowledged' => 'success',
                        'returned' => 'danger',
                        default => 'warning',
                    })
                    ->description(fn (TaskHandoff $record) => $record->acknowledged_at
                        ? $record->acknowledged_by . ' on ' . $record->acknowledged_at->format('d M Y')
                            . ($record->acknowledgmentRecorder ? ' (recorded by ' . $record->acknowledgmentRecorder->name . ')' : '')
                        : null),

                TextColumn::make('passer.name')->label('Passed by'),
            ])
            ->defaultSort('passed_at', 'desc')
            ->headerActions([
                CreateAction::make()->label('Pass to department'),
            ])
            ->recordActions([
                // One-click way to record that the department received it
                Action::make('acknowledge')
                    ->label('Mark acknowledged')
                    ->icon('heroicon-m-check-circle')
                    ->color('success')
                    ->visible(fn (TaskHandoff $record) => $record->status === 'sent')
                    ->schema([
                        TextInput::make('acknowledged_by')
                            ->label('Who at the department acknowledged it?')
                            ->required(),
                    ])
                    ->action(fn (TaskHandoff $record, array $data) => $record->update([
                        'status' => 'acknowledged',
                        'acknowledged_by' => $data['acknowledged_by'],
                    ])),

                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
