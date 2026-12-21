<?php

return [

    /*
    | The filesystem disk that holds job files. Use "private" (on the hosting
    | account) for the trial, and "files_cloud" (S3-compatible EU storage such
    | as Cloudflare R2 or Backblaze B2) once volumes grow.
    */
    'files_disk' => env('PORTAL_FILES_DISK', 'private'),

    /*
    | Time zone for scheduled reminders and clean-up, so they keep to local
    | office hours through summer time changes.
    */
    'schedule_timezone' => env('PORTAL_SCHEDULE_TIMEZONE', 'Europe/Dublin'),

    'retention_days' => (int) env('PORTAL_RETENTION_DAYS', 90),

    'max_upload_mb' => (int) env('PORTAL_MAX_UPLOAD_MB', 2048),

    /*
    | Chunk size for browser uploads. Keep it below the host's PHP
    | upload_max_filesize and post_max_size.
    */
    'chunk_size_mb' => (int) env('PORTAL_CHUNK_SIZE_MB', 5),

    'allowed_extensions' => [
        'ppf', 'tpf', 'zip',
        'docx', 'xlsx', 'pptx', 'pdf',
        'xlf', 'xliff', 'sdlxliff', 'mqxliff', 'tmx',
        'srt', 'vtt',
    ],

];
