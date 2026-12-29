<?php

namespace App\Models;

use App\Models\Concerns\TracksUser;
use Illuminate\Database\Eloquent\Model;

class TaskHandoff extends Model
{
    use TracksUser;

    public const STATUSES = [
        'sent' => 'Sent',
        'acknowledged' => 'Acknowledged',
        'returned' => 'Returned',
    ];

    protected $fillable = [
        'task_id',
        'task_document_id',
        'task_update_id',
        'passed_by',
        'to_department_id',
        'to_person',
        'remarks',
        'passed_at',
        'status',
        'acknowledged_by',
        'acknowledged_at',
        'acknowledgment_recorded_by',
    ];

    protected $casts = [
        'passed_at' => 'datetime',
        'acknowledged_at' => 'datetime',
    ];

    // This table stores the creator in passed_by
    public static function creatorColumn(): string
    {
        return 'passed_by';
    }

    protected static function booted(): void
    {
        static::creating(function (TaskHandoff $handoff) {
            $handoff->passed_at ??= now();
        });

        // Passing something on also adds a line to the task timeline,
        // so it resets the "days since last update" clock.
        static::created(function (TaskHandoff $handoff) {
            if ($handoff->task_update_id) {
                return;
            }

            $department = $handoff->department?->name ?? 'a department';

            $update = $handoff->task->updates()->create([
                'task_document_id' => $handoff->task_document_id,
                'user_id' => $handoff->passed_by,
                'type' => 'submitted',
                'description' => 'Passed to ' . $department . ($handoff->remarks ? ': ' . $handoff->remarks : ''),
                'performed_at' => $handoff->passed_at,
            ]);

            $handoff->updateQuietly(['task_update_id' => $update->id]);
        });

        // When marked acknowledged, stamp the time and who recorded it
        static::updating(function (TaskHandoff $handoff) {
            if ($handoff->isDirty('status') && $handoff->status === 'acknowledged') {
                $handoff->acknowledged_at ??= now();

                if (auth()->check()) {
                    $handoff->acknowledgment_recorded_by ??= auth()->id();
                }
            }
        });
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function document()
    {
        return $this->belongsTo(TaskDocument::class, 'task_document_id');
    }

    public function taskUpdate()
    {
        return $this->belongsTo(TaskUpdate::class, 'task_update_id');
    }

    public function passer()
    {
        return $this->belongsTo(User::class, 'passed_by');
    }

    public function department()
    {
        return $this->belongsTo(Departments::class, 'to_department_id');
    }

    public function acknowledgmentRecorder()
    {
        return $this->belongsTo(User::class, 'acknowledgment_recorded_by');
    }
}
