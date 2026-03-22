<?php

namespace App\Traits;

use App\Models\ActivityLog;
use Illuminate\Support\Str;

trait LogsActivity
{
    /**
     * Boot the trait to listen for model events.
     */
    public static function bootLogsActivity()
    {
        static::created(function ($model) {
            self::logAction('create_' . strtolower(class_basename($model)), $model, "Menambahkan data " . class_basename($model) . " baru");
        });

        static::updated(function ($model) {
            self::logAction('update_' . strtolower(class_basename($model)), $model, "Memodifikasi data " . class_basename($model) . " (ID: {$model->id})");
        });

        static::deleted(function ($model) {
            self::logAction('delete_' . strtolower(class_basename($model)), $model, "Menghapus data " . class_basename($model) . " (ID: {$model->id})");
        });
    }

    /**
     * Write log action to database.
     */
    protected static function logAction($action, $model, $description)
    {
        try {
            if (auth()->check()) {
                ActivityLog::create([
                    'user_id' => auth()->id(),
                    'hospital_id' => auth()->user()->hospital_id,
                    'action' => $action,
                    'model' => get_class($model),
                    'model_id' => $model->id ?? null,
                    'description' => $description,
                    'ip_address' => request()->ip(),
                    'user_agent' => substr(request()->userAgent(), 0, 250),
                ]);
            }
        } catch (\Exception $e) {
            // Silently fail if logging errors out (e.g during massive seeders without auth)
        }
    }
}
