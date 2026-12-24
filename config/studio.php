<?php

return [
    'google_id' => env('CHELL_GOOGLE_ID'), 'google_secret' => env('CHELL_GOOGLE_SECRET'), 'tiktok_id' => env('CHELL_TIKTOK_ID'), 'tiktok_secret' => env('CHELL_TIKTOK_SECRET'), 'auto_target' => env('CHELL_AUTO_TARGET'), 'auto_until' => env('CHELL_AUTO_UNTIL'),
    'youtube' => env('CHELL_YOUTUBE_LIVE', false) === true,
    'tiktok' => env('CHELL_TIKTOK_LIVE', false) === true,
    'images' => env('CHELL_IMAGE_MODEL'),
    'daily_images' => env('CHELL_DAILY_IMAGES', false) === true,
    'stats' => env('CHELL_SYNC_STATS', false) === true,
    'superuser' => (int) env('CHELL_SUPERADMIN_ID', 0),
    'register' => env('CHELL_REGISTRATION', env('APP_ENV') === 'local' || env('APP_ENV') === 'testing'),
];
