<?php

return [
    /*
    | A dedicated secret is recommended in production. APP_KEY is a safe fallback
    | for existing installs, so the demo gate works immediately after deployment.
    */
    'secret' => env('DEMO_ACCESS_SECRET', env('APP_KEY')),

    // A new client passcode is generated every 15 minutes.
    'period' => (int) env('DEMO_PASSCODE_PERIOD', 900),
    'digits' => 6,

    // Browsers that enter a valid code remain authorized for this many minutes.
    'access_minutes' => (int) env('DEMO_ACCESS_MINUTES', 2880),

    'path' => storage_path('app/private/demos'),

    // Optional client-facing names and descriptions, keyed by folder name.
    'catalog' => [
        'sample1' => [
            'title' => 'Sample 1',
            'description' => 'Interactive e-learning sample.',
        ],
        'sample2' => [
            'title' => 'Sample 2',
            'description' => 'Interactive e-learning sample.',
        ],
    ],
];
