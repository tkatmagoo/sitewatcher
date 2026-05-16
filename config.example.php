<?php
return [
    'db' => [
        'dsn'  => 'mysql:host=127.0.0.1;dbname=sitewatcher;charset=utf8mb4',
        'user' => 'sitewatcher_user',
        'pass' => 'CHANGE_ME_STRONG_PASSWORD',
    ],

    // CSV file format: url,expected_ref_key,optional_label
    'sites_file' => __DIR__ . '/sites.csv',

    'gmail' => [
        'from_name' => 'Site Watcher',
        'from_email' => 'yourgmail@gmail.com',
        'to_email' => 'Christopher.Larson@yahoo.com',
        'credentials_path' => __DIR__ . '/credentials.json',
        'token_path' => __DIR__ . '/token.json',
    ],

    'runtime' => [
        'lock_file' => '/tmp/sitewatcher.lock',
        'connect_timeout_seconds' => 10,
        'request_timeout_seconds' => 15,

        // Initial attempt + 4 retries = 5 total attempts.
        'total_attempts' => 5,

        // The user requested 20 seconds between retry attempts.
        // With several websites this can exceed one minute, so the lock file prevents overlap.
        'retry_sleep_seconds' => 20,

        // Send first alert immediately, then reminders at 30 and 60 minutes if not acknowledged.
        'reminder_minutes' => [30, 60],
    ],
];
