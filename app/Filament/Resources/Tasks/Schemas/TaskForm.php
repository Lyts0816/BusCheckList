<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Models\Task;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('')
                    ->description('What needs to be monitored or done?')
                    ->columns(2)
                    ->schema([
                        TextInput::make('reference_no')
                            ->label('Reference no.')
                            ->disabled()
                            ->dehydrated(false)
                            ->visibleOn('edit'),

                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g. Fuel monitoring')
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),

                        TextInput::make('category')
                            ->datalist(fn() => Task::query()
                                ->whereNotNull('category')->distinct()->orderBy('category')
                                ->pluck('category')->all())
                                ->columnSpan(2),

                        Select::make('priority')
                            ->options(Task::PRIORITIES)
                            ->default('normal')
                            ->required()
                            ->columnSpan(2),

                        Select::make('status')
                            ->options(Task::STATUSES)
                            ->default('open')
                            ->required()
                            ->columnSpan(2),

                        Select::make('department_id')
                            ->label('Department')
                            ->relationship('department', 'name')
                            ->default(fn() => auth()->user()?->department_id)
                            ->disabled(fn () => ! auth()->user()->isAdmin())
                            ->dehydrated()
                            ->searchable()
                            ->columnSpan(2)
                            ->preload(),

                        Select::make('assigned_to')
                            ->label('Assigned to')
                            ->relationship('assignee', 'name')
                            ->disabled(fn () => ! auth()->user()->isAdmin())
                            ->dehydrated()
                            ->default(fn() => auth()->id())
                            ->searchable()
                            ->columnSpan(2)
                            ->preload(),

                        DatePicker::make('start_date')
                            ->default(now())
                            ->native(false)
                            ->columnSpan(2)
                            ->displayFormat('d/m/Y'),

                        DatePicker::make('due_date')
                            ->native(false)
                            ->columnSpan(2)
                            ->displayFormat('d/m/Y')
                            ->afterOrEqual('start_date'),
                    ])->compact()->columns(10),
            ]);
    }
}
