<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Filament\Resources\Tasks\TaskResource;
use App\Models\Task;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTasks extends ListRecords
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New Task')->modalWidth('7xl'),
        ];
    }

    protected static function needsAttention(Builder $query): Builder
    {
        return $query
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->whereRaw(Task::lastActivitySql() . ' <= ?', [now()->subDays(Task::warningDays())->endOfDay()]);
    }

    protected static function overdue(Builder $query): Builder
    {
        return $query
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->whereDate('due_date', '<', today());
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),

            'mine' => Tab::make('My tasks')
                ->modifyQueryUsing(fn (Builder $query) => $query->where(
                    fn ($q) => $q->where('assigned_to', auth()->id())->orWhere('created_by', auth()->id())
                )),

            'open' => Tab::make('Open')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotIn('status', ['completed', 'cancelled'])),

            'attention' => Tab::make('Needs attention')
                ->modifyQueryUsing(fn (Builder $query) => self::needsAttention($query))
                ->badge(self::needsAttention(Task::query())->count())
                ->badgeColor('warning'),

            'overdue' => Tab::make('Overdue')
                ->modifyQueryUsing(fn (Builder $query) => self::overdue($query))
                ->badge(self::overdue(Task::query())->count())
                ->badgeColor('danger'),

            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'completed')),
        ];
    }
}
