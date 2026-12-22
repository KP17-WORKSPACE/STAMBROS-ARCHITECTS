<?php

return [
    // Send visitors on another host name or http to APP_URL (production only).
    'enforce_host' => env('SITE_ENFORCE_HOST', true),

    // Days the first visit's source (campaign, referrer) is remembered.
    'attribution_days' => 90,

    'upload_max_kb' => 10240,
    'image_widths' => [480, 960, 1600],
];
