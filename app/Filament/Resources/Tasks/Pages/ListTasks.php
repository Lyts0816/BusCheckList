<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Filament\Resources\Tasks\TaskResource;
use App\Models\Task;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

class ListTasks extends ListRecords
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('taskSettings')
                ->label('Settings')
                ->icon('heroicon-m-cog-6-tooth')
                ->color('gray')
                ->visible(fn() => auth()->user()?->isAdmin())
                ->modalHeading('Task monitoring settings')
                ->modalDescription('Open tasks are flagged when they have gone this many days without an update. Completed and cancelled tasks are never flagged.')
                ->modalSubmitActionLabel('Save settings')
                ->fillForm(fn() => [
                    'task_warning_days' => Task::warningDays(),
                    'task_overdue_days' => Task::overdueDays(),
                ])
                ->schema([
                    TextInput::make('task_warning_days')
                        ->label('Warning after (days without an update)')
                        ->helperText('The "Last update" badge turns yellow and the task appears under "Needs attention".')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(365)
                        ->required(),

                    TextInput::make('task_overdue_days')
                        ->label('Overdue after (days without an update)')
                        ->helperText('The "Last update" badge turns red.')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(365)
                        ->required()
                        ->gt('task_warning_days')
                        ->validationMessages([
                            'gt' => 'This must be more than the warning days.',
                        ]),
                ])
                ->action(function (array $data): void {
                    abort_unless(auth()->user()?->isAdmin(), 403);

                    Setting::set('task_warning_days', (int) $data['task_warning_days']);
                    Setting::set('task_overdue_days', (int) $data['task_overdue_days']);

                    Notification::make()->title('Settings saved')->success()->send();
                }),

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
                ->modifyQueryUsing(fn(Builder $query) => $query->where(
                    fn($q) => $q->where('assigned_to', auth()->id())->orWhere('created_by', auth()->id())
                )),

            'open' => Tab::make('Open')
                ->modifyQueryUsing(fn(Builder $query) => $query->whereNotIn('status', ['completed', 'cancelled'])),

            'attention' => Tab::make('Needs attention')
                ->modifyQueryUsing(fn(Builder $query) => self::needsAttention($query))
                ->badge(self::needsAttention(Task::query())->count())
                ->badgeColor('warning'),

            'overdue' => Tab::make('Overdue')
                ->modifyQueryUsing(fn(Builder $query) => self::overdue($query))
                ->badge(self::overdue(Task::query())->count())
                ->badgeColor('danger'),

            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn(Builder $query) => $query->where('status', 'completed')),
        ];
    }
}
