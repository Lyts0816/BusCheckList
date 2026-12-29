<?php

namespace App\Filament\Resources\Tasks\RelationManagers;

use App\Models\TaskDocument;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Documents';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')
                ->required()
                ->maxLength(255)
                ->placeholder('e.g. Monthly fuel report')
                ->columnSpanFull(),

            TextInput::make('document_type')
                ->label('Type')
                ->datalist(['Memo', 'Report', 'Request', 'Invoice', 'Letter', 'Other']),

            TextInput::make('reference_no')
                ->label('Document reference no.'),

            DatePicker::make('document_date')
                ->native(false)
                ->displayFormat('d/m/Y'),

            FileUpload::make('file_path')
                ->label('Attach a file (optional)')
                ->disk('public')
                ->directory('task-documents')
                ->storeFileNamesIn('file_name')
                ->maxSize(10240)
                ->downloadable()
                ->openable()
                ->columnSpanFull(),

            Textarea::make('remarks')
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->weight('medium')
                    ->description(fn (TaskDocument $record) => $record->remarks)
                    ->wrap(),

                TextColumn::make('document_type')->label('Type')->badge()->placeholder('-'),

                TextColumn::make('reference_no')->label('Ref. no.')->placeholder('-')->toggleable(),

                TextColumn::make('document_date')->date('d M Y')->sortable(),

                TextColumn::make('file_name')
                    ->label('File')
                    ->placeholder('No file')
                    ->icon('heroicon-m-paper-clip')
                    ->url(fn (TaskDocument $record) => $record->file_url)
                    ->openUrlInNewTab(),

                TextColumn::make('creator.name')
                    ->label('Added by')
                    ->description(fn (TaskDocument $record) => $record->created_at->format('d M Y')),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()->label('Add document'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
