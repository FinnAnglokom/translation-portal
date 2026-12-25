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

    /*
    | Transit match categories shown in a job's "Statistics and billing details",
    | with the share of the line rate paid for each. Lines to be billed are the
    | raw lines times the rate; the translation total is rounded up to a whole line.
    | "service_only_if_billed" adds the footnote that the work is only done when
    | that category's lines to be billed are above zero.
    */
    'billing_categories' => [
        'not_translated' => ['label' => 'Not translated', 'rate' => 100, 'service_only_if_billed' => false],
        'check_pretranslation' => ['label' => 'Check pretranslation', 'rate' => 25, 'service_only_if_billed' => true],
        'pretranslated' => ['label' => 'Pretranslated', 'rate' => 12, 'service_only_if_billed' => true],
        'fuzzy_70_100' => ['label' => '70-100% matches', 'rate' => 50, 'service_only_if_billed' => false],
        'internal_repetitions' => ['label' => 'Int. repetitions found', 'rate' => 12, 'service_only_if_billed' => true],
    ],

    /*
    | Time zones a project manager can pick for a delivery time, with the label
    | shown after the time. The first one is the default.
    */
    'deadline_timezones' => [
        'Europe/Berlin' => 'MEZ/CET',
        'Europe/Dublin' => 'Irish time',
        'UTC' => 'UTC',
    ],

    'allowed_extensions' => [
        'ppf', 'tpf', 'zip',
        'docx', 'xlsx', 'pptx', 'pdf',
        'xlf', 'xliff', 'sdlxliff', 'mqxliff', 'tmx',
        'srt', 'vtt',
    ],

];
