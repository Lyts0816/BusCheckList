<?php

namespace App\Models;

use App\Models\Concerns\TracksUser;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Task extends Model
{
    use SoftDeletes, TracksUser;

    public const STATUSES = [
        'open' => 'Open',
        'in_progress' => 'In Progress',
        'on_hold' => 'On Hold',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    public const PRIORITIES = [
        'low' => 'Low',
        'normal' => 'Normal',
        'high' => 'High',
        'urgent' => 'Urgent',
    ];

    protected $fillable = [
        'reference_no',
        'title',
        'description',
        'category',
        'status',
        'priority',
        'department_id',
        'created_by',
        'updated_by',
        'assigned_to',
        'start_date',
        'due_date',
        'completed_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Reference number like TSK-2026-0007, built from the new record's id
        static::created(function (Task $task) {
            if (blank($task->reference_no)) {
                $task->updateQuietly([
                    'reference_no' => sprintf('TSK-%s-%04d', now()->format('Y'), $task->id),
                ]);
            }
        });

        static::saving(function (Task $task) {
            // Keep completed_at in step with the status
            if ($task->status === 'completed' && blank($task->completed_at)) {
                $task->completed_at = now();
            } elseif ($task->status !== 'completed') {
                $task->completed_at = null;
            }
        });

        static::updating(function (Task $task) {
            if (auth()->check()) {
                $task->updated_by = auth()->id();
            }
        });
    }

    // ---------- Relationships ----------

    public function department()
    {
        return $this->belongsTo(Departments::class, 'department_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function documents()
    {
        return $this->hasMany(TaskDocument::class);
    }

    // No ordering here, so withMax() works cleanly. Order in the relation manager.
    public function updates()
    {
        return $this->hasMany(TaskUpdate::class);
    }

    public function handoffs()
    {
        return $this->hasMany(TaskHandoff::class);
    }

    // ---------- Helpers ----------

    public function isClosed(): bool
    {
        return in_array($this->status, ['completed', 'cancelled'], true);
    }

    // Saves a timeline update and, if a new status was chosen, changes the task's status too
    public function logUpdate(array $data): TaskUpdate
    {
        return DB::transaction(function () use ($data) {
            $newStatus = $data['new_status'] ?? null;
            unset($data['new_status']);

            if ($newStatus && $newStatus !== $this->status) {
                $data['description'] .= "\n\n[Status changed: "
                    . (self::STATUSES[$this->status] ?? $this->status)
                    . ' → '
                    . (self::STATUSES[$newStatus] ?? $newStatus)
                    . ']';

                $this->update(['status' => $newStatus]);
            }

            return $this->updates()->create($data);
        });
    }

    public static function warningDays(): int
    {
        return (int) Setting::get('task_warning_days', 3);
    }

    public static function overdueDays(): int
    {
        return (int) Setting::get('task_overdue_days', 7);
    }

    // SQL for "date of last update, or creation date if none". Used for sorting and filtering.
    public static function lastActivitySql(): string
    {
        return 'COALESCE((SELECT MAX(performed_at) FROM task_updates WHERE task_updates.task_id = tasks.id), tasks.created_at)';
    }

    // Days the task has been open (stops counting once completed)
    public function getDaysOpenAttribute(): int
    {
        $start = Carbon::parse($this->start_date ?? $this->created_at)->startOfDay();
        $end = Carbon::parse($this->completed_at ?? now())->startOfDay();

        return (int) $start->diffInDays($end);
    }

    // Days since the last update (falls back to the creation date)
    public function getDaysSinceLastUpdateAttribute(): int
    {
        $last = $this->updates_max_performed_at          // preloaded by withMax() in the table
            ?? $this->updates()->max('performed_at')     // fallback if not preloaded
            ?? $this->created_at;

        return (int) Carbon::parse($last)->startOfDay()->diffInDays(now()->startOfDay());
    }
}
