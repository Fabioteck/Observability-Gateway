<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'ollama' => [
        'url' => env('OLLAMA_URL', 'http://192.168.1.100:11434'),
        'model' => env('OLLAMA_MODEL', 'qwen2.5:7b'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 45),
    ],

    'aureus' => [
        'url' => env('AUREUS_NODE_URL'),
    ],

    'author' => [
        'name' => 'Fabio Friggeri',
        'role' => 'Full-Stack Web Developer | Back-End Specialist | Web3 Architect',
        'phone' => '+39 351 6808319',
        'whatsapp' => '+39 344 0111074',
        'email' => 'frigeriwki@gmail.com',
        'website' => env('AUTHOR_WEBSITE', ''),
        'linkedin' => 'https://linkedin.com',
        'github' => 'https://github.com',
    ],

];
