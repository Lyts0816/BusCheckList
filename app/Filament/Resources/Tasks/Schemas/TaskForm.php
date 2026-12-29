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
                Section::make('Task details')
                    ->description('What needs to be monitored or done?')
                    ->columns(['default' => 1, 'lg' => 12])
                    ->compact()
                    ->schema([
                        TextInput::make('reference_no')
                            ->label('Reference no.')
                            ->disabled()
                            ->dehydrated(false)
                            ->visibleOn('edit')
                            ->columnSpanFull(),

                        // Row 1: title + department + assigned to
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g. Fuel monitoring')
                            ->columnSpan(['lg' => 6]),

                        Select::make('department_id')
                            ->label('Department')
                            ->relationship('department', 'name')
                            ->default(fn() => auth()->user()?->department_id)
                            ->disabled()
                            ->dehydrated(false)
                            ->hintIcon(
                                fn(string $operation) => $operation === 'create' && blank(auth()->user()?->department_id)
                                    ? 'heroicon-m-exclamation-triangle'
                                    : 'heroicon-m-information-circle',
                                tooltip: fn(string $operation) => $operation === 'create' && blank(auth()->user()?->department_id)
                                    ? 'Your account has no department yet. Ask an admin to set it.'
                                    : 'Taken from the account that created the task. Cannot be changed.',
                            )
                            ->hintColor(fn(string $operation) => $operation === 'create' && blank(auth()->user()?->department_id) ? 'warning' : 'gray')
                            ->columnSpan(['lg' => 3]),

                        Select::make('assigned_to')
                            ->label('Assigned to')
                            ->relationship('assignee', 'name')
                            ->default(fn() => auth()->id())
                            ->disabled()
                            ->dehydrated(false)
                            ->hintIcon('heroicon-m-information-circle', tooltip: 'Taken from the account that created the task. Cannot be changed.')
                            ->hintColor('gray')
                            ->columnSpan(['lg' => 3]),

                        // Row 2: description
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),

                        // Row 3: category + priority + status + start + due (2 + 2 + 2 + 3 + 3)
                        TextInput::make('category')
                            ->datalist(fn() => Task::query()
                                ->whereNotNull('category')->distinct()->orderBy('category')
                                ->pluck('category')->all())
                            ->columnSpan(['lg' => 2]),

                        Select::make('priority')
                            ->options(Task::PRIORITIES)
                            ->default('normal')
                            ->required()
                            ->columnSpan(['lg' => 2]),

                        Select::make('status')
                            ->options(Task::STATUSES)
                            ->default('open')
                            ->required()
                            ->columnSpan(['lg' => 2]),

                        DatePicker::make('start_date')
                            ->default(now())
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->columnSpan(['lg' => 3]),

                        DatePicker::make('due_date')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->afterOrEqual('start_date')
                            ->columnSpan(['lg' => 3]),
                    ]),
            ]);
    }
}
