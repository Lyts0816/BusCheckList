<?php

namespace App\Models;

use App\Models\Concerns\TracksUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class TaskDocument extends Model
{
    use TracksUser;

    protected $fillable = [
        'task_id',
        'title',
        'document_type',
        'reference_no',
        'document_date',
        'file_path',
        'file_name',
        'remarks',
        'created_by',
    ];

    protected $casts = [
        'document_date' => 'date',
    ];

    protected static function booted(): void
    {
        // Remove the attached file when the document is deleted
        static::deleting(function (TaskDocument $document) {
            if ($document->file_path) {
                Storage::disk('public')->delete($document->file_path);
            }
        });
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updates()
    {
        return $this->hasMany(TaskUpdate::class);
    }

    public function handoffs()
    {
        return $this->hasMany(TaskHandoff::class);
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }
}