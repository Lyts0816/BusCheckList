<?php

namespace App\Filament\Resources\Tasks\RelationManagers;

use App\Models\TaskUpdate;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Task;
use Livewire\Attributes\On;

class UpdatesRelationManager extends RelationManager
{
    protected static string $relationship = 'updates';

    protected static ?string $title = 'Timeline';

    public function isReadOnly(): bool
    {
        return false;
    }

    #[On('task-changed')]
    public function refreshTimeline(): void
    {
        // Receiving the event makes Livewire redraw the table.
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('type')
                ->options(TaskUpdate::TYPES)
                ->default('note')
                ->required(),

            Select::make('task_document_id')
                ->label('About which document? (optional)')
                ->relationship('document', 'title', fn(Builder $query) => $query->where('task_id', $this->getOwnerRecord()->getKey()))
                ->searchable()
                ->preload(),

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
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->modifyQueryUsing(fn(Builder $query) => $query->with(['user', 'editor', 'document']))
            ->columns([
                TextColumn::make('performed_at')
                    ->label('When')
                    ->dateTime('d M Y, h:i A')
                    ->description(fn(TaskUpdate $record) => $record->performed_at->diffForHumans())
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('Added by')
                    ->searchable(),

                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn($state) => TaskUpdate::TYPES[$state] ?? $state),

                TextColumn::make('description')
                    ->label('What was done')
                    ->wrap()
                    ->searchable()
                    ->description(fn(TaskUpdate $record) => $record->edited_at
                        ? 'Edited by ' . ($record->editor?->name ?? 'someone') . ', ' . $record->edited_at->diffForHumans()
                        : null),

                TextColumn::make('document.title')
                    ->label('Document')
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->defaultSort('performed_at', 'desc')
            ->filters([
                SelectFilter::make('type')->options(TaskUpdate::TYPES),

                SelectFilter::make('user_id')
                    ->label('Added by')
                    ->relationship('user', 'name'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Log update')
                    ->using(fn(array $data) => $this->getOwnerRecord()->logUpdate($data))
                    ->after(fn() => $this->dispatch('task-changed')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
