<?php

namespace App\Models;

use App\Models\Concerns\TracksUser;
use Illuminate\Database\Eloquent\Model;

class TaskUpdate extends Model
{
    use TracksUser;

    public const TYPES = [
        'note' => 'Note',
        'info_gathered' => 'Information gathered',
        'follow_up' => 'Follow-up',
        'submitted' => 'Submitted / passed on',
        'revised' => 'Revised',
        'completed' => 'Completed',
    ];

    protected $fillable = [
        'task_id',
        'task_document_id',
        'user_id',
        'type',
        'description',
        'performed_at',
        'updated_by',
        'edited_at',
    ];

    protected $casts = [
        'performed_at' => 'datetime',
        'edited_at' => 'datetime',
    ];

    // This table stores the creator in user_id
    public static function creatorColumn(): string
    {
        return 'user_id';
    }

    protected static function booted(): void
    {
        static::creating(function (TaskUpdate $update) {
            $update->performed_at ??= now();
        });

        // Mark the update as edited when its text changes
        static::updating(function (TaskUpdate $update) {
            if (auth()->check() && $update->isDirty('description')) {
                $update->updated_by = auth()->id();
                $update->edited_at = now();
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

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function editor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function handoffs()
    {
        return $this->hasMany(TaskHandoff::class);
    }
}
