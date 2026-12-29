<?php

namespace App\Filament\Resources\Tasks\Tables;

use App\Filament\Resources\Tasks\Actions\TaskActions;
use App\Models\Departments;
use App\Models\Task;
use Carbon\Carbon;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TasksTable
{
    public static function statusColor(?string $state): string
    {
        return match ($state) {
            'open' => 'info',
            'in_progress' => 'primary',
            'on_hold' => 'warning',
            'completed' => 'success',
            'cancelled' => 'gray',
            default => 'gray',
        };
    }

    public static function priorityColor(?string $state): string
    {
        return match ($state) {
            'low' => 'gray',
            'normal' => 'info',
            'high' => 'warning',
            'urgent' => 'danger',
            default => 'gray',
        };
    }

    protected static function days(int $n): string
    {
        return match (true) {
            $n === 0 => 'Today',
            $n === 1 => '1 day',
            default => "{$n} days",
        };
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withMax('updates', 'performed_at'))
            ->columns([
                TextColumn::make('reference_no')
                    ->label('Ref.')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('title')
                    ->searchable()
                    ->weight('medium')
                    ->description(fn (Task $record) => $record->department?->name)
                    ->wrap(),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => Task::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => self::statusColor($state))
                    ->sortable(),

                TextColumn::make('priority')
                    ->badge()
                    ->formatStateUsing(fn ($state) => Task::PRIORITIES[$state] ?? $state)
                    ->color(fn ($state) => self::priorityColor($state))
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('days_open')
                    ->label('Open for')
                    ->state(fn (Task $record) => self::days($record->days_open))
                    ->description(fn (Task $record) => $record->isClosed() ? 'Closed' : 'Still open')
                    ->sortable(query: fn (Builder $query, string $direction) => $query
                        ->orderByRaw('COALESCE(tasks.start_date, tasks.created_at) ' . ($direction === 'asc' ? 'DESC' : 'ASC'))),

                TextColumn::make('days_since_last_update')
                    ->label('Last update')
                    ->state(fn (Task $record) => $record->isClosed() ? null : self::days($record->days_since_last_update))
                    ->placeholder('-')
                    ->badge()
                    ->color(fn (Task $record) => match (true) {
                        $record->isClosed() => 'gray',
                        $record->days_since_last_update >= Task::overdueDays() => 'danger',
                        $record->days_since_last_update >= Task::warningDays() => 'warning',
                        default => 'success',
                    })
                    ->tooltip(fn (Task $record) => $record->updates_max_performed_at
                        ? 'Last updated ' . Carbon::parse($record->updates_max_performed_at)->format('d M Y, h:i A')
                        : 'No updates yet')
                    ->sortable(query: fn (Builder $query, string $direction) => $query
                        ->orderByRaw(Task::lastActivitySql() . ' ' . ($direction === 'asc' ? 'DESC' : 'ASC'))),

                TextColumn::make('due_date')
                    ->date('d M Y')
                    ->sortable()
                    ->color(fn (Task $record) => ! $record->isClosed() && $record->due_date?->isPast() ? 'danger' : null)
                    ->toggleable(),

                TextColumn::make('assignee.name')
                    ->label('Assigned to')
                    ->placeholder('-')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('creator.name')
                    ->label('Added by')
                    ->description(fn (Task $record) => $record->created_at->format('d M Y'))
                    ->searchable()
                    ->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->searchPlaceholder('Search title, reference or person')
            ->striped()
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->recordAction(ViewAction::class)

            ->filters([
                SelectFilter::make('status')
                    ->multiple()
                    ->options(Task::STATUSES),

                SelectFilter::make('priority')
                    ->options(Task::PRIORITIES),

                SelectFilter::make('department_id')
                    ->label('Department')
                    ->searchable()
                    ->options(fn () => Departments::query()->orderBy('name')->pluck('name', 'id')),

                SelectFilter::make('assigned_to')
                    ->label('Assigned to')
                    ->relationship('assignee', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('created_by')
                    ->label('Added by')
                    ->relationship('creator', 'name')
                    ->searchable()
                    ->preload(),

                Filter::make('stale')
                    ->label('No recent update')
                    ->schema([
                        Select::make('days')
                            ->label('No update for')
                            ->options([3 => '3+ days', 7 => '7+ days', 14 => '14+ days', 30 => '30+ days']),
                    ])
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['days'] ?? null,
                        fn (Builder $q, $days) => $q
                            ->whereNotIn('status', ['completed', 'cancelled'])
                            ->whereRaw(Task::lastActivitySql() . ' <= ?', [now()->subDays((int) $days)->endOfDay()])
                    ))
                    ->indicateUsing(fn (array $data) => ($data['days'] ?? null) ? "No update for {$data['days']}+ days" : null),

                TrashedFilter::make(),
            ], layout: FiltersLayout::Modal)->filtersFormColumns(2)
            ->filtersFormColumns(3)
            ->deferFilters(false)

            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    TaskActions::logUpdate(),
                    TaskActions::passToDepartment(),
                ])->icon('heroicon-m-ellipsis-vertical')->color('primary'),
            ], position: RecordActionsPosition::BeforeCells)

            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
