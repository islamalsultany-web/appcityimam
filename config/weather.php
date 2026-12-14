<?php

return [
    // The shared H5 client token published by Weahunter's public weather page.
    // A project-specific token can replace it without changing the application.
    'token' => env('WEAHUNTER_API_TOKEN', '0b54c302a1716d4eb8ddf57c4a956e79'),
    'longitude' => (float) env('WEAHUNTER_LONGITUDE', 44.088),
    'latitude' => (float) env('WEAHUNTER_LATITUDE', 32.608),
    'city' => env('WEAHUNTER_CITY', "\u{0643}\u{0631}\u{0628}\u{0644}\u{0627}\u{0621}"),
];
