<?php

namespace App\Models\Concerns;

trait TracksUser
{
    // Column that stores who created the record. Override in the model if different.
    public static function creatorColumn(): string
    {
        return 'created_by';
    }

    protected static function bootTracksUser(): void
    {
        static::creating(function ($model) {
            $column = static::creatorColumn();

            if (auth()->check() && empty($model->{$column})) {
                $model->{$column} = auth()->id();
            }
        });
    }
}