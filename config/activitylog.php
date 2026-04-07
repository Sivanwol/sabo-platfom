<?php

use App\Models\ActivityLog;

return [

    /*
    |--------------------------------------------------------------------------
    | Activity Logging Enabled
    |--------------------------------------------------------------------------
    |
    | This option allows you to disable activity logging for specific
    | environments (e.g., testing) without removing code.
    |
    */

    'enabled' => env('ACTIVITYLOG_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Activity Log Table Name
    |--------------------------------------------------------------------------
    |
    | The database table used by the activity logger. Must match the
    | migration that creates the activity_log table.
    |
    */

    'table_name' => 'activity_log',

    /*
    |--------------------------------------------------------------------------
    | Database Connection
    |--------------------------------------------------------------------------
    |
    | The database connection used for activity logging. Null uses the
    | default connection.
    |
    */

    'database_connection' => null,

    /*
    |--------------------------------------------------------------------------
    | Delete Old Activities
    |--------------------------------------------------------------------------
    |
    | When set to a positive integer, the `activitylog:clean` artisan command
    | will delete activities older than this number of days.
    |
    */

    'delete_records_older_than_days' => env('ACTIVITYLOG_RETENTION_DAYS', null),

    /*
    |--------------------------------------------------------------------------
    | Soft-Deleted Subject Resolution
    |--------------------------------------------------------------------------
    |
    | When true, the `subject` relationship will return soft-deleted models.
    |
    */

    'subject_returns_soft_deleted_models' => false,

    /*
    |--------------------------------------------------------------------------
    | Activity Model
    |--------------------------------------------------------------------------
    |
    | The Eloquent model used to store activity log records. You can extend
    | the base model to add custom behaviour.
    |
    */

    'activity_model' => ActivityLog::class,

];
