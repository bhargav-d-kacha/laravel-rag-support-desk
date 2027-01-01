<?php

return [

    'default' => 'gemini',
    'default_for_embeddings' => 'gemini',

    'caching' => [
        'embeddings' => [
            // The same text is embedded once, so the sample document costs nothing after the first visitor.
            'cache' => true,
            'store' => env('CACHE_STORE', 'database'),
            'individually' => true,
        ],
    ],

    'providers' => [
        'gemini' => [
            'driver' => 'gemini',
            'key' => env('GEMINI_API_KEY'),
            'url' => env('GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta/'),
        ],
    ],

];
