<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

/**
 * Satu tempat untuk mencatat aktivitas admin ke tabel activity_log.
 */
class AdminActivity
{
    public static function log(string $event, string $subjectType, $subjectId, string $description, $properties = null): void
    {
        $admin = Auth::guard('admin')->user();

        Activity::insert([
            'causer_id' => $admin?->id,
            'causer_type' => $admin ? \App\Models\Admin::class : null,
            'log_name' => 'default',
            'event' => $event,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'description' => $description,
            'properties' => json_encode($properties),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
